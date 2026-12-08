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

$guide = null;

if ($active) {
    try {
        require_once __DIR__.'/selection-modeles.php';

        $guideId = (int)$active['o:id'];
        $db = anonymousDb();

        $modelCount = count(selectedModelIds($guideId));

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM selected_tasks WHERE enquete_id=?'
        );
        $stmt->execute([$guideId]);
        $taskCount = (int)$stmt->fetchColumn();

        $stmt = $db->prepare(
            'SELECT partner_user_id, expires_at
             FROM partnerships WHERE enquete_id=?'
        );
        $stmt->execute([$guideId]);
        $partnership = $stmt->fetch(PDO::FETCH_ASSOC);

        $accepted = !empty($partnership['partner_user_id']);
        $invited = $accepted || (
            $partnership &&
            (int)$partnership['expires_at'] > time()
        );

        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM assignments WHERE enquete_id=?'
        );
        $stmt->execute([$guideId]);
        $assignmentCount = (int)$stmt->fetchColumn();

        $guide = [
            [
                tr('Sélectionner les modèles LLM','Select language models'),
                tr('Choisissez et enregistrez quatre modèles de langage.','Choose and save four language models.'),
                tr('Mes modèles','My models'),
                'modeles.php',
                $modelCount === 4,
                $modelCount.'/4'
            ],
            [
                tr('Sélectionner les tâches','Select tasks'),
                tr('Choisissez et enregistrez les quatre tâches à réaliser.','Choose and save the four tasks to perform.'),
                tr('Mes tâches','My tasks'),
                'taches.php',
                $taskCount === 4,
                $taskCount.'/4'
            ],
            [
                tr('Inviter un partenaire','Invite a partner'),
                tr('Générez un code et transmettez-le à votre partenaire.','Generate an invitation code and share it with your partner.'),
                tr('Espace partenaire','Partner area'),
                'partenaire.php',
                $accepted,
                $accepted
                    ? tr('Invitation acceptée','Invitation accepted')
                    : ($invited
                        ? tr('Invitation envoyée ou disponible','Invitation pending')
                        : tr('Invitation à créer','Invitation required'))
            ],
            [
                tr('Anonymisation des modèles','Model anonymization'),
                tr('Votre partenaire associe confidentiellement les quatre modèles aux animaux.','Your partner confidentially assigns the four models to animal codes.'),
                tr('Suivre le partenariat','View partnership'),
                'partenaire.php',
                $accepted && $assignmentCount === 4,
                $assignmentCount.'/4'
            ],
            [
                tr('Collecte des réponses','Response collection'),
                tr('Votre partenaire enregistre les seize réponses. Vous pouvez consulter leur progression.','Your partner saves all sixteen responses. You can monitor progress.'),
                tr('Consulter la collecte','View collection'),
                'collecte.php',
                false,
                tr('Voir la progression réelle','View actual progress')
            ],
            [
                tr('Validation de l’exercice','Exercise completion'),
                tr('Après enregistrement et synchronisation des seize réponses, la page de collecte confirme la fin de l’exercice.','After all sixteen responses are saved and synchronized, the collection page confirms completion.'),
                tr('Vérifier la validation','Check completion'),
                'collecte.php',
                false,
                tr('Validation dans la collecte','Confirmed on collection page')
            ]
        ];

    } catch (Throwable $e) {
        $guide = null;
    }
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

.guide-step{
display:flex;align-items:flex-start;gap:14px;
border:1px solid #e0e5ec;border-radius:12px;
padding:18px;margin:12px 0;background:#fff
}
.guide-number{
flex:0 0 34px;width:34px;height:34px;
border-radius:50%;display:grid;place-items:center;
background:#edf1f7;color:#244775;font-weight:bold
}
.guide-content{flex:1;min-width:0}
.guide-content h3{margin:4px 0 8px;font-size:16px}
.guide-content p{margin:6px 0;font-size:14px}
.guide-content small{color:#64748b}
.guide-done{border-color:#b9ddc9}
.guide-done .guide-number{background:#e2f4e9;color:#166534}
.guide-current{border:2px solid #244775;background:#f5f8fc}
.guide-current .guide-number{background:#244775;color:white}
.guide-status{font-size:12px;color:#64748b}
.guide-done .guide-status{color:#166534}
.guide-link{
display:inline-block;text-decoration:none;
padding:10px 15px;border-radius:8px;
background:#eef2f7;color:#244775;font-weight:bold
}
.guide-primary{background:#244775;color:white}
@media(max-width:600px){
.guide-step{flex-wrap:wrap;padding:14px;gap:10px}
.guide-status{margin-left:44px}
.guide-content{flex-basis:calc(100% - 44px)}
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
</nav><div class="ai-side-foot"><p>Gathering Evidence · 08</p></div></aside>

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


<section class="card">
<h2><?=h(tr('Réaliser mon exercice','Complete my exercise'))?></h2>

<p class="muted"><?=h(tr(
    'Suivez les étapes dans l’ordre. Votre progression est conservée lorsque vous quittez l’application.',
    'Follow the steps in order. Your progress is saved when you leave the application.'
))?></p>

<div class="guide-step <?=$active?'guide-done':'guide-current'?>">
    <span class="guide-number">1</span>
    <div class="guide-content">
        <h3><?=h(tr('Choisir ou créer une enquête','Choose or create an inquiry'))?></h3>
        <p><?=h($active
            ? $active['o:title']
            : tr('Utilisez le formulaire ci-dessus pour commencer.','Use the form above to get started.'))?></p>
        <small><?=h($active
            ? tr('Terminé','Completed')
            : tr('À faire maintenant','Next action'))?></small>
    </div>
</div>

<?php if($active && $guide !== null): ?>

<?php $nextFound=false; ?>

<?php foreach($guide as $i=>$step): ?>

<?php
$isDone=$step[4];
$isNext=!$isDone && !$nextFound;

if($isNext) $nextFound=true;
?>

<div class="guide-step <?=$isDone?'guide-done':($isNext?'guide-current':'guide-later')?>">

<span class="guide-number"><?=$i+2?></span>

<div class="guide-content">

<h3><?=h($step[0])?></h3>

<p><?=h($step[1])?></p>

<small><?=h($step[5])?></small>

<?php if($isDone || $isNext || $i>=4): ?>

<p>
<a class="guide-link <?=$isNext?'guide-primary':''?>"
href="<?=h($step[3])?>?lang=<?=h($lang)?>">
<?=h($step[2])?> →
</a>
</p>

<?php endif; ?>

</div>

<span class="guide-status">

<?=h($isDone
    ? tr('Terminé','Completed')
    : ($isNext
        ? tr('Étape actuelle','Current step')
        : tr('À venir','Upcoming')))?>

</span>

</div>

<?php endforeach; ?>

<?php elseif($active): ?>

<p class="muted"><?=h(tr(
    'La progression détaillée est temporairement indisponible. Vous pouvez continuer depuis le menu latéral.',
    'Detailed progress is temporarily unavailable. You can continue using the sidebar.'
))?></p>

<?php endif; ?>

</section>

<section class="card">

<h2><?=h(tr('Vous êtes partenaire ?','Are you a partner?'))?></h2>

<p><?=h(tr(
    'Si un participant vous a transmis un code d’invitation, rejoignez son enquête depuis votre espace partenaire.',
    'If a participant shared an invitation code with you, join their inquiry from the partner area.'
))?></p>

<a class="guide-link"
href="partenaire.php?lang=<?=h($lang)?>">
<?=h(tr('Rejoindre une enquête','Join an inquiry'))?> →
</a>

</section>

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
