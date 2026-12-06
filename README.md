# Secure Notes — PHP CRUD dengan Stream XOR

Secure Notes adalah aplikasi web untuk mengelola catatan menggunakan PHP dan MySQL. Aplikasi menerapkan enkripsi berbasis **Stream XOR** untuk melindungi judul dan isi catatan sebelum disimpan ke database, serta **HMAC-SHA256** untuk memverifikasi integritas data sebelum proses dekripsi.

## Fitur

- **Create** — menambahkan catatan baru.
- **Read** — menampilkan catatan setelah verifikasi integritas dan dekripsi.
- **Update** — memperbarui judul atau isi catatan.
- **Delete** — menghapus catatan.
- **Enkripsi data** — judul dan isi catatan disimpan sebagai ciphertext.
- **Verifikasi integritas** — perubahan pada ciphertext terdeteksi melalui pemeriksaan HMAC.
- **Keamanan aplikasi** — menggunakan prepared statements, validasi input, output escaping, dan token CSRF.

## Teknologi

- PHP
- MySQL / MariaDB
- PDO
- HMAC-SHA256
- HTML dan CSS

## Tampilan Aplikasi

### Halaman utama

Halaman utama menampilkan daftar catatan yang tersimpan.

![Halaman utama Secure Notes](screenshots/01-dashboard.png)

### Menambahkan catatan

Pengguna mengisi judul dan isi catatan melalui formulir. Data dienkripsi sebelum disimpan ke database.

![Form tambah catatan](screenshots/02-create-note.png)

### Membaca catatan

Aplikasi memverifikasi integritas ciphertext dan mendekripsi data sebelum menampilkan isi catatan.

![Tampilan membaca catatan](screenshots/03-read-note.png)

### Mengubah catatan

Pengguna dapat memperbarui judul atau isi catatan. Data terbaru dienkripsi sebelum disimpan.

![Form ubah catatan](screenshots/04-update-note.png)

### Menghapus catatan

Catatan dapat dihapus melalui antarmuka aplikasi.

![Proses hapus catatan](screenshots/05-delete-note.png)

## Implementasi Stream XOR

Aplikasi membangkitkan keystream menggunakan HMAC-SHA256. Plaintext kemudian dioperasikan dengan XOR terhadap keystream untuk menghasilkan ciphertext.

```text
Keystream block = HMAC-SHA256(Encryption Key, Nonce || Counter)
Ciphertext      = Plaintext XOR Keystream
Tag             = HMAC-SHA256(Authentication Key, Nonce || Ciphertext)
Storage         = Base64(Nonce || Tag || Ciphertext)
```

### Proses enkripsi

1. `APP_KEY` diberikan dalam bentuk 64 karakter heksadesimal (32 byte).
2. Master key diturunkan menjadi encryption key dan authentication key yang terpisah.
3. Nonce acak sepanjang 16 byte dibuat untuk setiap proses enkripsi.
4. Keystream dibangkitkan per blok menggunakan HMAC-SHA256 dengan nonce dan counter.
5. Plaintext di-XOR dengan keystream untuk menghasilkan ciphertext.
6. HMAC-SHA256 dihitung dari nonce dan ciphertext.
7. Nonce, tag, dan ciphertext digabungkan lalu disimpan dalam format Base64.

### Proses dekripsi

1. Data Base64 didekode dan dipisahkan menjadi nonce, tag, dan ciphertext.
2. Aplikasi menghitung ulang tag menggunakan authentication key.
3. Tag yang diterima dibandingkan dengan tag hasil perhitungan menggunakan `hash_equals()`.
4. Jika verifikasi berhasil, keystream dibangkitkan kembali dan operasi XOR dilakukan untuk memperoleh plaintext.
5. Jika verifikasi gagal, proses dekripsi ditolak.

Judul dan isi catatan dienkripsi secara terpisah sehingga masing-masing menggunakan nonce acak sendiri.

## Alur Aplikasi

```text
Pengguna
   |
   v
Antarmuka Secure Notes
   |
   v
Operasi CRUD (index.php)
   |
   +---- Create / Update ----> Enkripsi (Crypto.php) ----> MySQL
   |
   +---- Read  <-------------- Dekripsi & verifikasi <---- MySQL
   |
   +---- Delete -----------------------------------------> MySQL
```

## Struktur Database

Database bernama `secure_notes` menggunakan tabel `notes` dengan kolom berikut:

| Kolom | Keterangan |
|---|---|
| `id` | Primary key dengan auto increment. |
| `title_encrypted` | Judul catatan dalam bentuk ciphertext Base64. |
| `content_encrypted` | Isi catatan dalam bentuk ciphertext Base64. |
| `created_at` | Waktu pembuatan catatan. |
| `updated_at` | Waktu terakhir catatan diperbarui. |

### Bukti penyimpanan ciphertext

Kolom judul dan isi pada tabel `notes` menyimpan data terenkripsi, bukan plaintext.

![Ciphertext pada database](screenshots/10-database-ciphertext.png)

## Pengujian

Pengujian dilakukan untuk memeriksa fungsi CRUD, penyimpanan ciphertext, dan mekanisme verifikasi integritas.

### 1. Create — menambahkan catatan

**Prosedur:** masukkan judul dan isi catatan melalui formulir, kemudian simpan.

**Hasil yang diharapkan:** catatan berhasil disimpan dan muncul pada daftar.

![Pengujian Create](screenshots/06-test-create.png)

### 2. Read — membaca catatan

**Prosedur:** buka catatan yang telah tersimpan.

**Hasil yang diharapkan:** data ditampilkan sebagai plaintext setelah verifikasi HMAC dan dekripsi berhasil.

![Pengujian Read](screenshots/07-test-read.png)

### 3. Update — mengubah catatan

**Prosedur:** ubah judul atau isi catatan, kemudian simpan perubahan.

**Hasil yang diharapkan:** perubahan tersimpan dan data terbaru dapat dibaca kembali.

![Pengujian Update](screenshots/08-test-update.png)

### 4. Delete — menghapus catatan

**Prosedur:** hapus salah satu catatan melalui aplikasi.

**Hasil yang diharapkan:** catatan tidak lagi muncul pada daftar dan record terkait terhapus dari database.

![Pengujian Delete](screenshots/09-test-delete.png)

### 5. Pemeriksaan ciphertext pada database

**Prosedur:** periksa kolom `title_encrypted` dan `content_encrypted` pada tabel `notes`.

**Hasil yang diharapkan:** database menyimpan ciphertext Base64, bukan judul dan isi dalam bentuk plaintext.

![Pengujian penyimpanan ciphertext](screenshots/10-database-ciphertext.png)

### 6. Pengujian integritas ciphertext

**Prosedur:** ubah nilai ciphertext secara manual pada database, kemudian coba baca catatan terkait.

**Hasil yang diharapkan:** verifikasi HMAC gagal dan proses dekripsi ditolak.

![Pengujian ciphertext yang diubah](screenshots/11-test-tampered-ciphertext.png)

### 7. Pengujian APP_KEY berbeda

**Prosedur:** jalankan aplikasi dengan APP_KEY yang berbeda dari kunci yang digunakan saat enkripsi, kemudian coba baca catatan tersebut.

**Hasil yang diharapkan:** verifikasi integritas gagal dan data tidak berhasil didekripsi.

![Pengujian APP_KEY berbeda](screenshots/12-test-wrong-app-key.png)

## Instalasi dan Menjalankan Aplikasi

### Persyaratan

- PHP dengan ekstensi `PDO`, `pdo_mysql`, `hash`, dan `mbstring`.
- MySQL atau MariaDB.
- Browser web.

### 1. Clone repository

```bash
git clone https://github.com/deladwiamandar/secure_note.git
cd secure_note
```

### 2. Membuat database

Jalankan perintah berikut dari direktori proyek:

```bash
mysql -u root -p < database.sql
```

File `database.sql` juga dapat dijalankan melalui phpMyAdmin atau perangkat pengelola database lainnya.

> **Perhatian:** `database.sql` menggunakan `DROP TABLE IF EXISTS notes`. Menjalankan ulang file ini akan menghapus tabel `notes` beserta isinya sebelum membuat tabel kembali.

### 3. Mengatur environment variable

Buat kunci aplikasi sepanjang 32 byte (64 karakter heksadesimal):

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Gunakan hasil perintah tersebut sebagai nilai `APP_KEY`.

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

Sesuaikan konfigurasi database dengan lingkungan yang digunakan. `.env.example` merupakan contoh nama konfigurasi; aplikasi membaca environment variable melalui `getenv()` dan tidak memuat file tersebut secara otomatis.

Gunakan APP_KEY yang sama untuk mengakses data yang telah dienkripsi. Jika kunci hilang atau berubah, data lama tidak dapat didekripsi dengan benar. Jangan menyimpan APP_KEY asli di repository.

### 4. Menjalankan aplikasi

Dari direktori proyek, jalankan:

```bash
php -S 127.0.0.1:8000
```

Buka alamat berikut pada browser:

```text
http://127.0.0.1:8000
```

## Struktur Proyek

```text
secure_note/
├── assets/
│   └── style.css
├── screenshots/
│   ├── .gitkeep
│   ├── 01-dashboard.png
│   ├── 02-create-note.png
│   ├── 03-read-note.png
│   ├── 04-update-note.png
│   ├── 05-delete-note.png
│   ├── 06-test-create.png
│   ├── 07-test-read.png
│   ├── 08-test-update.png
│   ├── 09-test-delete.png
│   ├── 10-database-ciphertext.png
│   ├── 11-test-tampered-ciphertext.png
│   └── 12-test-wrong-app-key.png
├── Crypto.php
├── config.php
├── index.php
├── database.sql
├── .env.example
├── .gitignore
└── README.md
```

| File / Direktori | Fungsi |
|---|---|
| `index.php` | Antarmuka aplikasi dan pengendali operasi CRUD, validasi input, token CSRF, serta pemanggilan fungsi enkripsi/dekripsi. |
| `Crypto.php` | Implementasi pembentukan keystream, operasi XOR, enkripsi, dekripsi, dan verifikasi HMAC. |
| `config.php` | Pembacaan environment variable dan koneksi database menggunakan PDO. |
| `database.sql` | Pembuatan database dan tabel `notes`. |
| `assets/style.css` | Pengaturan tampilan antarmuka. |
| `.env.example` | Contoh nama environment variable yang digunakan aplikasi. |
| `.gitignore` | Mengatur file yang tidak disertakan dalam Git. |
| `screenshots/` | Dokumentasi visual tampilan aplikasi dan bukti pengujian. |
| `screenshots/.gitkeep` | Menjaga direktori screenshot tetap tercatat di Git ketika belum berisi gambar. |

## Catatan Keamanan

Proyek ini dibuat untuk pembelajaran dan demonstrasi konsep Stream XOR serta pemeriksaan integritas menggunakan HMAC-SHA256. Implementasi ini bersifat edukatif dan bukan pengganti algoritma enkripsi terstandardisasi yang telah diaudit untuk penggunaan produksi.

Untuk aplikasi produksi, gunakan skema authenticated encryption (AEAD) yang telah teruji, misalnya XChaCha20-Poly1305 melalui libsodium. Simpan APP_KEY secara rahasia dan terpisah dari source code serta database.
