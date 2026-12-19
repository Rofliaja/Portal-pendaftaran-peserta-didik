<?php
/**
 * Ekspor Data Pendaftar ke CSV (Admin Only + Proteksi CSV Injection)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

mark_request_start();
init_secure_session();
require_role('admin');

$pdo = get_db();
$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$allowedStatuses = ['draft', 'menunggu_verifikasi', 'diverifikasi', 'ditolak', 'diterima'];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.nama_lengkap LIKE :q1 OR p.email LIKE :q2 OR reg.nomor_pendaftaran LIKE :q3 OR p.nik LIKE :q4 OR pend.asal_sekolah LIKE :q5)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
    $params[':q5'] = $like;
}
if ($statusFilter !== '') {
    $where[] = 'reg.status = :status';
    $params[':status'] = $statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT reg.nomor_pendaftaran, reg.periode, reg.status, p.nama_lengkap, p.nik,
               p.tempat_lahir, p.tanggal_lahir, p.jenis_kelamin, p.no_telepon, p.email, p.alamat,
               pend.asal_sekolah, pend.jurusan, pend.tahun_lulus, pend.nilai_rata_rata,
               ot.nama_ayah, ot.nama_ibu, ot.pekerjaan_ortu, ot.no_telepon_ortu,
               reg.submitted_at, reg.verified_at, reg.catatan_admin
        FROM pendaftaran reg
        INNER JOIN peserta p ON p.id = reg.peserta_id
        LEFT JOIN pendidikan pend ON pend.peserta_id = p.id
        LEFT JOIN orang_tua ot ON ot.peserta_id = p.id
        {$whereSql}
        ORDER BY reg.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$sanitizeCsv = static function (mixed $val): string {
    $str = (string) ($val ?? '');
    $str = str_replace(["\r\n", "\r", "\n"], ' ', $str);
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t"], true)) {
        return "'" . $str;
    }
    return $str;
};

$filename = 'data_pendaftar_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM agar Excel Windows membaca karakter dengan benar

fputcsv($out, [
    'Nomor Pendaftaran', 'Periode', 'Status', 'Nama Lengkap', 'NIK',
    'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'No. Telepon', 'Email', 'Alamat',
    'Asal Sekolah', 'Jurusan', 'Tahun Lulus', 'Nilai Rata-Rata',
    'Nama Ayah', 'Nama Ibu', 'Pekerjaan Orang Tua', 'No. Telepon Orang Tua',
    'Dikirim Pada', 'Diverifikasi Pada', 'Catatan Admin',
]);

foreach ($rows as $row) {
    fputcsv($out, array_map($sanitizeCsv, [
        $row['nomor_pendaftaran'],
        $row['periode'],
        status_meta((string) $row['status'])['label'],
        $row['nama_lengkap'],
        $row['nik'],
        $row['tempat_lahir'],
        $row['tanggal_lahir'],
        $row['jenis_kelamin'],
        $row['no_telepon'],
        $row['email'],
        $row['alamat'],
        $row['asal_sekolah'],
        $row['jurusan'],
        $row['tahun_lulus'],
        $row['nilai_rata_rata'],
        $row['nama_ayah'],
        $row['nama_ibu'],
        $row['pekerjaan_ortu'],
        $row['no_telepon_ortu'],
        $row['submitted_at'],
        $row['verified_at'],
        $row['catatan_admin'],
    ]));
}

fclose($out);
log_activity('admin_export_csv', ['rows' => count($rows)]);
exit;
