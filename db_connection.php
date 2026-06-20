<?php
/**
 * JamboSafari Database Connection Configuration
 * 
 * This file establishes connection to MySQL database and provides
 * helper functions for database operations.
 */

// =============================================
// DATABASE CONFIGURATION
// =============================================
define('DB_HOST', 'localhost');     // Database host (usually localhost)
define('DB_USER', 'root');          // Database username (default XAMPP: root)
define('DB_PASS', '');              // Database password (default XAMPP: empty)
define('DB_NAME', 'jambosafari');   // Database name

// =============================================
// ESTABLISH CONNECTION
// =============================================
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // Log error securely (don't show details to users in production)
    error_log("Database connection failed: " . $conn->connect_error);
    die("Sorry, we're experiencing technical difficulties. Please try again later.");
}

// Set charset to UTF-8 for proper character encoding
if (!$conn->set_charset("utf8mb4")) {
    error_log("Error setting charset: " . $conn->error);
}

// =============================================
// DATABASE HELPER FUNCTIONS
// =============================================

/**
 * Fetch all rows from a result set as an associative array
 * 
 * @param mysqli_result $result MySQLi result object
 * @return array Array of associative arrays
 */
function fetchAll($result) {
    $data = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }
    return $data;
}

/**
 * Fetch a single row from a result set
 * 
 * @param mysqli_result $result MySQLi result object
 * @return array|null Associative array or null if no results
 */
function fetchOne($result) {
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

/**
 * Prepare and execute a SQL statement with parameters
 * 
 * @param string $sql SQL query with placeholders (?)
 * @param string $types Data types for bind_param (i=integer, d=double, s=string, b=blob)
 * @param mixed ...$params Parameters to bind
 * @return mysqli_stmt|false Prepared statement object or false on failure
 */
function prepareAndExecute($sql, $types = "", ...$params) {
    global $conn;
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return false;
    }
    
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        return false;
    }
    
    return $stmt;
}

/**
 * Get the last inserted ID
 * 
 * @return int|string Last inserted ID
 */
function getLastInsertId() {
    global $conn;
    return $conn->insert_id;
}

/**
 * Escape string for safe SQL usage (prevents SQL injection)
 * 
 * @param string $str String to escape
 * @return string Escaped string
 */
function escapeString($str) {
    global $conn;
    return $conn->real_escape_string($str);
}

/**
 * Begin a database transaction
 */
function beginTransaction() {
    global $conn;
    $conn->begin_transaction();
}

/**
 * Commit a database transaction
 */
function commitTransaction() {
    global $conn;
    $conn->commit();
}

/**
 * Rollback a database transaction
 */
function rollbackTransaction() {
    global $conn;
    $conn->rollback();
}
?>