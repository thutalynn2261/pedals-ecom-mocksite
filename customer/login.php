<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? '../admin/index.php' : 'account.php'));
    exit;
}
if (isLoggedIn()) {
    header('Location: ' . baseUrl() . 'customer/account.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT id, full_name, email, password_hash, role FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role']
        ];
        if ($user['role'] === 'admin') {
            unset($_SESSION['redirect_after_login']);
            header('Location: ../admin/index.php');
            exit;
        }

        $next = $_SESSION['redirect_after_login'] ?? 'account.php';
        unset($_SESSION['redirect_after_login']);
        header("Location: $next");
        exit;
    } else {
        $error = 'invalid email or password.';
    }
}

$pageTitle = 'sign in';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-card">
        <span class="eyebrow">02 / auth</span>
        <h1>sign in</h1>
        <p class="muted">access your orders and saved signal-chain checkouts.</p>

        <?php if ($error !== ''): ?>
            <div class="alert-box">
                <p>• <?= e($error) ?></p>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="stack-form">
            <label>
                <span>email</span>
                <input type="email" name="email" value="<?= e($email) ?>" required>
            </label>

            <label>
                <span>password</span>
                <input type="password" name="password" required>
            </label>

            <button type="submit" class="btn btn-primary btn-block" style="text-transform: lowercase;">sign in</button>
        </form>

        <p class="auth-switch">new here? <a href="register.php">create an account</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>