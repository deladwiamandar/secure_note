# Secure Notes PHP

**Implementasi Stream XOR dan HMAC-SHA256 menggunakan PHP & MySQL**

Secure Notes PHP adalah aplikasi web sederhana untuk mengelola catatan
pribadi dengan operasi CRUD. Catatan dienkripsi sebelum disimpan ke
database dan diverifikasi sebelum ditampilkan kembali.

## Fitur

-   **Create, Read, Update, Delete (CRUD)** untuk catatan.
-   Enkripsi judul dan isi catatan menggunakan Stream XOR.
-   Nonce acak 16 byte untuk setiap proses enkripsi.
-   HMAC-SHA256 untuk pembentukan keystream dan verifikasi integritas.
-   Data disimpan sebagai Base64 dari gabungan nonce, tag autentikasi,
    dan ciphertext.
-   Verifikasi tag menggunakan `hash_equals()` sebelum dekripsi.

## Teknologi

-   PHP
-   MySQL
-   XAMPP
-   PDO
-   HTML dan CSS

## Cara Kerja Kriptografi

1.  Aplikasi membuat nonce acak.
2.  Master key diturunkan menjadi kunci enkripsi dan kunci autentikasi.
3.  HMAC-SHA256 membentuk keystream berdasarkan nonce dan counter.
4.  Plaintext dienkripsi dengan operasi XOR:
    `Ciphertext = Plaintext XOR Keystream`.
5.  HMAC-SHA256 menghasilkan tag autentikasi untuk nonce dan ciphertext.
6.  Saat data dibaca, tag diverifikasi terlebih dahulu. Dekripsi hanya
    dilakukan jika verifikasi berhasil.

Format penyimpanan: `Base64(Nonce || Tag || Ciphertext)`.

## Struktur Proyek

``` text
secure_notes_php/
├── assets/
│   ├── style.css
│   └── screenshots/
├── Crypto.php
├── config.php
├── index.php
├── database.sql
├── .env.example
├── .gitignore
├── PANDUAN_PENGGUNA.md
└── README.md
```

  File                    Keterangan
  ----------------------- -------------------------------------------
  `index.php`             Antarmuka dan proses CRUD
  `Crypto.php`            Fungsi enkripsi, dekripsi, dan verifikasi
  `config.php`            Konfigurasi database dan APP_KEY
  `database.sql`          Struktur database
  `PANDUAN_PENGGUNA.md`   Panduan penggunaan

## Instalasi dan Menjalankan

1.  Jalankan Apache dan MySQL melalui XAMPP.

2.  Letakkan folder proyek di `C:\xampp\htdocs\secure_notes_php`.

3.  Buka phpMyAdmin (`http://localhost/phpmyadmin`) dan import
    `database.sql`.

4.  Buat APP_KEY 32 byte (64 karakter hexadecimal):

    ``` powershell
    & "C:\xampp\php\php.exe" -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
    ```

5.  Atur APP_KEY pada sesi PowerShell yang digunakan untuk menjalankan
    server:

    ``` powershell
    $env:APP_KEY = "ISI_DENGAN_KEY_MILIKMU"
    ```

6.  Jalankan server:

    ``` powershell
    & "C:\xampp\php\php.exe" -S 127.0.0.1:8000 -t "C:\xampp\htdocs\secure_notes_php"
    ```

7.  Buka `http://127.0.0.1:8000` di browser.

Konfigurasi database default pada `config.php`: - Host: `127.0.0.1` -
Database: `secure_notes` - Username: `root` - Password: kosong

Sesuaikan jika konfigurasi MySQL lokal berbeda. `.env.example` hanya
contoh variabel; aplikasi membaca environment variable melalui
`getenv()` dan tidak otomatis memuat file `.env`.

> **Penting:** Simpan APP_KEY secara rahasia dan gunakan key yang sama
> untuk membaca data yang telah dienkripsi. Jika key hilang atau
> berubah, data lama tidak dapat diverifikasi dan didekripsi. Jangan
> unggah APP_KEY ke GitHub.

## Pengujian

  -----------------------------------------------------------------------
  Skenario                            Hasil yang diharapkan
  ----------------------------------- -----------------------------------
  Menambah catatan                    Catatan tersimpan dalam bentuk
                                      terenkripsi

  Membaca catatan                     Verifikasi berhasil dan plaintext
                                      ditampilkan

  Mengubah/menghapus catatan          Operasi CRUD berjalan

  Memeriksa database                  Judul dan isi tidak tersimpan
                                      sebagai plaintext

  Mengubah ciphertext atau memakai    Verifikasi integritas gagal dan
  key salah                           dekripsi ditolak
  -----------------------------------------------------------------------

## Dokumentasi Screenshot

Simpan hasil capture aplikasi pada `assets/screenshots/` dan gunakan
nama berikut:

  File                           Bukti
  ------------------------------ --------------------------------
  `01-tampilan-utama.png`        Halaman utama
  `02-tambah-catatan.png`        Form tambah catatan
  `03-baca-catatan.png`          Catatan berhasil dibaca
  `04-edit-catatan.png`          Proses edit
  `05-hapus-catatan.png`         Proses hapus
  `06-database-ciphertext.png`   Data terenkripsi di phpMyAdmin
  `07-uji-manipulasi-data.png`   Pengujian perubahan ciphertext
  `08-verifikasi-gagal.png`      Pesan verifikasi gagal

Tambahkan gambar di README setelah file screenshot tersedia, menggunakan
Markdown, misalnya:

``` markdown
![Tampilan utama](assets/screenshots/01-tampilan-utama.png)
```

## Catatan Keamanan

Implementasi ini ditujukan untuk pembelajaran. Stream XOR dan konstruksi
autentikasi pada proyek ini bukan pengganti algoritma enkripsi
terstandarisasi yang telah diaudit untuk penggunaan produksi. Untuk
aplikasi produksi, gunakan skema authenticated encryption (AEAD) yang
telah teruji, seperti XChaCha20-Poly1305 melalui libsodium.

------------------------------------------------------------------------

**Repository:** https://github.com/deladwiamandar/secure_note
