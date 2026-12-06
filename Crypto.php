<?php
declare(strict_types=1);

/**
 * Implementasi edukasi Stream XOR.
 * Keystream dibuat per blok menggunakan HMAC-SHA256 dengan nonce + counter.
 * Enkripsi: ciphertext = plaintext XOR keystream.
 * Integritas: HMAC-SHA256 (encrypt-then-MAC) mendeteksi perubahan ciphertext.
 *
 * Catatan: untuk aplikasi produksi, utamakan algoritma AEAD teruji seperti
 * libsodium XChaCha20-Poly1305. Kode ini dibuat untuk demonstrasi tugas.
 */
final class StreamXorCrypto {
    private string $encKey;
    private string $macKey;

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

    public function encrypt(string $plaintext): string {
        $nonce = random_bytes(16); // nonce baru untuk setiap enkripsi
        $keystream = $this->makeKeystream($nonce, strlen($plaintext));
        $ciphertext = $plaintext ^ $keystream;

        // Tag autentikasi mengikat nonce dan ciphertext.
        $tag = hash_hmac('sha256', $nonce . $ciphertext, $this->macKey, true);

        // Format biner: nonce (16 byte) || tag (32 byte) || ciphertext.
        return base64_encode($nonce . $tag . $ciphertext);
    }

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
}
