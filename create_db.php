<?php
/**
 * Database Initialization Script
 * Creates SQLite database with two tables: users and attendance
 * Run this file first: php create_db.php
 */

// Database configuration
$dataDir = 'data';
$dbFile = $dataDir . '/attendance.db';

try {
    // Create data directory if it doesn't exist
    if (!file_exists($dataDir)) {
        if (!mkdir($dataDir, 0777, true)) {
            throw new Exception("Failed to create data directory");
        }
        echo "✓ Created directory: $dataDir\n";
    }
    
    // Create SQLite database connection
    $pdo = new PDO("sqlite:$dbFile");
    
    // Set error mode to exceptions for better error handling
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create teachers table
    // Stores teacher accounts with authentication
    $teachersTable = "CREATE TABLE IF NOT EXISTS teachers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password TEXT NOT NULL,
        subjects TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($teachersTable);
    echo "✓ Table 'teachers' created successfully\n";
    echo "  Columns: id, name, email, password, subjects (comma-separated), created_at\n";
    
    // Create students table
    // Stores students added by teachers (allows same student in multiple teachers' classes)
    $studentsTable = "CREATE TABLE IF NOT EXISTS students (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        usn TEXT NOT NULL,
        teacher_id INTEGER NOT NULL,
        added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (teacher_id) REFERENCES teachers(id),
        UNIQUE(usn, teacher_id)
    )";
    
    $pdo->exec($studentsTable);
    echo "✓ Table 'students' created successfully\n";
    echo "  Columns: id, name, usn, teacher_id, added_at\n";
    echo "  Note: Same student (USN) can be added by multiple teachers\n";
    
    // Create attendance table
    // Stores attendance records marked by teachers
    $attendanceTable = "CREATE TABLE IF NOT EXISTS attendance (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        student_id INTEGER NOT NULL,
        teacher_id INTEGER NOT NULL,
        subject TEXT NOT NULL,
        date TEXT NOT NULL,
        time TEXT NOT NULL,
        status TEXT DEFAULT 'present',
        FOREIGN KEY (student_id) REFERENCES students(id),
        FOREIGN KEY (teacher_id) REFERENCES teachers(id)
    )";
    
    $pdo->exec($attendanceTable);
    echo "✓ Table 'attendance' created successfully\n";
    echo "  Columns: id, student_id, teacher_id, subject, date, time, status\n";
    
    // Create indexes for better query performance
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_teachers_email ON teachers(email)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_students_usn ON students(usn)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_attendance_date ON attendance(date)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_attendance_student ON attendance(student_id)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_attendance_teacher ON attendance(teacher_id)");
    
    echo "\n✓ Database created successfully!\n";
    echo "✓ Location: $dbFile\n";
    echo "\n🚀 Next steps:\n";
    echo "  1. Start the server: php -S localhost:8000\n";
    echo "  2. Visit: http://localhost:8000\n";
    
} catch (PDOException $e) {
    die("❌ Database error: " . $e->getMessage() . "\n");
} catch (Exception $e) {
    die("❌ Error: " . $e->getMessage() . "\n");
}
?>
