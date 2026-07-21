<?php
/**
 * Royal Hotel Management System - Logout
 * Destroys session and redirects to login page
 */

require_once 'config.php';

// Clear all session data
$_SESSION = array();

// Destroy session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page with message
flashMessage('success', 'You have been logged out successfully!');
redirect('login.php');