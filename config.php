<?php
/**
 * Configuration File
 * Database connection and utility functions
 * Include this file in all pages that need database access
 */

// Set timezone to Indian Standard Time
date_default_timezone_set('Asia/Kolkata');

// Database configuration
$dbFile = 'data/attendance.db';

try {
    // Create PDO connection to SQLite database
    $pdo = new PDO("sqlite:$dbFile");
    
    // Set error mode to exceptions for better error handling
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set fetch mode to associative array by default
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // Log error and show user-friendly message
    error_log("Database connection error: " . $e->getMessage());
    die("Unable to connect to database. Please ensure create_db.php has been run.");
}

/**
 * Sanitize input string
 * Trims whitespace and converts special characters to HTML entities
 * Prevents XSS (Cross-Site Scripting) attacks
 * 
 * @param string $s - The string to sanitize
 * @return string - Sanitized string safe for output
 */
function sanitize($s) {
    return htmlspecialchars(trim($s), ENT_QUOTES, 'UTF-8');
}
?>
