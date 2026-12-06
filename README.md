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

## Implementasi Kriptografi (`Crypto.php`)

Implementasi enkripsi dan dekripsi berada pada kelas `StreamXorCrypto` di `Crypto.php`. Kode berikut memperlihatkan bagian utama yang membentuk keystream, mengenkripsi plaintext, memverifikasi integritas, dan mendekripsi ciphertext.

### 1. Validasi dan pemisahan kunci

`APP_KEY` harus berupa 64 karakter heksadesimal (32 byte). Master key diturunkan menjadi dua kunci berbeda: satu untuk pembangkitan keystream dan satu untuk autentikasi data.

```php
public function __construct(string $masterKeyHex) {
    if (!preg_match('/^[a-fA-F0-9]{64}$/', $masterKeyHex)) {
        throw new RuntimeException('APP_KEY harus berupa 64 karakter hexadecimal (32 byte).');
    }

    $masterKey = hex2bin($masterKeyHex);
    if ($masterKey === false) {
        throw new RuntimeException('APP_KEY tidak valid.');
    }

    // Key separation: satu master key diturunkan menjadi dua kunci berbeda.
    $this->encKey = hash_hmac('sha256', 'secure-notes-encryption', $masterKey, true);
    $this->macKey = hash_hmac('sha256', 'secure-notes-authentication', $masterKey, true);
}
```

### 2. Pembangkitan keystream

Fungsi `makeKeystream()` menghasilkan blok keystream 32 byte menggunakan HMAC-SHA256 dari nonce dan counter. Blok-blok tersebut digabungkan hingga panjangnya mencukupi plaintext atau ciphertext.

```php
private function makeKeystream(string $nonce, int $length): string {
    $stream = '';
    $counter = 0;
    while (strlen($stream) < $length) {
        // Setiap blok keystream berukuran 32 byte.
        $stream .= hash_hmac('sha256', $nonce . pack('N', $counter), $this->encKey, true);
        $counter++;
    }

    return substr($stream, 0, $length);
}
```

### 3. Proses enkripsi

Fungsi `encrypt()` membuat nonce acak 16 byte, membangkitkan keystream, lalu melakukan operasi XOR antara plaintext dan keystream. HMAC-SHA256 dihitung dari nonce dan ciphertext. Hasil akhirnya disusun sebagai `Nonce || Tag || Ciphertext` dan diubah ke Base64.

```php
public function encrypt(string $plaintext): string {
    $nonce = random_bytes(16); // nonce baru untuk setiap enkripsi
    $keystream = $this->makeKeystream($nonce, strlen($plaintext));
    $ciphertext = $plaintext ^ $keystream;

    // Tag autentikasi mengikat nonce dan ciphertext.
    $tag = hash_hmac('sha256', $nonce . $ciphertext, $this->macKey, true);

    // Format biner: nonce (16 byte) || tag (32 byte) || ciphertext.
    return base64_encode($nonce . $tag . $ciphertext);
}
```

### 4. Proses dekripsi dan verifikasi integritas

Fungsi `decrypt()` mendekode Base64, memisahkan nonce, tag, dan ciphertext, lalu menghitung ulang tag HMAC. `hash_equals()` membandingkan tag secara aman. Operasi XOR hanya dilakukan setelah verifikasi berhasil.

```php
public function decrypt(string $encoded): string {
    $payload = base64_decode($encoded, true);
    if ($payload === false || strlen($payload) < 48) {
        throw new RuntimeException('Data terenkripsi tidak valid atau rusak.');
    }

    $nonce = substr($payload, 0, 16);
    $tag = substr($payload, 16, 32);
    $ciphertext = substr($payload, 48);

    $expectedTag = hash_hmac('sha256', $nonce . $ciphertext, $this->macKey, true);
    if (!hash_equals($expectedTag, $tag)) {
        throw new RuntimeException('Verifikasi integritas gagal. Data mungkin telah diubah atau kunci salah.');
    }

    $keystream = $this->makeKeystream($nonce, strlen($ciphertext));
    return $ciphertext ^ $keystream;
}
```

### Ringkasan format data

```text
Keystream block = HMAC-SHA256(Encryption Key, Nonce || Counter)
Ciphertext      = Plaintext XOR Keystream
Tag             = HMAC-SHA256(Authentication Key, Nonce || Ciphertext)
Storage         = Base64(Nonce || Tag || Ciphertext)
```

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

## Pengujian

Pengujian berikut memeriksa fungsi CRUD, penyimpanan ciphertext, dan mekanisme verifikasi integritas. Setiap skenario dilengkapi prosedur, hasil yang diharapkan, dan referensi screenshot.

### 1. Create — menambahkan catatan

**Prosedur:** masukkan judul dan isi catatan melalui formulir, kemudian simpan.

**Hasil yang diharapkan:** catatan berhasil disimpan dan muncul pada daftar.

![Pengujian Create](screenshots/01-test-create.png)

### 2. Read — membaca catatan

**Prosedur:** buka catatan yang telah tersimpan.

**Hasil yang diharapkan:** data ditampilkan sebagai plaintext setelah verifikasi HMAC dan dekripsi berhasil.

![Pengujian Read](screenshots/02-test-read.png)

### 3. Update — mengubah catatan

**Prosedur:** ubah judul atau isi catatan, kemudian simpan perubahan.

**Hasil yang diharapkan:** perubahan tersimpan dan data terbaru dapat dibaca kembali.

![Pengujian Update](screenshots/03-test-update.png)

### 4. Delete — menghapus catatan

**Prosedur:** hapus salah satu catatan melalui aplikasi.

**Hasil yang diharapkan:** catatan tidak lagi muncul pada daftar dan record terkait terhapus dari database.

![Pengujian Delete](screenshots/04-test-delete.png)

### 5. Pemeriksaan ciphertext pada database

**Prosedur:** periksa kolom `title_encrypted` dan `content_encrypted` pada tabel `notes`.

**Hasil yang diharapkan:** database menyimpan ciphertext Base64, bukan judul dan isi dalam bentuk plaintext.

![Penyimpanan ciphertext pada database](screenshots/05-database-ciphertext.png)

### 6. Pengujian integritas ciphertext

**Prosedur:** ubah nilai ciphertext secara manual pada database, kemudian coba baca catatan terkait.

**Hasil yang diharapkan:** verifikasi HMAC gagal dan proses dekripsi ditolak.

![Pengujian ciphertext yang diubah](screenshots/06-test-tampered-ciphertext.png)

### 7. Pengujian APP_KEY berbeda

**Prosedur:** jalankan aplikasi dengan APP_KEY yang berbeda dari kunci yang digunakan saat enkripsi, kemudian coba baca catatan tersebut.

**Hasil yang diharapkan:** verifikasi integritas gagal dan data tidak berhasil didekripsi.

![Pengujian APP_KEY berbeda](screenshots/07-test-wrong-app-key.png)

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
│   ├── 01-test-create.png
│   ├── 02-test-read.png
│   ├── 03-test-update.png
│   ├── 04-test-delete.png
│   ├── 05-database-ciphertext.png
│   ├── 06-test-tampered-ciphertext.png
│   └── 07-test-wrong-app-key.png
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
| `screenshots/` | Dokumentasi visual dan bukti pengujian aplikasi. |

## Catatan Keamanan

Implementasi Stream XOR dan HMAC-SHA256 pada proyek ini ditujukan untuk pembelajaran konsep enkripsi dan verifikasi integritas. Implementasi ini bersifat edukatif dan bukan pengganti algoritma enkripsi terstandardisasi yang telah diaudit untuk penggunaan produksi.

Untuk aplikasi produksi, gunakan skema authenticated encryption (AEAD) yang telah teruji, misalnya XChaCha20-Poly1305 melalui libsodium. Simpan APP_KEY secara rahasia dan terpisah dari source code serta database.
