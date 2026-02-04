<?php
/**
 * Student Dashboard
 * View attendance records and percentage
 */
session_start();
require_once 'config.php';

// Check authentication
if (!isset($_SESSION['student_id']) || $_SESSION['user_type'] !== 'student') {
    header('Location: student_login.php');
    exit;
}

$studentId = $_SESSION['student_id'];
$studentName = $_SESSION['student_name'];
$studentUsn = $_SESSION['student_usn'];

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Get attendance records grouped by subject
$stmt = $pdo->prepare("
    SELECT 
        a.subject,
        a.date,
        a.time,
        a.status,
        t.name as teacher_name
    FROM attendance a
    JOIN teachers t ON a.teacher_id = t.id
    WHERE a.student_id = :sid
    ORDER BY a.date DESC, a.time DESC
");
$stmt->execute([':sid' => $studentId]);
$records = $stmt->fetchAll();

// Calculate attendance statistics by subject
$subjectStats = [];

// Get the teacher who added this student and their subjects
$studentStmt = $pdo->prepare("
    SELECT s.teacher_id, t.name as teacher_name, t.subjects
    FROM students s
    JOIN teachers t ON s.teacher_id = t.id
    WHERE s.id = :sid
");
$studentStmt->execute([':sid' => $studentId]);
$studentData = $studentStmt->fetch();

if ($studentData) {
    $teacherId = $studentData['teacher_id'];
    $teacherName = $studentData['teacher_name'];
    $teacherSubjects = explode(',', $studentData['subjects']);
    
    // For each subject taught by this teacher, calculate attendance
    foreach ($teacherSubjects as $subject) {
        $subject = trim($subject);
        
        // Get total classes conducted by this teacher for this subject
        $totalStmt = $pdo->prepare("
            SELECT COUNT(DISTINCT date) as total
            FROM attendance
            WHERE teacher_id = :tid AND subject = :subject
        ");
        $totalStmt->execute([':tid' => $teacherId, ':subject' => $subject]);
        $totalClasses = $totalStmt->fetch()['total'];
        
        // Get classes attended by this student for this subject
        $attendedStmt = $pdo->prepare("
            SELECT COUNT(*) as attended
            FROM attendance
            WHERE student_id = :sid AND teacher_id = :tid AND subject = :subject AND status = 'present'
        ");
        $attendedStmt->execute([':sid' => $studentId, ':tid' => $teacherId, ':subject' => $subject]);
        $classesAttended = $attendedStmt->fetch()['attended'];
        
        // Calculate percentage
        $percentage = $totalClasses > 0 ? round(($classesAttended / $totalClasses) * 100, 2) : 0;
        
        $subjectStats[$subject] = [
            'total' => $totalClasses,
            'attended' => $classesAttended,
            'percentage' => $percentage,
            'teacher' => $teacherName,
            'teacher_id' => $teacherId
        ];
    }
}

// Overall statistics
$totalClasses = count($records);
$totalPresent = count(array_filter($records, fn($r) => $r['status'] === 'present'));
$overallPercentage = $totalClasses > 0 ? round(($totalPresent / $totalClasses) * 100, 2) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>👨‍🎓 Student Dashboard</h1>
            <p>Welcome, <?php echo sanitize($studentName); ?> (<?php echo sanitize($studentUsn); ?>)</p>
        </header>
        
        <!-- Overall Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Classes</h3>
                <p class="stat-number"><?php echo $totalClasses; ?></p>
            </div>
            <div class="stat-card">
                <h3>Classes Attended</h3>
                <p class="stat-number"><?php echo $totalPresent; ?></p>
            </div>
            <div class="stat-card">
                <h3>Overall Attendance</h3>
                <p class="stat-number <?php echo $overallPercentage >= 75 ? 'text-success' : 'text-danger'; ?>">
                    <?php echo $overallPercentage; ?>%
                </p>
            </div>
        </div>
        
        <!-- Subject-wise Attendance -->
        <?php if (!empty($subjectStats)): ?>
            <div class="card">
                <h2>Subject-wise Attendance</h2>
                <div class="subject-grid">
                    <?php foreach ($subjectStats as $subject => $stats): ?>
                        <div class="subject-card">
                            <h3><?php echo sanitize($subject); ?></h3>
                            <p class="teacher-name">Teacher: <?php echo sanitize($stats['teacher']); ?></p>
                            <div class="attendance-details">
                                <p><strong>Total Classes:</strong> <?php echo $stats['total']; ?></p>
                                <p><strong>Classes Attended:</strong> <?php echo $stats['attended']; ?></p>
                            </div>
                            <div class="progress-container">
                                <div class="progress-bar" style="width: <?php echo $stats['percentage']; ?>%"></div>
                            </div>
                            <p class="attendance-stats">
                                <span class="percentage <?php echo $stats['percentage'] >= 75 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo $stats['percentage']; ?>%
                                </span>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Attendance History -->
        <div class="card">
            <h2>Attendance History</h2>
            
            <?php if (empty($records)): ?>
                <p class="no-records">No attendance records yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Subject</th>
                                <th>Teacher</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $record): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($record['date'])); ?></td>
                                    <td><?php echo date('h:i A', strtotime($record['time'])); ?></td>
                                    <td><?php echo sanitize($record['subject']); ?></td>
                                    <td><?php echo sanitize($record['teacher_name']); ?></td>
                                    <td>
                                        <span class="badge-success">✓ Present</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="record-count">
                    Total: <?php echo count($records); ?> record(s)
                </div>
            <?php endif; ?>
        </div>
        
        <div class="footer-links">
            <a href="?action=logout">🚪 Logout</a>
        </div>
    </div>
</body>
</html>
