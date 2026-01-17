<?php
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validate input
    $errors = [];
    
    if (empty($firstname)) $errors[] = "First name is required";
    if (empty($lastname)) $errors[] = "Last name is required";
    if (empty($username)) $errors[] = "Username is required";
    if (empty($email)) $errors[] = "Email is required";
    if (empty($password)) $errors[] = "Password is required";
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    // If no validation errors, proceed with database
    if (empty($errors)) {
        $conn = getConnection();
        
        // Check if username or email already exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $check_stmt->store_result();
        
        if ($check_stmt->num_rows > 0) {
            $errors[] = "Username or email already exists";
            $check_stmt->close();
        } else {
            $check_stmt->close();
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (firstname, lastname, username, email, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $firstname, $lastname, $username, $email, $hashed_password);
            
            if ($stmt->execute()) {
                // SUCCESS - Redirect to login page
                $_SESSION['signup_success'] = "Account created successfully! Please login.";
                $stmt->close();
                $conn->close();
                
                // DEBUG: Check if redirect is working
                error_log("Redirecting to login.php");
                
                // Make sure no output before header()
                header("Location: login.php");
                exit(); // IMPORTANT: Stop script execution
            } else {
                $errors[] = "Error creating account. Please try again.";
            }
            
            $stmt->close();
        }
        $conn->close();
    }
    
    // If there are errors, store them in session and redirect back
    if (!empty($errors)) {
        $_SESSION['signup_errors'] = $errors;
        $_SESSION['old_firstname'] = $firstname;
        $_SESSION['old_lastname'] = $lastname;
        $_SESSION['old_username'] = $username;
        $_SESSION['old_email'] = $email;
        
        // Redirect back to signup page
        header("Location: signup.php");
        exit();
    }
} else {
    // If not POST request, redirect to signup page
    header("Location: signup.php");
    exit();
}
?>