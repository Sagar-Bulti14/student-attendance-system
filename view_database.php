<?php
/**
 * Database Viewer - View all tables and data
 */
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Viewer</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background: #4CAF50;
            color: white;
            font-weight: 600;
        }
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .table-section {
            margin: 30px 0;
        }
        .table-title {
            font-size: 1.5em;
            color: #333;
            margin: 20px 0 10px 0;
            padding: 10px;
            background: #e8f5e9;
            border-left: 4px solid #4CAF50;
        }
        .count {
            color: #666;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>🗄️ Database Viewer</h1>
            <p>View all data in the attendance system</p>
        </header>

        <?php
        // Teachers Table
        echo '<div class="table-section">';
        echo '<h2 class="table-title">👨‍🏫 Teachers Table</h2>';
        try {
            $stmt = $pdo->query("SELECT id, name, email, subjects, created_at FROM teachers ORDER BY created_at DESC");
            $teachers = $stmt->fetchAll();
            
            if (count($teachers) > 0) {
                echo '<p class="count">Total: ' . count($teachers) . ' teachers</p>';
                echo '<table>';
                echo '<tr><th>ID</th><th>Name</th><th>Email</th><th>Subjects</th><th>Created</th></tr>';
                foreach ($teachers as $teacher) {
                    echo '<tr>';
                    echo '<td>' . $teacher['id'] . '</td>';
                    echo '<td>' . htmlspecialchars($teacher['name']) . '</td>';
                    echo '<td>' . htmlspecialchars($teacher['email']) . '</td>';
                    echo '<td>' . htmlspecialchars($teacher['subjects']) . '</td>';
                    echo '<td>' . date('Y-m-d H:i', strtotime($teacher['created_at'])) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<p>No teachers found.</p>';
            }
        } catch (PDOException $e) {
            echo '<p class="error">Error loading teachers: ' . $e->getMessage() . '</p>';
        }
        echo '</div>';

        // Students Table
        echo '<div class="table-section">';
        echo '<h2 class="table-title">👨‍🎓 Students Table</h2>';
        try {
            $stmt = $pdo->query("
                SELECT s.id, s.name, s.usn, s.teacher_id, t.name as teacher_name, s.added_at
                FROM students s
                JOIN teachers t ON s.teacher_id = t.id
                ORDER BY s.added_at DESC
            ");
            $students = $stmt->fetchAll();
            
            if (count($students) > 0) {
                echo '<p class="count">Total: ' . count($students) . ' students</p>';
                echo '<table>';
                echo '<tr><th>ID</th><th>Name</th><th>USN</th><th>Teacher</th><th>Added</th></tr>';
                foreach ($students as $student) {
                    echo '<tr>';
                    echo '<td>' . $student['id'] . '</td>';
                    echo '<td>' . htmlspecialchars($student['name']) . '</td>';
                    echo '<td>' . htmlspecialchars($student['usn']) . '</td>';
                    echo '<td>' . htmlspecialchars($student['teacher_name']) . '</td>';
                    echo '<td>' . date('Y-m-d H:i', strtotime($student['added_at'])) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<p>No students found.</p>';
            }
        } catch (PDOException $e) {
            echo '<p class="error">Error loading students: ' . $e->getMessage() . '</p>';
        }
        echo '</div>';

        // Attendance Table
        echo '<div class="table-section">';
        echo '<h2 class="table-title">📋 Attendance Records</h2>';
        try {
            $stmt = $pdo->query("
                SELECT a.id, s.name as student_name, s.usn, t.name as teacher_name, 
                       a.subject, a.date, a.status
                FROM attendance a
                JOIN students s ON a.student_id = s.id
                JOIN teachers t ON a.teacher_id = t.id
                ORDER BY a.date DESC, a.id DESC
                LIMIT 100
            ");
            $attendance = $stmt->fetchAll();
            
            // Get total count
            $countStmt = $pdo->query("SELECT COUNT(*) as total FROM attendance");
            $totalCount = $countStmt->fetch()['total'];
            
            if (count($attendance) > 0) {
                echo '<p class="count">Total: ' . $totalCount . ' records (showing latest 100)</p>';
                echo '<table>';
                echo '<tr><th>ID</th><th>Student</th><th>USN</th><th>Teacher</th><th>Subject</th><th>Date</th><th>Status</th></tr>';
                foreach ($attendance as $record) {
                    $statusClass = $record['status'] === 'Present' ? 'success' : 'error';
                    echo '<tr>';
                    echo '<td>' . $record['id'] . '</td>';
                    echo '<td>' . htmlspecialchars($record['student_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($record['usn']) . '</td>';
                    echo '<td>' . htmlspecialchars($record['teacher_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($record['subject']) . '</td>';
                    echo '<td>' . $record['date'] . '</td>';
                    echo '<td><span class="' . $statusClass . '">' . $record['status'] . '</span></td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<p>No attendance records found.</p>';
            }
        } catch (PDOException $e) {
            echo '<p class="error">Error loading attendance: ' . $e->getMessage() . '</p>';
        }
        echo '</div>';
        ?>

        <div class="footer-links" style="margin-top: 30px;">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>
</body>
</html>
