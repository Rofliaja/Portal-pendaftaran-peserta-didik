<?php
/**
 * Health Check Endpoint untuk Azure Application Gateway / Load Balancer / WAF
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

mark_request_start();
send_security_headers();
header('Content-Type: application/json; charset=UTF-8');

try {
    $pdo = get_db();
    $pdo->query('SELECT 1');
    http_response_code(200);
    echo json_encode([
        'status' => 'healthy',
        'service' => 'portal-pendaftaran',
        'timestamp' => date('c'),
    ]);
} catch (Throwable) {
    http_response_code(503);
    echo json_encode([
        'status' => 'unhealthy',
        'service' => 'portal-pendaftaran',
        'timestamp' => date('c'),
    ]);
}
