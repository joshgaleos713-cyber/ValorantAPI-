<?php
// security.php - Helper functions for security

function sanitize_input($input_data) {
    if (is_array($input_data)) {
        return array_map('sanitize_input', $input_data);
    }
    return htmlspecialchars(trim($input_data), ENT_QUOTES, 'UTF-8');
}

function validate_email($email_address) {
    return filter_var($email_address, FILTER_VALIDATE_EMAIL);
}

function validate_url($web_url) {
    return filter_var($web_url, FILTER_VALIDATE_URL);
}

function csrf_token() {
    if (!isset($_SESSION['csrf_token']) || empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($user_token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $user_token);
}

function rate_limit($identifier, $max_tries = 5, $window_seconds = 300) {
    $now = time();
    $session_key = "rate_limit_{$identifier}";
    
    if (!isset($_SESSION[$session_key])) {
        $_SESSION[$session_key] = [
            'count' => 0,
            'expires' => $now + $window_seconds
        ];
    }
    
    $limit_data = $_SESSION[$session_key];
    
    if ($now > $limit_data['expires']) {
        $_SESSION[$session_key] = [
            'count' => 1,
            'expires' => $now + $window_seconds
        ];
        return true;
    }
    
    if ($limit_data['count'] >= $max_tries) {
        return false;
    }
    
    $_SESSION[$session_key]['count']++;
    return true;
}

function check_sql_injection($user_input) {
    $sql_patterns = [
        '/union\s+select/i',
        '/insert\s+into/i',
        '/update\s+.+set/i',
        '/delete\s+from/i',
        '/drop\s+table/i',
        '/or\s+1=1/i',
        '/exec(\s|\()/i',
        '/--/',
        '/#/',
        '/\/\*/',
        '/;\s*\/\*/'
    ];
    
    foreach ($sql_patterns as $pattern) {
        if (preg_match($pattern, $user_input)) {
            return false;
        }
    }
    
    return true;
}

function generate_secure_string($length = 16) {
    return bin2hex(random_bytes($length));
}

function validate_password_strength($password) {
    if (strlen($password) < 8) {
        return false;
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        return false;
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    
    return true;
}

function clean_filename($filename) {
    $clean = preg_replace('/[^a-zA-Z0-9\._-]/', '_', $filename);
    return substr($clean, 0, 255);
}

function escape_sql($connection, $input) {
    if (function_exists('mysqli_real_escape_string')) {
        return mysqli_real_escape_string($connection, $input);
    }
    return addslashes($input);
}
?>