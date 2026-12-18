<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once 'config.php';

$error = '';
$email = '';
$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email/username and password.';
    } else {
        // 1. Check Registered Member
        $stmt = $pdo->prepare('SELECT member_id, full_name, email, password_hash FROM Member WHERE email = ?');
        $stmt->execute([$email]);
        $member = $stmt->fetch();

        if ($member && password_verify($password, $member['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $member['member_id'];
            $_SESSION['user_name'] = $member['full_name'];
            $_SESSION['role'] = 'member';
            header('Location: dashboard.php');
            exit;
        }

        // 2. Check Administrator (per SRS Section 5.2)
        $stmt = $pdo->prepare('SELECT admin_id, username, password_hash FROM Administrator WHERE username = ?');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['admin_name'] = $admin['username'];
            $_SESSION['role'] = 'admin';
            header('Location: admin/dashboard.php');
            exit;
        }

        $error = 'Incorrect email or password. Please try again.';
    }
}

$pageTitle = 'Login - LEAFORA';
include 'includes/header.php';
?>

<main class="section">
  <div class="container">
    <div class="auth-card animate-in">
      <h1>Welcome back</h1>
      <p class="auth-subtitle">Login to continue to checkout.</p>

      <?php if ($flashSuccess !== ''): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php endif; ?>

      <form method="POST" action="login.php" novalidate>
        <div class="form-group">
          <label for="email">Email Address / Username</label>
          <input type="text" id="email" name="email"
                 value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                 placeholder="name@example.com" required>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="password-wrap">
            <input type="password" id="password" name="password"
                   placeholder="Enter your password" required>
            <button type="button" class="toggle-password" aria-label="Show password" data-target="password">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-full">Login</button>
      </form>

      <p class="auth-switch">New to LEAFORA? <a href="register.php">Register</a></p>
      <div class="auth-note">
        <strong>Administrator?</strong> Use the same login page. Administrators are taken to the admin dashboard after login.
      </div>
    </div>
  </div>
</main>

<?php include 'includes/footer.php'; ?>