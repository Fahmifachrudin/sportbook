<?php
// ============================================================
// auth/google_callback.php — VERSI PRODUCTION
// Fix: pakai BASE_URL dari env, bukan hardcoded localhost
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Tangkap error dari Google (misalnya user klik "Cancel")
if (isset($_GET['error'])) {
    header('Location: ' . BASE_URL . '/auth/login.php?error=google_cancelled');
    exit;
}

// Validasi state untuk CSRF protection
if (!isset($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    header('Location: ' . BASE_URL . '/auth/login.php?error=invalid_state');
    exit;
}
unset($_SESSION['oauth_state']);

if (!isset($_GET['code'])) {
    header('Location: ' . BASE_URL . '/auth/login.php?error=no_code');
    exit;
}

// ---- Tukar authorization code dengan access token ----
$tokenUrl = 'https://oauth2.googleapis.com/token';
$tokenData = [
    'code'          => $_GET['code'],
    'client_id'     => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'grant_type'    => 'authorization_code',
];

$ch = curl_init($tokenUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query($tokenData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_SSL_VERIFYPEER => true,  // JANGAN false di production!
]);
$tokenResponse = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($tokenResponse['access_token'])) {
    error_log('Google token error: ' . json_encode($tokenResponse));
    header('Location: ' . BASE_URL . '/auth/login.php?error=token_failed');
    exit;
}

// ---- Ambil data user dari Google ----
$ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $tokenResponse['access_token']],
    CURLOPT_SSL_VERIFYPEER => true,
]);
$googleUser = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($googleUser['email'])) {
    header('Location: ' . BASE_URL . '/auth/login.php?error=no_email');
    exit;
}

// ---- Simpan / update user di database ----
$pdo = db();

// Cek apakah email sudah terdaftar
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$googleUser['email']]);
$user = $stmt->fetch();

if ($user) {
    // User sudah ada — update google_id jika belum ada
    if (empty($user['google_id'])) {
        $pdo->prepare('UPDATE users SET google_id = ? WHERE user_id = ?')
            ->execute([$googleUser['id'], $user['user_id']]);
    }
} else {
    // User baru — daftarkan otomatis
    $pdo->prepare(
        'INSERT INTO users (nama, email, google_id, role, password, created_at)
         VALUES (?, ?, ?, "user", "", NOW())'
    )->execute([
        $googleUser['name'],
        $googleUser['email'],
        $googleUser['id'],
    ]);

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$googleUser['email']]);
    $user = $stmt->fetch();
}

// ---- Buat session ----
session_regenerate_id(true);
$_SESSION['user_id']   = $user['user_id'];
$_SESSION['user_nama'] = $user['nama'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['user_email']= $user['email'];

// Redirect sesuai role
if ($user['role'] === 'admin') {
    header('Location: ' . BASE_URL . '/pages/admin/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/pages/user/dashboard.php');
}
exit;
