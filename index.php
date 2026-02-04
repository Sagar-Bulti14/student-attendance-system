<?php
/**
 * Landing Page
 * Choose between Teacher and Student login
 */
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance System - Home</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>📋 Student Attendance System</h1>
            <p>Welcome! Please select your role to continue</p>
        </header>
        
        <div class="card">
            <h2>Select Your Role</h2>
            
            <div class="role-grid">
                <a href="teacher_login.php" class="role-card">
                    <div class="role-icon">👨‍🏫</div>
                    <h3>Teacher</h3>
                    <p>Mark attendance and manage students</p>
                </a>
                
                <a href="student_login.php" class="role-card">
                    <div class="role-icon">👨‍🎓</div>
                    <h3>Student</h3>
                    <p>View your attendance records</p>
                </a>
            </div>
        </div>
        
        <div class="footer-links">
            <a href="teacher_register.php">New Teacher? Register Here</a>
        </div>
    </div>
</body>
</html>
