# Deploy ke VM Linux

Panduan memasang aplikasi Mudik Gratis di VM Ubuntu (22.04/24.04), dari VM kosong sampai aplikasi jalan di HTTPS. Setiap langkah diakhiri perintah **Cek** untuk memastikan langkah itu berhasil sebelum lanjut.

Susunan di server:

- **PHP 8.4** (sudah terpasang di VM) + PHP-FPM, di belakang **Nginx**.
- **MySQL** dipasang langsung di server, hanya mendengar di `127.0.0.1`.
- **File KK** di bucket S3 privat (`KK_DRIVER=s3`, ADR 0002).
- **Aset front-end** dibangun di laptop, lalu dikirim ke server. Server tidak menjalankan Node.
- **Cron** `schedule:run` untuk anonimisasi harian (`program:anonimkan`). Aplikasi tidak memakai queue, jadi tidak perlu worker.

Tanda `[laptop]` artinya perintah dijalankan di laptop. Selain itu, semua perintah dijalankan di VM lewat SSH. Ganti `domain-anda.go.id` dan `user@IP-VM` dengan nilai milikmu.

---

## Langkah 0 — Persiapan

Siapkan dulu:

- [ ] Akses SSH ke VM, dengan user yang bisa `sudo`.
- [ ] Domain yang DNS-nya (record A) mengarah ke IP publik VM. HTTPS wajib, karena kamera pindai QR tidak jalan tanpanya.
- [ ] Bucket S3 beserta kredensialnya. Syarat bucket ada di README bagian "File KK di S3": akses publik diblokir, **versioning mati**, tanpa replikasi.
- [ ] Kunci widget **Cloudflare Turnstile** untuk domain itu (site key + secret key). Kunci uji di `.env.example` selalu lolos, jadi jangan dipakai di produksi.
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

Daftar itu harus memuat `program:anonimkan` pukul 00:30.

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
- [ ] Buat program uji dengan rute dan bis, aktifkan, lalu kirim satu pendaftaran. Turnstile harus lolos, dan file KK harus muncul di bucket S3 di bawah `kk/`.
- [ ] Verifikator bisa membuka file KK pendaftaran itu.
- [ ] `/checkin` di HP bisa membuka kamera.
- [ ] Tidak ada error di log:

```bash
tail -n 50 /var/www/mudik-gratis/storage/logs/laravel.log
```

Setelah uji selesai, rapikan program uji sebelum membuat program asli.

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
php artisan down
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

```bash
php artisan up
```

**Cek:**

```bash
php artisan migrate:status | tail -5
```

```bash
tail -n 50 storage/logs/laravel.log
```

Semua migrasi harus berstatus `Ran`, tidak ada error baru di log, dan perubahan yang baru terlihat di browser.

Kalau ada langkah yang gagal, situs tetap dalam mode maintenance sampai `php artisan up` dijalankan. Seperti saat pemasangan, **jangan** menjalankan `migrate:fresh` atau seeder.

---

## Kalau ada masalah

| Gejala | Cek |
|---|---|
| 502 Bad Gateway | `systemctl status php8.4-fpm`; nama socket di config Nginx harus sama dengan isi `ls /run/php/` |
| 500 Server Error | `tail -n 50 storage/logs/laravel.log`; izin `storage` dan `bootstrap/cache` (langkah 8) |
| Halaman putih atau error Vite manifest | `public/build/manifest.json` belum dikirim (langkah 5) |
| `SQLSTATE[HY000] [2002]` | `systemctl status mysql`; `DB_HOST=127.0.0.1` |
| `ERROR 1819` saat membuat user MySQL | Kata sandi tidak memenuhi aturan validasi; pakai awalan `Mu1_` seperti langkah 3.3 |
| `SQLSTATE[HY000] [1045] Access denied` | `DB_PASSWORD` di `.env` tidak sama dengan kata sandi langkah 3.3; jalankan `php artisan config:cache` lagi |
| Upload KK gagal (413) | `client_max_body_size` di Nginx dan `post_max_size` di php.ini (langkah 1.4) |
| `.env` diubah tapi tidak berefek | `php artisan config:cache` lagi |
| Kamera QR tidak mau jalan | Situs belum HTTPS (langkah 11) |
