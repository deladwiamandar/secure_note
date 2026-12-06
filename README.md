# Secure Notes

Aplikasi web CRUD catatan pribadi berbasis PHP dan MySQL dengan implementasi Stream XOR untuk enkripsi data serta HMAC-SHA256 untuk verifikasi integritas.

## Fitur

- Menambahkan, melihat, mengubah, dan menghapus catatan.
- Mengenkripsi judul dan isi catatan sebelum disimpan ke database.
- Memverifikasi integritas ciphertext sebelum dekripsi.
- Menggunakan prepared statements, validasi input, output escaping, dan token CSRF.

## Teknologi

- PHP
- MySQL / MariaDB
- PDO
- HMAC-SHA256
- HTML dan CSS

## Struktur Proyek

```text
secure_note/
├── assets/
│   └── style.css
├── screenshots/
├── Crypto.php
├── config.php
├── index.php
├── database.sql
├── .env.example
├── .gitignore
└── README.md
```

## Komponen Aplikasi

| File / Fungsi | Deskripsi |
|---|---|
| `index.php` | Menangani operasi CRUD, validasi input, token CSRF, pemanggilan enkripsi/dekripsi, dan tampilan catatan. |
| `Crypto.php` | Menyediakan implementasi Stream XOR dan pemeriksaan integritas HMAC-SHA256. |
| `Crypto::__construct()` | Memvalidasi APP_KEY dan menurunkan kunci enkripsi serta kunci autentikasi secara terpisah. |
| `makeKeystream()` | Menghasilkan keystream per blok menggunakan HMAC-SHA256, nonce, dan counter. |
| `encrypt()` | Membuat nonce acak, melakukan operasi XOR, menghitung tag HMAC, dan mengemas hasil dalam Base64. |
| `decrypt()` | Memisahkan nonce, tag, dan ciphertext; memverifikasi HMAC; lalu melakukan operasi XOR untuk memperoleh plaintext. |
| `config.php` | Membaca konfigurasi environment dan menyediakan koneksi database melalui PDO. |
| `database.sql` | Membuat database `secure_notes` dan tabel `notes`. |
| `assets/style.css` | Mengatur gaya tampilan aplikasi. |

## Mekanisme Enkripsi

Aplikasi membangkitkan keystream menggunakan HMAC-SHA256. Plaintext kemudian di-XOR dengan keystream untuk menghasilkan ciphertext.

```text
Keystream block = HMAC-SHA256(Encryption Key, Nonce || Counter)
Ciphertext      = Plaintext XOR Keystream
Tag             = HMAC-SHA256(Authentication Key, Nonce || Ciphertext)
Storage         = Base64(Nonce || Tag || Ciphertext)
```

Alur proses:

1. `APP_KEY` berupa 64 karakter heksadesimal (32 byte).
2. Kunci utama diturunkan menjadi kunci enkripsi dan kunci autentikasi yang terpisah.
3. Nonce acak sepanjang 16 byte dibuat untuk setiap proses enkripsi.
4. Keystream dibangkitkan per blok menggunakan HMAC-SHA256 dengan nonce dan counter.
5. Plaintext di-XOR dengan keystream untuk menghasilkan ciphertext.
6. HMAC-SHA256 dihitung dari nonce dan ciphertext.
7. Data disimpan dalam format Base64 dengan susunan `Nonce || Tag || Ciphertext`.
8. Sebelum dekripsi, tag diverifikasi menggunakan `hash_equals()`. Jika verifikasi gagal, proses dekripsi ditolak.

Judul dan isi catatan dienkripsi secara terpisah, sehingga masing-masing menggunakan nonce acak sendiri.

## Persyaratan Sistem

- PHP dengan ekstensi `PDO`, `pdo_mysql`, `hash`, dan `mbstring`.
- MySQL atau MariaDB.
- Browser web.

## Instalasi dan Menjalankan Aplikasi

### 1. Persiapkan source code

```bash
git clone https://github.com/deladwiamandar/secure_note.git
cd secure_note
```

### 2. Buat database

Jalankan perintah berikut dari direktori proyek:

```bash
mysql -u root -p < database.sql
```

File `database.sql` juga dapat dijalankan melalui phpMyAdmin atau perangkat pengelola database lainnya.

**Perhatian:** `database.sql` menggunakan `DROP TABLE IF EXISTS notes`. Menjalankan ulang file ini akan menghapus tabel `notes` beserta data yang tersimpan sebelum membuat tabel kembali.

### 3. Konfigurasikan environment variable

Buat kunci aplikasi dengan perintah:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Gunakan hasilnya sebagai nilai `APP_KEY`.

**Windows PowerShell:**

```powershell
$env:APP_KEY = "64_KARAKTER_HEKSADESIMAL"
$env:DB_HOST = "127.0.0.1"
$env:DB_NAME = "secure_notes"
$env:DB_USER = "root"
$env:DB_PASS = ""
```

**Linux / macOS:**

```bash
export APP_KEY="64_KARAKTER_HEKSADESIMAL"
export DB_HOST="127.0.0.1"
export DB_NAME="secure_notes"
export DB_USER="root"
export DB_PASS=""
```

Sesuaikan konfigurasi database dengan lingkungan yang digunakan. `.env.example` merupakan contoh konfigurasi; aplikasi membaca environment variable melalui `getenv()` dan tidak memuat file tersebut secara otomatis.

Gunakan APP_KEY yang sama untuk mengakses data yang telah dienkripsi. Jika kunci hilang atau berubah, data lama tidak dapat didekripsi dengan benar. APP_KEY harus dijaga kerahasiaannya dan tidak disimpan di repository.

### 4. Jalankan server PHP

Dari direktori proyek, jalankan:

```bash
php -S 127.0.0.1:8000
```

Kemudian buka:

```text
http://127.0.0.1:8000
```

## Skenario Pengujian

| No. | Pengujian | Hasil yang Diharapkan |
|---:|---|---|
| 1 | Menambahkan catatan | Catatan tersimpan dan muncul pada daftar. |
| 2 | Membaca catatan | Data diverifikasi dan ditampilkan sebagai plaintext. |
| 3 | Mengubah catatan | Perubahan tersimpan dan dapat dibaca kembali. |
| 4 | Menghapus catatan | Catatan terhapus dari aplikasi dan database. |
| 5 | Memeriksa tabel `notes` | Judul dan isi tersimpan sebagai ciphertext Base64. |
| 6 | Mengubah ciphertext | Verifikasi HMAC gagal dan dekripsi ditolak. |
| 7 | Menggunakan APP_KEY berbeda | Verifikasi integritas gagal. |

## Dokumentasi Tampilan

Tangkapan layar antarmuka dan hasil aplikasi disimpan pada direktori `screenshots/`.

## Catatan Keamanan

Implementasi Stream XOR dan HMAC-SHA256 pada proyek ini ditujukan untuk pembelajaran konsep enkripsi dan verifikasi integritas. Implementasi ini bersifat edukatif dan tidak ditujukan sebagai pengganti algoritma enkripsi terstandardisasi yang telah diaudit untuk penggunaan produksi.

Untuk aplikasi produksi, gunakan skema authenticated encryption (AEAD) yang telah teruji, misalnya XChaCha20-Poly1305 melalui libsodium.
