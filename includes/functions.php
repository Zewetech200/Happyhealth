<?php
// Prevent direct access
if (!defined('INCLUDED')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Access denied.');
}

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Redirect if not logged in
 * @param string $redirect_url URL to redirect to (default: login.php)
 */
function require_login($redirect_url = 'login.php') {
    if (!is_logged_in()) {
        header("Location: $redirect_url");
        exit;
    }
}

/**
 * Check if user has a specific role
 * @param PDO $pdo Database connection
 * @param int $user_id User ID
 * @param string $role Role to check (e.g., 'admin', 'user')
 * @return bool True if user has the role, false otherwise
 */
function has_role($pdo, $user_id, $role) {
    $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user_role = $stmt->fetchColumn();
    return $user_role === $role;
}

/**
 * Redirect if not admin
 * @param PDO $pdo Database connection
 * @param string $redirect_url URL to redirect to (default: dashboard.php)
 */
function require_admin($pdo, $redirect_url = 'dashboard.php') {
    if (!is_logged_in() || !has_role($pdo, $_SESSION['user_id'], 'admin')) {
        $_SESSION['error'] = 'Access denied. Admins only.';
        header("Location: $redirect_url");
        exit;
    }
}

/**
 * Sanitize input data
 * @param mixed $data Input data
 * @return mixed Sanitized data
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email address
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Get user details by ID
 * @param PDO $pdo Database connection
 * @param int $user_id User ID
 * @return array|null User details or null if not found
 */
function get_user($pdo, $user_id) {
    $stmt = $pdo->prepare('SELECT id, full_name, email, user_type, role FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

/**
 * Check if email exists
 * @param PDO $pdo Database connection
 * @param string $email Email to check
 * @return bool True if email exists, false otherwise
 */
function email_exists($pdo, $email) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
    $stmt->execute([$email]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Get total calories for a user on a specific date
 * @param PDO $pdo Database connection
 * @param int $user_id User ID
 * @param string $date Date (YYYY-MM-DD)
 * @return float Total calories
 */
function get_total_calories($pdo, $user_id, $date) {
    $stmt = $pdo->prepare('SELECT SUM(calories) as total FROM nutrition_logs WHERE user_id = ? AND DATE(log_date) = ?');
    $stmt->execute([$user_id, $date]);
    return (float) ($stmt->fetchColumn() ?: 0);
}

/**
 * Get total steps for a user on a specific date
 * @param PDO $pdo Database connection
 * @param int $user_id User ID
 * @param string $date Date (YYYY-MM-DD)
 * @return int Total steps
 */
function get_total_steps($pdo, $user_id, $date) {
    $stmt = $pdo->prepare('SELECT SUM(steps) as total FROM health_logs WHERE user_id = ? AND DATE(log_date) = ?');
    $stmt->execute([$user_id, $date]);
    return (int) ($stmt->fetchColumn() ?: 0);
}

/**
 * Display alert message from session and clear it
 * @param string $type Alert type (success, danger, info)
 */
function display_alert($type = 'danger') {
    if (isset($_SESSION['error']) && $type === 'danger') {
        echo '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['error']) . '</div>';
        unset($_SESSION['error']);
    } elseif (isset($_SESSION['success']) && $type === 'success') {
        echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success']) . '</div>';
        unset($_SESSION['success']);
    }
}
?>
