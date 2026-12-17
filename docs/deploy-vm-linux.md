# Deploy ke VM Linux

Panduan memasang aplikasi Mudik Gratis di VM Ubuntu (22.04/24.04), dari VM kosong sampai aplikasi jalan di HTTPS. Setiap langkah diakhiri perintah **Cek** untuk memastikan langkah itu berhasil sebelum lanjut.

Susunan di server:

- **PHP 8.4** (sudah terpasang di VM) + PHP-FPM, di belakang **Nginx**.
- **MySQL** dipasang langsung di server, hanya mendengar di `127.0.0.1`.
- **File KK** di bucket S3 privat (`KK_DRIVER=s3`, ADR 0002). Kalau ingin disimpan di disk VM, lihat [Alternatif: file KK di storage lokal](#alternatif-file-kk-di-storage-lokal).
- **Aset front-end** dibangun di laptop, lalu dikirim ke server. Server tidak menjalankan Node.
- **Cron** `schedule:run` untuk anonimisasi harian (`program:anonimkan`). Jadwal yang sama membuang catatan job gagal yang lebih dari 30 hari.
- **Redis** (lokal, hanya `127.0.0.1`) untuk session dan cache, dipasang di [langkah 15](#langkah-15--tuning-untuk-trafik-tinggi) sebelum pendaftaran dibuka.
- **Supervisor** menjaga worker antrean yang mengirim email (ADR 0006), dipasang di [langkah 12A](#langkah-12a--email-dan-worker-antrean). Juga dipakai Laravel Pulse (opsional), di [langkah 16](#langkah-16--pemantauan-dengan-laravel-pulse-opsional).

Tanda `[laptop]` artinya perintah dijalankan di laptop. Selain itu, semua perintah dijalankan di VM lewat SSH. Ganti `domain-anda.go.id` dan `user@IP-VM` dengan nilai milikmu.

---

## Langkah 0 — Persiapan

Siapkan dulu:

- [ ] Akses SSH ke VM, dengan user yang bisa `sudo`.
- [ ] Domain yang DNS-nya (record A) mengarah ke IP publik VM. HTTPS wajib, karena kamera pindai QR tidak jalan tanpanya.
- [ ] Bucket S3 beserta kredensialnya. Syarat bucket ada di README bagian "File KK di S3": akses publik diblokir, **versioning mati**, tanpa replikasi. Tidak perlu kalau memakai storage lokal.
- [ ] Kunci widget **Cloudflare Turnstile** untuk domain itu (site key + secret key). Kunci uji di `.env.example` selalu lolos, jadi jangan dipakai di produksi.
- [ ] Akun minimal satu penyedia email: **Amazon SES**, **Resend**, atau **Mailgun**, beserta akses ke pengaturan DNS domain pengirim.
- [ ] Kepastian dari Dinas bahwa alamat email dan isi pesan boleh diproses penyedia itu, bisa di luar Indonesia (UU PDP).
- [ ] Tempat aman di luar server (misalnya password manager) untuk menyimpan `APP_KEY` dan kata sandi database.

Masuk ke VM:

```bash
ssh user@IP-VM
```

---

## Langkah 1 — PHP 8.4 dan ekstensinya

1.1. Cek versi PHP:

```bash
php -v
```

Baris pertama harus `PHP 8.4.x`.

1.2. Pasang PHP-FPM dan semua ekstensi yang dibutuhkan. Paket yang sudah terpasang akan dilewati:

```bash
sudo apt update
```

```bash
sudo apt install -y php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-gd php8.4-intl php8.4-bcmath
```

Kalau muncul `Unable to locate package php8.4-...`, berarti PHP 8.4 dulu dipasang dari PPA `ondrej/php`. Tambahkan PPA itu (`sudo add-apt-repository -y ppa:ondrej/php && sudo apt update`), lalu ulangi perintah di atas.

1.3. Nyalakan PHP-FPM:

```bash
sudo systemctl enable --now php8.4-fpm
```

1.4. Naikkan batas upload, karena file KK maksimal 5 MB:

```bash
sudo sed -i 's/^upload_max_filesize.*/upload_max_filesize = 10M/; s/^post_max_size.*/post_max_size = 10M/' /etc/php/8.4/fpm/php.ini
```

```bash
sudo systemctl restart php8.4-fpm
```

**Cek:**

```bash
php -m | grep -iE "pdo_mysql|mbstring|gd|intl|bcmath|zip|xml|curl|fileinfo"
```

```bash
systemctl is-active php8.4-fpm
```

```bash
grep -E "^(upload_max_filesize|post_max_size)" /etc/php/8.4/fpm/php.ini
```

Ekstensi yang muncul harus `bcmath curl fileinfo gd intl mbstring pdo_mysql xml zip`. Status FPM harus `active`, dan kedua batas harus `10M`.

---

## Langkah 2 — Paket lain

```bash
sudo apt install -y nginx git unzip composer certbot python3-certbot-nginx
```

```bash
sudo systemctl enable --now nginx
```

**Cek:**

```bash
systemctl is-active nginx
```

```bash
composer --version
```

```bash
git --version
```

Nginx harus `active`. Dari browser, `http://IP-VM` harus menampilkan halaman "Welcome to nginx".

`composer --version` harus menyebut `PHP version 8.4.x`. Kalau Composer apt terlalu lama atau memakai PHP lain, pasang dari situs resminya:

```bash
cd ~ && curl -sS https://getcomposer.org/installer -o composer-setup.php
```

```bash
sudo php composer-setup.php --install-dir=/usr/local/bin --filename=composer && rm composer-setup.php
```

---

## Langkah 3 — MySQL

3.1. Pasang MySQL server:

```bash
sudo apt install -y mysql-server
```

```bash
sudo systemctl enable --now mysql
```

```bash
mysql --version
```

Ubuntu 22.04/24.04 memasang MySQL 8.0. Laravel 13 mendukung versi ini. Lokal memakai 8.4, tapi aplikasi tidak memakai fitur khusus 8.4.

3.2. Amankan instalasi:

```bash
sudo mysql_secure_installation
```

Jawab pertanyaannya seperti ini:

| Pertanyaan | Jawab |
|---|---|
| VALIDATE PASSWORD component? | `y`, lalu pilih level `1` (MEDIUM) |
| Remove anonymous users? | `y` |
| Disallow root login remotely? | `y` |
| Remove test database? | `y` |
| Reload privilege tables now? | `y` |

Di Ubuntu, root MySQL login lewat `sudo` (auth_socket), jadi langkah kata sandi root boleh dilewati.

3.3. Buat kata sandi acak untuk user aplikasi, lalu tampilkan. Awalan `Mu1_` memenuhi aturan `VALIDATE PASSWORD` level MEDIUM (huruf besar, angka, karakter khusus). Tanpa itu MySQL menolak dengan `ERROR 1819`:

```bash
DBPASS="Mu1_$(openssl rand -hex 20)"; echo "$DBPASS"
```

**Salin kata sandi itu ke password manager sekarang.** Kata sandi ini dipakai lagi di langkah 6.

3.4. Buat database dan user. Jalankan di sesi SSH yang sama dengan langkah 3.3, supaya `$DBPASS` masih terisi:

```bash
sudo mysql -e "CREATE DATABASE IF NOT EXISTS mudik_gratis CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'mudik'@'localhost' IDENTIFIED BY '$DBPASS'; GRANT ALL PRIVILEGES ON mudik_gratis.* TO 'mudik'@'localhost'; FLUSH PRIVILEGES;"
```

**Cek:**

```bash
mysql -umudik -p -h127.0.0.1 mudik_gratis -e "SELECT VERSION(), DATABASE();"
```

Masukkan kata sandi dari 3.3. Hasilnya harus menampilkan versi MySQL dan `mudik_gratis`.

```bash
sudo ss -ltnp | grep 3306
```

Alamatnya harus `127.0.0.1:3306`, bukan `0.0.0.0:3306`. Kalau ternyata `0.0.0.0`, ubah `bind-address = 127.0.0.1` di `/etc/mysql/mysql.conf.d/mysqld.cnf`, lalu `sudo systemctl restart mysql`.

---

## Langkah 4 — Ambil kode

4.1. Siapkan folder:

```bash
sudo mkdir -p /var/www/mudik-gratis
```

```bash
sudo chown $USER:www-data /var/www/mudik-gratis
```

4.2. Clone repo:

```bash
git clone https://github.com/riza1999/mudik-gratis.git /var/www/mudik-gratis
```

4.3. Pasang dependensi PHP:

```bash
cd /var/www/mudik-gratis
```

```bash
composer install --no-dev --optimize-autoloader
```

**Cek:**

```bash
ls /var/www/mudik-gratis/vendor/autoload.php
```

Kalau Composer memprotes versi platform, jalankan `composer check-platform-reqs --no-dev` dan kirim outputnya untuk dicek. Jangan langsung memakai `--ignore-platform-reqs`.

---

## Langkah 5 — Build aset dan kirim ke VM

5.1. `[laptop]` di folder proyek:

```bash
npm ci && npm run build
```

5.2. `[laptop]` kirim hasilnya ke VM:

```bash
rsync -avz --delete public/build/ user@IP-VM:/var/www/mudik-gratis/public/build/
```

**Cek** (di VM):

```bash
ls /var/www/mudik-gratis/public/build/manifest.json
```

---

## Langkah 6 — File `.env` aplikasi

6.1. Buat `.env` dan kunci aplikasi:

```bash
cd /var/www/mudik-gratis
```

```bash
cp .env.example .env
```

```bash
php artisan key:generate
```

6.2. Buka `.env`:

```bash
nano .env
```

Ubah baris-baris di bawah ini. Biarkan baris lain seperti bawaan. Pada baris `DB_*`, hapus tanda `#` di depannya.

```
APP_NAME="Mudik Gratis"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.go.id

LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mudik_gratis
DB_USERNAME=mudik
DB_PASSWORD=<kata sandi dari langkah 3.3>

KK_DRIVER=s3
AWS_ACCESS_KEY_ID=<kunci S3>
AWS_SECRET_ACCESS_KEY=<secret S3>
AWS_DEFAULT_REGION=<region bucket>
AWS_BUCKET=<nama bucket>
AWS_ENDPOINT=
AWS_USE_PATH_STYLE_ENDPOINT=false

CAPTCHA_AKTIF=true
TURNSTILE_SITE_KEY=<site key asli>
TURNSTILE_SECRET_KEY=<secret key asli>

TRUSTED_PROXIES=
```

Tambahkan satu baris ini di bagian `SESSION_*`:

```
SESSION_SECURE_COOKIE=true
```

Catatan:

- Memakai storage lokal? Ganti baris `KK_DRIVER` dan `AWS_*` seperti di [L.1](#alternatif-file-kk-di-storage-lokal).
- `AWS_ENDPOINT` dibiarkan kosong untuk AWS S3. Isi hanya untuk penyedia S3-compatible lain.
- `TRUSTED_PROXIES` dibiarkan kosong, kecuali ada Cloudflare proxy atau load balancer di depan server.

Simpan dengan `Ctrl+O`, `Enter`, lalu keluar dengan `Ctrl+X`.

6.3. Amankan `.env`:

```bash
sudo chown $USER:www-data .env && chmod 640 .env
```

6.4. **Cadangkan `APP_KEY`.** Salin hasil perintah ini ke password manager. Kalau `APP_KEY` hilang atau diganti, semua file KK tidak bisa dibuka (ADR 0002).

```bash
grep APP_KEY .env
```

**Cek** koneksi database dari aplikasi:

```bash
php artisan db:show
```

Hasilnya harus menampilkan `MySQL` dan database `mudik_gratis`, tanpa error.

---

## Langkah 7 — Migrasi dan akun admin pertama

7.1. Buat tabel:

```bash
php artisan migrate --force
```

7.2. Buat akun admin. Perintah ini menanyakan nama, username, dan kata sandi (minimal 8 karakter):

```bash
php artisan admin:buat
```

7.3. Cache konfigurasi:

```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

**Jangan** menjalankan `migrate:fresh` atau seeder apa pun di server, karena perintah itu menghapus seluruh database.

**Cek:**

```bash
php artisan migrate:status | tail -5
```

Semua migrasi harus berstatus `Ran`.

---

## Langkah 8 — Izin folder

```bash
sudo chown -R $USER:www-data /var/www/mudik-gratis
```

```bash
sudo chmod -R ug+rwX /var/www/mudik-gratis/storage /var/www/mudik-gratis/bootstrap/cache
```

**Cek:**

```bash
sudo -u www-data touch /var/www/mudik-gratis/storage/logs/cek && sudo rm /var/www/mudik-gratis/storage/logs/cek && echo OK
```

Harus mencetak `OK`.

---

## Langkah 9 — Nginx

9.1. Cek nama socket PHP-FPM:

```bash
ls /run/php/
```

Hasilnya biasanya `php8.4-fpm.sock`. Kalau namanya lain, sesuaikan baris `fastcgi_pass` di bawah.

9.2. Buat config site:

```bash
sudo nano /etc/nginx/sites-available/mudik-gratis
```

Isi dengan:

```nginx
server {
    listen 80;
    server_name domain-anda.go.id;
    root /var/www/mudik-gratis/public;
    index index.php;

    client_max_body_size 10M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

Kalau domain belum siap, sementara pakai `server_name _;`.

9.3. Aktifkan site dan matikan halaman bawaan:

```bash
sudo ln -s /etc/nginx/sites-available/mudik-gratis /etc/nginx/sites-enabled/
```

```bash
sudo rm -f /etc/nginx/sites-enabled/default
```

9.4. Tes config, lalu reload:

```bash
sudo nginx -t
```

Harus muncul `syntax is ok` dan `test is successful`. Setelah itu:

```bash
sudo systemctl reload nginx
```

**Cek:**

```bash
curl -sI http://127.0.0.1 -H "Host: domain-anda.go.id" | head -1
```

Harus `HTTP/1.1 200 OK`. Dari browser, `http://domain-anda.go.id` harus menampilkan beranda Mudik Gratis.

---

## Langkah 10 — Firewall

```bash
sudo ufw allow OpenSSH
```

```bash
sudo ufw allow 'Nginx Full'
```

```bash
sudo ufw enable
```

Pastikan `OpenSSH` sudah diizinkan sebelum `ufw enable`, supaya koneksi SSH tidak terputus.

**Cek:**

```bash
sudo ufw status
```

Harus ada `OpenSSH` dan `Nginx Full` dengan status `ALLOW`. Port 3306 tidak ada di daftar, dan memang tidak perlu dibuka.

---

## Langkah 11 — HTTPS

Jalankan setelah DNS domain mengarah ke IP VM:

```bash
sudo certbot --nginx -d domain-anda.go.id
```

Masukkan email untuk pemberitahuan sertifikat, setujui ketentuannya, dan pilih redirect HTTP ke HTTPS kalau ditanya.

**Cek:**

```bash
sudo certbot renew --dry-run
```

Harus berakhir dengan `Congratulations, all simulated renewals succeeded`. Dari browser, `https://domain-anda.go.id` harus tampil dengan ikon gembok.

---

## Langkah 12 — Cron untuk tugas terjadwal

12.1. Buka crontab user `www-data`:

```bash
sudo crontab -u www-data -e
```

Kalau ditanya editor, pilih `nano`.

12.2. Tambahkan baris ini di paling bawah, lalu simpan:

```
* * * * * cd /var/www/mudik-gratis && /usr/bin/php8.4 artisan schedule:run >> /dev/null 2>&1
```

Kalau `/usr/bin/php8.4` tidak ada, cek lokasinya dengan `which php8.4`.

**Cek:**

```bash
sudo crontab -u www-data -l
```

```bash
cd /var/www/mudik-gratis && sudo -u www-data php artisan schedule:list
```

Daftar itu harus memuat `program:anonimkan` pukul 00:30 dan `queue:prune-failed` pukul 00:00.

---

## Langkah 12A — Email dan worker antrean

Semua email masuk ke antrean di database, lalu dikirim oleh worker (ADR 0006). Tanpa worker, pendaftaran tetap berjalan tetapi email tertahan.

### 12A.1. Verifikasi domain pengirim

Lakukan di **setiap** penyedia yang dipakai. Tambahkan domain pengirim di dashboard penyedia, lalu salin record DNS yang diminta (SPF dan DKIM) ke pengelola DNS domain. Tambahkan juga record DMARC kalau domain belum punya, misalnya TXT `_dmarc` berisi `v=DMARC1; p=none`. Satu domain hanya boleh punya satu record SPF, jadi gabungkan `include:` dari semua penyedia ke record yang sama.

Ambil kredensial SMTP:

| Penyedia | Host | Username | Kata sandi |
|---|---|---|---|
| Amazon SES | `email-smtp.<region>.amazonaws.com` | SMTP username | SMTP password. Buat di menu SMTP settings; bukan access key AWS |
| Resend | `smtp.resend.com` | `resend` | API key |
| Mailgun | `smtp.mailgun.org` (EU: `smtp.eu.mailgun.org`) | SMTP user domain itu | Kata sandi SMTP user itu |

Akun SES baru masih dalam **sandbox** dan hanya bisa mengirim ke alamat terverifikasi. Ajukan *production access* sebelum pendaftaran dibuka, dan cek batas kirim harian di setiap penyedia.

**Cek:** status domain di dashboard setiap penyedia sudah *verified*.

### 12A.2. `.env`

Ubah `MAIL_MAILER` dan alamat pengirim, lalu isi penyedia yang dipakai. Penyedia yang dikosongkan dilewati; yang terisi dicoba berurutan SES, Resend, Mailgun. Jangan memakai `mailtrap-sdk` di produksi.

```
MAIL_MAILER=failover
MAIL_FROM_ADDRESS="no-reply@domain-anda.go.id"
MAIL_FROM_NAME="${APP_NAME}"

MAIL_SES_HOST=<host SES>
MAIL_SES_USERNAME=<SMTP username>
MAIL_SES_PASSWORD=<SMTP password>
MAIL_RESEND_PASSWORD=<API key>
MAIL_MAILGUN_HOST=
MAIL_MAILGUN_USERNAME=<SMTP user>
MAIL_MAILGUN_PASSWORD=<kata sandi SMTP>

LOG_STACK=daily
LOG_DAILY_DAYS=14
```

Pesan galat penyedia email bisa memuat alamat pendaftar, jadi log dirotasi harian dan dibuang setelah 14 hari (harus jauh di bawah batas anonimisasi). Di server yang sudah berjalan, hapus juga log lama `storage/logs/laravel.log`.

`QUEUE_CONNECTION` tetap `database`. `APP_URL` harus alamat `https://` yang benar, karena dipakai untuk tautan halaman status di email.

```bash
cd /var/www/mudik-gratis && php artisan config:cache
```

### 12A.3. Worker dengan Supervisor

```bash
sudo apt install -y supervisor
```

```bash
sudo systemctl enable --now supervisor
```

```bash
sudo nano /etc/supervisor/conf.d/mudik-worker.conf
```

Isi dengan:

```ini
[program:mudik-worker]
command=/usr/bin/php8.4 /var/www/mudik-gratis/artisan queue:work database --sleep=3 --max-time=3600
directory=/var/www/mudik-gratis
user=www-data
numprocs=1
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/log/mudik-worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3
stopwaitsecs=90
```

Satu worker cukup untuk awal. Kalau email pengumuman terlalu lama keluar, naikkan `numprocs` (dengan `process_name=%(program_name)s_%(process_num)02d`), selama masih di bawah batas kirim penyedia.

```bash
sudo supervisorctl reread && sudo supervisorctl update
```

**Cek:**

```bash
sudo supervisorctl status
```

`mudik-worker` harus `RUNNING`. Email sungguhan diuji di [langkah 14](#langkah-14--cek-akhir), bersama pendaftaran uji. Kalau email tidak sampai:

```bash
sudo tail -n 20 /var/log/mudik-worker.log
```

```bash
cd /var/www/mudik-gratis && sudo -u www-data php artisan queue:failed
```

Job dicoba sampai 5 kali dengan jeda membesar (lebih dari 1 jam totalnya) sebelum dicatat gagal. Sementara itu galatnya ada di `storage/logs/laravel-<tanggal>.log`. Setelah penyebabnya diperbaiki (kalau di `.env`: `php artisan config:cache`, lalu `php artisan queue:restart`), ulangi yang gagal dengan `sudo -u www-data php artisan queue:retry all`.

---

## Langkah 13 — Backup database harian

13.1. Buat folder backup:

```bash
sudo mkdir -p /var/backups/mudik && sudo chmod 700 /var/backups/mudik
```

13.2. Buat jadwal backup:

```bash
sudo nano /etc/cron.d/mudik-backup
```

Isi dengan satu baris ini. Backup berjalan setiap pukul 01:15 dan disimpan selama 14 hari:

```
15 1 * * * root mysqldump --single-transaction mudik_gratis | gzip > /var/backups/mudik/mudik-$(date +\%F).sql.gz && find /var/backups/mudik -name '*.sql.gz' -mtime +14 -delete
```

**Cek** dengan menjalankan backup sekali secara manual:

```bash
sudo sh -c 'mysqldump --single-transaction mudik_gratis | gzip > /var/backups/mudik/uji.sql.gz' && sudo ls -lh /var/backups/mudik/
```

```bash
sudo rm /var/backups/mudik/uji.sql.gz
```

Salin backup ke luar VM secara berkala. Masa simpannya jangan lebih lama dari yang dibutuhkan, karena backup berisi data pribadi yang nantinya dianonimkan.

---

## Langkah 14 — Cek akhir

- [ ] `https://domain-anda.go.id` terbuka dengan gembok HTTPS.
- [ ] Login di `https://domain-anda.go.id/login` dengan akun admin, lalu `/admin` terbuka.
- [ ] Buat program uji dengan rute dan bis, aktifkan, lalu kirim satu pendaftaran. Turnstile harus lolos, dan file KK harus muncul di bucket S3 di bawah `kk/` (storage lokal: `sudo find /var/www/mudik-gratis/storage/app/kk -type f`).
- [ ] Email "pendaftaran terkirim" dari pendaftaran itu sampai, tidak masuk spam (langkah 12A).
- [ ] Verifikator bisa membuka file KK pendaftaran itu.
- [ ] `/checkin` di HP bisa membuka kamera.
- [ ] Tidak ada error di log:

```bash
tail -n 50 /var/www/mudik-gratis/storage/logs/laravel*.log
```

Setelah uji selesai, rapikan program uji sebelum membuat program asli.

---

## Langkah 15 — Tuning untuk trafik tinggi

Kerjakan **sebelum pendaftaran dibuka**. Bawaan Ubuntu dan Laravel cukup untuk puluhan pengunjung, tapi tidak untuk ratusan sampai ribuan yang datang serentak. Urutannya dari yang paling berpengaruh. Kalau perkiraan pendaftar hanya puluhan sampai ratusan, 15.1 dan 15.2 sudah cukup.

Cek dulu spesifikasi VM, karena angka di 15.2 dan 15.5 bergantung padanya:

```bash
nproc && free -m
```

### 15.1. Session dan cache di Redis

Bawaan `.env.example` menyimpan session dan cache di MySQL. Artinya setiap pengunjung, dan setiap pengecekan batas permintaan (`throttle`), menulis ke database. Saat ramai, MySQL jadi leher botol pertama. Pindahkan ke Redis:

```bash
sudo apt install -y redis-server php8.4-redis
```

```bash
sudo systemctl enable --now redis-server && sudo systemctl restart php8.4-fpm
```

Di `.env`, ubah (atau tambahkan) dua baris ini:

```
SESSION_DRIVER=redis
CACHE_STORE=redis
```

```bash
cd /var/www/mudik-gratis && php artisan config:cache
```

Worker antrean harus ikut dimulai ulang supaya membaca `.env` baru:

```bash
sudo supervisorctl restart mudik-worker
```

Semua orang yang sedang login akan keluar sekali. Ini wajar, jadi lakukan sebelum pendaftaran dibuka, bukan saat sedang ramai.

**Cek:**

```bash
redis-cli ping
```

```bash
ss -ltnp | grep 6379
```

```bash
cd /var/www/mudik-gratis && sudo -u www-data env HOME=/tmp php artisan tinker --execute="Cache::put('cek', 'ok', 60); echo Cache::get('cek');"
```

`redis-cli ping` harus menjawab `PONG`, Redis harus mendengar di `127.0.0.1:6379` (bukan `0.0.0.0`), dan perintah terakhir harus mencetak `ok`. `HOME=/tmp` perlu karena home `www-data` (`/var/www`) tidak bisa ditulis, dan Tinker menolak jalan tanpa folder konfigurasi (`Writing to directory /var/www/.config/psysh is not allowed`).

### 15.2. PHP-FPM dan OPcache

Bawaan `pm.max_children` hanya 5, artinya hanya 5 permintaan PHP yang diproses bersamaan. Sisanya antre dan berujung 502 atau timeout. Hitung dari RAM: sisihkan sekitar 1 GB untuk sistem, MySQL, dan Redis, lalu bagi sisanya dengan 60 MB per worker. Contoh: VM 4 GB, (4096 − 1024) / 60 ≈ 50, pakai 40 supaya ada ruang.

```bash
sudo nano /etc/php/8.4/fpm/pool.d/www.conf
```

Ubah baris-baris ini (ganti angkanya sesuai hitungan):

```
pm = dynamic
pm.max_children = 40
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 15
pm.max_requests = 500
```

Aktifkan OPcache dengan file terpisah:

```bash
sudo nano /etc/php/8.4/fpm/conf.d/99-mudik.ini
```

Isi dengan:

```
opcache.enable=1
opcache.memory_consumption=192
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
```

`validate_timestamps=0` berarti PHP tidak memeriksa perubahan file. Setelah update kode, `systemctl reload php8.4-fpm` wajib dijalankan. Langkah Update di bawah sudah memuatnya.

```bash
sudo php-fpm8.4 -t && sudo systemctl restart php8.4-fpm
```

**Cek:**

```bash
sudo php-fpm8.4 -tt 2>&1 | grep -E "pm.max_children|pm\b"
```

```bash
php -i | grep -E "^opcache.enable =>"
```

Nilainya harus sesuai yang diisi. Setelah situs ramai, kalau di `/var/log/php8.4-fpm.log` muncul `server reached pm.max_children`, naikkan `pm.max_children` selama RAM masih cukup (`free -m`).

### 15.3. Nginx: kompresi dan cache aset

Aset hasil build Vite punya hash di nama filenya, jadi aman di-cache setahun. Buka config site:

```bash
sudo nano /etc/nginx/sites-available/mudik-gratis
```

Tambahkan di dalam blok `server`, di atas `location /`. Kalau sudah menjalankan certbot, tambahkan di blok `server` yang memuat `listen 443`:

```nginx
    gzip on;
    gzip_comp_level 5;
    gzip_min_length 1024;
    gzip_types text/css application/javascript application/json image/svg+xml;

    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }
```

Lalu buka `/etc/nginx/nginx.conf` dan pastikan `worker_processes auto;` dan `worker_connections` minimal `2048` (di blok `events`).

```bash
sudo nginx -t && sudo systemctl reload nginx
```

**Cek:**

```bash
curl -sI https://domain-anda.go.id/build/manifest.json | head -1
```

```bash
curl -sI -H "Accept-Encoding: gzip" https://domain-anda.go.id/ | grep -i content-encoding
```

Cek juga satu file di `/build/assets/` dari tab Network browser: header `Cache-Control` harus memuat `immutable`. Respons beranda harus memuat `content-encoding: gzip`.

### 15.4. Cloudflare di depan server

Ini langkah paling murah dengan dampak paling besar saat lonjakan: aset dilayani dari cache Cloudflare, dan ada perlindungan DDoS dasar. Paket gratis cukup.

1. Pindahkan DNS domain ke Cloudflare, lalu nyalakan proxy (awan oranye) di record A.
2. Di Cloudflare, SSL/TLS pilih mode **Full (strict)**. Sertifikat certbot dari langkah 11 sudah memenuhi syaratnya.
3. Di `.env`, isi `TRUSTED_PROXIES` supaya IP pengunjung tetap terbaca. Tanpa ini, semua pengunjung tampak berasal dari IP Cloudflare dan plafon per IP (15.5) langsung terlampaui:

```
TRUSTED_PROXIES=*
```

```bash
cd /var/www/mudik-gratis && php artisan config:cache
```

`*` aman **hanya** kalau firewall VM menerima port 80/443 dari Cloudflare saja. Batasi dengan daftar IP Cloudflare di <https://www.cloudflare.com/ips/>, atau di sisi penyedia VM. Kalau tidak dibatasi, pengunjung bisa menembak langsung ke IP VM dan memalsukan IP lewat header.

Jangan menyalakan "Under Attack Mode" atau tantangan CAPTCHA tambahan untuk path `/` tanpa menguji: bisa mengganggu Turnstile di formulir.

**Cek:**

```bash
curl -sI https://domain-anda.go.id/ | grep -i -E "^server|cf-ray"
```

Harus ada `server: cloudflare` dan `cf-ray`. Lalu kirim satu pendaftaran uji, dan pastikan di log aplikasi atau tabel audit yang tercatat adalah IP pengunjung, bukan IP Cloudflare (rentang `104.x`, `172.64.x`, `162.158.x`).

### 15.5. Plafon IP dan tuning MySQL

**Plafon IP.** Batas per perangkat sudah ada. Di atasnya ada plafon per alamat IP: 100 pengiriman dan 300 cek status per menit. Banyak pengguna seluler berbagi satu IP (CGNAT operator), jadi kalau pendaftaran dibuka serentak, plafon yang terlalu rendah menolak orang sungguhan. Naikkan lewat `.env` sesuai perkiraan, misalnya:

```
PLAFON_IP_PENGIRIMAN=300
PLAFON_IP_STATUS=600
```

```bash
cd /var/www/mudik-gratis && php artisan config:cache
```

**MySQL.** Buat file tuning terpisah:

```bash
sudo nano /etc/mysql/mysql.conf.d/99-mudik.cnf
```

Isi dengan (ganti `innodb_buffer_pool_size` menjadi sekitar 50% RAM, dan `max_connections` sedikit di atas `pm.max_children`):

```
[mysqld]
innodb_buffer_pool_size = 2G
max_connections = 100
```

```bash
sudo systemctl restart mysql
```

**Cek:**

```bash
sudo mysql -e "SHOW VARIABLES WHERE Variable_name IN ('innodb_buffer_pool_size','max_connections');"
```

Nilainya harus sesuai yang diisi.

### 15.6. Uji beban dan pemantauan

Uji dari laptop, bukan dari VM, supaya hasilnya mewakili pengunjung sungguhan. Pakai `hey` (`brew install hey`) ke beranda dan halaman status. **Jangan** menembak endpoint pendaftaran: itu memicu Turnstile asli dan menulis ke database produksi.

```bash
hey -z 30s -c 100 https://domain-anda.go.id/
```

Sambil menunggu, pantau di VM:

```bash
htop
```

```bash
sudo tail -f /var/log/nginx/error.log /var/log/php8.4-fpm.log
```

Hasil yang baik: tidak ada respons 5xx di ringkasan `hey`, tidak ada `pm.max_children` di log, dan RAM tidak habis (`free -m`). Kalau uji ditembak lewat Cloudflare, plafon IP bisa membalas 429. Itu tanda plafon bekerja, jadi uji dengan jumlah koneksi yang wajar atau beri tahu dulu tim yang menjaga Cloudflare.

Setelah itu pasang:

- Pemantau uptime (misalnya UptimeRobot, gratis) ke `https://domain-anda.go.id/`, dengan notifikasi ke WhatsApp atau email.
- Peringatan ruang disk. Disk penuh membuat aplikasi mati tanpa gejala awal:

```bash
df -h /
```

- Salinan backup di luar VM (lihat langkah 13), atau snapshot dari penyedia VM.
- Dashboard Laravel Pulse kalau ingin melihat request lambat dan beban server dari dalam aplikasi (langkah 16).

---

## Langkah 16 — Pemantauan dengan Laravel Pulse (opsional)

Pulse menampilkan request lambat, query lambat, dan CPU/memori VM di `/pulse`. Langkah ini opsional. Kerjakan **setelah langkah 15**, karena memakai Redis dari 15.1 supaya pencatatan tidak membebani MySQL saat ramai.

Pulse butuh dua proses yang berjalan terus, jadi dijaga oleh **Supervisor**:

| Proses | Fungsi |
|---|---|
| `pulse:work` | Memindahkan data dari Redis ke tabel Pulse di MySQL |
| `pulse:check` | Mengambil data server (CPU, memori, disk). Hanya satu per server |

### 16.1. Pasang Pulse di proyek

`[laptop]` di folder proyek:

```bash
composer require laravel/pulse
```

```bash
php artisan vendor:publish --provider="Laravel\Pulse\PulseServiceProvider"
```

```bash
php artisan migrate
```

Batasi dashboard hanya untuk admin. Di `app/Providers/AppServiceProvider.php`, dalam method `boot()`, tambahkan gate `viewPulse` dan sesuaikan isinya dengan cara aplikasi mengenali admin:

```php
Gate::define('viewPulse', fn (User $user) => $user->aktif && $user->peran === Peran::Admin);
```

Di `config/pulse.php`, tambahkan `'auth'` dan `'auth.session'` di daftar `middleware` (antara `'web'` dan `Authorize::class`), supaya pengunjung yang belum login diarahkan ke halaman login, bukan 403.

Tanpa gate ini, `/pulse` hanya terbuka di `APP_ENV=local`, jadi di production akan menjawab 403. Commit dan push perubahan itu ke `main`, lalu terapkan ke VM lewat bagian [Update berikutnya](#update-berikutnya), termasuk `php artisan migrate --force`.

### 16.2. `.env`

Di VM, tambahkan baris ini ke `.env`:

```
PULSE_INGEST_DRIVER=redis
```

```bash
cd /var/www/mudik-gratis && php artisan config:cache
```

Pulse membersihkan data lama sendiri (disimpan sekitar 7 hari), jadi tidak perlu jadwal purge.

### 16.3. Pasang Supervisor

Supervisor sudah terpasang di [langkah 12A](#langkah-12a--email-dan-worker-antrean). Buat config untuk kedua proses:

```bash
sudo nano /etc/supervisor/conf.d/mudik-pulse.conf
```

Isi dengan:

```ini
[program:mudik-pulse-work]
command=/usr/bin/php8.4 /var/www/mudik-gratis/artisan pulse:work
directory=/var/www/mudik-gratis
user=www-data
numprocs=1
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/log/mudik-pulse-work.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3
stopwaitsecs=30

[program:mudik-pulse-check]
command=/usr/bin/php8.4 /var/www/mudik-gratis/artisan pulse:check
directory=/var/www/mudik-gratis
user=www-data
numprocs=1
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/var/log/mudik-pulse-check.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3
stopwaitsecs=30
```

Kalau `/usr/bin/php8.4` tidak ada, cek lokasinya dengan `which php8.4`. Jangan menaikkan `numprocs` pada `pulse:check`, karena data server akan tercatat ganda.

Muat config dan jalankan prosesnya:

```bash
sudo supervisorctl reread && sudo supervisorctl update
```

**Cek:**

```bash
sudo supervisorctl status
```

Kedua proses harus berstatus `RUNNING`. Lalu buka `https://domain-anda.go.id/pulse` dengan akun admin. Kartu Servers muncul setelah satu-dua menit. Kalau tidak ada error, log-nya hampir kosong:

```bash
sudo tail -n 20 /var/log/mudik-pulse-work.log /var/log/mudik-pulse-check.log
```

Perintah Supervisor yang sering dipakai:

| Perintah | Fungsi |
|---|---|
| `sudo supervisorctl status` | Lihat status semua proses |
| `sudo supervisorctl restart mudik-pulse-work` | Mulai ulang satu proses |
| `sudo supervisorctl stop mudik-pulse-check` | Hentikan satu proses |

---

## Alternatif: file KK di storage lokal

Pakai bagian ini kalau file KK disimpan di disk VM, bukan di S3. Tidak ada kode yang perlu diubah. File disimpan di `/var/www/mudik-gratis/storage/app/kk`, tetap terenkripsi dengan `APP_KEY`, dan tidak bisa diakses langsung dari web.

Pada pemasangan baru, ikuti langkah 0–14 seperti biasa dengan perbedaan ini:

| Kapan | Yang dilakukan |
|---|---|
| Langkah 0 | Bucket S3 tidak perlu disiapkan |
| Langkah 6 | `.env` diisi seperti L.1 |
| Setelah langkah 8 | Siapkan folder (L.2) |
| Setelah langkah 13 | Tambahkan backup file KK (L.3) |

Karena file ada di satu disk, cara ini hanya cocok untuk **satu server**.

### L.1. `.env`

Di langkah 6.2, ganti baris `KK_DRIVER` dan semua baris `AWS_*` dengan satu baris ini:

```
KK_DRIVER=local
```

### L.2. Siapkan folder file KK

Cek dulu ruang disk. Perkiraan terburuk sekitar 7 GB per 1.000 pendaftaran, belum termasuk backup di L.3:

```bash
df -h /var/www
```

```bash
sudo mkdir -p /var/www/mudik-gratis/storage/app/kk
```

```bash
sudo chown -R www-data:www-data /var/www/mudik-gratis/storage/app/kk
```

```bash
sudo chmod 700 /var/www/mudik-gratis/storage/app/kk
```

**Cek:**

```bash
sudo -u www-data touch /var/www/mudik-gratis/storage/app/kk/cek && sudo rm /var/www/mudik-gratis/storage/app/kk/cek && echo OK
```

Harus mencetak `OK`. Perintah `artisan` yang membuat atau menghapus file KK dijalankan sebagai `www-data` (`sudo -u www-data php artisan ...`).

Folder ini diabaikan git, jadi `git pull` saat update tidak menyentuhnya. **Jangan** menghapus folder `/var/www/mudik-gratis` untuk clone ulang tanpa menyalin `storage/app/kk` dulu.

### L.3. Backup file KK harian

Backup di langkah 13 hanya berisi database. Tambahkan backup untuk file KK:

```bash
sudo apt install -y rsync
```

```bash
sudo nano /etc/cron.d/mudik-backup
```

Tambahkan baris ini di bawah baris backup database:

```
30 1 * * * root rsync -a --delete /var/www/mudik-gratis/storage/app/kk/ /var/backups/mudik/kk/
```

`--delete` wajib: file KK yang sudah dihapus aplikasi (arsip atau anonimisasi pukul 00:30) ikut terhapus dari backup. Jangan menyimpan salinan bertanggal, karena data pribadi yang seharusnya hilang jadi tetap tersimpan.

**Cek:**

```bash
sudo rsync -a --delete /var/www/mudik-gratis/storage/app/kk/ /var/backups/mudik/kk/ && sudo ls /var/backups/mudik/kk
```

Tidak boleh ada error. Folder `tahun` baru muncul setelah ada pendaftaran.

Backup di disk yang sama tidak menolong kalau disk VM rusak. Salin `/var/backups/mudik/kk` ke luar VM secara berkala, juga sebagai cermin (file yang sudah dihapus ikut dihapus).

Memulihkan file KK dari backup:

```bash
sudo rsync -a /var/backups/mudik/kk/ /var/www/mudik-gratis/storage/app/kk/ && sudo chown -R www-data:www-data /var/www/mudik-gratis/storage/app/kk
```

### L.4. Pindah dari S3 (server yang sudah berjalan)

Lewati kalau ini pemasangan baru. `APP_KEY` **jangan diganti**, karena file yang dipindah tetap terenkripsi dengan kunci itu.

Siapkan folder seperti L.2, lalu pasang AWS CLI dan isi kredensial bucket:

```bash
sudo snap install aws-cli --classic
```

```bash
aws configure
```

Aktifkan mode maintenance supaya tidak ada unggahan baru selama pemindahan:

```bash
cd /var/www/mudik-gratis && php artisan down --render="errors::503"
```

Unduh file dari bucket. Untuk penyedia selain AWS, tambahkan `--endpoint-url <nilai AWS_ENDPOINT>`:

```bash
aws s3 sync s3://<nama bucket>/kk/ ~/kk-pindahan/
```

Pindahkan ke folder aplikasi:

```bash
sudo rsync -a ~/kk-pindahan/ /var/www/mudik-gratis/storage/app/kk/ && sudo chown -R www-data:www-data /var/www/mudik-gratis/storage/app/kk
```

Ubah `.env` seperti L.1, lalu:

```bash
php artisan config:cache && php artisan up
```

**Cek:** verifikator bisa membuka file KK dari pendaftaran lama dan yang baru. Jumlah file di folder harus sama dengan jumlah objek di bawah `kk/` pada bucket, ditambah unggahan baru:

```bash
sudo find /var/www/mudik-gratis/storage/app/kk -type f | wc -l
```

Setelah yakin, pasang backup L.3, lalu hapus salinan sementara:

```bash
rm -rf ~/kk-pindahan
```

Hapus juga kredensial yang diisi lewat `aws configure` (`~/.aws/credentials`) kalau tidak dipakai untuk hal lain.

Isi `kk/` di bucket juga harus dihapus, karena berisi data pribadi yang tidak lagi dikelola aplikasi.

---

## Update berikutnya

Dipakai setiap kali ada perubahan baru di `main`. Aset dikirim saat situs sedang maintenance, supaya tampilan baru tidak bertemu kode lama.

U.1. `[laptop]` ambil kode terbaru dan build aset:

```bash
git switch main && git pull --ff-only
```

```bash
npm ci && npm run build
```

U.2. Di VM, backup database, aktifkan mode maintenance, lalu perbarui kode:

```bash
cd /var/www/mudik-gratis
```

```bash
sudo mkdir -p /var/backups/mudik && sudo chmod 700 /var/backups/mudik
```

```bash
sudo sh -c 'mysqldump --single-transaction mudik_gratis | gzip > /var/backups/mudik/sebelum-update.sql.gz'
```

```bash
php artisan down --render="errors::503"
```

```bash
git pull --ff-only
```

```bash
composer install --no-dev --optimize-autoloader
```

```bash
php artisan migrate --force
```

U.3. `[laptop]` kirim aset ke VM:

```bash
rsync -avz --delete public/build/ user@IP-VM:/var/www/mudik-gratis/public/build/
```

U.4. Di VM, segarkan cache dan buka kembali situs:

```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

```bash
sudo systemctl reload php8.4-fpm
```

Mulai ulang worker antrean **sebelum** situs dibuka, supaya tidak ada email yang diproses kode lama. Supervisor menjalankannya lagi otomatis. Setiap kali `.env` diubah, jalankan juga `config:cache` lalu perintah ini.

```bash
php artisan queue:restart
```

```bash
php artisan up
```

Kalau server dipasang sebelum ada email, kerjakan [langkah 12A](#langkah-12a--email-dan-worker-antrean) sekali.

Kalau Pulse terpasang (langkah 16), mulai ulang prosesnya supaya memakai kode baru:

```bash
php artisan pulse:restart
```

**Cek:**

```bash
php artisan migrate:status | tail -5
```

```bash
tail -n 50 storage/logs/laravel*.log
```

Semua migrasi harus berstatus `Ran`, tidak ada error baru di log, dan perubahan yang baru terlihat di browser.

Kalau ada langkah yang gagal, situs tetap dalam mode maintenance sampai `php artisan up` dijalankan. Seperti saat pemasangan, **jangan** menjalankan `migrate:fresh` atau seeder.

---

## Kalau ada masalah

| Gejala | Cek |
|---|---|
| 502 Bad Gateway | `systemctl status php8.4-fpm`; nama socket di config Nginx harus sama dengan isi `ls /run/php/` |
| 500 Server Error | `tail -n 50 storage/logs/laravel*.log`; izin `storage` dan `bootstrap/cache` (langkah 8) |
| Halaman putih atau error Vite manifest | `public/build/manifest.json` belum dikirim (langkah 5) |
| `SQLSTATE[HY000] [2002]` | `systemctl status mysql`; `DB_HOST=127.0.0.1` |
| `ERROR 1819` saat membuat user MySQL | Kata sandi tidak memenuhi aturan validasi; pakai awalan `Mu1_` seperti langkah 3.3 |
| `SQLSTATE[HY000] [1045] Access denied` | `DB_PASSWORD` di `.env` tidak sama dengan kata sandi langkah 3.3; jalankan `php artisan config:cache` lagi |
| Upload KK gagal (413) | `client_max_body_size` di Nginx dan `post_max_size` di php.ini (langkah 1.4) |
| `.env` diubah tapi tidak berefek | `php artisan config:cache` lagi |
| Storage lokal: upload KK 500 atau file KK tidak bisa dibuka | Pemilik folder `storage/app/kk` harus `www-data` (L.2) |
| Storage lokal: file KK lama 404 | File belum dipindah dari bucket (L.4) |
| `Writing to directory /var/www/.config/psysh is not allowed` saat `artisan tinker` sebagai `www-data` | Tambahkan `env HOME=/tmp` setelah `sudo -u www-data` |
| Email tidak sampai | `sudo supervisorctl status` harus `RUNNING`; `php artisan queue:failed`; `storage/logs/`; domain pengirim *verified* (12A.1) |
| Galat "must have at least one transport" | `MAIL_MAILER=failover` tetapi tidak ada penyedia yang lengkap host, username, dan kata sandinya (12A.2) |
| Kamera QR tidak mau jalan | Situs belum HTTPS (langkah 11) |
| `/pulse` menjawab 403 | Gate `viewPulse` belum dibuat atau akun bukan admin (16.1) |
| `/pulse` kosong atau kartu Servers tidak muncul | `sudo supervisorctl status` harus `RUNNING` untuk kedua proses; cek `/var/log/mudik-pulse-*.log`; pastikan `PULSE_INGEST_DRIVER=redis` dan Redis aktif |
| Pulse tidak memakai kode baru setelah update | Jalankan `php artisan pulse:restart` |
