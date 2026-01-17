<?php
session_start();
$errors = isset($_SESSION['signup_errors']) ? $_SESSION['signup_errors'] : [];
$success = isset($_SESSION['signup_success']) ? $_SESSION['signup_success'] : '';

// Clear session messages
unset($_SESSION['signup_errors']);
unset($_SESSION['signup_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign Up | Books4U</title>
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
    .success {
      color: #059669;
      background: rgba(209, 250, 229, 0.9);
      padding: 12px 16px;
      border-radius: 8px;
      margin-bottom: 1rem;
      border-left: 4px solid #059669;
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
      <h1>Sign Up</h1>
      
      <?php if (!empty($success)): ?>
        <div class="success"><?php echo $success; ?></div>
      <?php endif; ?>
      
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
      
      <form action="process_signup.php" method="post">
        <label for="firstname">First Name</label>
        <input
          type="text"
          id="firstname"
          name="firstname"
          placeholder="Enter your first name"
          value="<?php echo isset($_SESSION['old_firstname']) ? htmlspecialchars($_SESSION['old_firstname']) : ''; ?>"
          required
        />
        
        <label for="lastname">Last Name</label>
        <input
          type="text"
          id="lastname"
          name="lastname"
          placeholder="Enter your last name"
          value="<?php echo isset($_SESSION['old_lastname']) ? htmlspecialchars($_SESSION['old_lastname']) : ''; ?>"
          required
        />
        
        <label for="username">Username</label>
        <input
          type="text"
          id="username"
          name="username"
          placeholder="Choose a username"
          value="<?php echo isset($_SESSION['old_username']) ? htmlspecialchars($_SESSION['old_username']) : ''; ?>"
          required
        />

        <label for="email">Email</label>
        <input
          type="email"
          id="email"
          name="email"
          placeholder="Enter your email"
          value="<?php echo isset($_SESSION['old_email']) ? htmlspecialchars($_SESSION['old_email']) : ''; ?>"
          required
        />

        <label for="password">Password</label>
        <input
          type="password"
          id="password"
          name="password"
          placeholder="Create a password (min 6 characters)"
          required
        />
        
        <button type="submit">Create account</button>

        <div class="links">
          <span>Already have an account?</span>
          <a href="login.php" class="signup">Log in</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
<?php
// Clear old data after displaying
unset($_SESSION['old_firstname']);
unset($_SESSION['old_lastname']);
unset($_SESSION['old_username']);
unset($_SESSION['old_email']);
?>