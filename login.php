<?php
session_start();
$errors = isset($_SESSION['login_errors']) ? $_SESSION['login_errors'] : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login | Books4U</title>
  <link rel="stylesheet" href="login.css" />
  <style>
    .error {
      color: #dc2626;
      background: rgba(254, 226, 226, 0.9);
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 1rem;
      border-left: 4px solid #dc2626;
      font-size: 0.9rem;
      backdrop-filter: blur(4px);
    }
    .error-list {
      margin: 0;
      padding-left: 1.5rem;
    }
    .error-list li {
      margin-bottom: 0.25rem;
    }
  </style>
</head>
<body>
  <div class="login-wrapper">
    <div class="login-box">
      <h1>Login</h1>
      
      <?php if (!empty($errors)): ?>
        <div class="error">
          <strong>Please fix the following errors:</strong>
          <ul class="error-list">
            <?php foreach ($errors as $error): ?>
              <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
      
      <form action="process_login.php" method="post">
        <?php if (isset($_GET['redirect'])): ?>
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($_GET['redirect']); ?>">
        <?php endif; ?>
        <label for="username">Username or Email</label>
        <input
          type="text"
          id="username"
          name="username"
          placeholder="Enter your username or email"
          value="<?php echo isset($_SESSION['old_username']) ? htmlspecialchars($_SESSION['old_username']) : ''; ?>"
          required
        />

        <label for="password">Password</label>
        <input
          type="password"
          id="password"
          name="password"
          placeholder="Enter your password"
          required
        />

        <button type="submit">Sign In</button>

        <div class="links">
          <a href="#" class="forgot">Forgot password?</a>
        </div>
        <div>
            <span>Not Yet a member?</span>
          <a href="signup.php" class="signup">Sign up</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
<?php
// Clear session data
unset($_SESSION['login_errors']);
unset($_SESSION['old_username']);
?>