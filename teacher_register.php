<?php
/**
 * Teacher Registration Page
 * Allows teachers to create an account
 */
require_once 'config.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $subjects = sanitize($_POST['subjects'] ?? '');
    
    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($subjects)) {
        $message = 'All fields are required';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Invalid email format';
        $messageType = 'error';
    } elseif (strlen($password) < 6) {
        $message = 'Password must be at least 6 characters';
        $messageType = 'error';
    } elseif ($password !== $confirmPassword) {
        $message = 'Passwords do not match';
        $messageType = 'error';
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM teachers WHERE email = :email");
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->fetch()) {
                $message = 'Email already registered';
                $messageType = 'error';
            } else {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert teacher
                $stmt = $pdo->prepare("INSERT INTO teachers (name, email, password, subjects) VALUES (:name, :email, :password, :subjects)");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password', $hashedPassword);
                $stmt->bindParam(':subjects', $subjects);
                $stmt->execute();
                
                $message = 'Registration successful! You can now login.';
                $messageType = 'success';
            }
        } catch (PDOException $e) {
            $message = 'Registration failed. Please try again.';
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
    <title>Teacher Registration</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>👨‍🏫 Teacher Registration</h1>
            <p>Create your teacher account</p>
        </header>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Full Name:</label>
                    <input type="text" id="name" name="name" required maxlength="100" placeholder="Enter your full name">
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required maxlength="100" placeholder="Enter your email">
                </div>
                
                <div class="form-group">
                    <label for="subjects">Subjects (comma-separated):</label>
                    <input type="text" id="subjects" name="subjects" required maxlength="200" placeholder="e.g., Mathematics, Physics, Chemistry">
                    <small style="color: #718096;">Enter multiple subjects separated by commas</small>
                </div>
                
                <div class="form-group">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required minlength="6" placeholder="At least 6 characters">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password:</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="Re-enter password">
                </div>
                
                <button type="submit" class="btn btn-primary">Register</button>
            </form>
        </div>
        
        <div class="footer-links">
            <a href="index.php">← Back to Home</a> | 
            <a href="teacher_login.php">Already have an account? Login</a>
        </div>
    </div>
</body>
</html>
