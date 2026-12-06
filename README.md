# Secure Notes — CRUD PHP dengan Stream XOR

Aplikasi web sederhana untuk mengelola catatan pribadi menggunakan PHP dan MySQL. Data judul dan isi catatan dienkripsi sebelum disimpan ke database menggunakan skema Stream XOR, sedangkan HMAC-SHA256 digunakan untuk memeriksa integritas data sebelum dekripsi.

> **Tujuan proyek:** demonstrasi pembelajaran CRUD, enkripsi Stream XOR, dan autentikasi data menggunakan HMAC-SHA256. Implementasi ini bersifat edukatif dan bukan rekomendasi untuk sistem produksi.

## Fitur

- **Create:** menambahkan catatan baru.
- **Read:** menampilkan catatan yang telah didekripsi.
- **Update:** mengubah judul atau isi catatan.
- **Delete:** menghapus catatan.
- **Enkripsi:** judul dan isi dienkripsi sebelum disimpan.
- **Verifikasi integritas:** HMAC diverifikasi sebelum proses dekripsi.
- **Perlindungan aplikasi:** menggunakan prepared statements, validasi input, output escaping, dan token CSRF.

## Teknologi

- PHP
- MySQL atau MariaDB
- PDO untuk koneksi database
- HMAC-SHA256 dan `random_bytes()`
- HTML dan CSS

## Struktur proyek

```text
secure_note/
├── assets/
│   └── style.css
├── screenshots/
│   └── .gitkeep
├── Crypto.php
├── config.php
├── index.php
├── database.sql
├── .env.example
├── .gitignore
└── README.md
```

Folder `screenshots/` disediakan untuk menyimpan tangkapan layar aplikasi sebagai dokumentasi. Tambahkan gambar hasil aplikasi ke folder tersebut sebelum pengumpulan jika screenshot diwajibkan oleh instruksi tugas.

## Penjelasan file dan fungsi

| File / fungsi | Kegunaan |
|---|---|
| `index.php` | Halaman utama dan pengendali CRUD. Memvalidasi input, mengelola token CSRF, memanggil fungsi enkripsi/dekripsi, dan menampilkan data dengan output escaping. |
| `Crypto.php` | Implementasi kelas enkripsi dan dekripsi Stream XOR serta verifikasi HMAC-SHA256. |
| `Crypto::__construct()` | Memvalidasi APP_KEY dan menurunkan kunci enkripsi serta kunci autentikasi secara terpisah. |
| `makeKeystream()` | Membentuk keystream per blok menggunakan HMAC-SHA256, nonce, dan counter. |
| `encrypt()` | Membuat nonce acak, melakukan XOR plaintext dengan keystream, menghitung tag HMAC, lalu menggabungkan hasilnya dalam format Base64. |
| `decrypt()` | Mendekode Base64, memisahkan nonce, tag, dan ciphertext, memverifikasi tag, kemudian mengembalikan plaintext melalui operasi XOR. |
| `config.php` | Membaca konfigurasi lingkungan dan menyediakan koneksi database PDO. |
| `env_value()` | Membaca nilai konfigurasi dari environment variable. |
| `db()` | Membuat dan mengembalikan koneksi PDO ke MySQL/MariaDB. |
| `database.sql` | Membuat database dan tabel `notes`. |
| `assets/style.css` | Mengatur tampilan antarmuka aplikasi. |

## Cara kerja Stream XOR

Proses enkripsi pada proyek ini menggunakan keystream yang dibangkitkan dari HMAC-SHA256. Plaintext kemudian di-XOR dengan keystream untuk menghasilkan ciphertext.

Secara ringkas:

```text
Keystream block = HMAC-SHA256(Encryption Key, Nonce || Counter)
Ciphertext      = Plaintext XOR Keystream
Tag             = HMAC-SHA256(Authentication Key, Nonce || Ciphertext)
Storage         = Base64(Nonce || Tag || Ciphertext)
```

Keterangan:

1. `APP_KEY` harus berupa 64 karakter heksadesimal (32 byte).
2. Kunci utama diturunkan menjadi kunci enkripsi dan kunci autentikasi yang berbeda.
3. Nonce acak sepanjang 16 byte dibuat untuk setiap proses enkripsi.
4. Keystream dibangkitkan per blok dengan HMAC-SHA256 menggunakan nonce dan counter.
5. Plaintext di-XOR dengan keystream untuk menghasilkan ciphertext.
6. HMAC dihitung atas nonce dan ciphertext.
7. Data disimpan sebagai Base64 dengan susunan `Nonce || Tag || Ciphertext`.
8. Saat dekripsi, tag diverifikasi menggunakan `hash_equals()`. Jika verifikasi gagal, dekripsi ditolak.

Judul dan isi catatan dienkripsi secara terpisah sehingga masing-masing memiliki nonce sendiri.

## Persyaratan

- PHP CLI dan PHP web server bawaan atau web server lain.
- PHP extension `PDO` dan `pdo_mysql`.
- PHP extension `hash` dan `mbstring`.
- MySQL atau MariaDB.
- Browser web.

## Instalasi dan menjalankan aplikasi

Langkah berikut bersifat umum dan dapat digunakan pada Windows, Linux, maupun macOS. Pastikan PHP dan MySQL/MariaDB telah terpasang.

### 1. Ambil source code

```bash
git clone https://github.com/deladwiamandar/secure_note.git
cd secure_note
```

### 2. Buat database

Impor file `database.sql` ke MySQL/MariaDB:

```bash
mysql -u root -p < database.sql
```

Alternatifnya, buka file `database.sql` melalui phpMyAdmin atau perangkat pengelola database lain, lalu jalankan SQL tersebut.

**Perhatian:** file `database.sql` menggunakan `DROP TABLE IF EXISTS notes`. Mengimpor ulang file ini akan menghapus tabel `notes` yang sudah ada beserta isinya sebelum membuat ulang tabel.

### 3. Atur environment variable

Buat APP_KEY acak sepanjang 32 byte:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Salin hasilnya dan gunakan sebagai nilai `APP_KEY`. Atur juga konfigurasi database sesuai lingkungan lokal.

**Windows PowerShell:**

```powershell
$env:APP_KEY = "MASUKKAN_64_KARAKTER_HEX"
$env:DB_HOST = "127.0.0.1"
$env:DB_NAME = "secure_notes"
$env:DB_USER = "root"
$env:DB_PASS = ""
```

**Linux / macOS (Bash atau shell sejenis):**

```bash
export APP_KEY="MASUKKAN_64_KARAKTER_HEX"
export DB_HOST="127.0.0.1"
export DB_NAME="secure_notes"
export DB_USER="root"
export DB_PASS=""
```

Sesuaikan `DB_USER` dan `DB_PASS` dengan konfigurasi MySQL/MariaDB milikmu.

File `.env.example` hanya contoh nama konfigurasi. Aplikasi membaca environment variable melalui `getenv()`; file tersebut tidak otomatis dimuat oleh PHP.

**Penting:** gunakan APP_KEY yang sama setiap kali membuka catatan yang sudah tersimpan. Jika APP_KEY hilang atau diganti, data lama tidak dapat didekripsi dengan benar. Jangan unggah APP_KEY asli ke repository.

### 4. Jalankan aplikasi

Dari direktori proyek, jalankan:

```bash
php -S 127.0.0.1:8000
```

Buka alamat berikut di browser:

```text
http://127.0.0.1:8000
```

Hentikan server dengan `Ctrl+C` pada terminal.

## Pengujian

Lakukan pengujian berikut untuk memeriksa fungsi aplikasi:

| No. | Pengujian | Hasil yang diharapkan |
|---:|---|---|
| 1 | Menambahkan catatan | Catatan tersimpan dan muncul pada daftar. |
| 2 | Membaca catatan | Data diverifikasi dan ditampilkan sebagai plaintext. |
| 3 | Mengubah catatan | Perubahan tersimpan dan dapat dibaca kembali. |
| 4 | Menghapus catatan | Catatan terhapus dari aplikasi dan database. |
| 5 | Memeriksa tabel `notes` | Judul dan isi tersimpan sebagai ciphertext Base64, bukan teks asli. |
| 6 | Mengubah ciphertext secara manual | Verifikasi HMAC gagal dan dekripsi ditolak. |
| 7 | Menggunakan APP_KEY berbeda | Verifikasi integritas gagal. |

## Screenshot

Simpan dokumentasi tampilan aplikasi pada folder `screenshots/`. Contoh nama file yang dapat digunakan:

- `01-halaman-utama.png`
- `02-tambah-catatan.png`
- `03-daftar-catatan.png`
- `04-database-ciphertext.png`

Pastikan screenshot berasal dari aplikasi yang benar-benar dijalankan. Jangan menambahkan gambar contoh yang tidak menggambarkan hasil aplikasi.

## Catatan keamanan

Proyek ini dibuat untuk pembelajaran dan demonstrasi konsep Stream XOR serta pemeriksaan integritas menggunakan HMAC-SHA256. Implementasi ini bersifat edukatif dan bukan pengganti algoritma enkripsi terstandardisasi yang telah diaudit untuk penggunaan produksi.

Untuk aplikasi produksi, gunakan skema authenticated encryption (AEAD) yang telah teruji, misalnya XChaCha20-Poly1305 melalui libsodium. Simpan APP_KEY secara rahasia dan terpisah dari source code serta database.

## Repository

https://github.com/deladwiamandar/secure_note
