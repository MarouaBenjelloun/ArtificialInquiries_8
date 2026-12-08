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

function failGithub(): void {
    unset($_SESSION['github_pending']);
    header('Location: login-omeka.php?github_error=1', true, 303);
    exit;
}

$expected = $_SESSION['github_oauth_state'] ?? '';
$created = $_SESSION['github_oauth_time'] ?? 0;

unset(
    $_SESSION['github_oauth_state'],
    $_SESSION['github_oauth_time']
);

$state = $_GET['state'] ?? '';
$code = $_GET['code'] ?? '';

if (
    !is_string($state) ||
    !is_string($code) ||
    !$expected ||
    !$code ||
    time() - $created > 600 ||
    !hash_equals($expected, $state)
) {
    failGithub();
}

$config = require '/home/maroua-artinq8/private/artinq8/github-config.php';

$ch = curl_init('https://github.com/login/oauth/access_token');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => [
        'Accept: application/json'
    ],
    CURLOPT_POSTFIELDS => http_build_query([
        'client_id' => $config['client_id'],
        'client_secret' => $config['client_secret'],
        'code' => $code,
        'redirect_uri' => $config['redirect_uri']
    ])
]);

$body = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$token = json_decode((string)$body, true);

if ($status !== 200 || empty($token['access_token'])) {
    failGithub();
}

$ch = curl_init('https://api.github.com/user');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $token['access_token'],
        'Accept: application/vnd.github+json',
        'User-Agent: ArtificialInquiries-Ex8'
    ]
]);

$body = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$user = json_decode((string)$body, true);

if (
    $status !== 200 ||
    empty($user['id']) ||
    empty($user['login'])
) {
    failGithub();
}

session_regenerate_id(true);

$_SESSION['github_pending'] = [
    'id' => (string)$user['id'],
    'login' => (string)$user['login'],
    'verified_at' => time()
];

require_once __DIR__.'/direct-auth.php';
directLogin('github', $_SESSION['github_pending']);
