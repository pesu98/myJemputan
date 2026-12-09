# myJemputan MBIP

Aplikasi Laravel dan MySQL untuk Malam Sanjungan Budi, Sejambak Bakti pada Selasa, 15 Disember 2026, 7.30 malam di Rimbunan @ Mall of Medini. Tema pakaian Tropical Glamour.

## Sumber majlis

- `KUOTA JABATAN FAREWELL DB.docx` membekalkan 23 nama jabatan dan kuota dalam `database/data/department-quotas.json`. Jumlah baris ialah **168**, sama dengan jumlah bercetak. Seeder memberi amaran jika jumlah baris atau bilangan jabatan berbeza daripada dokumen. Papan pemuka pentadbir turut memaparkan amaran jika jumlah dalam pangkalan data berbeza.
- `JEMPUTAN FAREWELL.pdf` membekalkan butiran acara, ringkasan atur cara, jata lutsinar (403 × 383 piksel) dan latar botani. Jata diekstrak daripada imej dan topeng alfa asal. Pratonton Open Graph menggunakan aset tersebut tanpa nama staf atau tetamu individu.

## Persediaan tempatan

Keperluan setempat ialah PHP 8.5 dengan PDO MySQL, Composer 2 dan MySQL 8. Laragon sesuai untuk pembangunan Windows. Bootstrap 5.3.2 disertakan dalam `public/`. Antara muka ini boleh digunakan tanpa binaan Node.

1. Cipta pangkalan data MySQL khusus untuk aplikasi dalam Laragon. Berikan akses kepada akaun pangkalan data aplikasi.
2. Salin `.env.example` kepada `.env`. Isikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` dan `DB_PASSWORD`.
3. Dari direktori projek, jalankan arahan berikut.

```text
composer install
php artisan key:generate
php artisan migrate --seed
php artisan jemputan:departments
php artisan jemputan:account admin admin@example.test
php artisan jemputan:account pic pic@example.test --department=17
php artisan serve --host=127.0.0.1
```

Gantikan e-mel contoh dan ID jabatan dengan butiran sebenar yang sesuai. Arahan akan meminta kata laluan. Buka `http://127.0.0.1:8000/urus` untuk log masuk. Papan pemuka memaparkan pautan kad dan butang WhatsApp bagi setiap jabatan yang boleh diurus. Mulakan dengan pautan “Buka kad” untuk ujian tempatan.

## Aliran RSVP

- Pautan jemputan berasingan menggunakan token rawak 192 bit. Satu nombor staf hanya boleh menghasilkan satu respons di seluruh acara, termasuk melalui pautan jabatan lain.
- Jika direktori kosong dan `STAFF_DIRECTORY_REQUIRED=false`, nombor staf dan nama dihantar untuk semakan PIC. Jika direktori tersedia, nombor mesti sepadan dengan jabatan dan staf mesti mengesahkan melalui e-mel rasmi. Hantar semula borang untuk menerima pautan baharu jika respons asal masih belum disahkan. Respons asal dikekalkan.
- Pengesahan menggunakan pautan bertandatangan yang sah selama 24 jam. Halaman pautan memerlukan staf menekan butang pengesahan. RSVP ditutup pada waktu mula majlis.
- PIC hanya boleh melihat dan memutuskan respons jabatan sendiri. Kelulusan mengunci rekod jabatan dalam transaksi MySQL sebelum menyemak kuota. Menolak atau membuka semula kelulusan mengosongkan tempat. Pentadbir mengurus semua jabatan dan boleh mengeksport respons dalam CSV.
- Staf mendapatkan keputusan dan meminta pindaan melalui PIC. Pendaftaran di pintu menggunakan QR belum disertakan.

### Direktori dan e-mel

Sediakan fail CSV UTF-8 daripada direktori MBIP dengan tajuk berikut. Fail disimpan di luar folder `public`.

```csv
staff_no,department_id,name,email
```

Jalankan `php artisan jemputan:import-staff path/to/staff.csv` sebelum berkongsi pautan. Import menambah rekod baharu dan membatalkan keseluruhan fail jika terdapat rekod tidak sah atau berulang. Gunakan `php artisan jemputan:departments` untuk memadankan ID. Jika identiti staf wajib disahkan, tetapkan `STAFF_DIRECTORY_REQUIRED=true` supaya borang menolak padanan yang tiada walaupun direktori belum diisi.

Tetapkan `MAIL_MAILER=smtp` dan nilai `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME` serta `MAIL_FROM_ADDRESS` mengikut pelayan e-mel yang diluluskan. Mod `log` untuk ujian tempatan menggunakan `storage/logs/laravel.log`. Uji penghantaran e-mel rasmi dan pautan bertandatangan sebelum edaran.

## Penyediaan pelayan

### Pemasangan pertama melalui Git

Gunakan PHP CLI dan PHP web versi 8.4.1 atau lebih baharu dalam siri PHP 8, Composer 2, PDO MySQL dan MySQL 8 dengan InnoDB. Langkah berikut menggunakan shell Linux dan direktori aplikasi baharu.

```sh
git clone https://github.com/pesu98/myJemputan.git
cd myJemputan
cp .env.example .env
```

Sediakan pangkalan data khusus dan pengguna MySQL untuk aplikasi. Edit `.env` dengan kelayakan MySQL, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` berawalan HTTPS dan `SESSION_SECURE_COOKIE=true`. Sediakan SMTP jika menggunakan direktori staf. Pastikan pengguna yang menjalankan PHP boleh menulis ke `storage/` dan `bootstrap/cache/`.

```sh
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
php artisan key:generate --force
php artisan migrate --seed --force
php artisan jemputan:departments
php artisan optimize
```

Jana `APP_KEY` sekali semasa pemasangan pertama. Simpan sandaran kunci dan pangkalan data. Jalankan `php artisan jemputan:account admin EMAIL` dengan alamat pentadbir sebenar. Untuk PIC, gunakan `php artisan jemputan:account pic EMAIL --department=ID`. Import direktori staf sebelum edaran jika pengesahan e-mel digunakan.

Halakan akar dokumen hos HTTPS ke subdirektori `public/`. Untuk Apache, aktifkan `mod_rewrite` dan benarkan peraturan dalam `public/.htaccess`. Untuk Nginx, gunakan `try_files $uri $uri/ /index.php?$query_string;` dalam `location /` serta konfigurasi PHP-FPM pelayan. Jika melalui proksi, pastikan Laravel menerima skema HTTPS dan nama hos yang betul.

Buka `/up` untuk semakan aplikasi, kemudian log masuk di `/urus`. Semak 23 jabatan dengan 168 tempat, buka satu kad dari papan pemuka dan sahkan alamatnya menggunakan domain pelayan.

### Kemas kini pemasangan

Sandarkan pangkalan data sebelum migrasi. Dari direktori projek, jalankan arahan berikut dengan fail `.env` dan `APP_KEY` sedia ada.

```sh
git pull --ff-only origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --seed --force
php artisan optimize
```

Pratonton WhatsApp memerlukan URL kad dan imej HTTPS yang boleh dicapai oleh perayap WhatsApp. Pautan intranet atau localhost masih boleh diuji dalam pelayar yang mempunyai akses. Uji pratonton sebenar hanya selepas hos yang sesuai diluluskan dan boleh dicapai. Pautan jabatan boleh dikongsi semula oleh penerima, jadi urus pengesahan staf melalui direktori rasmi atau semakan PIC.

## Ujian

Jalankan `php artisan test`. Tetapan asal ujian menggunakan SQLite dalam memori. Untuk ujian integrasi MySQL, bekalkan `DB_CONNECTION=mysql`, `DB_DATABASE` dan kelayakan melalui pemboleh ubah persekitaran ke pangkalan data ujian kosong yang berasingan. Ujian menetapkan semula jadual dalam pangkalan data ujian. Ia meliputi data kuota, RSVP pendua, pelepasan kuota, sekatan PIC, akses eksport, log masuk dan pengesahan direktori.

Bootstrap disertakan di bawah lesen MIT yang dinyatakan dalam fail CSS.
