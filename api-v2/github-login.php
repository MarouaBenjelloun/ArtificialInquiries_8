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
$config = require '/home/maroua-artinq8/private/artinq8/github-config.php';

$_SESSION['github_oauth_state'] = bin2hex(random_bytes(32));
$_SESSION['github_oauth_time'] = time();

unset(
    $_SESSION['github_pending'],
    $_SESSION['google_pending'],
    $_SESSION['google_oauth_state'],
    $_SESSION['google_verifier']
);

$params = [
    'client_id' => $config['client_id'],
    'redirect_uri' => $config['redirect_uri'],
    'state' => $_SESSION['github_oauth_state'],
    'scope' => 'read:user'
];

header(
    'Location: https://github.com/login/oauth/authorize?'
    . http_build_query($params),
    true,
    303
);
exit;
