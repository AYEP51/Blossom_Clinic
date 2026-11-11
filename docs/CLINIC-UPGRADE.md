# Clinic flow and setup

Bookings now create an active unique QR and an awaiting-scan queue record without an invoice. Scanner arrival allocates the queue number. The doctor calls the patient, records consultation and clicks Complete. This creates the RM80 consultation invoice. The visit remains payment-required until payment is confirmed. Cancelling checkout retains the invoice and clinical record.

Payment uses Billplz when its API key, collection ID, and signature key are configured. Otherwise, a **local/testing demonstration** shows a test code and records a simulated payment; it charges no money. Never enter real bank credentials or a real TAC code on the demonstration screen. Use the Billplz sandbox or production gateway and verify callback configuration before treating payments and revenue figures as real.

Use PHP 8.3 or later (the installed Laragon copy is `C:/laragon/bin/php/php-8.3.36/php.exe`). Run `php artisan migrate` and `php artisan config:clear` after updating. The current local `.env` selects `blossom_clinic_upgrade_test`; confirm the intended database before deploying elsewhere. SQLyog is a database client; it can inspect the same MySQL database.

## Gmail and account security

Admin: open Account & security → Connect clinic Gmail. Enable Gmail API in the Google project and allow the exact `GOOGLE_MAIL_REDIRECT_URI` from `.env`. Select the mailbox matching `GOOGLE_MAIL_FROM`. Grant send permission. OAuth tokens are encrypted in private local storage. SMTP environment values remain commented for reference. Forgot password uses Gmail API and reports unavailable delivery until consent is completed.

Users can verify email and optionally enable an email code after sign-in. Notification email is opt-in and requires a verified address. Run `php artisan schedule:work` locally (or a scheduled `schedule:run` every minute on the server) to deliver email updates. The email worker retries failed delivery; rare duplicate delivery is possible if the process stops after sending but before saving its result.

In-app notifications refresh every five seconds while the page is visible. Optional device notifications require browser permission and an open page; closed-browser mobile push/SMS is not configured.

IC submissions accept JPEG/PNG up to 5 MB and are encrypted outside the public web directory. Only administrators can view them. Verification requires staff to inspect the original document and record a decision; this is not automatic AI/fake-document detection. A specialist identity provider and liveness checks are needed for remote identity verification. No upload-only system can guarantee authenticity.

## IoT

The current dedicated camera, staff login and sensor setup is documented in `iot/README.md`. Staff activates each visit's sensor session after the QR is scanned. Height can be recorded with HC-SR04 now; weight and BMI require the HX711/load cell and calibration.

The ESP32-CAM stream is decoded by `iot/clinic-session/bridge.py` on the reception PC. The sensor ESP32 streams calibrated readings over USB. The bridge reconnects automatically and only posts vitals for the QR-bound visit after staff activation. The old `iot/camera/clinic_camera.py` remains an optional USB-webcam example; it is not the current ESP32-CAM route.

## Payments

Local checkout remains a clearly labelled simulation and must never collect real banking credentials. It is blocked outside local/testing environments. Real payments require the Billplz collection/API/signature credentials and hosted checkout. Browser return parameters cannot mark an invoice paid. Only a verified callback updates real payment status.

## Remaining external verification

Real Gmail delivery, bank gateway settlement, actual sensor accuracy and camera operation require account consent or hardware. These cannot be verified by simulated tests.
