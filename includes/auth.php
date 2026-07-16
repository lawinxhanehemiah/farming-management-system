<?php
/**
 * includes/auth.php
 * Vitendea kazi vya Login / Roles / Ulinzi wa kurasa
 */

require_once __DIR__ . '/../config.php';

function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    return [
        'id'        => $_SESSION['user_id'],
        'username'  => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'role'      => $_SESSION['role'],
    ];
}

/**
 * Zuia ukurasa - lazima awe ame-login.
 * Weka mwanzo kabisa ya kila ukurasa unaohitaji login.
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Zuia ukurasa kwa role maalum tu, mfano: requireRole(['Admin','Manager'])
 */
function requireRole(array $allowedRoles): void {
    requireLogin();
    if (!in_array($_SESSION['role'], $allowedRoles, true)) {
        http_response_code(403);
        die('Huna ruhusa ya kufikia sehemu hii. (Access denied for role: ' . htmlspecialchars($_SESSION['role']) . ')');
    }
}

function attemptLogin(string $username, string $password): bool {
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :u AND is_active = 1 LIMIT 1');
    $stmt->execute(['u' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        // Log successful login
        try {
            $pdo->prepare("INSERT INTO audit_log (user_id, username, role, action, details, ip_address) VALUES (?,?,?,?,?,?)")
                ->execute([$user['id'], $user['username'], $user['role'], 'LOGIN', 'Imeingia mfumoni', $_SERVER['REMOTE_ADDR'] ?? '']);
        } catch (Exception $e) {}
        return true;
    }
    return false;
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * Log an action to audit_log table.
 * Call this from any page after a successful create/update/delete.
 */
function log_action(string $action, string $details = ''): void {
    try {
        $pdo = getDB();
        $u   = currentUser();
        $stmt = $pdo->prepare(
            "INSERT INTO audit_log (user_id, username, role, action, details, ip_address)
             VALUES (?,?,?,?,?,?)"
        );
        $stmt->execute([
            $u['id']        ?? null,
            $u['username']  ?? 'system',
            $u['role']      ?? '',
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
    } catch (Exception $e) {
        // Silently fail - don't break the app if audit log fails
    }
}
