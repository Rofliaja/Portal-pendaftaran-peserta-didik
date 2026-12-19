<?php
/**
 * Skrip CLI Aman untuk Membuat Akun Admin Awal
 * Jalankan hanya melalui terminal/CLI:
 *   php scripts/create_admin.php
 *   atau:
 *   php scripts/create_admin.php --name="Admin Seleksi" --email="admin@portal.test" --phone="081234567890"
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya dapat dijalankan melalui CLI.');
}

require_once __DIR__ . '/../config/database.php';

$options = getopt('', ['name::', 'email::', 'phone::', 'password::']);

$prompt = static function (string $label, bool $hidden = false): string {
    echo $label;
    if ($hidden && DIRECTORY_SEPARATOR === '/') {
        system('stty -echo');
        $val = trim((string) fgets(STDIN));
        system('stty echo');
        echo PHP_EOL;
        return $val;
    }
    return trim((string) fgets(STDIN));
};

echo "=== Pembuatan Akun Admin Portal Pendaftaran ===" . PHP_EOL;

$name = trim((string) ($options['name'] ?? ''));
if ($name === '') {
    $name = $prompt('Nama Lengkap Admin: ');
}

$email = strtolower(trim((string) ($options['email'] ?? '')));
if ($email === '') {
    $email = strtolower($prompt('Email Admin: '));
}

$phone = trim((string) ($options['phone'] ?? ''));
if ($phone === '') {
    $phone = $prompt('Nomor Telepon: ');
}

$password = (string) ($options['password'] ?? '');
if ($password === '') {
    $password = $prompt('Password Admin (min. 8 karakter, huruf besar/kecil & angka): ', true);
    $confirm = $prompt('Konfirmasi Password: ', true);
    if ($password !== $confirm) {
        fwrite(STDERR, "[ERROR] Konfirmasi password tidak cocok." . PHP_EOL);
        exit(1);
    }
}

if (mb_strlen($name) < 3) {
    fwrite(STDERR, "[ERROR] Nama lengkap minimal 3 karakter." . PHP_EOL);
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "[ERROR] Format email tidak valid." . PHP_EOL);
    exit(1);
}

if (!preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
    fwrite(STDERR, "[ERROR] Nomor telepon tidak valid." . PHP_EOL);
    exit(1);
}

if (
    strlen($password) < 8 ||
    !preg_match('/[A-Z]/', $password) ||
    !preg_match('/[a-z]/', $password) ||
    !preg_match('/[0-9]/', $password)
) {
    fwrite(STDERR, "[ERROR] Password harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, serta angka." . PHP_EOL);
    exit(1);
}

$pdo = get_db();

$check = $pdo->prepare('SELECT id, role FROM users WHERE email = :email LIMIT 1');
$check->execute([':email' => $email]);
if ($check->fetch()) {
    fwrite(STDERR, "[ERROR] Email sudah terdaftar di sistem." . PHP_EOL);
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    'INSERT INTO users (nama_lengkap, email, no_telepon, password_hash, role, is_active) VALUES (:nama, :email, :telp, :hash, :role, 1)'
);
$stmt->execute([
    ':nama' => $name,
    ':email' => $email,
    ':telp' => $phone,
    ':hash' => $hash,
    ':role' => 'admin',
]);

echo "[OK] Akun admin berhasil dibuat (ID: " . $pdo->lastInsertId() . ", Email: {$email})." . PHP_EOL;
