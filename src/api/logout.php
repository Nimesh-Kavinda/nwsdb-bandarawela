<?php

/**
 * Logout Handler
 * Destroys user session and redirects to index page
 */

session_start();

// Destroy session
$_SESSION = [];
session_destroy();

// Redirect to index page
header('Location: ../../index.php');
exit;
