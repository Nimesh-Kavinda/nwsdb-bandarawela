<?php

/**
 * Login API Handler
 * Handles user authentication with username and password
 */

header('Content-Type: application/json');
session_start();

// Include database configuration
require_once __DIR__ . '/../config/config.php';

// Get request method
$request_method = $_SERVER['REQUEST_METHOD'];

if ($request_method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get JSON data from request body
$input = json_decode(file_get_contents('php://input'), true);

// Validate input
if (empty($input['username']) || empty($input['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Username and password are required']);
    exit;
}

$username = $input['username'];
$password = $input['password'];

// Get database connection
try {
    $conn = get_db_connection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Prepare and execute query
$username_escaped = $conn->real_escape_string($username);
$query = "SELECT id, full_name, email, user_name, password, role FROM users WHERE user_name = '$username_escaped' LIMIT 1";

$result = $conn->query($query);

if (!$result || $result->num_rows === 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
    $conn->close();
    exit;
}

$user = $result->fetch_assoc();

// Verify password
if (!password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
    $conn->close();
    exit;
}

// Password is correct, create session
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['user_name'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
$_SESSION['login_time'] = time();

// Log the login activity (optional)
error_log("User logged in: " . $user['user_name'] . " (ID: " . $user['id'] . ")");

// Determine redirect URL based on user role
// Paths are relative to the login form location (src/pages/Auth/login.php)
$redirect_url = ($user['role'] === 'admin' || $user['role'] === 'superadmin')
    ? '../../admin/admindashbord.php'
    : '../dashbord.php';


http_response_code(200);
echo json_encode([
    'success' => true,
    'message' => 'Login successful',
    'user_id' => $user['id'],
    'username' => $user['user_name'],
    'full_name' => $user['full_name'],
    'role' => $user['role'],
    'redirect' => $redirect_url
]);

$conn->close();
