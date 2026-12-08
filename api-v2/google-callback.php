<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', '1');
ini_set('session.cookie_samesite', 'Lax');

session_name('ARTINQ8V2');
session_start();

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

function failGoogle(): void {
    unset($_SESSION['google_pending']);
    header('Location: login-omeka.php?google_error=1', true, 303);
    exit;
}

$expected = $_SESSION['google_oauth_state'] ?? '';
$created = $_SESSION['google_oauth_time'] ?? 0;
$verifier = $_SESSION['google_verifier'] ?? '';

unset(
    $_SESSION['google_oauth_state'],
    $_SESSION['google_oauth_time'],
    $_SESSION['google_verifier']
);

$state = $_GET['state'] ?? '';
$code = $_GET['code'] ?? '';

if (
    !is_string($state) ||
    !is_string($code) ||
    !$expected ||
    !$code ||
    !$verifier ||
    time() - $created > 600 ||
    !hash_equals($expected, $state)
) {
    failGoogle();
}

$config = require '/home/maroua-artinq8/private/artinq8/google-config.php';

$ch = curl_init('https://oauth2.googleapis.com/token');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json',
        'Content-Type: application/x-www-form-urlencoded'
    ],
    CURLOPT_POSTFIELDS => http_build_query([
        'client_id' => $config['client_id'],
        'client_secret' => $config['client_secret'],
        'code' => $code,
        'code_verifier' => $verifier,
        'redirect_uri' => $config['redirect_uri'],
        'grant_type' => 'authorization_code'
    ])
]);

$body = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$token = json_decode((string)$body, true);

if ($status !== 200 || empty($token['access_token'])) {
    failGoogle();
}

$ch = curl_init(
    'https://openidconnect.googleapis.com/v1/userinfo'
);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $token['access_token'],
        'Accept: application/json'
    ]
]);

$body = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$user = json_decode((string)$body, true);

if (
    $status !== 200 ||
    empty($user['sub']) ||
    empty($user['email']) ||
    ($user['email_verified'] ?? false) !== true
) {
    failGoogle();
}

session_regenerate_id(true);

$_SESSION['google_pending'] = [
    'id' => (string)$user['sub'],
    'email' => (string)$user['email'],
    'name' => (string)($user['name'] ?? ''),
    'verified_at' => time()
];

require_once __DIR__.'/direct-auth.php';
directLogin('google', $_SESSION['google_pending']);
