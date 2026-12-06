# Secure Notes — CRUD PHP dengan Stream XOR

Aplikasi web sederhana untuk demonstrasi operasi **Create, Read, Update, Delete (CRUD)** pada MySQL dengan enkripsi simetris berbasis **Stream XOR**.

## 1. Teknologi

- Xampp
- Php
- MySQL
- Visual Studio

## 2. Fitur

1. **Create** — pengguna memasukkan judul dan isi catatan. PHP mengenkripsi keduanya sebelum INSERT ke database.
2. **Read** — aplikasi mengambil ciphertext dari MySQL, memverifikasi tag HMAC, lalu mendekripsi data untuk ditampilkan.
3. **Update** — data lama diganti dengan hasil enkripsi terbaru sebelum UPDATE.
4. **Delete** — catatan dihapus berdasarkan ID menggunakan prepared statement.

Judul dan isi catatan sama-sama disimpan dalam bentuk terenkripsi. Database tidak menyimpan plaintext catatan.

## 3. Struktur folder

```text
secure_notes_php/
├── assets/
│   └── style.css
├── config.php
├── Crypto.php
├── index.php
├── database.sql
├── .env.example
├── .gitignore
└── README.md
```

## 4. Cara kerja algoritma Stream XOR

Aplikasi menggunakan alur berikut:

1. PHP membuat **nonce acak 16 byte** untuk setiap proses enkripsi.
2. Master key 32 byte diturunkan menjadi dua kunci terpisah menggunakan HMAC-SHA256: kunci enkripsi dan kunci autentikasi.
3. Keystream dibuat per blok 32 byte dengan HMAC-SHA256 dari `nonce || counter`.
4. Plaintext di-XOR dengan keystream:

   `Ciphertext = Plaintext XOR Keystream`

5. Aplikasi membuat tag integritas:

   `Tag = HMAC-SHA256(nonce || ciphertext, MAC_Key)`

6. Data yang disimpan ke database adalah Base64 dari gabungan:

   `Nonce || Tag || Ciphertext`

Pada proses dekripsi, aplikasi memisahkan nonce, tag, dan ciphertext. Tag diverifikasi terlebih dahulu menggunakan `hash_equals()`. Jika valid, keystream dibuat kembali dan operasi XOR dilakukan untuk memperoleh plaintext.

**Mengapa nonce harus berbeda?** Nonce acak membuat keystream berbeda untuk setiap enkripsi, sehingga penggunaan key yang sama tidak otomatis menghasilkan keystream yang sama.

## 5. Instalasi dan konfigurasi

### A. Siapkan server lokal

Jalankan Apache dan MySQL melalui XAMPP.

Salin folder `secure_notes_php` ke direktori XAMPP:

`C:\xampp\htdocs\secure_notes_php`

### B. Import database

1. Buka `http://localhost/phpmyadmin`.
2. Pilih menu **Import**.
3. Pilih file `database.sql`.
4. Klik **Import/Go**.

Database `secure_notes` dan tabel `notes` akan dibuat.


### C. Atur konfigurasi database dan kunci

Buat kunci aplikasi sepanjang 32 byte (64 karakter hexadecimal) melalui terminal PowerShell:


> & "C:\xampp\php\php.exe" -r "echo bin2hex(random_bytes(32)), PHP_EOL;"


Salin hasilnya. 

Atur environment variable sebelum menjalankan PHP:

**Windows PowerShell:**
```powershell
$env:DB_HOST="127.0.0.1"
$env:DB_NAME="secure_notes"
$env:DB_USER="root"
$env:DB_PASS=""
$env:APP_KEY="096c760cf4de0d4dd61f5f842e39f111b9f558f952f9f61f31ee2484c7cd7ceb."
php -S 127.0.0.1:8000
```

Jika menggunakan XAMPP, cara termudah untuk pengujian adalah mengatur environment variable pada konfigurasi server/terminal yang menjalankan Apache. Pastikan environment variable `APP_KEY` tersedia untuk proses PHP.

Pengaturan default database pada `config.php` adalah host `127.0.0.1`, database `secure_notes`, user `root`, dan password kosong. Ubah sesuai konfigurasi MySQL masing-masing.

### D. Jalankan aplikasi

Jika memakai PHP built-in server, buka:

`http://127.0.0.1:8000`


## 6. Pengujian aplikasi

Lakukan pengujian berikut:

| No. | Pengujian | Hasil yang diharapkan |
|---|---|---|
| 1 | Tambah catatan | Data tersimpan dan muncul di daftar |
| 2 | Baca catatan | Isi tampil sebagai plaintext setelah dekripsi |
| 3 | Edit catatan | Perubahan tersimpan dan dapat dibaca |
| 4 | Hapus catatan | Data tidak lagi muncul |
| 5 | Periksa database | Kolom judul dan isi berisi ciphertext Base64, bukan teks asli |
| 6 | Ubah ciphertext di database | Aplikasi menolak dekripsi karena verifikasi HMAC gagal |

Untuk membuktikan enkripsi, buka phpMyAdmin → database `secure_notes` → tabel `notes` → **Browse**. Bandingkan isi kolom `title_encrypted` dan `content_encrypted` dengan teks yang dimasukkan pada aplikasi.

## 7. Penjelasan file program

- `config.php`: konfigurasi koneksi MySQL dan pembacaan environment variable.
- `Crypto.php`: implementasi pembentukan keystream, XOR, enkripsi, dekripsi, dan verifikasi integritas.
- `index.php`: antarmuka dan proses CRUD, termasuk validasi input, prepared statements, serta CSRF token.
- `database.sql`: dump struktur database MySQL.
- `assets/style.css`: tampilan antarmuka aplikasi.
- `.env.example`: contoh nama konfigurasi yang dibutuhkan.



Kunci enkripsi harus dijaga kerahasiaannya dan disimpan terpisah dari database. Jika kunci hilang, data lama tidak dapat didekripsi. Jika kunci diganti, catatan yang dienkripsi dengan kunci lama perlu didekripsi dan dienkripsi ulang terlebih dahulu.

## 9. Kesimpulan

Aplikasi Secure Notes menunjukkan penerapan kriptografi simetris Stream XOR pada operasi CRUD MySQL. Proses enkripsi dilakukan sebelum data disimpan dan proses dekripsi dilakukan saat data dibaca. Dengan demikian, data catatan yang tersimpan pada database berada dalam bentuk ciphertext.
