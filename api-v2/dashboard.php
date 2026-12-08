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

require_once __DIR__ . '/enquetes.php';
$lang = ($_GET['lang'] ?? $_SESSION['lang'] ?? 'fr') === 'en' ? 'en' : 'fr';
$_SESSION['lang']=$lang;
function tr($fr,$en){global $lang;return $lang==='en'?$en:$fr;}

if (
    empty($_SESSION['omeka_authenticated'])
    || empty($_SESSION['omeka_user_id'])
) {
    header('Location: login-omeka.php?'.http_build_query(['lang'=>$lang,'enquete'=>$_GET['enquete']??'']));
    exit;
}

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

function h($value): string {
    return htmlspecialchars(
        (string)$value, ENT_QUOTES, 'UTF-8'
    );
}

$error = '';
$participant = [];
$enquetes = [];
$active = null;

try {
    $participant = getParticipant();
    if ($_SERVER['REQUEST_METHOD']==='GET' && isset($_GET['enquete'])) {
        $requested=filter_var($_GET['enquete'],FILTER_VALIDATE_INT);
        unset($_SESSION['enquete_id']);
        try { if (!$requested || $requested<1) throw new RuntimeException('Invalid inquiry'); selectEnquete($requested); } catch (Throwable $e) { $error=tr('Cette enquête ne correspond pas à votre compte.','This inquiry does not belong to your account.'); }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals(
            $_SESSION['csrf_token'],
            (string)($_POST['csrf_token'] ?? '')
        )) {
            throw new RuntimeException('Requete non autorisee.');
        }

        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            createEnquete((string)($_POST['title'] ?? ''));
        } elseif ($action === 'select') {
            selectEnquete((int)($_POST['enquete_id'] ?? 0));
        }

        header('Location: dashboard.php?lang='.$lang, true, 303);
        exit;
    }

    $enquetes = getEnquetes();

    foreach ($enquetes as $e) {
        if ((int)$e['o:id'] === (int)($_SESSION['enquete_id'] ?? 0)) {
            $active = $e;
            break;
        }
    }

    if (!$active) {
        unset($_SESSION['enquete_id']);
    }

} catch (Throwable $e) {
    $error = 'Impossible de charger ou modifier les enquetes.';
}
?>
<!DOCTYPE html>
<html lang="<?= h($lang) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gathering Evidence - Artificial Inquiries</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f6f7fb;color:#17253c;font-family:Arial,sans-serif}
header{background:white;border-bottom:1px solid #e0e5ec;padding:20px 6%;display:flex;align-items:center;justify-content:space-between;gap:15px}
main{max-width:950px;margin:35px auto;padding:0 20px}
.card{background:white;border:1px solid #e0e5ec;border-radius:16px;padding:24px;margin:20px 0}
h1{font-size:30px}
h2{font-size:21px}
p{line-height:1.6}
.muted{color:#64748b}
input,select,button{padding:12px;border-radius:8px;font-size:15px}
input,select{border:1px solid #cbd5e1;width:100%}
button{background:#284d80;color:white;border:0;cursor:pointer}
form.fields{display:flex;gap:10px;margin:12px 0}
.animals{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.animal{border:1px solid #e0e5ec;border-radius:12px;padding:20px;text-align:center}
.emoji{font-size:38px}
.error{color:#b91c1c}
.success{color:#166534}
.logout{background:#eef2f7;color:#17253c}
@media(max-width:600px){
.animals{grid-template-columns:repeat(2,1fr)}
form.fields{flex-direction:column}
h1{font-size:25px}
}
</style>
<link rel="stylesheet" href="design.css?v=4">
</head>
<body class="ai-workspace ai-dashboard">
<aside class="ai-sidebar"><div class="ai-brand"><span>ai.</span><strong>Artificial Inquiries</strong></div><div class="ai-side-kicker">EXERCISE 08</div><div class="ai-side-title">Gathering Evidence</div><nav aria-label="Navigation"><a href="dashboard.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>" aria-current="page"><span class="ai-nav-icon">▦</span><?= h(tr('Tableau de bord','Dashboard')) ?></a>
<a href="modeles.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">◇</span><?= h(tr('Modèles LLM','Language models')) ?></a>
<a href="taches.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">☷</span><?= h(tr('Tâches et consignes','Tasks and instructions')) ?></a>
<a href="partenaire.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">◎</span><?= h(tr('Espace partenaire','Partner area')) ?></a>
<a href="collecte.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">▤</span><?= h(tr('Collecte des réponses','Response collection')) ?></a>
</nav><div class="ai-side-foot">🦒 &nbsp; 🦥 &nbsp; 🐉 &nbsp; 🦃<p>4 × 4 · 16</p></div></aside>

<header>
<strong>Artificial Inquiries</strong><nav><a href="dashboard.php?lang=fr">FR</a> · <a href="dashboard.php?lang=en">EN</a></nav>
<form method="post" action="logout.php">
<input type="hidden" name="csrf_token"
value="<?= h($_SESSION['csrf_token']) ?>">
<button class="logout"><?= h(tr("Deconnexion","Sign out")) ?></button>
</form>
</header>

<main>
<p class="muted"><?= h(tr("EXERCICE 8","EXERCISE 8")) ?></p>
<h1>Gathering Evidence</h1>
<p><?= h(tr("Collectez et anonymisez les reponses des modeles de langage.","Collect and anonymize language model responses.")) ?></p>

<?php if ($error): ?>
<p class="error"><?= h($error) ?></p>
<?php endif; ?>

<section class="card">
<?php
$displayName = trim((string)($participant['artinq:pseudo'][0]['@value'] ?? ''));

if ($displayName === '') {
    $displayName = trim((string)($participant['o:title'] ?? ''));
}

if (ctype_digit($displayName)) {
    $displayName = '';
}

$provider = $participant['artinq:service'][0]['@value'] ?? '';
?>

<h2 style="margin-bottom:8px;">
    <?= h($displayName !== ''
        ? tr('Bienvenue, ', 'Welcome, ') . $displayName . ' !'
        : tr('Bienvenue !', 'Welcome!')) ?>
</h2>

<p class="success">
    <?= h(tr(
        'Vous êtes dans votre espace participant.',
        'You are signed in to your participant workspace.'
    )) ?>
</p>

<p style="font-size:13px;opacity:.75;">
    <?php if (!empty($participant['o:id'])): ?>
        <?= h(tr('Identifiant participant','Participant ID')) ?>
        #<?= (int)$participant['o:id'] ?>
    <?php endif; ?>
    <?php if ($provider !== ''): ?>
        · <?= h($provider) ?>
    <?php endif; ?>
</p>

<h2><?= h(tr("Mon enquete","My inquiry")) ?></h2>

<?php if ($enquetes): ?>
<form class="fields" method="post">
<input type="hidden" name="csrf_token"
value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="action" value="select">
<select name="enquete_id" required>
<option value=""><?= h(tr("Choisir une enquete","Choose an inquiry")) ?></option>
<?php foreach ($enquetes as $e): ?>
<option value="<?= h($e['o:id']) ?>"
<?= (int)$e['o:id'] === (int)($_SESSION['enquete_id'] ?? 0) ? 'selected' : '' ?>>
<?= h($e['o:title']) ?>
</option>
<?php endforeach; ?>
</select>
<button><?= h(tr("Selectionner","Select")) ?></button>
</form>
<?php else: ?>
<p class="muted"><?= h(tr("Vous n'avez pas encore d'enquete.","You have no inquiry yet.")) ?></p>
<?php endif; ?>

<form class="fields" method="post">
<input type="hidden" name="csrf_token"
value="<?= h($_SESSION['csrf_token']) ?>">
<input type="hidden" name="action" value="create">
<input name="title" maxlength="200"
placeholder="<?= h(tr("Nom de la nouvelle enquete","New inquiry name")) ?>" required>
<button><?= h(tr("Creer une enquete","Create inquiry")) ?></button>
</form>

<?php if ($active): ?>
<p class="success"><?= h(tr("Enquete active :","Active inquiry:")) ?> <?= h($active['o:title']) ?></p>
<?php endif; ?>
</section>

<?php if ($active): ?>
<section class="card">
<h2><?= h(tr("Collecte des reponses","Response collection")) ?></h2>
<p class="muted"><?= h(tr("Quatre modeles, quatre taches, seize reponses attendues.","Four models, four tasks, sixteen expected responses.")) ?></p>

<div class="animals">
<?php foreach ([
    'giraffe'=>'🦒',
    'sloth'=>'🦥',
    'dragon'=>'🐉',
    'turkey'=>'🦃'
] as $name => $emoji): ?>
<a class="animal"
href="collecte.php?lang=<?= h($lang) ?>&amp;animal=<?= h($name) ?>"
style="text-decoration:none;color:inherit;background:white">
<div class="emoji"><?= $emoji ?></div>
<p><?= h($lang==='en'?ucfirst($name):['giraffe'=>'Girafe','sloth'=>'Paresseux','dragon'=>'Dragon','turkey'=>'Dindon'][$name]) ?></p>
<small><?= h(tr("Consulter les réponses →","View responses →")) ?></small>
</a>
<?php endforeach; ?>
</div>

<p><a href="collecte.php?lang=<?= h($lang) ?>"><?= h(tr("Consulter la progression de la collecte","View collection progress")) ?></a></p>
</section>
<?php endif; ?>


<div style="display:flex;flex-wrap:wrap;gap:12px;margin:20px 0">
    <a href="partenaire.php?lang=<?= h($lang) ?>"
       style="display:inline-block;background:#263d66;color:white;padding:12px 20px;border-radius:8px;text-decoration:none">
       <?= h(tr("Anonymisation des modèles — Espace partenaire","Model anonymization — Partner area")) ?>
    </a>

<a href="modeles.php?lang=<?= h($lang) ?>"
style="display:inline-block;background:#244775;color:white;padding:12px 20px;border-radius:8px;text-decoration:none">
<?= h(tr("Gestion des LLM — Ajouter et consulter","Manage language models")) ?>
</a>

<a href="taches.php?lang=<?= h($lang) ?>"
style="display:inline-block;background:#244775;color:white;padding:12px 20px;border-radius:8px;text-decoration:none">
<?= h(tr("Gestion des tâches et des consignes","Manage tasks and instructions")) ?>
</a>
</div>


<?php
if ($active) {
    require_once __DIR__.'/suivi-exercices.php';
    afficherSuiviExercices(
        (int)$_SESSION['enquete_id']
    );
}
?>

</main>
<script src="enhancements.js?v=6" defer></script>
</body>
</html>
