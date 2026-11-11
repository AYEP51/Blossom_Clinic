<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ImportMysqlToSupabase extends Command
{
    protected $signature = 'clinic:import-mysql {--execute : Copy records after a dry run} {--data-api-off : Confirm the Supabase Data API is disabled}';

    protected $description = 'Copy the confirmed local clinic database into an empty Supabase PostgreSQL schema.';

    /**
     * Parent tables must be copied before tables with foreign keys to them.
     * Laravel's migrations table stays on the destination, as it records the
     * PostgreSQL schema already applied there.
     */
    private const TABLES = [
        'users',
        'password_reset_tokens',
        'failed_jobs',
        'personal_access_tokens',
        'admin_profiles',
        'patients',
        'doctors',
        'clinic_expenses',
        'clinic_notifications',
        'identity_reviews',
        'appointments',
        'payments',
        'clinic_queues',
        'medical_records',
        'patient_qr_codes',
        'iot_stations',
    ];

    public function handle(): int
    {
        if (config('database.default') !== 'pgsql'
            || config('database.connections.pgsql.host') !== 'aws-1-ap-southeast-2.pooler.supabase.com'
            || config('database.connections.mysql_source.database') !== 'blossom_clinic_upgrade_test') {
            $this->error('Expected the confirmed Supabase target and blossom_clinic_upgrade_test source.');
            return self::FAILURE;
        }

        $source = DB::connection('mysql_source');
        $target = DB::connection('pgsql');
        $currentTable = 'connection checks';

        try {
            $source->getPdo();
            $target->getPdo();

            $counts = [];
            foreach (self::TABLES as $table) {
                if (! Schema::connection('mysql_source')->hasTable($table)
                    || ! Schema::connection('pgsql')->hasTable($table)) {
                    $this->error("Missing source or destination table: {$table}");
                    return self::FAILURE;
                }

                $sourceColumns = Schema::connection('mysql_source')->getColumnListing($table);
                $targetColumns = Schema::connection('pgsql')->getColumnListing($table);
                sort($sourceColumns);
                sort($targetColumns);
                if ($sourceColumns !== $targetColumns) {
                    $this->error("Column mismatch in {$table}; import stopped before writing data.");
                    return self::FAILURE;
                }

                $counts[$table] = [
                    'source' => $source->table($table)->count(),
                    'target' => $target->table($table)->count(),
                ];
            }

            $this->table(['Table', 'MySQL', 'Supabase'], array_map(
                fn ($table) => [$table, $counts[$table]['source'], $counts[$table]['target']],
                self::TABLES,
            ));

            if (! $this->option('execute')) {
                $this->info('Dry run only. No records were copied.');
                return self::SUCCESS;
            }

            if (! $this->option('data-api-off')) {
                $this->error('Disable the Supabase Data API before importing patient records, then pass --data-api-off.');
                return self::FAILURE;
            }

            foreach ($counts as $table => $count) {
                if ($count['target'] !== 0 && ! ($table === 'iot_stations' && $count['target'] === 1
                    && $target->table('iot_stations')->where('id', 1)->exists())) {
                    $this->error("Destination table {$table} already contains records; no import was attempted.");
                    return self::FAILURE;
                }
            }

            $target->transaction(function () use ($source, $target, $counts, &$currentTable): void {
                // A fresh Laravel migration seeds this one row. The MySQL copy replaces it.
                $target->table('iot_stations')->delete();

                foreach (self::TABLES as $table) {
                    $currentTable = $table;
                    $booleanColumns = $target->table('information_schema.columns')
                        ->where('table_schema', 'public')
                        ->where('table_name', $table)
                        ->where('data_type', 'boolean')
                        ->pluck('column_name')
                        ->all();

                    $rows = $source->table($table)->get()->map(function ($record) use ($booleanColumns) {
                        $row = (array) $record;
                        foreach ($booleanColumns as $column) {
                            if ($row[$column] !== null) {
                                $row[$column] = $row[$column] ? 'true' : 'false';
                            }
                        }
                        return $row;
                    })->all();

                    foreach (array_chunk($rows, 100) as $batch) {
                        $target->table($table)->insert($batch);
                    }

                    if ($target->table($table)->count() !== $counts[$table]['source']) {
                        throw new \RuntimeException("Count mismatch for {$table}");
                    }

                    if ($table !== 'password_reset_tokens') {
                        $this->resetSequence($target, $table);
                    }
                }
            });

            $this->info('All clinic tables were copied and verified by row count.');
            return self::SUCCESS;
        } catch (Throwable $error) {
            // QueryException messages may contain patient fields or SQL bindings.
            $this->error("Import stopped at {$currentTable}. Error type: ".get_class($error));
            $this->error('The PostgreSQL transaction was rolled back if copying had begun.');
            return self::FAILURE;
        }
    }

    private function resetSequence(ConnectionInterface $target, string $table): void
    {
        $maxId = (int) ($target->table($table)->max('id') ?? 0);
        $nextValue = max($maxId, 1);
        $hasRows = $maxId > 0 ? 'true' : 'false';
        $target->selectOne("select setval(pg_get_serial_sequence('public.{$table}', 'id'), {$nextValue}, {$hasRows})");
    }
}
