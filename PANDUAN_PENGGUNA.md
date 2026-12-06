# PANDUAN PENGGUNAAN APLIKASI SECURE NOTES
## Implementasi CRUD MySQL dengan Kriptografi Simetris Stream XOR

Dokumen ini menjelaskan cara menggunakan aplikasi Secure Notes setelah aplikasi berhasil dipasang dan dijalankan. Panduan ini ditujukan untuk pengguna maupun dosen yang ingin menguji fitur aplikasi.

---

## 1. Mengenal Aplikasi

**Secure Notes** adalah aplikasi web sederhana untuk menyimpan dan mengelola catatan. Aplikasi menyediakan empat operasi utama database, yaitu Create, Read, Update, dan Delete (CRUD).

Hal yang membedakan aplikasi ini dari aplikasi catatan biasa adalah penggunaan kriptografi simetris Stream XOR. Judul dan isi catatan dienkripsi oleh PHP sebelum disimpan ke database MySQL. Ketika catatan ditampilkan kembali, aplikasi memverifikasi integritas data kemudian mendekripsinya agar dapat dibaca pengguna.

### Tujuan aplikasi
- Mempraktikkan operasi CRUD pada database MySQL.
- Mempraktikkan proses enkripsi dan dekripsi menggunakan Stream XOR.
- Menunjukkan perbedaan plaintext dan ciphertext.
- Menunjukkan bahwa data yang disimpan di database tidak berupa teks asli.

## 2. Persiapan Sebelum Menggunakan Aplikasi

Pastikan langkah instalasi pada `README.md` sudah dilakukan:
1. Apache dan MySQL sudah aktif.
2. Database `secure_notes` dan tabel `notes` sudah dibuat dengan mengimpor `database.sql`.
3. Konfigurasi koneksi database sudah sesuai.
4. Environment variable `APP_KEY` sudah diatur dengan kunci 32 byte atau 64 karakter hexadecimal.
5. Aplikasi sudah dijalankan melalui PHP built-in server atau Apache XAMPP.

Buka aplikasi melalui browser:
- PHP built-in server: `http://127.0.0.1:8000`
- XAMPP Apache: `http://localhost/secure_notes_php`

## 3. Mengenal Tampilan Aplikasi

Halaman utama terdiri dari beberapa bagian:

| Bagian | Keterangan |
|---|---|
| Header Secure Notes | Identitas aplikasi dan teknologi yang digunakan |
| Form Buat Catatan | Formulir untuk memasukkan judul dan isi catatan |
| Tombol Enkripsi & Simpan | Mengirim data untuk dienkripsi dan disimpan |
| Daftar Catatan | Menampilkan catatan yang berhasil dibaca dan didekripsi |
| Tombol Edit | Membuka catatan pada formulir untuk diperbarui |
| Tombol Hapus | Menghapus catatan dari database |
| Informasi Proses Kriptografi | Ringkasan alur plaintext, Stream XOR, dan ciphertext |

## 4. Menggunakan Fitur Create (Menambahkan Catatan)

Fitur Create digunakan untuk menambahkan catatan baru.

Langkah-langkah:
1. Pada halaman utama, cari bagian **Buat Catatan**.
2. Isi kolom **Judul Catatan**, misalnya `Catatan Kuliah Kriptografi`.
3. Isi kolom **Isi Catatan**, misalnya `Kriptografi digunakan untuk menjaga kerahasiaan informasi`.
4. Klik tombol **Enkripsi & Simpan**.
5. Aplikasi memproses data dan menampilkan pemberitahuan bahwa catatan berhasil dibuat dan dienkripsi.
6. Catatan baru akan muncul pada bagian **Daftar Catatan**.

**Proses di balik layar:** PHP menerima plaintext dari formulir, membuat nonce acak, membangkitkan keystream, melakukan operasi XOR, membuat tag HMAC, kemudian menyimpan hasil terenkripsi ke MySQL.

## 5. Menggunakan Fitur Read (Membaca Catatan)

Fitur Read digunakan untuk melihat catatan yang tersimpan.

Langkah-langkah:
1. Lihat bagian **Daftar Catatan** pada halaman utama.
2. Pilih catatan yang ingin dibaca.
3. Judul dan isi catatan akan ditampilkan dalam bentuk teks yang dapat dibaca.

**Proses di balik layar:** aplikasi mengambil data terenkripsi dari MySQL. PHP memisahkan nonce, tag autentikasi, dan ciphertext. Aplikasi memverifikasi tag HMAC terlebih dahulu. Jika verifikasi berhasil, PHP membangkitkan kembali keystream dan melakukan XOR untuk memperoleh plaintext. Jika verifikasi gagal, data tidak ditampilkan sebagai hasil dekripsi.

## 6. Menggunakan Fitur Update (Mengubah Catatan)

Fitur Update digunakan untuk memperbarui judul atau isi catatan.

Langkah-langkah:
1. Pada kartu catatan yang ingin diubah, klik tombol **Edit**.
2. Data catatan akan dimuat kembali ke formulir.
3. Ubah judul atau isi sesuai kebutuhan.
4. Klik **Simpan Perubahan**.
5. Aplikasi mengenkripsi ulang data yang telah diperbarui dan menyimpannya ke database.
6. Catatan yang tampil pada daftar merupakan versi terbaru.

**Proses di balik layar:** PHP mengenkripsi judul dan isi terbaru menggunakan nonce baru, kemudian menjalankan perintah SQL `UPDATE`.

## 7. Menggunakan Fitur Delete (Menghapus Catatan)

Fitur Delete digunakan untuk menghapus catatan yang tidak lagi diperlukan.

Langkah-langkah:
1. Cari kartu catatan yang ingin dihapus.
2. Klik tombol **Hapus**.
3. Konfirmasi penghapusan pada kotak dialog browser.
4. Jika dikonfirmasi, catatan dihapus dari tabel `notes`.
5. Catatan tidak lagi muncul pada daftar.

Jika pengguna membatalkan konfirmasi, penghapusan tidak dilakukan.

## 8. Memahami Proses Enkripsi dan Dekripsi Stream XOR

### A. Enkripsi

Misalnya pengguna memasukkan plaintext:

`Belajar Kriptografi`

Aplikasi menjalankan proses berikut:
1. Membuat nonce acak sepanjang 16 byte.
2. Menghasilkan keystream menggunakan HMAC-SHA256 dan counter.
3. Mengubah plaintext menjadi ciphertext melalui operasi XOR.

Rumus dasar:

`Ciphertext = Plaintext XOR Keystream`

4. Menghasilkan tag autentikasi HMAC-SHA256 untuk mendeteksi perubahan data.
5. Menggabungkan nonce, tag, dan ciphertext, kemudian mengubahnya menjadi Base64.
6. Menyimpan hasil tersebut ke database.

### B. Dekripsi

Ketika catatan dibaca:
1. Aplikasi mengambil data Base64 dari database.
2. Data dipisahkan menjadi nonce, tag, dan ciphertext.
3. Tag autentikasi dihitung ulang dan dibandingkan.
4. Jika tag valid, keystream dibangkitkan kembali.
5. Ciphertext di-XOR dengan keystream.
6. Hasilnya adalah plaintext yang ditampilkan pada halaman aplikasi.

Rumus dasar:

`Plaintext = Ciphertext XOR Keystream`

Operasi XOR dapat mengembalikan plaintext karena sifat dasar XOR: jika suatu data di-XOR dua kali dengan keystream yang sama, data awal akan diperoleh kembali.

### C. Fungsi nonce dan HMAC

- **Nonce:** nilai acak yang digunakan untuk membuat keystream berbeda pada setiap proses enkripsi.
- **HMAC-SHA256:** digunakan untuk membuat dan memeriksa tag autentikasi agar perubahan ciphertext dapat dideteksi.
- **Kunci enkripsi dan kunci autentikasi:** diturunkan secara terpisah dari master key aplikasi.

## 9. Membuktikan Data Tersimpan dalam Bentuk Ciphertext

Pengujian ini penting untuk menunjukkan bahwa aplikasi benar-benar menerapkan enkripsi sebelum penyimpanan.

Langkah-langkah:
1. Buat catatan dengan judul dan isi yang mudah dikenali, misalnya judul `UJI KRIPTOGRAFI` dan isi `Ini adalah data rahasia`.
2. Pastikan catatan muncul pada halaman aplikasi.
3. Buka phpMyAdmin.
4. Pilih database `secure_notes`.
5. Buka tabel `notes`, lalu pilih menu **Browse/Jelajahi**.
6. Perhatikan kolom `title_encrypted` dan `content_encrypted`.
7. Bandingkan nilainya dengan teks asli yang dimasukkan.

**Hasil yang diharapkan:** nilai pada kolom `title_encrypted` dan `content_encrypted` berupa string Base64 yang tidak menampilkan teks asli. Ketika dibaca melalui aplikasi, teks asli dapat ditampilkan kembali setelah proses verifikasi dan dekripsi berhasil.

Catatan: Base64 hanya merupakan format representasi data biner, bukan metode enkripsi. Keamanan kerahasiaan berasal dari proses Stream XOR dan kunci rahasia aplikasi.

## 10. Skenario Pengujian

Gunakan tabel berikut sebagai lembar pengujian:

| No. | Skenario | Langkah pengujian | Hasil yang diharapkan |
|---|---|---|---|
| 1 | Create | Tambahkan catatan baru | Catatan tersimpan dan tampil |
| 2 | Read | Buka halaman daftar catatan | Catatan tampil sebagai plaintext |
| 3 | Update | Edit judul atau isi catatan | Perubahan tersimpan dan tampil |
| 4 | Delete | Hapus salah satu catatan | Catatan hilang dari daftar |
| 5 | Pemeriksaan database | Lihat tabel `notes` di phpMyAdmin | Kolom terenkripsi tidak berisi teks asli |
| 6 | Integritas data | Ubah karakter pada ciphertext secara manual di database | Verifikasi HMAC gagal dan data tidak berhasil didekripsi |

Untuk pengujian nomor 6, lakukan pada data percobaan saja. Setelah pengujian, hapus data percobaan yang rusak dan buat catatan baru.

## 11. Kesimpulan Penggunaan

Secure Notes mengintegrasikan operasi CRUD MySQL dengan kriptografi simetris Stream XOR. Pengguna dapat menambah, membaca, memperbarui, dan menghapus catatan melalui antarmuka web. Data judul dan isi dienkripsi sebelum disimpan. Pada saat pembacaan, data diverifikasi integritasnya dan didekripsi agar dapat ditampilkan kembali.

Dengan demikian, aplikasi memperlihatkan penerapan proses enkripsi dan dekripsi dalam pengelolaan data pada database MySQL.

---

**Catatan untuk demonstrasi:** Jangan menghapus atau mengganti `APP_KEY` setelah membuat catatan. Data yang sudah dienkripsi dengan kunci lama tidak dapat didekripsi menggunakan kunci yang berbeda. Kunci aplikasi harus disimpan secara rahasia dan tidak disertakan dalam repository publik.
