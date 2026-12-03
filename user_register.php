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
        $name = trim((string) ($_POST['nama'] ?? ''));
        $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        $password = (string) ($_POST['password'] ?? '');
        if ($name === '' || mb_strlen($name) > 100 || $email === false || strlen($password) < 10) {
            $error = 'Isi nama, email yang valid, dan kata sandi minimal 10 karakter.';
        } else {
            try {
                $statement = db()->prepare('INSERT INTO users (nama, email, password_hash) VALUES (:name, :email, :password)');
                $statement->execute([
                    'name' => $name,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) db()->lastInsertId();
                $_SESSION['user_name'] = $name;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: index.php');
                exit;
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    $error = 'Email tersebut sudah terdaftar.';
                } else {
                    error_log('User registration error: ' . $exception->getMessage());
                    $error = 'Akun belum dapat dibuat. Periksa konfigurasi dan impor skema database.';
                }
            }
        }
    }
}

$activePage = 'user-register';
$pageTitle = 'Daftar akun pengguna';
require __DIR__ . '/includes/header.php';
?>
<section class="login-section">
    <div class="login-card">
        <span class="eyebrow">AKUN PENGGUNA</span><h1>Bergabung dengan LokaLada.</h1><p>Buat akun untuk menjadi bagian dari komunitas penjelajah kuliner lokal.</p>
        <?php if ($error !== ''): ?><div class="form-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="login-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <label>Nama lengkap<input name="nama" maxlength="100" autocomplete="name" required value="<?= e($_POST['nama'] ?? '') ?>"></label>
            <label>Email<input type="email" name="email" autocomplete="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
            <label>Kata sandi (minimal 10 karakter)<input type="password" name="password" minlength="10" autocomplete="new-password" required></label>
            <button class="button button-primary button-full" type="submit">Buat akun <span>→</span></button>
        </form>
        <a class="text-link login-back" href="user_login.php">Sudah punya akun? Masuk</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
