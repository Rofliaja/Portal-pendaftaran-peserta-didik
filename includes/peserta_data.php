<?php
/**
 * Loader Data Terpusat Khusus Peserta (Selalu Terikat user_id Sesi Aktif)
 */

declare(strict_types=1);

/**
 * Mengambil seluruh bundle data peserta berdasarkan user_id yang sedang login.
 * Memastikan record turunan tersedia agar halaman peserta tidak pernah null-error.
 */
function load_peserta_bundle(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT * FROM peserta WHERE user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => $userId]);
    $peserta = $stmt->fetch();

    if (!$peserta) {
        $uStmt = $pdo->prepare('SELECT nama_lengkap, email, no_telepon FROM users WHERE id = :uid LIMIT 1');
        $uStmt->execute([':uid' => $userId]);
        $u = $uStmt->fetch();

        $insP = $pdo->prepare('INSERT INTO peserta (user_id, nama_lengkap, no_telepon, email) VALUES (:uid, :nama, :telp, :email)');
        $insP->execute([
            ':uid' => $userId,
            ':nama' => $u['nama_lengkap'] ?? 'Peserta',
            ':telp' => $u['no_telepon'] ?? '',
            ':email' => $u['email'] ?? '',
        ]);
        $stmt->execute([':uid' => $userId]);
        $peserta = $stmt->fetch();
    }

    $pesertaId = (int) $peserta['id'];

    $pendStmt = $pdo->prepare('SELECT * FROM pendidikan WHERE peserta_id = :pid LIMIT 1');
    $pendStmt->execute([':pid' => $pesertaId]);
    $pendidikan = $pendStmt->fetch();
    if (!$pendidikan) {
        $pdo->prepare('INSERT INTO pendidikan (peserta_id) VALUES (:pid)')->execute([':pid' => $pesertaId]);
        $pendStmt->execute([':pid' => $pesertaId]);
        $pendidikan = $pendStmt->fetch();
    }

    $ortuStmt = $pdo->prepare('SELECT * FROM orang_tua WHERE peserta_id = :pid LIMIT 1');
    $ortuStmt->execute([':pid' => $pesertaId]);
    $orangTua = $ortuStmt->fetch();
    if (!$orangTua) {
        $pdo->prepare('INSERT INTO orang_tua (peserta_id) VALUES (:pid)')->execute([':pid' => $pesertaId]);
        $ortuStmt->execute([':pid' => $pesertaId]);
        $orangTua = $ortuStmt->fetch();
    }

    $regStmt = $pdo->prepare('SELECT * FROM pendaftaran WHERE peserta_id = :pid LIMIT 1');
    $regStmt->execute([':pid' => $pesertaId]);
    $pendaftaran = $regStmt->fetch();
    if (!$pendaftaran) {
        $nomor = generate_nomor_pendaftaran($pdo);
        $pdo->prepare(
            'INSERT INTO pendaftaran (peserta_id, nomor_pendaftaran, periode, status) VALUES (:pid, :no, :periode, :st)'
        )->execute([
            ':pid' => $pesertaId,
            ':no' => $nomor,
            ':periode' => APP_PERIODE,
            ':st' => 'draft',
        ]);
        $regStmt->execute([':pid' => $pesertaId]);
        $pendaftaran = $regStmt->fetch();
    }

    $docStmt = $pdo->prepare('SELECT * FROM dokumen WHERE peserta_id = :pid');
    $docStmt->execute([':pid' => $pesertaId]);
    $dokumenList = $docStmt->fetchAll();
    $dokumenMap = [];
    foreach ($dokumenList as $doc) {
        $dokumenMap[$doc['jenis_dokumen']] = $doc;
    }

    $histStmt = $pdo->prepare(
        'SELECT r.*, u.nama_lengkap AS actor_name
         FROM riwayat_status r
         LEFT JOIN users u ON u.id = r.diubah_oleh
         WHERE r.pendaftaran_id = :pend_id
         ORDER BY r.created_at DESC, r.id DESC'
    );
    $histStmt->execute([':pend_id' => (int) $pendaftaran['id']]);
    $riwayat = $histStmt->fetchAll();

    $completeness = calculate_completeness($peserta, $pendidikan, $orangTua, $dokumenMap);

    return [
        'peserta' => $peserta,
        'pendidikan' => $pendidikan,
        'orang_tua' => $orangTua,
        'pendaftaran' => $pendaftaran,
        'dokumen' => $dokumenMap,
        'riwayat' => $riwayat,
        'completeness' => $completeness,
    ];
}
