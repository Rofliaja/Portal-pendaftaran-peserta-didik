<?php
/**
 * Endpoint Streaming Dokumen Khusus Admin (Mencegah Direct Folder Access)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

mark_request_start();
init_secure_session();
send_security_headers();

require_role('admin');

$docId = (int) ($_GET['id'] ?? 0);
if ($docId <= 0) {
    http_response_code(400);
    exit('Parameter dokumen tidak valid.');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, nama_file_asli, nama_file_simpan, mime_type FROM dokumen WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $docId]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

$safeFile = basename((string) $doc['nama_file_simpan']);
$fullPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeFile;
if (!is_file($fullPath) || !is_readable($fullPath)) {
    http_response_code(404);
    exit('File fisik dokumen tidak ditemukan.');
}

$disposition = isset($_GET['download']) && $_GET['download'] === '1' ? 'attachment' : 'inline';
$safeOrig = str_replace(['"', "\r", "\n"], '', (string) $doc['nama_file_asli']);

header('Content-Type: ' . $doc['mime_type']);
header('Content-Length: ' . (string) filesize($fullPath));
header('Content-Disposition: ' . $disposition . '; filename="' . $safeOrig . '"');
header('X-Content-Type-Options: nosniff');

log_activity('admin_view_dokumen', ['doc_id' => $docId]);
readfile($fullPath);
exit;
