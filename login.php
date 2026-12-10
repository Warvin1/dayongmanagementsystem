<?php
require_once __DIR__ . '/db.php';

$errorMessage = '';
$loginId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginId = trim(post_string('login_id'));
    $password = post_string('password');
    $token = post_string('csrf_token');

    if (!hash_equals(csrf_token(), $token)) {
        $errorMessage = 'Your form session expired. Refresh the page and try again.';
    } elseif ($loginId === '' || $password === '') {
        $errorMessage = 'Enter your email or full name and password.';
    } else {
        try {
            $pdo = db();
            if (filter_var($loginId, FILTER_VALIDATE_EMAIL)) {
                $statement = $pdo->prepare(
                    'SELECT id, full_name, email, password_hash, role, disabled FROM users WHERE email = :login_id LIMIT 1'
                );
            } else {
                $statement = $pdo->prepare(
                    'SELECT id, full_name, email, password_hash, role, disabled FROM users WHERE full_name = :login_id ORDER BY id'
                );
            }
            $statement->execute(['login_id' => $loginId]);
            $users = $statement->fetchAll();
            $authenticatedUser = null;
            foreach ($users as $user) {
                if (password_verify($password, $user['password_hash'])) {
                    $authenticatedUser = $user;
                    break;
                }
            }

            if ($authenticatedUser === null || (int) $authenticatedUser['disabled'] === 1) {
                $errorMessage = 'Invalid account credentials. Please try again.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $authenticatedUser['id'];
                header('Location: dashboard.html');
                exit;
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $errorMessage = 'Could not verify your account. Check that MySQL is running and the database is set up.';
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
  <title>Log In - DMS</title>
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
      color: White;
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

    .login-container {
      width: 100%;
      max-width: 420px;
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

    .login-card {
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

  <div class="login-container">
    <div class="brand-header">
      <div class="brand-logo" aria-label="DMS Logo">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
          <polygon points="8 2 16 2 19 9 15 22 9 22 5 9 8 2"></polygon>
          <line x1="12" y1="6" x2="12" y2="14"></line>
          <line x1="9" y1="9" x2="15" y2="9"></line>
        </svg>
      </div>
      <h1>Sign In to DMS</h1>
      <p>Sign in with your local PHP/MySQL account</p>
    </div>

    <div class="login-card">
      <?php if ($errorMessage !== ''): ?>
        <div class="alert-error" role="alert"><?= e($errorMessage) ?></div>
      <?php endif; ?>
      <form id="login-form" method="post" action="login.php">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
        <div class="form-group">
          <label for="login-id">Email or Full Name *</label>
          <input type="text" id="login-id" name="login_id" placeholder="Email or Full Name"
                 value="<?= e($loginId) ?>" required />
        </div>

        <div class="form-group">
          <label for="password">Password *</label>
          <div class="password-input-wrapper">
            <input type="password" id="password" name="password" placeholder="Enter your password" required />
            <button type="button" class="password-toggle" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
              <svg viewBox="0 0 24 24" aria-hidden="true" hidden><path d="m3 3 18 18"></path><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.8"></path><path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10.7 10.7 0 0 0 2.1-.2"></path></svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-submit">Log In</button>
      </form>

      <div class="form-footer-link">
        Don't have an account? <a href="signup.php">Sign Up</a>
      </div>
    </div>
  </div>

  <footer class="page-footer">@SMCL BSIT 1 | 2026</footer>

  <script src="password-toggle.js" defer></script>
</body>
</html>