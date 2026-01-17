<?php
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    $errors = [];
    
    if (empty($username)) $errors[] = "Username is required";
    if (empty($password)) $errors[] = "Password is required";
    
    if (empty($errors)) {
        $conn = getConnection();
        
        // Check user
        $stmt = $conn->prepare("SELECT id, username, password, firstname FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['firstname'] = $user['firstname'];
                $_SESSION['loggedin'] = true;
    
    // Redirect to bookstore homepage instead of dashboard
    // Redirect logic
                $redirect = isset($_POST['redirect']) ? $_POST['redirect'] : 'bookstore.php';
                
                // Whitelist allowed redirects for security
                $allowed_redirects = ['checkout', 'cart', 'bookstore', 'featured'];
                if (!in_array($redirect, $allowed_redirects)) {
                    // Check if it's a php file in the list
                    $clean_redirect = str_replace('.php', '', $redirect);
                    if (in_array($clean_redirect, $allowed_redirects)) {
                         $redirect = $clean_redirect . '.php';
                    } else {
                        $redirect = 'bookstore.php';
                    }
                } else {
                    $redirect .= '.php';
                }
                
                header("Location: " . $redirect);
                exit();
            } else {
                $errors[] = "Invalid password";
            }
        } else {
            $errors[] = "User not found";
        }
        
        $stmt->close();
        $conn->close();
    }
    
    // If there are errors, store them and redirect back
    if (!empty($errors)) {
        $_SESSION['login_errors'] = $errors;
        $_SESSION['old_username'] = $username;
        header("Location: login.php");
        exit();
    }
}
?>