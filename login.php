<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_admin()) {
    header('Location: admin.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
    } else {
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $password = (string) ($_POST['password'] ?? '');
        if ($email === false || $password === '') {
            $error = 'Masukkan email dan kata sandi yang valid.';
        } else {
            try {
                $statement = db()->prepare('SELECT id_admin, nama, email, password_hash FROM admin_users WHERE email = :email LIMIT 1');
                $statement->execute(['email' => $email]);
                $admin = $statement->fetch();
                if ($admin && password_verify($password, $admin['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int) $admin['id_admin'];
                    $_SESSION['admin_name'] = $admin['nama'];
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: admin.php');
                    exit;
                }
                $error = 'Email atau kata sandi tidak cocok.';
            } catch (Throwable $exception) {
                error_log('Admin login error: ' . $exception->getMessage());
                $error = 'Layanan basis data belum siap. Periksa konfigurasi dan impor file SQL.';
            }
        }
    }
}

$activePage = 'login';
$pageTitle = 'Masuk admin';
require __DIR__ . '/includes/header.php';
?>
<section class="login-section">
    <div class="login-card">
        <span class="eyebrow">AREA ADMIN</span><h1>Selamat datang kembali.</h1><p>Masuk untuk mengelola data usaha kuliner.</p>
        <?php if ($error !== ''): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="login-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <label>Email admin<input type="email" name="email" autocomplete="username" required value="<?= e($_POST['email'] ?? '') ?>"></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
            <button class="button button-primary button-full" type="submit">Masuk ke dashboard <span>→</span></button>
        </form>
        <a class="text-link login-back" href="index.php">← Kembali ke beranda</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
