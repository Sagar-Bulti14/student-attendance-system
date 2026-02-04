<?php
/**
 * Teacher Profile Page
 * View and update teacher profile information
 */
session_start();
require_once 'config.php';

// Check authentication
if (!isset($_SESSION['teacher_id']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: teacher_login.php');
    exit;
}

$teacherId = $_SESSION['teacher_id'];
$message = '';
$messageType = '';

// Get teacher details
$stmt = $pdo->prepare("SELECT name, email, subjects, created_at FROM teachers WHERE id = :id");
$stmt->execute([':id' => $teacherId]);
$teacher = $stmt->fetch();

// Get statistics
$studentsStmt = $pdo->prepare("SELECT COUNT(*) as count FROM students WHERE teacher_id = :tid");
$studentsStmt->execute([':tid' => $teacherId]);
$totalStudents = $studentsStmt->fetch()['count'];

$attendanceStmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE teacher_id = :tid");
$attendanceStmt->execute([':tid' => $teacherId]);
$totalAttendance = $attendanceStmt->fetch()['count'];

// Get unique dates when attendance was marked
$datesStmt = $pdo->prepare("SELECT COUNT(DISTINCT date) as count FROM attendance WHERE teacher_id = :tid");
$datesStmt->execute([':tid' => $teacherId]);
$totalClasses = $datesStmt->fetch()['count'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name'] ?? '');
    $subjects = sanitize($_POST['subjects'] ?? '');
    
    if (empty($name) || empty($subjects)) {
        $message = 'Name and subjects are required';
        $messageType = 'error';
    } else {
        try {
            $updateStmt = $pdo->prepare("UPDATE teachers SET name = :name, subjects = :subjects WHERE id = :id");
            $updateStmt->execute([':name' => $name, ':subjects' => $subjects, ':id' => $teacherId]);
            
            $_SESSION['teacher_name'] = $name;
            $_SESSION['teacher_subjects'] = $subjects;
            
            $message = 'Profile updated successfully';
            $messageType = 'success';
            
            // Refresh teacher data
            $teacher['name'] = $name;
            $teacher['subjects'] = $subjects;
        } catch (PDOException $e) {
            $message = 'Failed to update profile';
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
    <title>Teacher Profile</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>👨‍🏫 Teacher Profile</h1>
            <p>Manage your account information</p>
        </header>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Profile Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Students</h3>
                <p class="stat-number"><?php echo $totalStudents; ?></p>
            </div>
            <div class="stat-card">
                <h3>Classes Conducted</h3>
                <p class="stat-number"><?php echo $totalClasses; ?></p>
            </div>
            <div class="stat-card">
                <h3>Total Attendance Records</h3>
                <p class="stat-number"><?php echo $totalAttendance; ?></p>
            </div>
        </div>
        
        <!-- Profile Information -->
        <div class="card">
            <h2>Profile Information</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Full Name:</label>
                    <input type="text" id="name" name="name" required value="<?php echo sanitize($teacher['name']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" disabled value="<?php echo sanitize($teacher['email']); ?>">
                    <small style="color: #718096;">Email cannot be changed</small>
                </div>
                
                <div class="form-group">
                    <label for="subjects">Subjects (comma-separated):</label>
                    <input type="text" id="subjects" name="subjects" required value="<?php echo sanitize($teacher['subjects']); ?>">
                    <small style="color: #718096;">Enter multiple subjects separated by commas</small>
                </div>
                
                <div class="info-box">
                    <p><strong>Member Since:</strong> <?php echo date('F j, Y', strtotime($teacher['created_at'])); ?></p>
                </div>
                
                <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
            </form>
        </div>
        
        <div class="footer-links">
            <a href="teacher_dashboard.php">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>
