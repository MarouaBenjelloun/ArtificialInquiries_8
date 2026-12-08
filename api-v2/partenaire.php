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

require_once __DIR__.'/anonymisation.php';
require_once __DIR__.'/enquetes.php';
require_once __DIR__.'/selection-modeles.php';

if (empty($_SESSION['omeka_authenticated'])
    || empty($_SESSION['omeka_user_id'])) {
    header('Location: login-omeka.php');
    exit;
}

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$lang=($_GET['lang']??$_SESSION['lang']??'fr')==='en'?'en':'fr';
$_SESSION['lang']=$lang;
function tr($fr,$en){global $lang;return $lang==='en'?$en:$fr;}
$error = '';
$success = '';
$invitation = '';
$models = [];
$assignments = [];

$id = (int)($_SESSION['partner_enquete_id'] ?? 0);

$animals = [
    'giraffe' => '🦒 Giraffe',
    'sloth' => '🦥 Sloth',
    'dragon' => '🐉 Dragon',
    'turkey' => '🦃 Turkey'
];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals(
            $_SESSION['csrf_token'],
            (string)($_POST['csrf'] ?? '')
        )) {
            throw new RuntimeException('Requete invalide.');
        }

        $action = $_POST['action'] ?? '';

        if ($action === 'invite') {
            $invitation = createInvitation(
                (int)($_SESSION['enquete_id'] ?? 0)
            );
        }

        if ($action === 'accept') {
            $id = acceptInvitation(
                trim((string)($_POST['token'] ?? ''))
            );
            $_SESSION['partner_enquete_id'] = $id;
            $success = tr('Invitation acceptee.','Invitation accepted.');
        }

        if ($action === 'select') {
            $candidate = (int)($_POST['enquete'] ?? 0);
            requirePartner($candidate);
            $id = $candidate;
            $_SESSION['partner_enquete_id'] = $id;
        }

        if ($action === 'save') {
            saveAssignments($id, $_POST['models'] ?? []);
            $success = tr('Associations enregistrees.','Assignments saved.');
        }
    }

    if ($id) {
        $assignments = getAssignments($id);

        if (!$assignments) {
            $models = [];
            foreach (selectedModelIds($id) as $modelId) {
                $models[] = omekaRequest('GET','items/'.$modelId);
            }
        }
    }

} catch (Throwable $e) {
    $error = tr('Operation impossible. Verifiez vos droits et les donnees saisies.','Operation failed. Check permissions and input.');
}

$stmt = anonymousDb()->prepare(
    'SELECT enquete_id FROM partnerships WHERE partner_user_id = ?'
);
$stmt->execute([currentUserId()]);
$partnerEnquetes = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="<?=h($lang)?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Artificial Inquiries - Partenaire</title>
<style>
*{box-sizing:border-box}
body{font-family:Arial,sans-serif;background:#f5f7fa;color:#243047;margin:0}
main{max-width:900px;margin:auto;padding:24px}
section{background:white;border:1px solid #e1e5eb;border-radius:14px;padding:24px;margin:20px 0}
h1{font-size:28px}
h2{font-size:20px}
input,select,button{font:inherit;padding:12px;border-radius:8px;border:1px solid #ccd3df;max-width:100%}
input,select{width:100%;margin:8px 0}
button{background:#263d66;color:white;cursor:pointer;border:0}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.animal{padding:20px;border:1px solid #ddd;border-radius:12px;text-align:center}
.error{color:#a12525}
.success{color:#167047}
a{color:#263d66}
@media(max-width:600px){.grid{grid-template-columns:1fr}}
</style>
<link rel="stylesheet" href="design.css?v=4">
</head>
<body class="ai-workspace ai-partenaire">
<aside class="ai-sidebar"><div class="ai-brand"><span>ai.</span><strong>Artificial Inquiries</strong></div><div class="ai-side-kicker">EXERCISE 08</div><div class="ai-side-title">Gathering Evidence</div><nav aria-label="Navigation"><a href="dashboard.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">▦</span><?= h(tr('Tableau de bord','Dashboard')) ?></a>
<a href="modeles.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">◇</span><?= h(tr('Modèles LLM','Language models')) ?></a>
<a href="taches.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">☷</span><?= h(tr('Tâches et consignes','Tasks and instructions')) ?></a>
<a href="partenaire.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>" aria-current="page"><span class="ai-nav-icon">◎</span><?= h(tr('Espace partenaire','Partner area')) ?></a>
<a href="collecte.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">▤</span><?= h(tr('Collecte des réponses','Response collection')) ?></a>
</nav><div class="ai-side-foot">🦒 &nbsp; 🦥 &nbsp; 🐉 &nbsp; 🦃<p>4 × 4 · 16</p></div></aside>
<main>
<nav style="display:flex;justify-content:space-between"><a href="dashboard.php">← <?=tr('Tableau de bord','Dashboard')?></a><span><a href="?lang=fr">FR</a> | <a href="?lang=en">EN</a></span></nav>

<h1><?=tr("Espace partenaire","Partner area")?></h1>
<p><?=tr("Exercice 8 — Gathering Evidence","Exercise 8 — Gathering Evidence")?></p>

<?php if($error): ?>
<p class="error"><?=h($error)?></p>
<?php endif; ?>

<?php if($success): ?>
<p class="success"><?=h($success)?></p>
<?php endif; ?>

<section>
<h2><?=tr("Inviter un partenaire","Invite a partner")?></h2>
<p><?=tr("Generez une invitation pour votre enquete active.","Generate an invitation for your active inquiry.")?></p>

<?php if(!empty($_SESSION['enquete_id'])): ?>
<form method="post">
<input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>">
<button name="action" value="invite"><?=tr("Generer une invitation","Generate invitation")?></button>
</form>
<?php else: ?>
<p><?=tr("Selectionnez d'abord une enquete dans le tableau de bord.","Select an inquiry on the dashboard first.")?></p>
<p><a href="dashboard.php?lang=<?=h($lang)?>"><?=tr("Accéder au tableau de bord","Open dashboard")?> →</a></p>
<?php endif; ?>

<?php if($invitation): ?>
<p><?=tr("Transmettez ce code uniquement a votre partenaire. Il expire dans 24 heures.","Share this code only with your partner. It expires in 24 hours.")?></p>
<input readonly value="<?=h($invitation)?>">
<?php endif; ?>
</section>

<section>
<h2><?=tr("Rejoindre une enquete","Join an inquiry")?></h2>
<form method="post">
<input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>">
<input name="token" placeholder="<?=h(tr("Code d’invitation","Invitation code"))?>" required autocomplete="off">
<button name="action" value="accept"><?=tr("Accepter","Accept")?></button>
</form>
</section>

<?php if($partnerEnquetes): ?>
<section>
<h2><?=tr("Mes enquetes comme partenaire","My partner inquiries")?></h2>
<form method="post">
<input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>">
<select name="enquete">
<?php foreach($partnerEnquetes as $e): ?>
<option value="<?=h($e)?>" <?=$id==(int)$e?'selected':''?>>
<?=tr("Enquête","Inquiry")?> #<?=h($e)?>
</option>
<?php endforeach; ?>
</select>
<button name="action" value="select"><?=tr("Ouvrir","Open")?></button>
</form>
</section>
<?php endif; ?>

<?php if($id && !$error): ?>
<section>
<h2><?=tr("Attribution confidentielle des modeles","Confidential model assignment")?></h2>
<p><?=tr("Enquête","Inquiry")?> #<?=h($id)?></p>

<?php if($assignments): ?>
<p class="success"><?=tr("Les quatre associations sont enregistrees.","All four assignments are saved.")?></p>
<div class="grid">
<?php foreach($animals as $code=>$label): ?>
<div class="animal">
<h2><?=h($label)?></h2>
<p><?=tr("Modèle","Model")?> #<?=h($assignments[$code] ?? '')?></p>
</div>
<?php endforeach; ?>
</div>
<?php else: ?>

<form method="post">
<input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>">
<div class="grid">
<?php foreach($animals as $code=>$label): ?>
<div class="animal">
<h2><?=h($label)?></h2>
<select name="models[<?=h($code)?>]" required>
<option value=""><?=tr("Choisir un modele","Choose a model")?></option>
<?php foreach($models as $model): ?>
<option value="<?=h($model['o:id'])?>">
<?=h($model['o:title'])?> (#<?=h($model['o:id'])?>)
</option>
<?php endforeach; ?>
</select>
</div>
<?php endforeach; ?>
</div>
<p><?=tr("Les associations seront verrouillees apres validation.","Assignments are locked after confirmation.")?></p>
<button name="action" value="save"><?=tr("Valider les associations","Confirm assignments")?></button>
</form>

<?php endif; ?>
</section>
<?php endif; ?>

<?php if($id && !$error): ?>
<section>
<h2><?=tr("Tâches transmises par le participant","Tasks shared by the participant")?></h2>
<a href="taches.php?role=partner">
<?=tr("Consulter les tâches et les consignes","View tasks and instructions")?>
</a>
</section>
<?php endif; ?>

<?php if($id && !$error): ?>
<section>
<h2><?=tr("Collecte des réponses","Response collection")?></h2>
<a href="collecte.php?role=partner">
<?=tr("Accéder aux quatre animaux et aux réponses","Open animal-coded responses")?>
</a>
</section>
<?php endif; ?>
</main>
<script src="enhancements.js?v=6" defer></script>
</body>
</html>
