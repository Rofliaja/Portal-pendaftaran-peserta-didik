<?php
/**
 * Endpoint Streaming Aman Dokumen Milik Peserta (Mencegah Direct Access & IDOR)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

mark_request_start();
init_secure_session();
send_security_headers();

$user = require_role('peserta');
$docId = (int) ($_GET['id'] ?? 0);
if ($docId <= 0) {
    http_response_code(400);
    exit('Parameter dokumen tidak valid.');
}

$pdo = get_db();
$stmt = $pdo->prepare(
    'SELECT d.id, d.nama_file_asli, d.nama_file_simpan, d.mime_type, d.ukuran_file
     FROM dokumen d
     INNER JOIN peserta p ON p.id = d.peserta_id
     WHERE d.id = :doc_id AND p.user_id = :uid
     LIMIT 1'
);
$stmt->execute([
    ':doc_id' => $docId,
    ':uid' => (int) $user['id'],
]);
$doc = $stmt->fetch();

if (!$doc) {
    log_activity('forbidden_dokumen_access', ['doc_id' => $docId]);
    http_response_code(403);
    exit('Dokumen tidak ditemukan atau Anda tidak memiliki akses.');
}

$safeFile = basename((string) $doc['nama_file_simpan']);
$fullPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeFile;

if (!is_file($fullPath) || !is_readable($fullPath)) {
    http_response_code(404);
    exit('File fisik tidak ditemukan di server.');
}

$disposition = isset($_GET['download']) && $_GET['download'] === '1' ? 'attachment' : 'inline';
$safeOrig = str_replace(['"', "\r", "\n"], '', (string) $doc['nama_file_asli']);

header('Content-Type: ' . $doc['mime_type']);
header('Content-Length: ' . (string) filesize($fullPath));
header('Content-Disposition: ' . $disposition . '; filename="' . $safeOrig . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');

log_activity('view_dokumen_peserta', ['doc_id' => $docId]);
readfile($fullPath);
exit;
