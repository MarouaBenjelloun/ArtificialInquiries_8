<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', '1');
ini_set('session.cookie_samesite', 'Lax');

session_name('ARTINQ8V2');
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');

$_SESSION['lang']=($_GET['lang']??$_SESSION['lang']??'fr')==='en'?'en':'fr';
if (isset($_GET['enquete'])) { $_SESSION['pending_enquete']=filter_var($_GET['enquete'],FILTER_VALIDATE_INT) ?: 0; }
$error = isset($_GET['github_error'])
    ? 'La connexion GitHub a échoué. Réessayez.'
    : '';

if (!empty($_SESSION['github_pending']) &&
    time() - $_SESSION['github_pending']['verified_at'] > 600) {
    unset($_SESSION['github_pending']);
}

if (isset($_GET['google_error'])) {
    $error = 'La connexion Google a échoué. Réessayez.';
}

if (!empty($_SESSION['google_pending']) &&
    time() - $_SESSION['google_pending']['verified_at'] > 600) {
    unset($_SESSION['google_pending']);
}

$_SESSION['login_csrf'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(
        $_SESSION['login_csrf'],
        (string)($_POST['login_csrf'] ?? '')
    )) {
        http_response_code(403);
        exit('Requête non autorisée.');
    }
    $identity = trim((string) ($_POST['key_identity'] ?? ''));
    $credential = trim((string) ($_POST['key_credential'] ?? ''));

    if ($identity === '' || $credential === '') {
        $error = 'Les deux champs sont obligatoires.';
    } else {
        $config = require '/home/maroua-artinq8/private/omeka-config.php';

        $base = rtrim($config['api_url'], '/');
        $auth = http_build_query([
            'key_identity' => $identity,
            'key_credential' => $credential
        ]);

        $request = function ($method, $endpoint, $data = null) use ($base, $auth) {
            $ch = curl_init($base . '/' . $endpoint . '?' . $auth);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json']
            ]);
            if ($data !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
            $body = curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return [$status, json_decode((string)$body, true)];
        };

        [$status, $item] = $request('POST', 'items', [
            'o:is_public' => false,
            'dcterms:title' => [[
                'type' => 'literal',
                'property_id' => 1,
                '@value' => 'Verification temporaire Ex8'
            ]]
        ]);

        $userId = 0;

        if ($status >= 200 && $status < 300 && !empty($item['o:id'])) {
            $userId = (int)($item['o:owner']['o:id'] ?? 0);
            [$deleted, $unused] = $request('DELETE', 'items/' . (int)$item['o:id']);

            if ($deleted < 200 || $deleted >= 300) {
                $userId = 0;
            }
        }

        if ($userId > 0) {
            $destination=['lang'=>$_SESSION['lang']??'fr'];
            if (!empty($_SESSION['pending_enquete'])) $destination['enquete']=$_SESSION['pending_enquete'];
            $github = $_SESSION['github_pending'] ?? null;
            $google = $_SESSION['google_pending'] ?? null;
            $_SESSION = [];
            session_regenerate_id(true);

            if ($github) {
                $_SESSION['github_identity'] = $github;
            }
            if ($google) {
                $_SESSION['google_identity'] = $google;
            }

            $_SESSION['omeka_authenticated'] = true;
            $_SESSION['omeka_user_id'] = $userId;
            $_SESSION['omeka_key_identity'] = $identity;
            $_SESSION['omeka_key_credential'] = $credential;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: dashboard.php?'.http_build_query($destination), true, 303);
            exit;
        }

        $error = 'Clés API invalides ou service Omeka S indisponible.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion Omeka S — Exercice 8</title>

<link rel="stylesheet" href="design.css?v=3">
<link rel="stylesheet" href="login-premium.css?v=5">
</head>
<body class="login-page">
<main class="login-shell">
<aside class="login-intro"><div class="login-brand"><span class="login-mark">ai.</span> Artificial Inquiries</div><div><span class="login-kicker">Exercice 08</span><h1>Gathering <br><span class="login-accent">Evidence</span></h1><p>Collectez, organisez et anonymisez les réponses des modèles de langage dans une enquête collaborative.</p><div class="login-animals" aria-label="Codes anonymes"><span title="Girafe">🦒</span><span title="Paresseux">🦥</span><span title="Dragon">🐉</span><span title="Dindon">🦃</span></div></div></aside>
<div class="login-panel"><span class="muted">Espace participant</span><h2>Bienvenue</h2><p class="muted">Connectez-vous pour accéder à vos enquêtes.</p>

<?php if ($error): ?>
<p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if (!empty($_SESSION['github_pending'])): ?>
<p class="verified">
Identité GitHub vérifiée :
<strong><?= htmlspecialchars(
    $_SESSION['github_pending']['login'],
    ENT_QUOTES,
    'UTF-8'
) ?></strong>
</p>
<p>Confirmez votre compte Omeka S pour accéder à vos enquêtes et aux opérations autorisées.</p>
<?php endif; ?>

<?php if (!empty($_SESSION['google_pending'])): ?>
<p class="verified">
Identité Google vérifiée :
<strong><?= htmlspecialchars(
    $_SESSION['google_pending']['email'],
    ENT_QUOTES,
    'UTF-8'
) ?></strong>
</p>
<p>Confirmez votre compte Omeka S pour accéder à vos enquêtes et aux opérations autorisées.</p>
<?php endif; ?>

<form method="post">
<input type="hidden" name="login_csrf"
value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">
<label for="key_identity">Identifiant de clé API</label>
<input id="key_identity" name="key_identity" placeholder="Votre identifiant de clé API" required autocomplete="off">

<label for="key_credential">Clé secrète API</label>
<input type="password" id="key_credential" name="key_credential" placeholder="Votre clé secrète API" required autocomplete="off">

<button type="submit">Se connecter avec Omeka S</button>
</form>



<div class="login-divider">Ou vérifier votre identité avec</div><div class="login-oauth">
<a href="github-login.php"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .75a11.25 11.25 0 0 0-3.56 21.92c.56.1.77-.24.77-.54v-2.1c-3.13.68-3.79-1.33-3.79-1.33-.51-1.3-1.25-1.65-1.25-1.65-1.02-.7.08-.69.08-.69 1.13.08 1.72 1.16 1.72 1.16 1 .1.5 2.4 3.28 1.15.1-.73.39-1.23.71-1.51-2.5-.29-5.13-1.25-5.13-5.56 0-1.23.44-2.24 1.16-3.03-.12-.29-.5-1.44.11-3 0 0 .95-.3 3.1 1.16a10.8 10.8 0 0 1 5.65 0c2.15-1.46 3.09-1.16 3.09-1.16.62 1.56.24 2.71.12 3 .72.79 1.16 1.8 1.16 3.03 0 4.32-2.63 5.27-5.14 5.55.4.35.76 1.04.76 2.09v2.89c0 .3.2.65.78.54A11.25 11.25 0 0 0 12 .75Z"/></svg>GitHub</a>
<a href="google-login.php"><svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11a9.4 9.4 0 0 1-4.1 6.2v5h6.6c3.9-3.6 6.1-8.8 6.1-14.9Z"/><path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.9l-6.6-5a12.3 12.3 0 0 1-18.3-6.5H5.8v5.2A20 20 0 0 0 24 44Z"/><path fill="#FBBC05" d="M12.6 27.6a12 12 0 0 1 0-7.2v-5.2H5.8a20 20 0 0 0 0 17.6Z"/><path fill="#EA4335" d="M24 12c3 0 5.7 1 7.8 3l5.8-5.8A19.2 19.2 0 0 0 24 4 20 20 0 0 0 5.8 15.2l6.8 5.2A12 12 0 0 1 24 12Z"/></svg>Google</a></div>
<p><small>GitHub et Google nécessitent aussi vos clés API Omeka S.</small></p>
</div>
</main>
<script src="enhancements.js?v=2" defer></script>
</body>
</html>
