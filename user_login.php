<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_user()) {
    header('Location: index.php');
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
                $statement = db()->prepare('SELECT id_user, nama, password_hash FROM users WHERE email = :email LIMIT 1');
                $statement->execute(['email' => $email]);
                $user = $statement->fetch();
                if ($user && password_verify($password, $user['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id_user'];
                    $_SESSION['user_name'] = $user['nama'];
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: index.php');
                    exit;
                }
                $error = 'Email atau kata sandi tidak cocok.';
            } catch (Throwable $exception) {
                error_log('User login error: ' . $exception->getMessage());
                $error = 'Layanan akun belum siap. Periksa konfigurasi dan impor file SQL.';
            }
        }
    }
}

$activePage = 'user-login';
$pageTitle = 'Masuk pengguna';
require __DIR__ . '/includes/header.php';
?>
<section class="login-section">
    <div class="login-card">
        <span class="eyebrow">AKUN PENGGUNA</span><h1>Selamat datang.</h1><p>Masuk ke akun LokaLada Anda.</p>
        <?php if ($error !== ''): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="login-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <label>Email<input type="email" name="email" autocomplete="username" required value="<?= e($_POST['email'] ?? '') ?>"></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
            <button class="button button-primary button-full" type="submit">Masuk <span>→</span></button>
        </form>
        <a class="text-link login-back" href="user_register.php">Belum punya akun? Daftar</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
