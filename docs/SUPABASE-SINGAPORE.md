# Blossom Clinic: Supabase Singapore

The Laravel application now connects to the Singapore Supabase project (`qbquiljgqxzudhnpohog`, region `ap-southeast-1`). The former Sydney project (`tcnmpuevnoszaiybkkmk`, `ap-southeast-2`) was deleted after the migration was verified.

## Local development

- `.env` contains the active Laravel database connection. It currently points to Singapore.
- `.env.supabase` contains the same Singapore connection for local reference.
- Both files are ignored by Git. Never put database passwords or cron tokens in GitHub.
- Use `Ctrl+Shift+B` in VS Code to start the PHP 8.3 local server, then open `http://127.0.0.1:8000/`.
- Supabase hosts the database, not the Laravel/PHP website. Public access still requires PHP hosting. A domain can be added later.

## Migration verification (22 November 2026)

- All 17 application tables, 171 columns, 56 constraints, 40 indexes, and 16 sequences were copied.
- All 161 rows matched the Sydney source by count and content digest at cutover.
- All 27 Laravel migrations reported `Ran` against Singapore.
- The homepage, login, and registration pages returned HTTP 200 locally.
- The Singapore `blossom-db-heartbeat` function returned HTTP 200 with the existing private token.
- Public Supabase API roles have no privileges on the clinic tables or sequences. Laravel's `postgres` role retains access.
- An encrypted local export of the 161 Singapore rows was verified. Its archive and separate key are in `.runtime/blossom-sg-data-2026-11-22.bin` and `.runtime/blossom-sg-data-2026-11-22.key`. Keep both files private and together if you need the backup later. This is a data export, not a complete Supabase platform backup.

## cron-job.org

The cron job must call:

`https://qbquiljgqxzudhnpohog.supabase.co/functions/v1/blossom-db-heartbeat`

Keep the existing `x-blossom-cron-token` header and schedule. Run a manual test in cron-job.org and check for HTTP 200. Do not put the token in this file.

On 22 November 2026, the cron-job.org test returned HTTP 200. The Singapore Edge Function log recorded the matching successful request.

## Sydney cleanup

The Sydney project was deleted after the Singapore cron-job.org test returned HTTP 200 and the application checks passed. Supabase now lists only the Singapore project in this organization. The old `SOURCE_DB_*` values were removed from `.env.supabase` and the obsolete Sydney `.env` backup was removed. The encrypted Singapore data export above remains available locally.
