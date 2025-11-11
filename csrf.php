<?php
class CSRF {
    // Generate a CSRF token
    public static function generateToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Return hidden input for forms
    public static function inputField() {
        $token = self::generateToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    // Validate token for POST requests
    public static function validatePost() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (
                !isset($_POST['csrf_token']) ||
                !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
            ) {
                http_response_code(403);
                die('🚫 CSRF validation failed. Please reload the page and try again.');
            }
        }
    }
}
?>
