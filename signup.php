<?php
require_once __DIR__ . '/db.php';

$errorMessage = '';
$successMessage = '';
$form = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name'] = trim(post_string('full_name'));
    $form['email'] = trim(post_string('email'));
    $form['phone'] = trim(post_string('phone'));
    $password = post_string('password');
    $confirmPassword = post_string('confirm_password');
    $token = post_string('csrf_token');
    $nameLength = preg_match_all('/./us', $form['full_name']);

    if (!hash_equals(csrf_token(), $token)) {
        $errorMessage = 'Your form session expired. Refresh the page and try again.';
    } elseif (
        $form['full_name'] === ''
        || $nameLength === false
        || $nameLength > 150
    ) {
        $errorMessage = 'Enter a name of up to 150 characters.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 255) {
        $errorMessage = 'Enter a valid email address.';
    } elseif ($form['phone'] === '' || strlen($form['phone']) > 50) {
        $errorMessage = 'Enter a contact number of up to 50 characters.';
    } elseif (strlen($password) < 6 || strlen($password) > 72) {
        $errorMessage = 'Password must be between 6 and 72 characters.';
    } elseif ($password !== $confirmPassword) {
        $errorMessage = 'Passwords do not match.';
    } else {
        try {
            $statement = db()->prepare(
                'INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (:full_name, :email, :phone, :password_hash, :role)'
            );
            $statement->execute([
                'full_name' => $form['full_name'],
                'email' => $form['email'],
                'phone' => $form['phone'],
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'member',
            ]);
            $successMessage = 'Account created. You can now log in.';
            $form = ['full_name' => '', 'email' => '', 'phone' => ''];
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errorMessage = 'An account with that email address already exists.';
            } else {
                error_log($exception->getMessage());
                $errorMessage = 'Could not save your account. Check that MySQL is running and the database is set up.';
            }
        }
    }
}

$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign Up - DMS</title>
  <link rel="stylesheet" href="app.css" />
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      background-color:Black;
      color:White;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 28px 20px;
    }

    body,
    body * {
      color: #fff !important;
    }

    .signup-container {
      width: 100%;
      max-width: 440px;
      margin: auto;
    }

    .brand-header {
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
      margin-bottom: 24px;
      gap: 10px;
    }

    .brand-logo {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      border: 1px solid #94a3b8;
      background-color: #000;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
    }

    .brand-header h1 {
      font-size: 20px;
      font-weight: 600;
      color: #fff;
    }

    .brand-header p {
      font-size: 12.5px;
      color: #fff;
    }

    .signup-card {
      background-color: #000;
      border: 1px solid #94a3b8;
      border-radius: 10px;
      padding: 24px;
    }

    .alert-error {
      border: 1px solid #fecaca;
      color: #fff;
      background-color: #000;
      font-size: 12px;
      padding: 10px 12px;
      border-radius: 6px;
      margin-bottom: 16px;
    }

    .alert-success {
      border: 1px solid #94a3b8;
      color: #fff;
      background-color: #000;
      font-size: 12px;
      padding: 10px 12px;
      border-radius: 6px;
      margin-bottom: 16px;
    }

    .form-group {
      margin-bottom: 16px;
    }

    label {
      display: block;
      font-size: 12px;
      font-weight: 500;
      color: #fff;
      margin-bottom: 6px;
    }

    input[type="text"],
    input[type="email"],
    input[type="tel"],
    input[type="password"] {
      width: 100%;
      padding: 10px 12px;
      font-size: 13px;
      font-family: inherit;
      color: #fff;
      background-color: #000;
      border: 1px solid #94a3b8;
      border-radius: 6px;
      outline: none;
    }

    input:focus {
      border-color: #1e3a6d;
    }

    input::placeholder {
      color: #fff;
      opacity: 1;
    }

    .btn-submit {
      width: 100%;
      background-color: #000;
      color: #fff;
      border: 1px solid #94a3b8;
      border-radius: 6px;
      padding: 11px 16px;
      font-size: 13px;
      font-weight: 500;
      cursor: pointer;
      margin-top: 4px;
    }

    .btn-submit:hover {
      background-color: #000;
    }

    .form-footer-link {
      margin-top: 16px;
      text-align: center;
      font-size: 12px;
      color: #fff;
    }

    .form-footer-link a {
      color: #fff;
      text-decoration: none;
      font-weight: 500;
    }

    .page-footer {
      text-align: center;
      font-size: 11.5px;
      color: #fff;
      margin-top: 24px;
    }
  </style>
</head>
<body>

  <div class="signup-container">
    <div class="brand-header">
      <div class="brand-logo" aria-label="DMS Logo">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
          <polygon points="8 2 16 2 19 9 15 22 9 22 5 9 8 2"></polygon>
          <line x1="12" y1="6" x2="12" y2="14"></line>
          <line x1="9" y1="9" x2="15" y2="9"></line>
        </svg>
      </div>
      <h1>Create Member Account</h1>
      <p>Create a local PHP/MySQL member account</p>
    </div>

    <div class="signup-card">
      <?php if ($errorMessage !== ''): ?>
        <div class="alert-error" role="alert"><?= e($errorMessage) ?></div>
      <?php elseif ($successMessage !== ''): ?>
        <div class="alert-success" role="status"><?= e($successMessage) ?></div>
      <?php endif; ?>

      <?php if ($successMessage === ''): ?>
      <form id="signup-form" method="post" action="signup.php">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
        <div class="form-group">
          <label for="full-name">Full Name *</label>
          <input type="text" id="full-name" name="full_name" placeholder="Full Name"
                 value="<?= e($form['full_name']) ?>" maxlength="150"
                 required />
        </div>

        <div class="form-group">
          <label for="email">Email Address *</label>
          <input type="email" id="email" name="email" placeholder="name@example.com"
                 value="<?= e($form['email']) ?>" maxlength="255"
                 required />
        </div>

        <div class="form-group">
          <label for="phone">Contact Number *</label>
          <input type="tel" id="phone" name="phone" placeholder="09XXXXXXXXX"
                 value="<?= e($form['phone']) ?>" maxlength="50"
                 required />
        </div>

        <div class="form-group">
          <label for="password">Password *</label>
          <div class="password-input-wrapper">
            <input type="password" id="password" name="password" placeholder="At least 6 characters" required />
            <button type="button" class="password-toggle" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
              <svg viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18"></path><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8"></path><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 2.1-.2"></path></svg>
            </button>
          </div>
        </div>

        <div class="form-group">
          <label for="confirm-password">Confirm Password *</label>
          <div class="password-input-wrapper">
            <input type="password" id="confirm-password" name="confirm_password" placeholder="Re-enter password" required />
            <button type="button" class="password-toggle" data-password-toggle aria-controls="confirm-password" aria-label="Show password" aria-pressed="false">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
              <svg viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18"></path><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8"></path><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 2.1-.2"></path></svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-submit">Sign Up</button>
      </form>
      <?php endif; ?>

      <div class="form-footer-link">
        Already registered? <a href="login.php">Log In</a>
      </div>
    </div>
  </div>

  <footer class="page-footer">@SMCL BSIT 1 | 2026</footer>

  <script src="password-toggle.js" defer></script>
</body>
</html>