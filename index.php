<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Crypto.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect_home(): never {
    header('Location: index.php');
    exit;
}

$message = '';
$error = '';
$editNote = null;

try {
    if (APP_KEY_HEX === '') {
        throw new RuntimeException('APP_KEY belum diatur. Ikuti langkah konfigurasi pada README.md.');
    }
    $crypto = new StreamXorCrypto(APP_KEY_HEX);
    $pdo = db();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
            throw new RuntimeException('Permintaan tidak valid (CSRF token). Muat ulang halaman.');
        }

        $action = $_POST['action'] ?? '';

        if ($action === 'create' || $action === 'update') {
            $title = trim((string)($_POST['title'] ?? ''));
            $content = trim((string)($_POST['content'] ?? ''));

            if ($title === '' || $content === '') {
                throw new RuntimeException('Judul dan isi catatan wajib diisi.');
            }
            if (mb_strlen($title) > 150) {
                throw new RuntimeException('Judul maksimal 150 karakter.');
            }

            $encryptedTitle = $crypto->encrypt($title);
            $encryptedContent = $crypto->encrypt($content);

            if ($action === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO notes (title_encrypted, content_encrypted) VALUES (:title, :content)'
                );
                $stmt->execute(['title' => $encryptedTitle, 'content' => $encryptedContent]);
                $message = 'Catatan berhasil dibuat dan dienkripsi.';
            } else {
                $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
                if (!$id) {
                    throw new RuntimeException('ID catatan tidak valid.');
                }
                $stmt = $pdo->prepare(
                    'UPDATE notes SET title_encrypted = :title, content_encrypted = :content WHERE id = :id'
                );
                $stmt->execute(['title' => $encryptedTitle, 'content' => $encryptedContent, 'id' => $id]);
                $message = 'Catatan berhasil diperbarui dan dienkripsi ulang.';
            }

            $_SESSION['flash'] = $message;
            redirect_home();
        }

        if ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                throw new RuntimeException('ID catatan tidak valid.');
            }
            $stmt = $pdo->prepare('DELETE FROM notes WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $_SESSION['flash'] = 'Catatan berhasil dihapus.';
            redirect_home();
        }
    }

    if (isset($_GET['edit'])) {
        $id = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare('SELECT * FROM notes WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            if ($row) {
                $editNote = [
                    'id' => (int)$row['id'],
                    'title' => $crypto->decrypt($row['title_encrypted']),
                    'content' => $crypto->decrypt($row['content_encrypted']),
                ];
            }
        }
    }

    $stmt = $pdo->query('SELECT id, title_encrypted, content_encrypted, created_at, updated_at FROM notes ORDER BY id DESC');
    $notes = [];
    foreach ($stmt->fetchAll() as $row) {
        // Data didekripsi hanya di sisi aplikasi saat ditampilkan.
        $notes[] = [
            'id' => (int)$row['id'],
            'title' => $crypto->decrypt($row['title_encrypted']),
            'content' => $crypto->decrypt($row['content_encrypted']),
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
} catch (Throwable $ex) {
    $error = $ex->getMessage();
    $notes = $notes ?? [];
}

if (isset($_SESSION['flash'])) {
    $message = (string)$_SESSION['flash'];
    unset($_SESSION['flash']);
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Secure Notes | CRUD Stream XOR</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
    <div class="brand"><span class="brand-icon">◆</span> Secure Notes</div>
    <span class="top-label">PHP · MySQL · Stream XOR</span>
</header>

<main class="container">
    <section class="intro">
        <div>
            <p class="eyebrow">IMPLEMENTASI KRIPTOGRAFI SIMETRIS</p>
            <h1>Catatan aman,<br><span>data tetap terenkripsi.</span></h1>
            <p class="sub">Kelola catatan melalui operasi CRUD. Judul dan isi dienkripsi sebelum disimpan ke database.</p>
        </div>
        <div class="lock-art" aria-hidden="true">▣</div>
    </section>

    <?php if ($message !== ''): ?>
        <div class="notice success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="notice error"><strong>Terjadi kendala:</strong> <?= e($error) ?></div>
    <?php endif; ?>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow"><?= $editNote ? 'EDIT DATA' : 'DATA BARU' ?></p>
                <h2><?= $editNote ? 'Perbarui catatan' : 'Buat catatan' ?></h2>
            </div>
            <span class="pill">ENCRYPTED STORAGE</span>
        </div>

        <form method="post" action="index.php" class="note-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="<?= $editNote ? 'update' : 'create' ?>">
            <?php if ($editNote): ?>
                <input type="hidden" name="id" value="<?= (int)$editNote['id'] ?>">
            <?php endif; ?>

            <label for="title">Judul catatan</label>
            <input id="title" name="title" maxlength="150" required
                   placeholder="Contoh: Catatan kuliah kriptografi"
                   value="<?= e($editNote['title'] ?? '') ?>">

            <label for="content">Isi catatan</label>
            <textarea id="content" name="content" rows="5" required
                      placeholder="Tulis informasi yang ingin disimpan..."><?= e($editNote['content'] ?? '') ?></textarea>

            <div class="form-actions">
                <button class="button primary" type="submit"><?= $editNote ? 'Simpan perubahan' : 'Enkripsi & simpan' ?></button>
                <?php if ($editNote): ?><a class="button secondary" href="index.php">Batal</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="list-section">
        <div class="list-heading">
            <div><p class="eyebrow">PENYIMPANAN</p><h2>Daftar catatan</h2></div>
            <span class="count"><?= count($notes ?? []) ?> catatan</span>
        </div>

        <?php if (empty($notes)): ?>
            <div class="empty">
                <div class="empty-icon">✧</div>
                <h3>Belum ada catatan</h3>
                <p>Catatan pertama yang kamu simpan akan tampil di sini.</p>
            </div>
        <?php else: ?>
            <div class="notes-grid">
                <?php foreach ($notes as $note): ?>
                    <article class="note-card">
                        <div class="note-meta"><span>CATATAN #<?= (int)$note['id'] ?></span><span class="encrypted-dot">● Terenkripsi di database</span></div>
                        <h3><?= e($note['title']) ?></h3>
                        <p class="note-content"><?= nl2br(e($note['content'])) ?></p>
                        <div class="note-date">Dibuat: <?= e((string)$note['created_at']) ?></div>
                        <div class="card-actions">
                            <a class="button secondary small" href="index.php?edit=<?= (int)$note['id'] ?>">Edit</a>
                            <form method="post" action="index.php" onsubmit="return confirm('Yakin ingin menghapus catatan ini?')">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$note['id'] ?>">
                                <button class="button danger small" type="submit">Hapus</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="how-it-works">
        <p class="eyebrow">PROSES KRIPTOGRAFI</p>
        <div class="steps">
            <div><b>01</b><strong>Plaintext</strong><span>Input pengguna</span></div>
            <div class="arrow">→</div>
            <div><b>02</b><strong>Stream XOR</strong><span>Enkripsi + HMAC</span></div>
            <div class="arrow">→</div>
            <div><b>03</b><strong>Ciphertext</strong><span>Tersimpan di MySQL</span></div>
        </div>
    </section>
    <footer>Secure Notes · Tugas Implementasi Kriptografi · PHP & MySQL</footer>
</main>
</body>
</html>
