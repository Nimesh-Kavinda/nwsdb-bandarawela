<?php

/**
 * Application configuration - database connection
 * Database name: nwsdb
 *
 * Edit DB_USER and DB_PASS if your MySQL user has a password.
 */

// Database constants
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'nwsdb');
define('DB_CHARSET', 'utf8mb4');

/**
 * Return a mysqli connection configured for the application.
 *
 * @return mysqli
 * @throws Exception if connection fails
 */
function get_db_connection()
{
    // Use MYSQLI_REPORT_ERROR to help surface warnings as exceptions
    if (function_exists('mysqli_report')) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    }

    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($mysqli->connect_errno) {
        // Log the real error but don't expose it to users
        error_log('Database connection failed: ' . $mysqli->connect_error);
        throw new Exception('Database connection failed.');
    }

    // Set the connection charset
    if (! $mysqli->set_charset(DB_CHARSET)) {
        error_log('Error loading charset ' . DB_CHARSET . ': ' . $mysqli->error);
    }

    return $mysqli;
}

// Global connection (for backward compatibility)
$conn = get_db_connection();
