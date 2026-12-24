<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('iot_stations')) {
            return;
        }

        Schema::table('iot_stations', function (Blueprint $table) {
            if (! Schema::hasColumn('iot_stations', 'preview_frame_base64')) {
                $table->text('preview_frame_base64')->nullable();
            }
            if (! Schema::hasColumn('iot_stations', 'preview_frame_at')) {
                $table->timestamp('preview_frame_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('iot_stations')) {
            return;
        }

        Schema::table('iot_stations', function (Blueprint $table) {
            if (Schema::hasColumn('iot_stations', 'preview_frame_at')) {
                $table->dropColumn('preview_frame_at');
            }
            if (Schema::hasColumn('iot_stations', 'preview_frame_base64')) {
                $table->dropColumn('preview_frame_base64');
            }
        });
    }
};
