<?php
/**
 * includes/functions.php
 * Vitendea kazi vidogo vya kutumika kila mahali
 */


function h($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function money($amount): string {
    return number_format((float)$amount, 0) . ' TZS';
}

function todayYMD(): string {
    return date('Y-m-d');
}

/**
 * Write to audit_log table (safe - silently fails if table missing)
 */
function audit(string $action, string $module = '', string $details = ''): void {
    try {
        $pdo  = getDB();
        $user = currentUser();
        $ip   = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = $pdo->prepare(
            "INSERT INTO audit_log (user_id, username, action, module, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $user['id']        ?? null,
            $user['username']  ?? 'system',
            $action, $module, $details, $ip
        ]);
    } catch (Exception $e) { /* silent */ }
}
