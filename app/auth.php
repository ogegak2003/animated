<?php
session_start();
require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'signup') {
        // Signup process
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        
        // Validate inputs
        if (empty($username) || empty($email) || empty($password)) {
            $_SESSION['error'] = "All fields are required";
            header('Location: index.php');
            exit;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = "Invalid email format";
            header('Location: index.php');
            exit;
        }
        
        if (strlen($password) < 6) {
            $_SESSION['error'] = "Password must be at least 6 characters";
            header('Location: index.php');
            exit;
        }
        
        // Check if email or username already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$email, $username]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['error'] = "Email or username already exists";
            header('Location: index.php');
            exit;
        }
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        if ($stmt->execute([$username, $email, $hashed_password])) {
            $_SESSION['success'] = "Registration successful! Please login.";
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['error'] = "Registration failed. Please try again.";
            header('Location: index.php');
            exit;
        }
        
    } elseif ($action == 'login') {
        // Login process
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        
        // Validate inputs
        if (empty($email) || empty($password)) {
            $_SESSION['error'] = "Email and password are required";
            header('Location: index.php');
            exit;
        }
        
        // Check if user exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                
                header('Location: dashboard.php');
                exit;
            } else {
                $_SESSION['error'] = "Invalid email or password";
                header('Location: index.php');
                exit;
            }
        } else {
            $_SESSION['error'] = "Invalid email or password";
            header('Location: index.php');
            exit;
        }
    }
}

header('Location: index.php');
exit;
?>