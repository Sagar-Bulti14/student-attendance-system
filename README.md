# 📋 Student Attendance System

A simple, secure PHP-based student attendance management system using SQLite database. Features role-based access for teachers and students with multi-teacher and multi-subject support.

## ✨ Features

### 👨‍🏫 Teacher Features
- **Secure Registration & Login**: Email and password authentication with bcrypt hashing
- **Student Management**: Add and delete students with unique USN identification
- **Multi-Subject Support**: Teach multiple subjects (comma-separated)
- **Attendance Marking**: Mark attendance with subject selection
- **Profile Management**: View and update name and subjects
- **Dashboard**: Complete student list with attendance status

### 👨‍🎓 Student Features
- **Simple Login**: Name and USN only (no password required)
- **Overall Statistics**: View total attendance percentage
- **Per-Subject Breakdown**: Separate stats for each subject/teacher
- **Attendance History**: Chronological record with dates
- **Visual Indicators**: Color-coded percentages and progress bars
- **Total Classes Tracking**: See total classes vs attended per subject

### 🔒 Security
- Password hashing using bcrypt
- PDO prepared statements (SQL injection protection)
- XSS prevention with htmlspecialchars
- Session-based authentication
- Role-based access control
- Unauthorized access redirects

### 🎓 Multi-Teacher & Multi-Subject
- Independent teacher accounts
- Each teacher manages their own students
- Teachers can register with multiple subjects
- Subject-specific attendance tracking
- Complete data isolation between teachers
- Subject dropdown in attendance marking

## 🛠️ Technical Stack

- **Backend**: PHP 8.2+
- **Database**: SQLite3 with PDO
- **Frontend**: HTML5, CSS3 (Mobile-first Responsive)
- **JavaScript**: Vanilla JS for interactions
- **Server**: PHP built-in development server
- **Timezone**: Asia/Kolkata

## 📁 Project Structure

```
weblab mini project/
├── config.php              # Database connection & utilities
├── create_db.php          # Database initialization script
├── index.php              # Landing page with role selection
├── styles.css             # Responsive CSS styles
│
├── teacher_register.php   # Teacher registration
├── teacher_login.php      # Teacher authentication
├── teacher_dashboard.php  # Student management & attendance marking
├── teacher_profile.php    # Teacher profile view/edit
│
├── student_login.php      # Student authentication
├── student_dashboard.php  # Student attendance view
│
├── data/
│   └── attendance.db     # SQLite database (auto-created)
│
├── TEST_REPORT.md        # Comprehensive test documentation
└── README.md             # This file
```

## 🗄️ Database Schema

### Teachers Table
```sql
CREATE TABLE teachers (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT UNIQUE NOT NULL,
    password TEXT NOT NULL,
    subjects TEXT NOT NULL,        -- Comma-separated subjects
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

### Students Table
```sql
CREATE TABLE students (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    usn TEXT UNIQUE NOT NULL,
    teacher_id INTEGER NOT NULL,
    added_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);
```

### Attendance Table
```sql
CREATE TABLE attendance (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id INTEGER NOT NULL,
    teacher_id INTEGER NOT NULL,
    subject TEXT NOT NULL,
    date DATE NOT NULL,
    time TIME NOT NULL,
    status TEXT DEFAULT 'present',
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
);
```

## 🚀 Installation & Setup

### Step 1: Prerequisites
- PHP 8.2+ installed (XAMPP recommended for Windows)
- SQLite extension enabled (usually built-in)

### Step 2: Clone/Download Project
```bash
cd "c:\Users\YourName\Desktop"
# Extract or clone the project folder
```

### Step 3: Create Database
```bash
cd "weblab mini project"
php create_db.php
```

Expected output:
```
✓ Table 'teachers' created successfully
✓ Table 'students' created successfully
✓ Table 'attendance' created successfully
✓ Database created successfully!
```

### Step 4: Start Server
```bash
php -S localhost:8000
```

Or with full path:
```bash
C:\xampp\php\php.exe -S localhost:8000
```

### Step 5: Access Application
Open browser and navigate to:
```
http://localhost:8000
```

## 📖 Usage Guide

### For Teachers

#### 1. Register
1. Go to `http://localhost:8000`
2. Click "Teacher Login"
3. Click "New Teacher? Register"
4. Fill in details:
   - Name: Your full name
   - Email: Valid email address
   - Subjects: Comma-separated (e.g., "Math, Physics, Chemistry")
   - Password: At least 6 characters
   - Confirm Password: Match above
5. Click "Register"

#### 2. Login
1. Enter registered email and password
2. Click "Login"
3. Redirects to Teacher Dashboard

#### 3. Add Students
1. In "Add New Student" section:
   - Enter student name
   - Enter unique USN (e.g., CS101)
2. Click "Add Student"
3. Student appears in list below

#### 4. Mark Attendance
1. Select subject from dropdown
2. Check boxes next to present students
3. Click "Mark Attendance"
4. Success message confirms marking

#### 5. Manage Profile
1. Click "Profile" in navigation
2. View current information
3. Click "Edit Profile" to update
4. Modify name or subjects
5. Click "Update Profile"

### For Students

#### 1. Login
1. Go to `http://localhost:8000`
2. Click "Student Login"
3. Enter your name (as added by teacher)
4. Enter your USN
5. Click "Login"

#### 2. View Dashboard
- **Overall Attendance**: Total percentage across all subjects
- **Subject-wise Stats**: Individual subject breakdown
- **Attendance History**: Chronological records

## 🎨 Features in Detail

### Multi-Subject Support
Teachers can register with multiple subjects by entering them separated by commas:
```
Example: Mathematics, Physics, Chemistry
```

The system will:
- Store subjects in database
- Populate dropdown in attendance marking
- Track attendance separately per subject
- Show per-subject statistics to students

### Per-Subject Statistics
Students see detailed breakdown:
- Subject name
- Teacher name
- Total classes conducted by teacher
- Classes attended by student
- Attendance percentage
- Color-coded indicator (Red <75%, Orange 75-85%, Green >85%)

### Session Management
- Teachers: Session stores teacher ID, name, and email
- Students: Session stores student ID, name, and USN
- Logout clears session and redirects to home
- Unauthorized access redirects to appropriate login

### Responsive Design
- Mobile-first CSS approach
- Works on phones, tablets, and desktops
- Touch-friendly interfaces
- Gradient backgrounds and modern UI
- Progress bars and visual indicators

## 🔧 Configuration

### Change Timezone
Edit `config.php`:
```php
date_default_timezone_set('Asia/Kolkata');  // Change to your timezone
```

### Database Location
By default: `data/attendance.db`

To change, edit `config.php`:
```php
$dbPath = __DIR__ . '/data/attendance.db';  // Modify path
```

## 🧪 Testing

The system has been comprehensively tested with:
- ✅ 18 automated tests (100% pass rate)
- ✅ Teacher registration and login
- ✅ Student management operations
- ✅ Attendance marking for multiple subjects
- ✅ Multi-teacher functionality
- ✅ Student login and dashboard
- ✅ Profile management
- ✅ Session handling and security

See `TEST_REPORT.md` for detailed test results.

## 🐛 Troubleshooting

### Database Not Created
```bash
# Check if data folder exists
mkdir data

# Run create script
php create_db.php
```

### Server Won't Start
```bash
# Check if port 8000 is in use
netstat -ano | findstr :8000

# Try different port
php -S localhost:8080
```

### PHP Not Found
```bash
# Use full path to PHP
C:\xampp\php\php.exe -S localhost:8000

# Or add PHP to PATH environment variable
```

### Students Not Appearing
- Ensure you're logged in as the teacher who added them
- Each teacher only sees their own students
- Check database: Students have teacher_id foreign key

### Attendance Not Marking
- Select a subject from dropdown first
- Check at least one student checkbox
- Verify student hasn't been marked today for that subject

## 📊 System Limits

- **Teachers**: Unlimited
- **Students per Teacher**: Unlimited
- **Subjects per Teacher**: Unlimited (comma-separated)
- **Attendance Records**: Unlimited
- **Database Size**: Limited only by disk space (SQLite)

## 🔐 Security Best Practices

1. **Production Deployment**:
   - Change default timezone if needed
   - Use HTTPS in production
   - Set secure session parameters
   - Implement rate limiting for login attempts

2. **Database**:
   - Keep `data/` folder outside web root in production
   - Regular backups recommended
   - Monitor database size

3. **Passwords**:
   - Minimum 6 characters enforced
   - Bcrypt hashing (cost factor 10)
   - No plain text storage

## 🎯 Future Enhancements (Optional)

- Email verification for teachers
- Password reset functionality
- Export attendance to CSV/Excel
- Attendance reports and analytics
- Email notifications for low attendance
- Admin panel for system management
- Bulk student upload (CSV)
- Date range filtering for attendance
- Student profile pictures

## 📝 License

This project is created for educational purposes. Feel free to use and modify as needed.

## 👨‍💻 Development

**Language**: PHP  
**Database**: SQLite  
**Style**: Minimal dependencies, single-file architecture  
**Tested**: Windows 10/11, XAMPP, PHP 8.2.12  

## 📞 Support

For issues or questions:
1. Check `TEST_REPORT.md` for verification
2. Review troubleshooting section above
3. Verify all files are present in project structure
4. Ensure PHP version is 8.2 or higher

---

**Last Updated**: December 9, 2025  
**Version**: 1.0  
**Status**: Production Ready ✅
