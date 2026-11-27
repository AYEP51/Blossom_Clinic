# Panduan lengkap Blossom Clinic

Dokumen ini ialah peta kerja projek **Blossom Clinic utama** di `C:\Users\HP\Documents\Blossom Clinic`. Baca bahagian keselamatan sebelum memadam fail, menukar pangkalan data, atau menggunakan alat IoT dengan pesakit. Semua laluan di bawah relatif kepada folder projek tersebut.

## 1. Apa yang digunakan

| Bahagian | Teknologi dan tugasnya |
| --- | --- |
| Laman web | Laravel 11, PHP 8.3, Blade, CSS dan JavaScript. PHP menjalankan log masuk, peraturan tempahan, rekod dan pembayaran. |
| Data | PostgreSQL di Supabase Singapore. `.env` menentukan pangkalan data yang digunakan oleh Laravel. SQLyog/Laragon ialah salinan MySQL lama, bukan sumber aktif. |
| Kod sumber | Git dalam folder ini dan GitHub `main`; GitHub menyimpan kod, bukan data pesakit dalam PostgreSQL. Folder ujian berasingan ialah `C:\Users\HP\Documents\Blossom-Clinic-Testing` dengan Supabase Test. |
| Kamera | Firmware PlatformIO `iot/platformio/esp32-cam`; video melalui Wi-Fi 2.4 GHz, USB membekalkan kuasa dan menghantar IP melalui port COM. |
| Sensor | Firmware PlatformIO `iot/platformio/clinic-station`; HC-SR04 menggunakan USB ESP32 kedua. HX711/load cell sudah ada kod tetapi belum dipasang. |
| Penghubung IoT | `iot/clinic-session/bridge.py` di komputer kaunter menerima video, membaca QR, membaca sensor dan menghantar data ke Laravel. |
| E-mel | Google OAuth untuk log masuk Google; Gmail API dengan kebenaran akaun pengirim untuk kod daftar, lupa kata laluan dan pengesahan akaun. |
| Pembayaran | Aliran invois selepas konsultasi; pilihan Billplz bergantung pada konfigurasi akaun/gateway. Checkout tempatan untuk demo tidak sama dengan kutipan wang sebenar. |

**Penting:** Supabase bukan pelayan PHP. Untuk pautan awam, sediakan hosting yang menjalankan PHP/Laravel, domain dan HTTPS. `localhost` hanya boleh dibuka pada komputer yang menjalankan PHP. GitHub juga tidak menjalankan Laravel.

## 2. Cara buka laman dan semak sambungan

1. Buka folder projek utama ini dalam VS Code. Tekan **Ctrl+Shift+B**. Task yang dipilih dalam `.vscode/tasks.json` memanggil `.vscode/start-blossom.ps1`, memulakan penghubung kamera dan Laravel pada `http://127.0.0.1:8000/`. Pada komputer pembangunan ini, `.vscode/start-iot-api.ps1` memulakan pelayan PHP kedua pada `127.0.0.1:8001` untuk permintaan IoT. `.env` menetapkan `CLINIC_API_BASE="http://127.0.0.1:8001/api/clinic"`; ini memisahkan trafik ESP32 daripada halaman yang dibuka pengguna. Kedua-duanya masih menggunakan Supabase yang sama. Laragon dan SQLyog tidak perlu dibuka untuk operasi biasa.
2. Untuk hanya penghubung kamera, pilih **Terminal → Run Task → Start Clinic Camera Bridge**. `iot/clinic-session/start-background.ps1` mengulang proses jika ia terhenti. `iot/clinic-session/diagnose.py` menyemak port USB dan sama ada video JPEG diterima tanpa mencetak rahsia:

   ```powershell
   & "iot/clinic-session/.venv/Scripts/python.exe" iot/clinic-session/diagnose.py
   ```

3. Jika paparan video kosong, pastikan iPhone **Maximize Compatibility** hidup, ESP32-CAM mendapat kuasa pada USB, firmware menggunakan nama/kata laluan hotspot yang tepat, dan komputer berada pada hotspot sama. Komputer mesti menerima `preview video: JPEG frame received`. Jika hanya video berfungsi tetapi laman tidak, mula semula task VS Code.
4. Jika telefon/komputer bertukar Wi-Fi, flash semula `iot/platformio/esp32-cam/include/secrets.h` dengan butiran Wi-Fi baharu. ESP32-CAM tidak boleh membaca kata laluan Wi-Fi yang tersimpan dalam laptop. Jangan buka PlatformIO Serial Monitor serentak dengan bridge pada COM sama.
5. Untuk menjalankan kamera walaupun laman dan VS Code ditutup, jalankan `iot/clinic-session/enable-autostart.ps1` sekali. Windows Task Scheduler memulakan bridge selepas log masuk Windows. `disable-autostart.ps1` mematikannya. Komputer, USB dan hotspot tetap perlu hidup; jika komputer dimatikan, kamera tidak boleh diakses. Video preview hanya dibuka pada komputer kaunter melalui `127.0.0.1:8765`, bukan URL awam.

Semasa deploy, tetapkan `CLINIC_API_BASE` pada komputer kaunter kepada URL **HTTPS Laravel yang dihosting** (`https://domain-anda/api/clinic`). Kemudian pelayan PHP setempat port 8001 tidak diperlukan. Supabase bukan penerima terus USB; bridge komputer kaunter menghantar QR dan bacaan sensor ke Laravel, dan Laravel menyimpan data ke Supabase. Mini PC tetap di klinik boleh menggantikan laptop peribadi. Alternatif tanpa mini PC memerlukan firmware sensor Wi-Fi dan cara lain yang telah diuji untuk membaca QR; kamera GC2145 ini belum disahkan mampu membaca QR secara sendiri pada cip.

Pada hosting Laravel, hidupkan cron setiap minit untuk `php artisan schedule:run` supaya tempahan tanpa scan dibatalkan walaupun tiada halaman dibuka. Semasa pembangunan tempatan, **Ctrl+Shift+B** memulakan `schedule:work` melalui `.vscode/start-scheduler.ps1`; halaman pesakit/staf juga menyemak tempahan yang terlepas masa. Mesin yang menjadi sumber kuasa kamera mesti terus hidup; apabila USB kamera dicabut dan tiada sumber kuasa lain, video terhenti sehingga kuasa dan Wi-Fi kembali.

## 3. Aliran setiap pengguna

1. **Halaman utama** di `/`: penerangan klinik, servis, lokasi dan pautan log masuk. Kandungan dalam `resources/views/welcome.blade.php`, data klinik dari `app/Support/ClinicProfile.php` dan `BLOSSOM_CLINIC_*` dalam `.env`.
2. **Daftar dan log masuk**: `resources/views/auth/` dan `app/Http/Controllers/AuthController.php`. Daftar Gmail biasa menghantar kod ke alamat itu; Sign in with Google menggunakan Google OAuth. E-mel/kata laluan Gmail sebenar tidak pernah diperiksa oleh laman ini.
3. **Pesakit**: isi simptom dan pilih slot 08:00–23:00 (klinik tutup 23:30) di `resources/views/patient/appointments/create.blade.php`. `PatientController` menguatkuasakan slot, menyimpan tempahan dan mewujudkan token QR unik di `patient_qr_codes`. Lihat QR pada halaman queue melalui `resources/views/patient/partials/booking-pass.blade.php`. QR mesti diimbas **sebelum** slot bermula. Selepas scan, QR disembunyikan dan nombor giliran dipaparkan. Jika terlepas, `ClinicNoShowService` membatalkan tempahan, merekod `missed_check_in_at`, membatalkan QR dan melepaskan slot; slot yang sudah ditempah orang lain tetap tidak boleh diambil. Tiada bayaran sewaktu tempahan.
4. **Staff**: `resources/views/staff/dashboard.blade.php` dan `public/js/staff-station.js` memaparkan video dan senarai tempahan hari ini. Bridge membaca QR daripada **seluruh bingkai video**; kotak bercahaya hanyalah panduan. `ClinicCheckInController` menyemak token QR tepat, tarikh/tempahan aktif dan masa slot sebelum mengeluarkan nombor giliran sekali sahaja. QR bank/TNG dan QR yang telah digunakan tidak diterima. Komputer kaunter berbunyi selepas scan baharu berjaya. Staff melihat identiti pesakit sebelum mengaktifkan sensor. Butang **Hide live view** menyembunyikan video di browser sahaja; bridge boleh terus mengimbas QR apabila stesen bersedia.
5. **Sensor**: HC-SR04 mengukur objek di bawah sensor. Dalam mod prototaip, anggaran tinggi dewasa menggunakan `135 + 4 × tinggi objek (cm)`. Contoh objek 7.5 cm dipaparkan **165 cm (anggaran prototaip)**. Selepas QR sah dan staf mengaktifkan sensor, nilai 165 cm disimpan dalam `appointments.height_cm`; `height_source=prototype_scaled` menyatakan asal nilainya. Bacaan asal objek juga disimpan dalam `prototype_object_height_cm`, `prototype_demo_height_cm` dan `prototype_recorded_at` di Supabase Singapore. Semua paparan rekod perlu menandakan ini anggaran prototaip, **bukan ukuran badan sebenar**. Berat/BMI kosong sehingga load cell terpasang, dikalibrasi dan diuji. Rujuk `iot/README.md` untuk susunan wayar dan diagnosis USB.
6. **Doktor**: `DoctorController`, `resources/views/doctor/` memanggil pesakit seterusnya, mencatat konsultasi dan menyiapkan invois. Aliran queue menggunakan `app/Support/QueueProgress.php`.
7. **Pembayaran**: selepas doktor menyiapkan konsultasi, pesakit melihat invois pada `resources/views/patient/payments/`; logik di `PaymentController`. Lawatan lengkap selepas pembayaran yang sah. Jangan anggap checkout demo sebagai wang sebenar.
8. **Admin**: `AdminController`, `resources/views/admin/` mengurus staff, doktor, pesakit, tempahan, queue, pembayaran, kos dan laporan. Graf untung mengikut bayaran diterima tolak kos yang direkod.

## 4. Di mana hendak ubah sesuatu

| Hendak ubah | Fail utama |
| --- | --- |
| Laluan laman dan butang ke halaman lain | `routes/web.php`; API IoT `routes/api.php` |
| Log masuk, daftar, Google OAuth, reset kata laluan | `app/Http/Controllers/AuthController.php`; `resources/views/auth/` |
| Pengirim Gmail dan kod pengesahan | `app/Services/GoogleClinicMail.php`; `app/Http/Controllers/AccountSettingsController.php`; `resources/views/account/` |
| Butiran klinik, slogan, alamat, jam | `app/Support/ClinicProfile.php`; `.env` bahagian `BLOSSOM_CLINIC_*`; halaman utama `resources/views/welcome.blade.php` |
| Warna, ikon, susun atur | `resources/views/layouts/`, `resources/views/welcome.blade.php`, `public/css/`, `public/js/blossom-ui.js`, `public/images/` |
| Patient, doctor, admin | Controller masing-masing di `app/Http/Controllers/` dan folder view masing-masing di `resources/views/` |
| Dashboard staff dan kamera | `resources/views/staff/dashboard.blade.php`; `public/js/staff-station.js`; `app/Http/Controllers/StaffStationController.php` |
| Pengesahan QR dan queue | `app/Http/Controllers/ClinicCheckInController.php`; `app/Support/QrCodeImage.php`; `app/Support/QueueProgress.php` |
| Tinggi prototaip | `app/Support/PrototypeHeight.php`; `app/Http/Controllers/ClinicActivityController.php`; `public/js/clinic-vitals.js` |
| Kamera ESP32-CAM | `iot/platformio/esp32-cam/src/main.cpp`; konfigurasi peribadi `include/secrets.h` |
| Sensor tinggi HC-SR04 | `iot/platformio/clinic-station/src/height_sensor.cpp` dan `.h` |
| Sensor berat HX711 | `iot/platformio/clinic-station/src/weight_sensor.cpp` dan `.h` |
| Data serial, video, QR, sambungan semula | `iot/clinic-session/bridge.py`; `mjpeg.py`; `serial_camera.py`; `camera_discovery.py`; `service.py` |
| Struktur jadual | `database/migrations/`; model di `app/Models/` |
| Ujian aliran | `tests/Feature/`; ujian bridge di `iot/clinic-session/test_*.py` |

Cari nama butang/ayat dengan pencarian VS Code **Ctrl+Shift+F**. Buka fail yang ditemui, ubah, jalankan ujian, kemudian semak di browser. Jangan padam fail hanya kerana namanya tidak kelihatan di halaman utama; banyak fail dipanggil oleh laluan, kelas PHP, atau firmware.

## 5. Supabase dan GitHub tanpa mencampur production/test

1. Dalam `.env` projek utama, `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require` mesti merujuk kepada **Supabase Singapore utama**. Nilai ini ialah rahsia setempat, jangan ditampal dalam chat atau GitHub. Folder Testing mempunyai `.env` sendiri menuju **Supabase Test**.
2. Dalam Supabase Dashboard → projek yang betul → **Connect → Direct/Session pooler**, salin parameter PostgreSQL yang sepadan dengan rangkaian hosting. Dalam **Table Editor**, lihat jadual `users`, `patients`, `doctors`, `appointments`, `patient_qr_codes`, `clinic_queues`, `payments`, `iot_stations`. Untuk akaun pesakit, jangan hidupkan Data API secara terbuka tanpa dasar RLS yang betul; Laravel menggunakan sambungan PostgreSQL di pelayan.
3. Semak migrasi secara baca sahaja dengan `php artisan migrate:status`. **Jangan** jalankan `migrate:fresh`, `db:wipe`, seeder demo atau import MySQL lama pada production; arahan itu boleh memadam/menindih data sebenar. Sebelum migrasi baharu: sandarkan database, uji pada Test, kemudian jalankan migrasi yang telah disemak pada production.
4. GitHub `main` menyimpan kod utama. `git status`, `git diff`, `git add`, `git commit`, `git push origin main` menghantar **kod**; ia tidak menyalin data Supabase dan tidak deploy secara automatik tanpa hosting yang dikonfigurasi begitu. `.env`, `secrets.h`, `.runtime`, `.venv`, log, `vendor` dan `.pio` diabaikan oleh Git.
5. Untuk cuba perubahan tanpa mengganggu data utama, buka folder Testing, sambung ke Supabase Test, jalankan laman setempat di port berbeza dan semak fungsi. Pindahkan kod yang lulus ke projek utama melalui Git/merge atau salin perubahan yang disemak. Jangan salin `.env` atau `secrets.h` antara dua projek.

## 6. Google API dan e-mel

1. Dalam Google Cloud Console, pilih projek Google yang betul → **APIs & Services → Credentials**. OAuth Web Client untuk login menggunakan `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`; callback setempat ialah `http://127.0.0.1:8000/auth/google/callback`.
2. Untuk kod e-mel, hidupkan **Gmail API** pada projek Google tersebut. OAuth client/pengirim menggunakan `GOOGLE_MAIL_CLIENT_ID`, `GOOGLE_MAIL_CLIENT_SECRET`, `GOOGLE_MAIL_REDIRECT_URI`, `GOOGLE_MAIL_FROM`; callback setempat ialah `http://127.0.0.1:8000/auth/gmail-sender/callback`.
3. Admin perlu log masuk → **Account Settings → Connect clinic Gmail sender** dan membenarkan `gmail.send` untuk peti masuk klinik. Proses ini menyimpan token OAuth secara sulit pada pelayan. Tanpa kebenaran ini, kod daftar/lupa kata laluan tidak boleh dijanjikan sampai. Uji dengan akaun e-mel ujian dan semak inbox/spam. Google API bukan cara untuk membaca atau mengesahkan kata laluan Gmail pengguna.
4. Jika domain bertukar, kemas kini `APP_URL`, kedua-dua redirect URI dalam `.env` dan **Authorized redirect URIs** di Google Cloud dengan alamat HTTPS yang tepat. Jalankan `php artisan config:clear` selepas perubahan `.env`.

## 7. Perkakasan IoT dan keselamatan ukuran

- ESP32-CAM yang disambung kepada komputer kaunter menggunakan USB untuk kuasa/serial. Bridge membaca IP kamera dari serial dan menerima video Wi-Fi; firmware kini menghantar video JPEG melalui USB apabila Wi-Fi kamera tiada. Mod USB lebih perlahan. Untuk kegunaan klinik tetap, gunakan rangkaian 2.4 GHz yang stabil; hotspot telefon hanya sesuai untuk prototaip. Kamera menggunakan satu sambungan video MJPEG ke bridge; laman staff pada komputer kaunter menerima preview daripada bridge.
- ESP32 DevKit sensor menggunakan **USB kedua**. HC-SR04 TRIG ke GPIO26, ECHO ke GPIO27. **ECHO 5 V mesti diturunkan kepada 3.3 V** dengan pembahagi voltan/level shifter sebelum masuk ESP32. Pin V dan G pada extension perlu sepadan dengan bekalan dan ground sebenar. HX711 masa depan: DOUT GPIO32, SCK GPIO33.
- Salin `iot/platformio/clinic-station/include/secrets.h.example` kepada `secrets.h` yang diabaikan Git. Untuk meja prototaip, set `HEIGHT_PROTOTYPE_MODE true`. Sensor membaca jarak ke meja kosong dahulu, kemudian jarak ke objek; beza dua jarak itu ialah tinggi objek. Formula paparan ialah `135 + 4 × tinggi objek (cm)`: objek 7.5 cm menjadi 165 cm (anggaran prototaip). Nilai sah objek 5–23 cm. Angka 165 disimpan dalam `height_cm` dengan `height_source=prototype_scaled`. Jangan gunakan angka ini sebagai ukuran perubatan sebenar.
- `weight_sensor.cpp` disediakan untuk HX711 tetapi apabila tiada load cell, `weight_connected=false`, berat/BMI tidak direka. Mod manusia sebenar memerlukan reka bentuk pemasangan, kalibrasi dengan piawai yang sesuai, uji ralat, dan semakan prosedur klinikal. QR hanya menentukan check-in; ia tidak membuktikan identiti orang yang memegang telefon. Staff perlu semak nama/identiti pesakit.
- Video tidak boleh berterusan jika komputer/ESP32-CAM/hotspot terpadam. Menyembunyikan video di dashboard atau logout staff tidak mematikan bridge, tetapi akses halaman staff tetap memerlukan login. Kamera tidak menyiarkan imej terus kepada pesakit.

## 8. Uji dan selesaikan masalah

```powershell
& ".runtime/php-8.3.36/php.exe" artisan test
& "iot/clinic-session/.venv/Scripts/python.exe" -m unittest discover -s iot/clinic-session -p "test_*.py"
& "C:/Users/HP/.platformio/penv/Scripts/pio.exe" run -d iot/platformio/clinic-station
& "C:/Users/HP/.platformio/penv/Scripts/pio.exe" run -d iot/platformio/esp32-cam
```

- Kamera kosong: jalankan `diagnose.py`, semak USB/COM, hotspot, `secrets.h` kamera, log `iot/clinic-session/logs/bridge.log`, dan pastikan port 8765 tidak digunakan proses lain. Jika firmware baru di-flash, cabut/pasang USB semula dan tutup Serial Monitor.
- Sensor offline: semak USB **kedua**, port COM baharu, kabel data, firmware `BC-IOT-READY`, `IOT_SENSOR_PORT` dalam `.env` jika perlu. Kamera dan sensor tidak boleh berkongsi satu port COM.
- Tidak boleh login / kod e-mel: semak `DB_CONNECTION` production/test, `APP_KEY`, Google redirect URI, sambungan Gmail sender, `storage/logs/laravel.log`. Jangan paparkan log penuh kepada orang lain kerana log mungkin mengandungi data pesakit.
- Ralat database: semak Supabase Dashboard → projek Singapore → status projek dan parameter Connect; `migrate:status` ialah semakan yang lebih selamat daripada mencuba migrasi rawak.
- Video GC2145 yang digunakan pada papan ini memerlukan JPEG melalui perisian dan kadar bingkai terhad. Untuk video lebih lancar, gunakan modul kamera JPEG perkakasan yang serasi atau rangkaian klinik lebih stabil. Extension VS Code/PlatformIO sahaja tidak menaikkan had perkakasan.

## 9. Sebelum laman awam atau penggunaan pesakit sebenar

Sediakan hosting Laravel/PHP 8.3, HTTPS dan domain; simpan rahsia sebagai environment variables pelayan; pastikan `APP_DEBUG=false`, `APP_ENV=production`, fail pengguna tidak terbuka kepada umum, sandaran database diuji pulih, peranan pengguna diuji, pengimbas QR diuji dengan token asing/luput/berganda, gerbang bayaran sebenar disahkan, pengirim Gmail disahkan, dan sensor serta proses semakan identiti dikalibrasi. Buat semakan privasi, keselamatan dan keperluan peranti/perisian perubatan Malaysia sebelum mengaku sistem sesuai untuk operasi klinikal. Rujuk [panduan rasmi Medical Device Authority](https://portal.mda.gov.my/index.php/industry/medical-device-registration/medical-device-registration-information) jika peranti/perisian digunakan untuk pemantauan atau tujuan klinikal. Paparan **demo** tidak boleh dipindahkan ke rekod perubatan sebenar.
