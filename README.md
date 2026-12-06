# Secure Notes — CRUD PHP dengan Stream XOR

Secure Notes adalah aplikasi web sederhana untuk mengelola catatan menggunakan **Create, Read, Update, Delete (CRUD)** pada MySQL. Judul dan isi catatan dienkripsi menggunakan **Stream XOR** sebelum disimpan. Aplikasi juga menggunakan **HMAC-SHA256** untuk memverifikasi integritas data sebelum dekripsi.

## Fitur

- **Create:** menambahkan catatan; judul dan isi dienkripsi sebelum disimpan.
- **Read:** memverifikasi tag HMAC, kemudian mendekripsi catatan untuk ditampilkan.
- **Update:** mengenkripsi kembali judul dan isi setelah perubahan.
- **Delete:** menghapus catatan berdasarkan ID.
- **Integrity verification:** menolak dekripsi jika tag autentikasi tidak valid.

## Teknologi

- PHP
- MySQL
- PDO
- HTML dan CSS
- Stream XOR
- HMAC-SHA256
- Base64

## Struktur Proyek

```text
secure_notes_php/
├── assets/
│   └── style.css
├── Crypto.php
├── config.php
├── index.php
├── database.sql
├── .env.example
├── .gitignore
└── README.md
```

## Script dan Komponen yang Bekerja

| File / Fungsi | Tanggung jawab |
|---|---|
| `index.php` | Antarmuka aplikasi dan alur CRUD; validasi input; CSRF token; pemanggilan proses enkripsi/dekripsi; escaping output HTML. |
| `Crypto.php` — `__construct()` | Memvalidasi `APP_KEY` berformat 64 karakter hexadecimal, lalu memisahkan master key menjadi encryption key dan authentication key. |
| `Crypto.php` — `makeKeystream()` | Membentuk keystream per blok 32 byte menggunakan HMAC-SHA256, nonce, dan counter. |
| `Crypto.php` — `encrypt()` | Membuat nonce acak 16 byte, melakukan XOR plaintext dengan keystream, membuat tag HMAC, lalu menggabungkan nonce, tag, dan ciphertext dalam format Base64. |
| `Crypto.php` — `decrypt()` | Decode Base64, memisahkan nonce/tag/ciphertext, memverifikasi tag dengan `hash_equals()`, lalu melakukan XOR untuk memperoleh plaintext. |
| `config.php` — `env_value()` | Membaca environment variable dan nilai default. |
| `config.php` — `db()` | Membuat koneksi MySQL menggunakan PDO dengan exception mode, associative fetch, dan native prepared statements. |
| `database.sql` | Membuat database `secure_notes` dan tabel `notes`. |
| `assets/style.css` | Mengatur tampilan aplikasi. |

### Alur Kriptografi

**Enkripsi**

1. Aplikasi membuat nonce acak 16 byte untuk setiap nilai yang dienkripsi. Judul dan isi dienkripsi secara terpisah sehingga masing-masing memiliki nonce sendiri.
2. Master key diturunkan menjadi dua kunci menggunakan HMAC-SHA256 dengan label berbeda: encryption key dan authentication key.
3. Keystream dibentuk per blok 32 byte dari nonce dan counter.
4. Plaintext di-XOR dengan keystream untuk menghasilkan ciphertext.
5. Tag autentikasi dihitung dari nonce dan ciphertext.
6. Data digabungkan dan di-encode sebagai Base64.

Rumus yang digunakan:

```text
Keystream block = HMAC-SHA256(Encryption Key, Nonce || Counter)
Ciphertext       = Plaintext XOR Keystream
Tag              = HMAC-SHA256(Authentication Key, Nonce || Ciphertext)
Penyimpanan      = Base64(Nonce || Tag || Ciphertext)
```

**Dekripsi**

1. Data Base64 di-decode dan dipisahkan menjadi nonce, tag, dan ciphertext.
2. Aplikasi menghitung ulang tag autentikasi.
3. Tag dibandingkan menggunakan `hash_equals()`.
4. Jika tag valid, ciphertext di-XOR dengan keystream untuk memperoleh plaintext.
5. Jika tag tidak valid, proses dekripsi ditolak.

## Persyaratan

Siapkan lingkungan yang menyediakan:

- PHP CLI dan web server PHP (PHP built-in server dapat digunakan).
- Ekstensi PHP **PDO MySQL**, **Hash**, dan **MBString**.
- MySQL atau MariaDB.
- Browser web.

XAMPP, Laragon, MAMP, atau instalasi PHP dan MySQL terpisah dapat digunakan. Langkah di bawah menggunakan PHP built-in server agar dapat diterapkan pada Windows, Linux, maupun macOS.

## Instalasi dan Menjalankan Aplikasi

### 1. Ambil source code

Clone repository:

```bash
git clone https://github.com/deladwiamandar/secure_note.git
cd secure_note
```

Jika source code sudah diunduh, buka terminal pada folder proyek.

### 2. Siapkan database

Pastikan layanan MySQL/MariaDB aktif. Import file `database.sql` menggunakan salah satu cara berikut.

**MySQL CLI:**

```bash
mysql -u root -p < database.sql
```

Masukkan password database saat diminta. Jika akun database tidak menggunakan password, sesuaikan opsi koneksinya.

**Alternatif:** buka phpMyAdmin, pilih menu **Import**, pilih `database.sql`, lalu jalankan import.

File `database.sql` membuat database `secure_notes` dan tabel `notes`.

> **Perhatian:** script database menggunakan `DROP TABLE IF EXISTS notes`. Import ulang akan menghapus tabel `notes` beserta data yang ada. Cadangkan data terlebih dahulu jika masih diperlukan.

### 3. Buat APP_KEY

Buat master key acak sepanjang 32 byte (64 karakter hexadecimal):

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Simpan hasilnya secara rahasia. Jangan memasukkan APP_KEY asli ke source code atau repository.

### 4. Atur environment variable

Aplikasi membaca konfigurasi melalui `getenv()`. File `.env.example` hanya contoh nama variabel dan **tidak dimuat otomatis**.

Atur variabel berikut pada terminal yang sama dengan terminal untuk menjalankan server.

**Windows PowerShell:**

```powershell
$env:APP_KEY = "ISI_DENGAN_KEY_64_KARAKTER_HEX"
$env:DB_HOST = "127.0.0.1"
$env:DB_NAME = "secure_notes"
$env:DB_USER = "root"
$env:DB_PASS = ""
```

**Linux / macOS (Bash atau Zsh):**

```bash
export APP_KEY="ISI_DENGAN_KEY_64_KARAKTER_HEX"
export DB_HOST="127.0.0.1"
export DB_NAME="secure_notes"
export DB_USER="root"
export DB_PASS=""
```

Ganti nilai `APP_KEY` dengan hasil dari langkah sebelumnya. Sesuaikan konfigurasi database jika berbeda.

Nilai default database pada `config.php` adalah:

| Variabel | Default |
|---|---|
| `DB_HOST` | `127.0.0.1` |
| `DB_NAME` | `secure_notes` |
| `DB_USER` | `root` |
| `DB_PASS` | kosong |

### 5. Jalankan aplikasi

Dari direktori proyek, jalankan:

```bash
php -S 127.0.0.1:8000
```

Buka alamat berikut pada browser:

```text
http://127.0.0.1:8000
```

PHP built-in server ditujukan untuk pengembangan dan pengujian lokal, bukan untuk deployment produksi.

### Catatan APP_KEY

Gunakan APP_KEY yang sama untuk membaca data yang sudah dienkripsi. Jika APP_KEY hilang atau berubah, data lama tidak dapat diverifikasi dan didekripsi menggunakan key baru. Simpan key dengan aman dan jangan mengunggahnya ke GitHub.

## Pengujian

Gunakan skenario berikut untuk memeriksa aplikasi:

| No. | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | Menambahkan catatan | Catatan tersimpan dan muncul pada daftar. |
| 2 | Membaca catatan | Data diverifikasi dan ditampilkan sebagai plaintext. |
| 3 | Mengubah catatan | Perubahan tersimpan dan dapat dibaca kembali. |
| 4 | Menghapus catatan | Catatan terhapus dari aplikasi dan database. |
| 5 | Memeriksa tabel `notes` | Judul dan isi tersimpan sebagai ciphertext Base64, bukan teks asli. |
| 6 | Mengubah ciphertext secara manual | Verifikasi HMAC gagal dan dekripsi ditolak. |
| 7 | Menggunakan APP_KEY berbeda | Verifikasi integritas gagal. |

Untuk memeriksa penyimpanan ciphertext, buka database `secure_notes`, tabel `notes`, lalu periksa kolom `title_encrypted` dan `content_encrypted`.

## Catatan Keamanan

Proyek ini dibuat untuk pembelajaran dan demonstrasi konsep Stream XOR serta pemeriksaan integritas menggunakan HMAC-SHA256. Implementasi ini bersifat edukatif dan bukan pengganti algoritma enkripsi terstandarisasi yang telah diaudit untuk penggunaan produksi.

Untuk aplikasi produksi, gunakan skema authenticated encryption (AEAD) yang telah teruji, misalnya XChaCha20-Poly1305 melalui libsodium. Simpan APP_KEY secara rahasia dan terpisah dari source code serta database.

## Repository

[https://github.com/deladwiamandar/secure_note](https://github.com/deladwiamandar/secure_note)
