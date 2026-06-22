<?php
/**
 * Global App Configurations & Security Helpers
 */

// Start session securely
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 86400,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

// Generate secure CSRF token
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify secure CSRF token
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Universal Input Sanitization
 * Strictly strips dangerous tags and converts special characters
 */
function sanitize_text($input) {
    if (is_array($input)) {
        return array_map('sanitize_text', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Sanitize and validate integer IDs (useful for URL parameters like id=5)
 */
function sanitize_id($id) {
    return filter_var($id, FILTER_VALIDATE_INT);
}

/**
 * Sanitize and validate currency/float values (useful for payments/wallet)
 */
function sanitize_amount($amount) {
    return filter_var($amount, FILTER_VALIDATE_FLOAT);
}

/**
 * Simple Redirect helper
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}
