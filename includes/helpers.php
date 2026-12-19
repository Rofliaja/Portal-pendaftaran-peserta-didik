<?php
/**
 * Fungsi Utilitas Umum, Keamanan (CSRF, XSS, Upload, Logging), dan Helper Bisnis
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Membangun URL internal aplikasi
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    $prefix = BASE_URL;
    if ($clean === '') {
        return $prefix !== '' ? $prefix . '/' : '/';
    }
    return ($prefix !== '' ? $prefix : '') . '/' . $clean;
}

/**
 * Redirect aman ke path internal
 */
function redirect(string $path): never
{
    $target = str_starts_with($path, '/') || str_starts_with($path, 'http')
        ? $path
        : url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Output escaping untuk mencegah XSS
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Ambil atau buat CSRF token per sesi
 */
function csrf_token(): string
{
    init_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render hidden input CSRF token
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifikasi CSRF token menggunakan hash_equals
 */
function verify_csrf(?string $token): bool
{
    init_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Simpan flash message
 */
function set_flash(string $type, string $message): void
{
    init_secure_session();
    $_SESSION['flashes'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus semua flash message
 */
function get_flashes(): array
{
    init_secure_session();
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    if (!empty($_SESSION['flash_warning'])) {
        $flashes[] = ['type' => 'warning', 'message' => (string) $_SESSION['flash_warning']];
        unset($_SESSION['flash_warning']);
    }
    return is_array($flashes) ? $flashes : [];
}

/**
 * Metadata tampilan untuk status pendaftaran
 */
function status_meta(string $status): array
{
    return match ($status) {
        'draft' => [
            'label' => 'Draft',
            'badge' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            'icon' => 'bi-pencil-square',
            'desc' => 'Formulir belum dikirim. Anda masih dapat mengubah data dan dokumen.',
        ],
        'menunggu_verifikasi' => [
            'label' => 'Menunggu Verifikasi',
            'badge' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'icon' => 'bi-hourglass-split',
            'desc' => 'Berkas telah dikirim dan sedang menunggu pemeriksaan panitia.',
        ],
        'diverifikasi' => [
            'label' => 'Diverifikasi',
            'badge' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'icon' => 'bi-patch-check',
            'desc' => 'Data dan dokumen Anda telah diverifikasi oleh panitia.',
        ],
        'ditolak' => [
            'label' => 'Ditolak',
            'badge' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'icon' => 'bi-x-circle',
            'desc' => 'Pendaftaran ditolak. Periksa catatan panitia untuk detail lebih lanjut.',
        ],
        'diterima' => [
            'label' => 'Diterima',
            'badge' => 'bg-success-subtle text-success border border-success-subtle',
            'icon' => 'bi-award',
            'desc' => 'Selamat! Pendaftaran Anda dinyatakan diterima.',
        ],
        default => [
            'label' => ucfirst($status),
            'badge' => 'bg-light text-dark border',
            'icon' => 'bi-info-circle',
            'desc' => '',
        ],
    };
}

/**
 * Metadata kategori pengumuman
 */
function kategori_meta(string $kategori): array
{
    return match ($kategori) {
        'jadwal' => ['label' => 'Jadwal', 'badge' => 'bg-primary-subtle text-primary'],
        'seleksi' => ['label' => 'Seleksi', 'badge' => 'bg-success-subtle text-success'],
        'penting' => ['label' => 'Penting', 'badge' => 'bg-danger-subtle text-danger'],
        default => ['label' => 'Umum', 'badge' => 'bg-secondary-subtle text-secondary'],
    };
}

/**
 * Definisi jenis dokumen persyaratan
 */
function dokumen_types(): array
{
    return [
        'foto' => [
            'label' => 'Pas Foto Peserta',
            'required' => true,
            'accept' => '.jpg,.jpeg,.png',
            'mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png'],
            'hint' => 'Format JPG/PNG, rasio 3x4 atau 4x6, maks. 2 MB',
        ],
        'kartu_identitas' => [
            'label' => 'Kartu Identitas (KTP / Kartu Pelajar / KK)',
            'required' => true,
            'accept' => '.jpg,.jpeg,.png,.pdf',
            'mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
            'hint' => 'Format JPG/PNG/PDF, jelas terbaca, maks. 2 MB',
        ],
        'ijazah' => [
            'label' => 'Ijazah / Surat Keterangan Lulus (SKL)',
            'required' => true,
            'accept' => '.jpg,.jpeg,.png,.pdf',
            'mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
            'hint' => 'Format JPG/PNG/PDF, maks. 2 MB',
        ],
        'pendukung' => [
            'label' => 'Dokumen Pendukung Lainnya (Opsional)',
            'required' => false,
            'accept' => '.jpg,.jpeg,.png,.pdf',
            'mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'],
            'hint' => 'Sertifikat prestasi / surat rekomendasi (JPG/PNG/PDF, maks. 2 MB)',
        ],
    ];
}

/**
 * Generate nomor pendaftaran unik, misal: REG-2026-0001
 */
function generate_nomor_pendaftaran(PDO $pdo): string
{
    $year = date('Y');
    $prefix = "REG-{$year}-";
    $stmt = $pdo->prepare(
        'SELECT nomor_pendaftaran FROM pendaftaran WHERE nomor_pendaftaran LIKE :prefix ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([':prefix' => $prefix . '%']);
    $last = $stmt->fetchColumn();

    $nextSeq = 1;
    if (is_string($last) && preg_match('/-(\d+)$/', $last, $m)) {
        $nextSeq = ((int) $m[1]) + 1;
    }

    do {
        $candidate = sprintf('%s%04d', $prefix, $nextSeq);
        $chk = $pdo->prepare('SELECT 1 FROM pendaftaran WHERE nomor_pendaftaran = :no LIMIT 1');
        $chk->execute([':no' => $candidate]);
        if ($chk->fetchColumn() === false) {
            return $candidate;
        }
        $nextSeq++;
    } while (true);
}

/**
 * Hitung kelengkapan formulir peserta (0-100%)
 */
function calculate_completeness(?array $peserta, ?array $pendidikan, ?array $orangTua, array $dokumenMap): array
{
    $pribadiFields = ['nama_lengkap', 'nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat', 'no_telepon', 'email'];
    $pribadiDone = 0;
    foreach ($pribadiFields as $f) {
        if (!empty($peserta[$f])) {
            $pribadiDone++;
        }
    }
    $pribadiOk = $pribadiDone === count($pribadiFields);

    $pendidikanFields = ['asal_sekolah', 'jurusan', 'tahun_lulus', 'nilai_rata_rata'];
    $pendidikanDone = 0;
    foreach ($pendidikanFields as $f) {
        if (isset($pendidikan[$f]) && $pendidikan[$f] !== '' && $pendidikan[$f] !== null) {
            $pendidikanDone++;
        }
    }
    $pendidikanOk = $pendidikanDone === count($pendidikanFields);

    $ortuFields = ['nama_ayah', 'nama_ibu', 'pekerjaan_ortu', 'no_telepon_ortu'];
    $ortuDone = 0;
    foreach ($ortuFields as $f) {
        if (!empty($orangTua[$f])) {
            $ortuDone++;
        }
    }
    $ortuOk = $ortuDone === count($ortuFields);

    $requiredDocs = ['foto', 'kartu_identitas', 'ijazah'];
    $docsDone = 0;
    foreach ($requiredDocs as $d) {
        if (isset($dokumenMap[$d])) {
            $docsDone++;
        }
    }
    $docsOk = $docsDone === count($requiredDocs);

    $totalItems = count($pribadiFields) + count($pendidikanFields) + count($ortuFields) + count($requiredDocs);
    $completedItems = $pribadiDone + $pendidikanDone + $ortuDone + $docsDone;
    $percent = (int) round(($completedItems / $totalItems) * 100);

    return [
        'percent' => $percent,
        'is_ready' => $pribadiOk && $pendidikanOk && $ortuOk && $docsOk,
        'sections' => [
            'pribadi' => ['done' => $pribadiDone, 'total' => count($pribadiFields), 'ok' => $pribadiOk],
            'pendidikan' => ['done' => $pendidikanDone, 'total' => count($pendidikanFields), 'ok' => $pendidikanOk],
            'orang_tua' => ['done' => $ortuDone, 'total' => count($ortuFields), 'ok' => $ortuOk],
            'dokumen' => ['done' => $docsDone, 'total' => count($requiredDocs), 'ok' => $docsOk],
        ],
    ];
}

/**
 * Proses upload dokumen dengan validasi MIME real, ukuran, dan penamaan acak
 */
function handle_document_upload(array $file, string $jenis, int $pesertaId, PDO $pdo): array
{
    $types = dokumen_types();
    if (!isset($types[$jenis])) {
        return ['ok' => false, 'error' => 'Jenis dokumen tidak valid.'];
    }

    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Parameter unggahan tidak valid.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas maksimal 2 MB.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang dipilih.',
            default => 'Terjadi kesalahan saat mengunggah file (kode: ' . (int) $file['error'] . ').',
        };
        return ['ok' => false, 'error' => $msg];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > MAX_UPLOAD_SIZE) {
        return ['ok' => false, 'error' => 'Ukuran file harus antara 1 byte hingga 2 MB.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'File unggahan tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $realMime = (string) $finfo->file($tmpName);
    $allowedMimes = $types[$jenis]['mimes'];

    if (!isset($allowedMimes[$realMime])) {
        return ['ok' => false, 'error' => 'Format file tidak diizinkan (' . $realMime . ').'];
    }

    // Validasi tambahan untuk gambar agar bukan file palsu
    if (str_starts_with($realMime, 'image/') && @getimagesize($tmpName) === false) {
        return ['ok' => false, 'error' => 'File gambar rusak atau tidak valid.'];
    }

    // Validasi header PDF sederhana
    if ($realMime === 'application/pdf') {
        $fh = fopen($tmpName, 'rb');
        $header = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if ($header !== '%PDF-') {
            return ['ok' => false, 'error' => 'File PDF tidak valid.'];
        }
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0750, true) && !is_dir(UPLOAD_DIR)) {
        return ['ok' => false, 'error' => 'Direktori penyimpanan gagal disiapkan.'];
    }

    $ext = $allowedMimes[$realMime];
    $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $randomName;

    if (!move_uploaded_file($tmpName, $destPath)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file ke server.'];
    }

    $origName = basename((string) ($file['name'] ?? 'dokumen.' . $ext));
    $origName = preg_replace('/[^\w.\- ]+/u', '_', $origName) ?: ('dokumen.' . $ext);
    $origName = mb_substr($origName, 0, 200);

    try {
        // Cek apakah sudah ada dokumen sebelumnya untuk slot yang sama
        $oldStmt = $pdo->prepare(
            'SELECT id, nama_file_simpan FROM dokumen WHERE peserta_id = :pid AND jenis_dokumen = :jenis LIMIT 1'
        );
        $oldStmt->execute([':pid' => $pesertaId, ':jenis' => $jenis]);
        $old = $oldStmt->fetch();

        if ($old) {
            $upd = $pdo->prepare(
                'UPDATE dokumen SET nama_file_asli = :asli, nama_file_simpan = :simpan, mime_type = :mime, ukuran_file = :ukuran, uploaded_at = NOW() WHERE id = :id'
            );
            $upd->execute([
                ':asli' => $origName,
                ':simpan' => $randomName,
                ':mime' => $realMime,
                ':ukuran' => $size,
                ':id' => (int) $old['id'],
            ]);

            $oldPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename((string) $old['nama_file_simpan']);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO dokumen (peserta_id, jenis_dokumen, nama_file_asli, nama_file_simpan, mime_type, ukuran_file) VALUES (:pid, :jenis, :asli, :simpan, :mime, :ukuran)'
            );
            $ins->execute([
                ':pid' => $pesertaId,
                ':jenis' => $jenis,
                ':asli' => $origName,
                ':simpan' => $randomName,
                ':mime' => $realMime,
                ':ukuran' => $size,
            ]);
        }

        return ['ok' => true, 'filename' => $origName];
    } catch (Throwable $e) {
        if (is_file($destPath)) {
            @unlink($destPath);
        }
        error_log('[Upload Error] ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Gagal mencatat metadata dokumen ke database.'];
    }
}

/**
 * Catat awal waktu request untuk pengukuran latency
 */
function mark_request_start(): void
{
    if (!defined('REQUEST_START_TIME')) {
        define('REQUEST_START_TIME', microtime(true));
    }
    if (!defined('REQUEST_ID')) {
        try {
            define('REQUEST_ID', bin2hex(random_bytes(8)));
        } catch (Throwable) {
            define('REQUEST_ID', uniqid('req_', true));
        }
    }
}

/**
 * Logging request & aktivitas aplikasi tanpa menyimpan data sensitif
 */
function log_activity(string $action, array $extra = []): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    $logDir = dirname(LOG_FILE);
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }

    $start = defined('REQUEST_START_TIME') ? REQUEST_START_TIME : microtime(true);
    $durationMs = round((microtime(true) - $start) * 1000, 2);

    $uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $entry = [
        'timestamp' => date('c'),
        'request_id' => defined('REQUEST_ID') ? REQUEST_ID : '-',
        'action' => $action,
        'method' => (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        'path' => $uriPath,
        'status' => http_response_code() ?: 200,
        'duration_ms' => $durationMs,
        'client_ip' => get_client_ip(),
        'user_id' => $_SESSION['user_id'] ?? null,
        'role' => $_SESSION['role'] ?? 'guest',
        'meta' => $extra,
    ];

    $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    @file_put_contents(LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}

/**
 * Format tanggal Indonesia sederhana
 */
function format_tanggal(?string $datetime, bool $withTime = false): string
{
    if (empty($datetime)) {
        return '-';
    }
    try {
        $dt = new DateTimeImmutable($datetime);
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $m = $bulan[(int) $dt->format('n')] ?? $dt->format('m');
        $res = $dt->format('d') . ' ' . $m . ' ' . $dt->format('Y');
        if ($withTime) {
            $res .= ' ' . $dt->format('H:i') . ' WIB';
        }
        return $res;
    } catch (Throwable) {
        return (string) $datetime;
    }
}

/**
 * Format ukuran file
 */
function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}
