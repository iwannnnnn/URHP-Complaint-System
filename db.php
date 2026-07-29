<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Define both databases explicitly
define('DB_ADUAN', 'db_eaduan'); 
define('DB_STUDENTS', 'dbstudentsphg');

// Connection 1: For your e-Aduan tables
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_ADUAN.";charset=".DB_CHARSET, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
    }
    return $pdo;
}

// Connection 2: For the lecturer's tables
function getStudentDB(): PDO {
    static $studentPdo = null;
    if ($studentPdo === null) {
        $studentPdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_STUDENTS.";charset=".DB_CHARSET, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
    }
    return $studentPdo;
}
?>