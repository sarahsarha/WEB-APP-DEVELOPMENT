<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

require_once 'config.php';

$errors = [];
$fullName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone_number'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Full name: letters and spaces only
    if ($fullName === '' || !preg_match('/^[A-Za-z ]+$/', $fullName)) {
        $errors['full_name'] = 'Full name may contain letters and spaces only.';
    }

    // Email format + uniqueness
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT member_id FROM Member WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'This email address is already registered.';
        }
    }

    // Phone number (basic validation)
    if ($phone === '' || !preg_match('/^[0-9+\- ]{7,15}$/', $phone)) {
        $errors['phone_number'] = 'Please enter a valid phone number.';
    }

    // Password rule from SRS (6 to 8 chars, 1 upper, 1 number, 1 special, no spaces)
    $passwordPattern = '/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])[^\s]{6,8}$/';
    if (!preg_match($passwordPattern, $password)) {
        $errors['password'] = 'Password must be 6 to 8 characters with 1 uppercase letter, 1 number, 1 special character and no spaces.';
    }

    if ($confirmPassword !== $password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO Member (full_name, email, phone_number, password_hash, created_at)
             VALUES (?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$fullName, $email, $phone, $passwordHash]);

        $_SESSION['flash_success'] = 'Account created successfully! Please log in to continue.';
        header('Location: login.php');
        exit;
    }
}

$pageTitle = 'Register - LEAFORA';
include 'includes/header.php';
?>

<main class="section">
  <div class="container">
    <div class="auth-card animate-in">
      <h1>Create your account</h1>
      <p class="auth-subtitle">Your cart items will be kept after registration.</p>

      <form method="POST" action="register.php" novalidate>
        <div class="form-group">
          <label for="full_name">Full Name</label>
          <input type="text" id="full_name" name="full_name"
                 value="<?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?>"
                 placeholder="e.g. Sample Member" required>
          <?php if (isset($errors['full_name'])): ?>
            <small class="form-error"><?php echo htmlspecialchars($errors['full_name'], ENT_QUOTES, 'UTF-8'); ?></small>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="email">Email Address</label>
          <input type="email" id="email" name="email"
                 value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                 placeholder="name@example.com" required>
          <?php if (isset($errors['email'])): ?>
            <small class="form-error"><?php echo htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8'); ?></small>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="phone_number">Phone Number</label>
          <input type="tel" id="phone_number" name="phone_number"
                 value="<?php echo htmlspecialchars($phone, ENT_QUOTES, 'UTF-8'); ?>"
                 placeholder="012-3456789" required>
          <?php if (isset($errors['phone_number'])): ?>
            <small class="form-error"><?php echo htmlspecialchars($errors['phone_number'], ENT_QUOTES, 'UTF-8'); ?></small>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="password-wrap">
            <input type="password" id="password" name="password"
                   placeholder="6–8 characters" required>
            <button type="button" class="toggle-password" aria-label="Show password" data-target="password">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
            </button>
          </div>
          <?php if (isset($errors['password'])): ?>
            <small class="form-error"><?php echo htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8'); ?></small>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label for="confirm_password">Confirm Password</label>
          <div class="password-wrap">
            <input type="password" id="confirm_password" name="confirm_password"
                   placeholder="Re-enter password" required>
            <button type="button" class="toggle-password" aria-label="Show password" data-target="confirm_password">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
            </button>
          </div>
          <?php if (isset($errors['confirm_password'])): ?>
            <small class="form-error"><?php echo htmlspecialchars($errors['confirm_password'], ENT_QUOTES, 'UTF-8'); ?></small>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-full">Register</button>
      </form>

      <p class="auth-switch">Already a member? <a href="login.php">Login</a></p>
    </div>
  </div>
</main>

<?php include 'includes/footer.php'; ?>