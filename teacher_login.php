<?php
/**
 * Teacher Login Page
 * Authentication for teachers using email and password
 */
session_start();
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['teacher_id'])) {
    header('Location: teacher_dashboard.php');
    exit;
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $message = 'Email and password are required';
        $messageType = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, name, password, subjects FROM teachers WHERE email = :email");
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $teacher = $stmt->fetch();
            
            if ($teacher && password_verify($password, $teacher['password'])) {
                // Login successful
                $_SESSION['teacher_id'] = $teacher['id'];
                $_SESSION['teacher_name'] = $teacher['name'];
                $_SESSION['teacher_subjects'] = $teacher['subjects'];
                $_SESSION['user_type'] = 'teacher';
                
                header('Location: teacher_dashboard.php');
                exit;
            } else {
                $message = 'Invalid email or password';
                $messageType = 'error';
                sleep(1); // Prevent brute force
            }
        } catch (PDOException $e) {
            $message = 'Login failed. Please try again.';
            $messageType = 'error';
            error_log($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Login</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>👨‍🏫 Teacher Login</h1>
            <p>Access your dashboard</p>
        </header>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required placeholder="Enter your email">
                </div>
                
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required placeholder="Enter your password">
                </div>
                
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
        </div>
        
        <div class="footer-links">
            <a href="index.php">← Back to Home</a> | 
            <a href="teacher_register.php">New Teacher? Register</a>
        </div>
    </div>
</body>
</html>
