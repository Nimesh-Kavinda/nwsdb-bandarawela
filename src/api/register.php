<?php

/**
 * Registration API Handler
 * Handles user registration with validation, duplicate checking, and password hashing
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

// Validate input data
$response = validateRegistrationInput($input);
if (!$response['success']) {
    http_response_code(400);
    echo json_encode($response);
    exit;
}

// Get database connection
try {
    $conn = get_db_connection();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Check if username already exists
$username = $conn->real_escape_string($input['username']);
$check_username = $conn->query("SELECT id FROM users WHERE user_name = '$username'");

if ($check_username && $check_username->num_rows > 0) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Username already exists']);
    $conn->close();
    exit;
}

// Check if NIC already exists
$nic = $conn->real_escape_string($input['nic']);
$check_nic = $conn->query("SELECT id FROM users WHERE nic = '$nic'");

if ($check_nic && $check_nic->num_rows > 0) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'NIC number already registered']);
    $conn->close();
    exit;
}

// Check if email already exists (optional additional check)
$email = $conn->real_escape_string($input['email']);
$check_email = $conn->query("SELECT id FROM users WHERE email = '$email'");

if ($check_email && $check_email->num_rows > 0) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Email already registered']);
    $conn->close();
    exit;
}

// Hash password
$password_hash = password_hash($input['password'], PASSWORD_BCRYPT);

// Prepare data for insertion
$full_name = $conn->real_escape_string($input['full_name']);
$phone = $conn->real_escape_string($input['phone']);
$staff_id = !empty($input['staff_id']) ? $conn->real_escape_string($input['staff_id']) : NULL;

// Insert user into database
$insert_query = "INSERT INTO users (full_name, email, user_name, staff_id, nic, phone, password, role, created_at) 
                 VALUES ('$full_name', '$email', '$username', " .
    ($staff_id ? "'$staff_id'" : "NULL") .
    ", '$nic', '$phone', '$password_hash', 'user', NOW())";

if ($conn->query($insert_query)) {
    $user_id = $conn->insert_id;

    // Create session
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    $_SESSION['full_name'] = $full_name;
    $_SESSION['email'] = $email;
    $_SESSION['role'] = 'user';

    // Determine redirect URL based on user role (default is 'user')
    $redirect_url = '../dashbord.php';

    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful! You are now logged in.',
        'user_id' => $user_id,
        'username' => $username,
        'redirect' => $redirect_url
    ]);
} else {
    http_response_code(500);
    error_log('Database insert error: ' . $conn->error);
    echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
}

$conn->close();

/**
 * Validate registration input data
 * 
 * @param array $input The input data to validate
 * @return array ['success' => bool, 'message' => string, 'errors' => array]
 */
function validateRegistrationInput($input)
{
    $errors = [];

    // Check required fields
    $required_fields = ['full_name', 'email', 'username', 'nic', 'phone', 'password'];
    foreach ($required_fields as $field) {
        if (empty($input[$field])) {
            $errors[$field] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }

    if (!empty($errors)) {
        return ['success' => false, 'message' => 'Validation errors', 'errors' => $errors];
    }

    // Validate email format
    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    }

    // Validate password length (minimum 6 characters as per requirement)
    if (strlen($input['password']) < 6) {
        $errors['password'] = 'Password must be at least 6 characters long';
    }

    // Validate username format (3-20 alphanumeric with underscore)
    if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $input['username'])) {
        $errors['username'] = 'Username must be 3-20 characters with letters, numbers, or underscores';
    }

    // Validate NIC format (9 digits with x/v or 12 digits)
    if (!preg_match('/^([0-9]{9}[xXvV]|[0-9]{12})$/', $input['nic'])) {
        $errors['nic'] = 'Invalid NIC number format';
    }

    // Validate phone format (10-15 characters, digits and common separators)
    if (!preg_match('/^[0-9+\-\s()]{10,15}$/', $input['phone'])) {
        $errors['phone'] = 'Invalid phone number format';
    }

    if (!empty($errors)) {
        return ['success' => false, 'message' => 'Validation errors', 'errors' => $errors];
    }

    return ['success' => true, 'message' => 'Validation passed'];
}
