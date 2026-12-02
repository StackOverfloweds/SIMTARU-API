# SIMTARU API

Backend REST API untuk **Sistem Informasi Tata Ruang (SIMTARU) Kabupaten
Kutai Barat**.

Repository ini berisi aplikasi backend Laravel yang dipisahkan dari
repository frontend Vue.js. Backend menyediakan API untuk autentikasi,
pengelolaan pengguna, data tata ruang, data spasial, dokumen, informasi
publik, dan integrasi sistem.

> **Status:** Inisialisasi proyek / tahap pengembangan awal. Fitur dan
> endpoint akan ditambahkan bertahap berdasarkan analisis kebutuhan dan
> ketersediaan data.

------------------------------------------------------------------------

## Daftar Isi

-   [Gambaran Proyek](#gambaran-proyek)
-   [Arsitektur dan Teknologi](#arsitektur-dan-teknologi)
-   [Ruang Lingkup Modul](#ruang-lingkup-modul)
-   [Persyaratan Sistem](#persyaratan-sistem)
-   [Instalasi Native Linux](#instalasi-native-linux)
-   [Konfigurasi Environment](#konfigurasi-environment)
-   [Database dan PostGIS](#database-dan-postgis)
-   [Redis](#redis)
-   [Menjalankan Aplikasi](#menjalankan-aplikasi)
-   [Struktur Project](#struktur-project)
-   [Standar API](#standar-api)
-   [Git Workflow](#git-workflow)
-   [Pengujian](#pengujian)
-   [Keamanan](#keamanan)
-   [Dokumentasi](#dokumentasi)

## Gambaran Proyek

SIMTARU merupakan sistem informasi berbasis web dan Sistem Informasi
Geografis (SIG) untuk mendukung pengelolaan serta penyajian informasi
tata ruang Kabupaten Kutai Barat.

Backend bertanggung jawab untuk: - Menyediakan REST API bagi aplikasi
frontend. - Mengelola autentikasi dan otorisasi pengguna. - Menjalankan
business logic dan validasi data. - Mengelola data aplikasi dan data
tata ruang. - Mendukung penyimpanan serta pengolahan data geospasial. -
Menyediakan layanan dokumen dan informasi publik. - Mendukung integrasi
dengan layanan atau sumber data lain.

## Arsitektur dan Teknologi

SIMTARU menggunakan pemisahan repository antara backend dan frontend.

  -----------------------------------------------------------------------
  Komponen                Teknologi               Tanggung Jawab
  ----------------------- ----------------------- -----------------------
  Backend                 Laravel 13              REST API, autentikasi,
                                                  otorisasi, business
                                                  logic, validasi

  Frontend                Vue.js                  Antarmuka pengguna dan
                                                  visualisasi WebGIS

  Database                PostgreSQL              Penyimpanan data
                                                  aplikasi dan tata ruang

  Spatial Database        PostGIS                 Penyimpanan dan operasi
                                                  data geospasial

  Cache / Session State   Redis                   Cache dan status
                                                  sesi/token

  Authentication          JWT                     Autentikasi API
                                                  berbasis token
  -----------------------------------------------------------------------

### Diagram Arsitektur

``` text
                    SIMTARU WEB
                      Vue.js
                         |
                   HTTPS / JSON
                         |
                         v
                   SIMTARU API
                    Laravel 13
                         |
           +-------------+-------------+
           |             |             |
           v             v             v
      PostgreSQL      PostGIS        Redis
      Data utama    Data spasial   Cache dan
                                   status sesi
```

Arsitektur awal menggunakan pendekatan **modular monolith**: satu
aplikasi Laravel dengan pemisahan modul berdasarkan domain bisnis.

JWT digunakan sebagai mekanisme autentikasi API. Redis direncanakan
untuk mendukung cache dan status sesi/token, termasuk kebutuhan
pencabutan sesi. Detail implementasi, masa berlaku token, dan kebijakan
refresh token akan ditetapkan pada tahap pengembangan Authentication.

## Ruang Lingkup Modul

Daftar berikut merupakan pemetaan awal ruang lingkup sistem.
Implementasi dilakukan bertahap setelah analisis kebutuhan dan
inventarisasi data.

  -----------------------------------------------------------------------
  Modul                               Deskripsi
  ----------------------------------- -----------------------------------
  Authentication & User Management    Login, logout, profil, dan
                                      pengelolaan akun

  Role & Permission                   Pengaturan role dan hak akses

  Dashboard                           Ringkasan informasi dan statistik
                                      sistem

  Data RTRW/RDTR                      Pengelolaan dan penyajian informasi
                                      RTRW/RDTR

  Pola dan Struktur Ruang             Penyajian rencana pola dan struktur
                                      ruang

  WebGIS                              Peta interaktif, layer, pencarian,
                                      identifikasi, pengukuran

  Data Tematik                        Pengelolaan dan penyajian data
                                      tematik

  Dokumen                             Pengelolaan dokumen tata ruang dan
                                      berkas pendukung

  Aduan Masyarakat                    Pencatatan dan pengelolaan laporan
                                      masyarakat

  Informasi Wilayah                   Penyajian profil dan informasi
                                      wilayah

  Integrasi                           API, web service, dan pertukaran
                                      data

  Dokumentasi                         Pedoman dan informasi pendukung
                                      penggunaan sistem
  -----------------------------------------------------------------------

Struktur dan ketersediaan data spasial akan mengikuti hasil
inventarisasi, pemeriksaan, pengolahan, serta validasi data yang
disediakan.

## Persyaratan Sistem

Persyaratan awal lingkungan pengembangan:

-   PHP 8.3 atau lebih baru, sesuai kompatibilitas Laravel 13.
-   Composer.
-   PostgreSQL.
-   Ekstensi PostGIS yang sesuai dengan versi PostgreSQL.
-   Redis.
-   Git.
-   Ekstensi PHP yang diperlukan Laravel dan driver PostgreSQL, termasuk
    `pdo_pgsql`.

Periksa versi dependency dan ekstensi pada environment masing-masing.

## Instalasi Native Linux

Contoh berikut ditujukan untuk Arch Linux / CachyOS. Nama paket dapat
berbeda sesuai repository distribusi.

``` bash
sudo pacman -Syu

sudo pacman -S --needed \
    php \
    php-pgsql \
    composer \
    git \
    unzip \
    postgresql \
    postgis \
    redis
```

Periksa instalasi:

``` bash
php -v
composer --version
git --version
psql --version
redis-server --version
```

Periksa ekstensi PHP:

``` bash
php -m | grep -Ei \
'ctype|curl|dom|fileinfo|mbstring|openssl|pdo|pgsql|tokenizer|xml'
```

Pastikan `PDO`, `pdo_pgsql`, dan `pgsql` tersedia.

### Membuat Project Laravel

``` bash
mkdir -p ~/project/simtaru
cd ~/project/simtaru

composer create-project "laravel/laravel:^13.0" simtaru-api
cd simtaru-api
```

Pasang Predis sebagai Redis client berbasis PHP:

``` bash
composer require predis/predis
```

Siapkan file environment jika belum tersedia:

``` bash
cp .env.example .env
php artisan key:generate
```

> Jika `.env` sudah dibuat oleh proses instalasi Laravel, tidak perlu
> menyalinnya kembali.

## Konfigurasi Environment

Atur nilai yang relevan pada `.env`:

``` dotenv
APP_NAME=SIMTARU
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Makassar

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=simtaru
DB_USERNAME=simtaru_user
DB_PASSWORD="CHANGE_THIS_PASSWORD"

CACHE_STORE=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

Sesuaikan kredensial dan alamat layanan dengan konfigurasi lokal.

``` bash
php artisan config:clear
```

Jangan menyimpan `.env` atau kredensial rahasia ke repository. Gunakan
`.env.example` untuk mendokumentasikan nama variabel tanpa nilai
rahasia.

## Database dan PostGIS

Buat role dan database PostgreSQL (sesuaikan password):

``` sql
CREATE ROLE simtaru_user
WITH LOGIN PASSWORD 'CHANGE_THIS_PASSWORD';

CREATE DATABASE simtaru
OWNER simtaru_user;
```

Aktifkan PostGIS pada database `simtaru`:

``` sql
CREATE EXTENSION IF NOT EXISTS postgis;
```

Verifikasi:

``` sql
SELECT PostGIS_Full_Version();
```

Uji dari terminal:

``` bash
psql -h 127.0.0.1 \
    -U simtaru_user \
    -d simtaru \
    -c "SELECT PostGIS_Full_Version();"
```

Laravel menggunakan koneksi PostgreSQL melalui `DB_CONNECTION=pgsql`.
Desain tabel spasial, tipe geometri, sistem koordinat, indeks spasial,
dan proses impor data akan ditetapkan berdasarkan inventarisasi data
tata ruang.

## Redis

Aktifkan layanan Redis pada sistem berbasis systemd:

``` bash
sudo systemctl enable --now redis
```

Periksa layanan dan koneksi:

``` bash
systemctl status redis
redis-cli ping
```

Output koneksi yang diharapkan:

``` text
PONG
```

Redis disiapkan sebagai layanan pendukung aplikasi. Penggunaan untuk
cache dan status sesi/token akan dikonfigurasi lebih lanjut pada
implementasi modul terkait.

## Menjalankan Aplikasi

Jalankan migration yang tersedia:

``` bash
php artisan migrate
```

Jalankan server development:

``` bash
php artisan serve
```

Aplikasi secara default dapat diakses melalui:

``` text
http://127.0.0.1:8000
```

Perintah pemeriksaan:

``` bash
php artisan --version
php artisan about
php artisan migrate:status
```

## Struktur Project

Struktur berikut merupakan gambaran pengorganisasian kode yang akan
dikembangkan. Direktori atau kelas khusus dapat ditambahkan seiring
implementasi modul.

``` text
simtaru-api/
├── app/
│   ├── Enums/
│   ├── Exceptions/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Models/
│   ├── Policies/
│   ├── Providers/
│   ├── Services/
│   └── Support/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── routes/
│   ├── api.php
│   └── console.php
├── storage/
├── tests/
│   ├── Feature/
│   └── Unit/
├── .env.example
├── artisan
├── composer.json
└── README.md
```

### Tanggung Jawab Komponen

  Komponen      Tanggung Jawab
  ------------- --------------------------------------------------
  Controllers   Menerima HTTP request dan mengembalikan response
  Requests      Validasi input
  Services      Business logic
  Models        Representasi data dan relasi database
  Resources     Transformasi response API
  Policies      Pemeriksaan otorisasi akses
  Enums         Nilai konstan dan tipe status

Business logic diutamakan berada pada service atau komponen domain yang
sesuai, bukan menumpuk di controller.

## Standar API

API menggunakan versioning dengan prefix:

``` text
/api/v1
```

Rancangan awal endpoint autentikasi:

  Method   Endpoint                    Fungsi
  -------- --------------------------- --------------------------
  POST     `/api/v1/auth/login`        Login
  POST     `/api/v1/auth/refresh`      Memperbarui token
  POST     `/api/v1/auth/logout`       Logout
  POST     `/api/v1/auth/logout-all`   Mengakhiri seluruh sesi
  GET      `/api/v1/auth/me`           Informasi pengguna aktif

Endpoint tersebut merupakan rancangan awal dan akan tersedia setelah
modul Authentication diimplementasikan.

### Format Response

Contoh response sukses:

``` json
{
  "success": true,
  "message": "Data berhasil ditemukan",
  "data": {
    "id": "resource-id",
    "name": "Contoh data"
  },
  "meta": null
}
```

Format response pagination dan error akan distandardisasi selama
pengembangan API.

## Git Workflow

Repository menggunakan tiga branch utama:

  Branch      Fungsi
  ----------- --------------------------------------------
  `main`      Versi stabil / production
  `staging`   Integrasi dan pengujian sebelum production
  `ondev`     Pengembangan aktif

Branch fitur dibuat dari `ondev` dengan pola:

``` text
on-feature-<FeatureName>
```

Contoh:

``` text
on-feature/authentication
on-feature/authorization
on-feature/user-management
on-feature/spatial-data
```

Alur pengembangan:

1.  Buat branch fitur dari `ondev`.
2.  Implementasikan fitur dan pengujiannya.
3.  Merge fitur yang selesai ke `ondev`.
4.  Integrasikan dan uji pada `staging`.
5.  Merge ke `main` setelah memenuhi kriteria rilis.

Contoh:

``` bash
git switch ondev
git pull origin ondev

git switch -c on-feature/authentication

# Implementasi dan pengujian fitur

git add .
git commit -m "feat: implement authentication"
```

Merge dilakukan melalui Pull Request atau mekanisme review yang
disepakati.

## Pengujian

Pengujian dilakukan bertahap pada unit, feature, integrasi API,
database, keamanan, dan fungsi spasial.

``` bash
php artisan test
php artisan migrate:status
```

Rencana pengujian sistem mencakup:

-   Login dan logout.
-   Pengelolaan token dan status sesi Redis.
-   Hak akses pengguna.
-   CRUD data utama.
-   Validasi input.
-   Pencarian informasi.
-   Peta interaktif dan layer management.
-   Identifikasi objek dan pengukuran jarak/luas.
-   Penyajian atribut spasial.
-   Integrasi API.
-   Validasi data spasial.
-   Deployment dan konfigurasi.

## Keamanan

Prinsip keamanan selama pengembangan:

-   Kredensial dan konfigurasi sensitif disimpan melalui environment.
-   Endpoint yang memerlukan autentikasi dilindungi middleware.
-   Hak akses diperiksa berdasarkan role dan permission.
-   Validasi input dilakukan di backend.
-   Password disimpan menggunakan mekanisme hashing Laravel.
-   Komunikasi production menggunakan HTTPS.
-   Token memiliki masa berlaku dan mekanisme pencabutan yang dirancang.
-   Konfigurasi development dan production dipisahkan.
-   File upload divalidasi berdasarkan tipe, ukuran, dan kebutuhan
    akses.

## Dokumentasi

Dokumentasi teknis akan dikembangkan seiring implementasi, meliputi:

-   Arsitektur aplikasi.
-   Struktur database dan relasi.
-   Dokumentasi endpoint API.
-   Konfigurasi utama.
-   Pengelolaan data spasial.
-   Pedoman pengoperasian dan pemutakhiran.
-   Hasil pengujian dan implementasi.

------------------------------------------------------------------------

## Repository

-   **Backend:** `simtaru-api`
-   **Frontend:** `simtaru-web` (repository terpisah)
-   **Project:** Sistem Informasi Tata Ruang Kabupaten Kutai Barat
-   **Instansi:** Dinas Pekerjaan Umum dan Penataan Ruang Kabupaten
    Kutai Barat

------------------------------------------------------------------------

*Dokumen ini merupakan dokumentasi awal repository backend SIMTARU dan
akan diperbarui mengikuti perkembangan implementasi.*
