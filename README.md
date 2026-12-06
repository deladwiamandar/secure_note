# Secure Notes --- CRUD PHP dengan Stream XOR

Aplikasi web sederhana untuk mengelola catatan menggunakan operasi
**Create, Read, Update, Delete (CRUD)** pada MySQL. Aplikasi menerapkan
enkripsi simetris berbasis **Stream XOR** dan verifikasi integritas
menggunakan **HMAC-SHA256**. Judul dan isi catatan dienkripsi sebelum
disimpan ke database, kemudian diverifikasi sebelum didekripsi dan
ditampilkan.

## 1. Teknologi yang Digunakan

-   PHP
-   MySQL
-   XAMPP
-   HTML dan CSS
-   PDO untuk koneksi database
-   Stream XOR untuk enkripsi dan dekripsi
-   HMAC-SHA256 untuk pembentukan keystream dan autentikasi data
-   Base64 untuk merepresentasikan data biner sebagai teks

## 2. Fitur Aplikasi

1.  **Create** --- Menambahkan catatan. Judul dan isi dienkripsi sebelum
    disimpan.
2.  **Read** --- Mengambil catatan, memverifikasi tag HMAC, lalu
    mendekripsi data untuk ditampilkan.
3.  **Update** --- Memperbarui catatan dengan mengenkripsi kembali judul
    dan isi yang baru.
4.  **Delete** --- Menghapus catatan berdasarkan ID.
5.  **Integrity Verification** --- Menolak proses dekripsi jika
    verifikasi tag gagal.

Data judul dan isi catatan disimpan sebagai ciphertext. Database tidak
menyimpan plaintext kedua bagian tersebut.

## 3. Cara Kerja Enkripsi dan Dekripsi

Aplikasi menggunakan Stream XOR. Plaintext digabungkan dengan keystream
melalui operasi XOR untuk menghasilkan ciphertext.

### Proses Enkripsi

1.  Pengguna memasukkan judul dan isi catatan.
2.  Aplikasi membuat nonce acak sepanjang 16 byte.
3.  Master key sepanjang 32 byte diturunkan menjadi dua kunci: kunci
    enkripsi dan kunci autentikasi.
4.  HMAC-SHA256 membentuk keystream per blok 32 byte berdasarkan nonce
    dan counter.
5.  Plaintext di-XOR dengan keystream untuk menghasilkan ciphertext.
6.  HMAC-SHA256 menghasilkan tag autentikasi dari nonce dan ciphertext.
7.  Nonce, tag, dan ciphertext digabungkan, kemudian di-encode
    menggunakan Base64 sebelum disimpan.

Rumus inti:

`Ciphertext = Plaintext XOR Keystream`

`Tag = HMAC-SHA256(Nonce || Ciphertext, Authentication Key)`

### Proses Dekripsi

1.  Aplikasi mengambil data terenkripsi dari database.
2.  Data Base64 di-decode dan dipisahkan menjadi nonce, tag, serta
    ciphertext.
3.  Aplikasi menghitung ulang tag autentikasi.
4.  Tag dibandingkan menggunakan `hash_equals()`.
5.  Jika tag valid, aplikasi membentuk kembali keystream dan melakukan
    operasi XOR untuk memperoleh plaintext.
6.  Jika tag tidak valid, proses dekripsi ditolak dan aplikasi
    menampilkan pesan kegagalan verifikasi integritas.

**Format data yang disimpan:**

`Base64(Nonce || Tag || Ciphertext)`

Nonce dibuat secara acak untuk setiap proses enkripsi. Nonce bukan
secret key dan tidak perlu dirahasiakan.

## 4. Struktur Database

Database yang digunakan bernama `secure_notes` dengan tabel utama
`notes`.

  Kolom                 Keterangan
  --------------------- ----------------------------------------
  `id`                  ID unik catatan
  `title_encrypted`     Judul catatan dalam bentuk terenkripsi
  `content_encrypted`   Isi catatan dalam bentuk terenkripsi
  `created_at`          Waktu catatan dibuat
  `updated_at`          Waktu catatan diperbarui

Struktur database tersedia pada file `database.sql`. Kolom judul dan isi
menyimpan data terenkripsi dalam format Base64.

## 5. Struktur Folder Proyek

``` text
secure_notes_php/
├── assets/
│   └── style.css
├── Crypto.php
├── config.php
├── index.php
├── database.sql
├── .env.example
├── .gitignore
├── PANDUAN_PENGGUNA.md
└── README.md
```

Keterangan file utama:

-   `index.php` --- Antarmuka aplikasi dan proses CRUD.
-   `Crypto.php` --- Fungsi pembentukan keystream, enkripsi, dekripsi,
    dan verifikasi integritas.
-   `config.php` --- Konfigurasi koneksi MySQL dan pembacaan environment
    variable.
-   `database.sql` --- Struktur database dan tabel.
-   `assets/style.css` --- Pengaturan tampilan aplikasi.
-   `PANDUAN_PENGGUNA.md` --- Panduan penggunaan aplikasi.

## 6. Persiapan Sebelum Menjalankan Aplikasi

Pastikan XAMPP, PHP, MySQL, dan browser sudah tersedia.

### A. Menyiapkan server lokal

Jalankan MySQL melalui XAMPP. Letakkan folder proyek pada:

`C:\xampp\htdocs\secure_notes_php`

### B. Import database

1.  Buka `http://localhost/phpmyadmin`.
2.  Pilih menu **Import**.
3.  Pilih file `database.sql` dari folder proyek.
4.  Jalankan proses import.

Database `secure_notes` dan tabel `notes` akan dibuat.

### C. Membuat dan mengatur APP_KEY

Buat master key sepanjang 32 byte (64 karakter hexadecimal) melalui
PowerShell:

``` powershell
& "C:\xampp\php\php.exe" -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Salin hasilnya dan simpan secara rahasia. Sebelum menjalankan PHP
built-in server, atur environment variable pada sesi PowerShell yang
sama:

``` powershell
$env:APP_KEY = "ISI_DENGAN_KEY_64_KARAKTER_HEX"
```

Ganti placeholder dengan key yang dihasilkan sendiri. Jangan memasukkan
key asli ke README, source code, atau repository GitHub.

Konfigurasi database default pada `config.php` adalah:

  Pengaturan   Nilai default
  ------------ ----------------
  Host         `127.0.0.1`
  Database     `secure_notes`
  Username     `root`
  Password     kosong

Sesuaikan jika konfigurasi MySQL lokal berbeda. File `.env.example`
hanya berisi contoh variabel; aplikasi membaca environment variable
melalui `getenv()` dan tidak otomatis memuat file `.env`.

### D. Menjalankan aplikasi

Jalankan perintah berikut pada PowerShell:

``` powershell
& "C:\xampp\php\php.exe" -S 127.0.0.1:8000 -t "C:\xampp\htdocs\secure_notes_php"
```

Kemudian buka browser dan akses:

`http://127.0.0.1:8000`

**Penting:** Gunakan APP_KEY yang sama untuk membaca data yang telah
dienkripsi. Jika key hilang atau berubah, data lama tidak dapat
diverifikasi dan didekripsi menggunakan key baru.

## 7. Pengujian Aplikasi

Pengujian dilakukan untuk memeriksa fungsi CRUD, penyimpanan ciphertext,
dan verifikasi integritas.

  -----------------------------------------------------------------------
  No.                     Skenario Pengujian      Hasil yang diharapkan
  ----------------------- ----------------------- -----------------------
  1                       Menambahkan catatan     Catatan tersimpan dan
                                                  muncul pada daftar

  2                       Membaca catatan         Data berhasil
                                                  diverifikasi dan
                                                  ditampilkan

  3                       Mengubah catatan        Perubahan tersimpan dan
                                                  dapat dibaca kembali

  4                       Menghapus catatan       Catatan terhapus dari
                                                  aplikasi dan database

  5                       Memeriksa database      Judul dan isi tersimpan
                                                  sebagai ciphertext
                                                  Base64

  6                       Mengubah ciphertext     Verifikasi HMAC gagal
                          secara manual           dan dekripsi ditolak

  7                       Menggunakan APP_KEY     Verifikasi integritas
                          yang salah              gagal
  -----------------------------------------------------------------------

Untuk memeriksa hasil enkripsi, buka phpMyAdmin → database
`secure_notes` → tabel `notes`. Periksa kolom `title_encrypted` dan
`content_encrypted`; nilainya seharusnya tidak sama dengan teks asli
yang dimasukkan melalui aplikasi.

## 8. Dokumentasi Screenshot

Simpan hasil capture aplikasi pada folder `assets/screenshots/`.
Screenshot berikut dapat digunakan sebagai bukti implementasi dan
pengujian:

  Nama file                      Bukti yang ditampilkan
  ------------------------------ --------------------------------------
  `01-tampilan-utama.png`        Halaman utama dan daftar catatan
  `02-tambah-catatan.png`        Form penambahan catatan
  `03-baca-catatan.png`          Catatan berhasil dibaca
  `04-edit-catatan.png`          Proses perubahan catatan
  `05-hapus-catatan.png`         Proses penghapusan catatan
  `06-database-ciphertext.png`   Data terenkripsi pada phpMyAdmin
  `07-uji-manipulasi-data.png`   Perubahan ciphertext untuk pengujian
  `08-verifikasi-gagal.png`      Pesan verifikasi integritas gagal

Setelah screenshot tersedia, tampilkan di README dengan format Markdown,
misalnya:

``` markdown
![Tampilan utama aplikasi](assets/screenshots/01-tampilan-utama.png)
```

Pastikan screenshot tidak menampilkan APP_KEY, password, atau informasi
rahasia lainnya. Gunakan data percobaan untuk dokumentasi.

## 9. Catatan Keamanan

Aplikasi ini dibuat untuk pembelajaran dan demonstrasi konsep
kriptografi. Konstruksi Stream XOR dan HMAC-SHA256 pada proyek ini
merupakan implementasi edukatif, bukan pengganti algoritma enkripsi
terstandarisasi yang telah diaudit untuk penggunaan produksi.

Untuk aplikasi produksi, gunakan skema authenticated encryption (AEAD)
yang telah teruji, misalnya XChaCha20-Poly1305 melalui libsodium.
APP_KEY harus disimpan secara rahasia dan terpisah dari source code
serta database.

## 10. Kesimpulan

Secure Notes PHP mendemonstrasikan penerapan Stream XOR pada operasi
CRUD menggunakan PHP dan MySQL. Judul dan isi catatan dienkripsi sebelum
disimpan ke database. Pada saat pembacaan, aplikasi memverifikasi tag
HMAC-SHA256 terlebih dahulu dan hanya melakukan dekripsi jika verifikasi
berhasil. Dengan demikian, proyek ini memperlihatkan penerapan enkripsi
dan pemeriksaan integritas data dalam aplikasi web sederhana.

------------------------------------------------------------------------

**Repository:** [Secure Notes
PHP](https://github.com/deladwiamandar/secure_note)
