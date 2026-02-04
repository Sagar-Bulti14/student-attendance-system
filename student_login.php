<?php
/**
 * Student Login Page
 * Authentication using Name and USN
 */
session_start();
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['student_id'])) {
    header('Location: student_dashboard.php');
    exit;
}

$message = '';
$messageType = '';

// Store matching students for teacher selection
$matchingStudents = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $usn = strtoupper(sanitize($_POST['usn'] ?? ''));
    $selectedStudentId = $_POST['student_id'] ?? null;
    
    if (empty($name) || empty($usn)) {
        $message = 'Name and USN are required';
        $messageType = 'error';
    } else {
        try {
            // If student_id is provided, login directly
            if ($selectedStudentId) {
                $stmt = $pdo->prepare("SELECT id, name, usn FROM students WHERE id = :id AND name = :name AND usn = :usn");
                $stmt->execute([':id' => $selectedStudentId, ':name' => $name, ':usn' => $usn]);
                $student = $stmt->fetch();
                
                if ($student) {
                    $_SESSION['student_id'] = $student['id'];
                    $_SESSION['student_name'] = $student['name'];
                    $_SESSION['student_usn'] = $student['usn'];
                    $_SESSION['user_type'] = 'student';
                    
                    header('Location: student_dashboard.php');
                    exit;
                }
            }
            
            // Find all matching students (may belong to different teachers)
            $stmt = $pdo->prepare("
                SELECT s.id, s.name, s.usn, s.teacher_id, t.name as teacher_name, t.subjects
                FROM students s
                JOIN teachers t ON s.teacher_id = t.id
                WHERE s.name = :name AND s.usn = :usn
            ");
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':usn', $usn);
            $stmt->execute();
            $matchingStudents = $stmt->fetchAll();
            
            if (count($matchingStudents) === 0) {
                $message = 'Invalid name or USN. Please contact your teacher if you haven\'t been added yet.';
                $messageType = 'error';
                sleep(1);
            } elseif (count($matchingStudents) === 1) {
                // Only one match, login directly
                $student = $matchingStudents[0];
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_name'] = $student['name'];
                $_SESSION['student_usn'] = $student['usn'];
                $_SESSION['user_type'] = 'student';
                
                header('Location: student_dashboard.php');
                exit;
            }
            // If multiple matches, show teacher selection below
            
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
    <title>Student Login</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>👨‍🎓 Student Login</h1>
            <p>View your attendance records</p>
        </header>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($matchingStudents) && count($matchingStudents) > 1): ?>
            <!-- Multiple teachers found - show selection -->
            <div class="card">
                <h3>Select Your Teacher</h3>
                <p>You are registered in multiple teachers' classes. Please select which class to view:</p>
                
                <form method="POST" action="">
                    <input type="hidden" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                    <input type="hidden" name="usn" value="<?php echo htmlspecialchars($_POST['usn'] ?? ''); ?>">
                    
                    <div style="display: grid; gap: 15px; margin: 20px 0;">
                        <?php foreach ($matchingStudents as $student): ?>
                            <label class="teacher-option" style="display: block; padding: 15px; border: 2px solid #ddd; border-radius: 8px; cursor: pointer; transition: all 0.3s;">
                                <input type="radio" name="student_id" value="<?php echo $student['id']; ?>" required style="margin-right: 10px;">
                                <strong><?php echo sanitize($student['teacher_name']); ?></strong>
                                <br>
                                <small style="color: #666; margin-left: 24px;">Subjects: <?php echo sanitize($student['subjects']); ?></small>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Continue to Dashboard</button>
                </form>
            </div>
        <?php else: ?>
            <!-- Standard login form -->
            <div class="card">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="name">Full Name:</label>
                        <input type="text" id="name" name="name" required placeholder="Enter your full name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="usn">USN:</label>
                        <input type="text" id="usn" name="usn" required placeholder="Enter your USN" style="text-transform: uppercase;" value="<?php echo htmlspecialchars($_POST['usn'] ?? ''); ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Login</button>
                </form>
                
                <div class="info-box">
                    <p><small>📌 No password required. Use your name and USN as registered by your teacher.</small></p>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="footer-links">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>
</body>
</html>
