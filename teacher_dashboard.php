<?php
/**
 * Teacher Dashboard
 * Manage students and mark attendance
 */
session_start();
require_once 'config.php';

// Check authentication
if (!isset($_SESSION['teacher_id']) || $_SESSION['user_type'] !== 'teacher') {
    header('Location: teacher_login.php');
    exit;
}

$teacherId = $_SESSION['teacher_id'];
$teacherName = $_SESSION['teacher_name'];
$subjects = $_SESSION['teacher_subjects'];
$subjectsArray = array_map('trim', explode(',', $subjects));

$message = '';
$messageType = '';

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Handle add student
if (isset($_POST['add_student'])) {
    $studentName = sanitize($_POST['student_name'] ?? '');
    $usn = strtoupper(sanitize($_POST['usn'] ?? ''));
    
    if (empty($studentName) || empty($usn)) {
        $message = 'Name and USN are required';
        $messageType = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO students (name, usn, teacher_id) VALUES (:name, :usn, :teacher_id)");
            $stmt->bindParam(':name', $studentName);
            $stmt->bindParam(':usn', $usn);
            $stmt->bindParam(':teacher_id', $teacherId);
            $stmt->execute();
            
            $message = 'Student added successfully';
            $messageType = 'success';
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
                $message = 'You have already added this student (USN: ' . $usn . ') to your class';
                $messageType = 'error';
            } else {
                $message = 'Failed to add student';
                $messageType = 'error';
            }
            error_log($e->getMessage());
        }
    }
}

// Handle mark attendance
if (isset($_POST['mark_attendance'])) {
    $studentIds = $_POST['students'] ?? [];
    $selectedSubject = sanitize($_POST['subject'] ?? '');
    $date = date('Y-m-d');
    $time = date('H:i:s');
    
    if (empty($studentIds)) {
        $message = 'Please select at least one student';
        $messageType = 'error';
    } elseif (empty($selectedSubject)) {
        $message = 'Please select a subject';
        $messageType = 'error';
    } else {
        try {
            $pdo->beginTransaction();
            
            foreach ($studentIds as $studentId) {
                // Check if already marked today for this subject
                $checkStmt = $pdo->prepare("SELECT id FROM attendance WHERE student_id = :sid AND teacher_id = :tid AND subject = :subject AND date = :date");
                $checkStmt->execute([':sid' => $studentId, ':tid' => $teacherId, ':subject' => $selectedSubject, ':date' => $date]);
                
                if (!$checkStmt->fetch()) {
                    $stmt = $pdo->prepare("INSERT INTO attendance (student_id, teacher_id, subject, date, time, status) VALUES (:sid, :tid, :subject, :date, :time, 'present')");
                    $stmt->execute([
                        ':sid' => $studentId,
                        ':tid' => $teacherId,
                        ':subject' => $selectedSubject,
                        ':date' => $date,
                        ':time' => $time
                    ]);
                }
            }
            
            $pdo->commit();
            $message = 'Attendance marked for ' . count($studentIds) . ' student(s) in ' . $selectedSubject;
            $messageType = 'success';
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = 'Failed to mark attendance';
            $messageType = 'error';
            error_log($e->getMessage());
        }
    }
}

// Handle delete student
if (isset($_GET['delete_student'])) {
    $studentId = filter_var($_GET['delete_student'], FILTER_VALIDATE_INT);
    if ($studentId) {
        try {
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = :id AND teacher_id = :tid");
            $stmt->execute([':id' => $studentId, ':tid' => $teacherId]);
            $message = 'Student deleted';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Failed to delete student';
            $messageType = 'error';
        }
    }
}

// Get teacher's students
$studentsStmt = $pdo->prepare("SELECT id, name, usn, added_at FROM students WHERE teacher_id = :tid ORDER BY name");
$studentsStmt->execute([':tid' => $teacherId]);
$students = $studentsStmt->fetchAll();

// Get today's attendance
$todayDate = date('Y-m-d');
$todayStmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE teacher_id = :tid AND date = :date");
$todayStmt->execute([':tid' => $teacherId, ':date' => $todayDate]);
$todayCount = $todayStmt->fetch()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>👨‍🏫 Teacher Dashboard</h1>
            <p>Welcome, <?php echo sanitize($teacherName); ?> | Subjects: <?php echo sanitize($subjects); ?></p>
        </header>
        
        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Students</h3>
                <p class="stat-number"><?php echo count($students); ?></p>
            </div>
            <div class="stat-card">
                <h3>Today's Attendance</h3>
                <p class="stat-number"><?php echo $todayCount; ?></p>
            </div>
        </div>
        
        <!-- Add Student -->
        <div class="card">
            <h2>Add New Student</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="student_name">Student Name:</label>
                        <input type="text" id="student_name" name="student_name" required placeholder="Full name">
                    </div>
                    <div class="form-group">
                        <label for="usn">USN:</label>
                        <input type="text" id="usn" name="usn" required placeholder="USN" style="text-transform: uppercase;">
                    </div>
                    <button type="submit" name="add_student" class="btn btn-primary">Add Student</button>
                </div>
            </form>
        </div>
        
        <!-- Mark Attendance -->
        <div class="card">
            <h2>Mark Attendance - <?php echo date('l, F j, Y'); ?></h2>
            
            <?php if (empty($students)): ?>
                <p class="no-records">No students added yet. Please add students first.</p>
            <?php else: ?>
                <form method="POST" action="">
                    <!-- Subject Selection -->
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="subject">Select Subject:</label>
                        <select name="subject" id="subject" required style="padding: 10px; border: 2px solid #ddd; border-radius: 6px; font-size: 1rem;">
                            <option value="">-- Choose Subject --</option>
                            <?php foreach ($subjectsArray as $subj): ?>
                                <option value="<?php echo sanitize($subj); ?>"><?php echo sanitize($subj); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="attendance-table">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" id="select-all" onclick="toggleAll(this)"></th>
                                    <th>Name</th>
                                    <th>USN</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                    <?php
                                    // Get all subjects marked today for this student
                                    $checkStmt = $pdo->prepare("SELECT subject FROM attendance WHERE student_id = :sid AND teacher_id = :tid AND date = :date");
                                    $checkStmt->execute([':sid' => $student['id'], ':tid' => $teacherId, ':date' => $todayDate]);
                                    $markedSubjects = $checkStmt->fetchAll(PDO::FETCH_COLUMN);
                                    $markedSubjectsJson = json_encode($markedSubjects);
                                    ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" 
                                                   name="students[]" 
                                                   value="<?php echo $student['id']; ?>" 
                                                   class="student-checkbox"
                                                   data-student-id="<?php echo $student['id']; ?>"
                                                   data-marked-subjects='<?php echo htmlspecialchars($markedSubjectsJson); ?>'>
                                        </td>
                                        <td><?php echo sanitize($student['name']); ?></td>
                                        <td><?php echo sanitize($student['usn']); ?></td>
                                        <td>
                                            <?php if (!empty($markedSubjects)): ?>
                                                <span class="badge-success" title="Marked for: <?php echo implode(', ', $markedSubjects); ?>">
                                                    ✓ <?php echo implode(', ', $markedSubjects); ?>
                                                </span>
                                            <?php endif; ?>
                                            <a href="?delete_student=<?php echo $student['id']; ?>" 
                                               class="btn-delete" 
                                               onclick="return confirm('Delete this student?')">
                                                🗑️ Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" name="mark_attendance" class="btn btn-primary" style="margin-top: 15px;">
                        Mark Selected as Present
                    </button>
                </form>
            <?php endif; ?>
        </div>
        
        <div class="footer-links">
            <a href="teacher_profile.php">👤 View Profile</a> | 
            <a href="?action=logout">🚪 Logout</a>
        </div>
    </div>
    
    <script>
        // Handle subject selection change
        document.getElementById('subject').addEventListener('change', function() {
            const selectedSubject = this.value;
            const checkboxes = document.querySelectorAll('.student-checkbox');
            const selectAllCheckbox = document.getElementById('select-all');
            
            // Reset select all checkbox
            selectAllCheckbox.checked = false;
            
            checkboxes.forEach(checkbox => {
                const markedSubjects = JSON.parse(checkbox.dataset.markedSubjects || '[]');
                
                if (selectedSubject && markedSubjects.includes(selectedSubject)) {
                    // Already marked for this subject - check and disable
                    checkbox.checked = true;
                    checkbox.disabled = true;
                    checkbox.parentElement.parentElement.style.opacity = '0.6';
                } else {
                    // Not marked for this subject - enable
                    checkbox.checked = false;
                    checkbox.disabled = false;
                    checkbox.parentElement.parentElement.style.opacity = '1';
                }
            });
        });
        
        function toggleAll(source) {
            const checkboxes = document.querySelectorAll('.student-checkbox:not([disabled])');
            checkboxes.forEach(checkbox => checkbox.checked = source.checked);
        }
        
        // Trigger change on page load if subject is pre-selected
        window.addEventListener('load', function() {
            const subjectSelect = document.getElementById('subject');
            if (subjectSelect.value) {
                subjectSelect.dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>
</html>
