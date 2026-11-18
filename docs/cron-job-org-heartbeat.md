# Blossom Clinic: cron-job.org and Supabase heartbeat

This check is only for the Supabase Free project while the Laravel website still runs locally. It does not publish or host the PHP website. Supabase may pause a Free project after a week of low database activity; a few requests each day are usually enough, but are not guaranteed to prevent pausing. A paid Supabase plan is the guaranteed no-inactivity-pause option.

## What is already prepared

- Supabase project: `tcnmpuevnoszaiybkkmk`.
- Edge Function: `blossom-db-heartbeat` at `https://tcnmpuevnoszaiybkkmk.supabase.co/functions/v1/blossom-db-heartbeat`.
- Function source: `supabase/functions/blossom-db-heartbeat/index.ts`. It checks a dedicated token, then performs a read-only query on Laravel's technical `migrations` table. It returns only `OK` or an error status. It does not return patient records or require the Supabase Data API.
- A 64-character token was generated in the local, Git-ignored `.runtime/cron-heartbeat-token.txt`. It must never be pasted into chat or committed to GitHub.

## 1. Save the token in Supabase

1. Open the [Blossom Clinic Edge Function Secrets page](https://supabase.com/dashboard/project/tcnmpuevnoszaiybkkmk/functions/secrets). The Supabase sidebar path is **Edge Functions → Secrets**.
2. Under **Add or replace secrets**, enter `BLOSSOM_CRON_TOKEN` in **Name**.
3. Open `.runtime/cron-heartbeat-token.txt` on your computer and paste its entire value into **Value**.
4. Click **Save**. The function reads the secret immediately; redeployment is not needed.

The token is a dedicated key for this one check. Do not use the database password, service-role key, Google key, or a patient's QR code here.

## 2. Create a cron-job.org account

1. Open [cron-job.org](https://cron-job.org/en/) and click **Sign up** in the upper-right corner, or open the [signup page](https://console.cron-job.org/signup).
2. Fill **First name**, **Last name**, **Email address**, **Password**, and **Password (repeat)**. Choose a new account password; this is not the Supabase database password or heartbeat token.
3. Read and accept the site's Terms of Service and Privacy Policy if you agree, then click **Create account**. Complete any email verification or sign-in requested by the site.
4. In the console, open **Cronjobs → Create cronjob**.

## 3. Fill the cron job

### Common tab

- **Title:** `Blossom Clinic Supabase heartbeat`.
- **URL:** `https://tcnmpuevnoszaiybkkmk.supabase.co/functions/v1/blossom-db-heartbeat`.
- **Enable job:** on.
- **Save responses in job history:** on while testing; it is safe because the function returns only `OK`.
- **Execution schedule:** choose **Custom**, use `0 */6 * * *` (every 6 hours), and select **Asia/Kuala_Lumpur** as the job time zone. The next executions preview should show four runs each day. Do not use every 15 minutes; that creates unnecessary traffic.

### Advanced tab

1. Leave **Requires HTTP authentication** off. This is for HTTP Basic Auth, which the function does not use.
2. Under **Headers**, click **ADD** and enter:
   - Header name: `x-blossom-cron-token`
   - Header value: the complete value from `.runtime/cron-heartbeat-token.txt`
3. Set **Request method** to `GET`. Leave the request body empty.
4. Keep the default 30-second timeout. A successful response is usually much quicker.

### Notifications tab

Enable failure email if you want to know when the job stops working. A cron success does not prove Supabase will never pause; watch Supabase's warning emails too.

## 4. Test and create

1. Click **TEST RUN** before **CREATE**. A successful response is HTTP `200` with the body `OK`.
2. If it returns `401`, check that the secret name and header value match. If it returns `503`, check the Supabase secret and Edge Function logs. If it returns `404`, check the URL and function name.
3. After a successful test, click **CREATE**. Confirm that the job is enabled and that **Execution history** later shows successful runs.
4. Keep the token private. If it is exposed, generate a new token, replace `BLOSSOM_CRON_TOKEN` in Supabase, and update the cron header.

## Important limits

- cron-job.org sends requests to public HTTPS URLs; it cannot reach `127.0.0.1:8000` on your computer.
- This schedule is a best-effort activity signal. Supabase says a few database requests per day are usually enough but gives no guarantee for Free projects. If Supabase still warns about pausing, open the project dashboard and check real usage. Paid plans are not paused for inactivity.
- The cron request contains a dedicated token in a private header. Do not put that token in the URL because URLs and responses can be stored in histories and logs.
- This check is not a database backup. Keep a separate backup plan for clinic records.

Sources: [Supabase project pausing](https://supabase.com/docs/guides/platform/free-project-pausing), [Supabase Edge Function database connections](https://supabase.com/docs/guides/functions/connect-to-postgres), [Supabase Edge Function secrets](https://supabase.com/docs/guides/functions/secrets), [cron-job.org FAQ](https://cron-job.org/en/faq/).
