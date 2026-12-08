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

unset($_SESSION['cas_started'], $_SESSION['cas_pending']);
$config = require '/home/maroua-artinq8/private/artinq8/google-config.php';

unset(
    $_SESSION['google_pending'],
    $_SESSION['github_pending'],
    $_SESSION['github_oauth_state']
);

$_SESSION['google_oauth_state'] = bin2hex(random_bytes(32));
$_SESSION['google_oauth_time'] = time();
$_SESSION['google_verifier'] = bin2hex(random_bytes(32));

$challenge = rtrim(strtr(
    base64_encode(hash('sha256', $_SESSION['google_verifier'], true)),
    '+/', '-_'
), '=');

$params = [
    'client_id' => $config['client_id'],
    'redirect_uri' => $config['redirect_uri'],
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $_SESSION['google_oauth_state'],
    'code_challenge' => $challenge,
    'code_challenge_method' => 'S256',
    'prompt' => 'select_account'
];

header(
    'Location: https://accounts.google.com/o/oauth2/v2/auth?'
    . http_build_query($params),
    true,
    303
);
exit;
