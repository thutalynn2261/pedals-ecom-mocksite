<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    header('Location: customer/account.php');
    exit;
}

$errors = [];
$fullName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($fullName === '') {
        $errors[] = 'enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'passwords do not match.';
    }

    if (empty($errors)) {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'an account with that email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, 'customer')");
            $stmt->execute([$fullName, $email, $hash]);

            $_SESSION['user'] = [
                'id' => (int)$pdo->lastInsertId(),
                'full_name' => $fullName,
                'email' => $email,
                'role' => 'customer'
            ];

            $next = $_SESSION['redirect_after_login'] ?? 'account.php';
            unset($_SESSION['redirect_after_login']);
            header("Location: $next");
            exit;
        }
    }
}

$pageTitle = 'create account';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-card">
        <span class="eyebrow">01 / new user</span>
        <h1>create an account</h1>
        <p class="muted">save your shipping details and track pedalboard orders.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert-box">
                <?php foreach ($errors as $err): ?>
                    <p>• <?= e($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="stack-form">
            <label>
                <span>name</span>
                <input type="text" name="full_name" value="<?= e($fullName) ?>" required>
            </label>

            <label>
                <span>email</span>
                <input type="email" name="email" value="<?= e($email) ?>" required>
            </label>

            <label>
                <span>password (min 6 chars)</span>
                <input type="password" name="password" required>
            </label>

            <label>
                <span>confirm password</span>
                <input type="password" name="confirm_password" required>
            </label>

            <button type="submit" class="btn btn-primary btn-block" style="text-transform: lowercase;">create account</button>
        </form>

        <p class="auth-switch">already have an account? <a href="login.php">sign in</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>