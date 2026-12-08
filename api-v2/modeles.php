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

require_once __DIR__.'/enquetes.php';
require_once __DIR__.'/anonymisation.php';
require_once __DIR__.'/selection-modeles.php';

if (empty($_SESSION['omeka_authenticated'])
    || empty($_SESSION['omeka_user_id'])) {
    header('Location: login-omeka.php');
    exit;
}

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

$lang = ($_GET['lang'] ?? $_SESSION['lang'] ?? 'fr') === 'en' ? 'en' : 'fr';
$_SESSION['lang']=$lang;

function tr(string $fr, string $en): string {
    global $lang;
    return $lang === 'en' ? $en : $fr;
}

function h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function val(array $item, string $key): string {
    return (string)($item[$key][0]['@value'] ?? '');
}

$error = '';
$models = [];
$userId = currentUserId();
$enqueteId = (int)($_SESSION['enquete_id'] ?? 0);
$selected = [];
if ($enqueteId) {
    try {
        requireEnqueteOwner($enqueteId);
        $selected = selectedModelIds($enqueteId);
    } catch (Throwable $e) {
        $enqueteId = 0;
    }
}


try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (!hash_equals(
            $_SESSION['csrf_token'],
            (string)($_POST['csrf'] ?? '')
        )) {
            throw new RuntimeException('CSRF');
        }

        if (($_POST['action'] ?? '') === 'select_models') {
            $expected = array_values(array_unique(
                array_map('intval', (array)($_POST['models'] ?? []))
            ));
            saveSelectedModels($enqueteId, $expected);

            $saved = selectedModelIds($enqueteId);
            sort($expected);
            sort($saved);

            if (count($saved) !== 4 || $saved !== $expected) {
                throw new RuntimeException('Selection not verified');
            }

            $_SESSION['models_saved'] = $enqueteId;
            header('Location: modeles.php?lang='.$lang,true,303);
            exit;
        }

        if (($_POST['action'] ?? '') === 'delete_resource') {
            $rid = (int)($_POST['resource_id'] ?? 0);
            $resource = omekaRequest('GET','items/'.$rid);
            if (!resourceOwnedBy($resource,currentUserId())
                || (int)($resource['o:resource_class']['o:id'] ?? 0) !== 144) {
                throw new RuntimeException('Access denied');
            }
            $guard = anonymousDb()->prepare('SELECT COUNT(*) FROM selected_models WHERE model_id=?');
            $guard->execute([$rid]);
            if ($guard->fetchColumn() || !empty($resource['@reverse'])) {
                throw new RuntimeException('Resource in use');
            }
            omekaRequest('DELETE','items/'.$rid);
            header('Location: modeles.php?lang='.$lang,true,303); exit;
        }
        $editId = (int)($_POST['resource_id'] ?? 0);
            $editing = ($_POST['action'] ?? '') === 'update_resource';
            if ($editing) {
                $resource = omekaRequest('GET','items/'.$editId);
                if (!resourceOwnedBy($resource,currentUserId()) || (int)($resource['o:resource_class']['o:id'] ?? 0) !== 144) throw new RuntimeException('Access denied');
                $guard = anonymousDb()->prepare('SELECT COUNT(*) FROM selected_models WHERE model_id=?');
                $guard->execute([$editId]);
                if ($guard->fetchColumn() || !empty($resource['@reverse'])) throw new RuntimeException('Resource in use');
            }
        $name = trim((string)($_POST['name'] ?? ''));
        $provider = trim((string)($_POST['provider'] ?? ''));
        $version = trim((string)($_POST['version'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));

        if ($name === '' || $provider === ''
            || strlen($name) > 200
            || strlen($provider) > 200
            || strlen($version) > 200
            || strlen($description) > 5000) {
            throw new RuntimeException('Invalid fields');
        }

        $existing = allItems(['resource_class_id'=>144]);

        foreach ($existing as $model) {
            if ($editing && (int)$model['o:id'] === $editId) continue;
            if (
                strcasecmp(trim(val($model,'dcterms:title')), $name) === 0
                && strcasecmp(trim(val($model,'artinq:version')), $version) === 0
                && strcasecmp(trim(val($model,'artinq:fournisseur')), $provider) === 0
            ) {
                throw new RuntimeException('Duplicate model');
            }
        }

        $payload = [
            'o:is_public' => true,
            'o:resource_class' => ['o:id'=>144],
            'o:resource_template' => ['o:id'=>17],
            'dcterms:title' => [literalValue(1,$name)],
            'dcterms:identifier' => [
                literalValue(10,'EX8-LLM-'.bin2hex(random_bytes(8)))
            ],
            'artinq:fournisseur' => [
                literalValue(274,$provider)
            ]
        ];

        if ($version !== '') {
            $payload['artinq:version'] = [
                literalValue(273,$version)
            ];
        }

        if ($description !== '') {
            $payload['dcterms:description'] = [
                literalValue(4,$description)
            ];
        }

        if ($editing) {
            $changes = [];
            foreach (['dcterms:title','artinq:fournisseur','artinq:version','dcterms:description'] as $key) $changes[$key] = $payload[$key] ?? [];
            omekaRequest('PATCH','items/'.$editId,$changes);
            $_SESSION['resource_updated'] = true;
            header('Location: modeles.php?lang='.$lang,true,303); exit;
        }
        omekaRequest('POST','items',$payload);

        $_SESSION['model_created'] = true;

        header('Location: modeles.php?lang='.$lang,true,303);
        exit;
    }

} catch (Throwable $e) {
    $error = $e->getMessage() === 'Access denied' ? tr('Accès refusé.','Access denied.') : ($e->getMessage() === 'Resource in use' ? tr('Ressource utilisée : modification ou suppression bloquée.','Resource in use: editing or deletion blocked.') : ($e->getMessage() === 'Duplicate model'
        ? tr('Ce modèle existe déjà.','This model already exists.')
        : tr('Impossible de créer le modèle. Vérifiez les champs.',
             'Unable to save the model. Check the fields.')));
}

try {
    $models = allItems(['resource_class_id'=>144]);
} catch (Throwable $e) {
    $error = tr('Impossible de charger les modèles.',
                'Unable to load models.');
}

$created = !empty($_SESSION['model_created']);
unset($_SESSION['model_created']);
?>
<!DOCTYPE html>
<html lang="<?=h($lang)?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Artificial Inquiries — LLM</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f4f6fa;color:#172b4d;font-family:Arial,sans-serif}
main{max-width:1100px;margin:auto;padding:28px}
nav{display:flex;justify-content:space-between;align-items:center}
a{color:#244775;text-decoration:none}
section{background:white;border:1px solid #e1e6ee;border-radius:14px;padding:24px;margin:22px 0}
h1{font-size:30px}
h2{font-size:21px}
label{display:block;font-weight:600;margin-top:14px}
input,textarea{width:100%;padding:12px;border:1px solid #ccd5e3;border-radius:8px;margin:8px 0;font:inherit}
button{background:#244775;color:white;border:0;border-radius:8px;padding:12px 18px;font:inherit;cursor:pointer}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px}
.model{border:1px solid #e0e5ec;border-radius:12px;padding:18px}
.model h3{margin-top:0}
small{color:#60728b}
.success{color:#167047}
.error{color:#a12525}
</style>
<link rel="stylesheet" href="design.css?v=4">
</head>
<body class="ai-workspace ai-modeles">
<aside class="ai-sidebar"><div class="ai-brand"><span>ai.</span><strong>Artificial Inquiries</strong></div><div class="ai-side-kicker">EXERCISE 08</div><div class="ai-side-title">Gathering Evidence</div><nav aria-label="Navigation"><a href="dashboard.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">▦</span><?= h(tr('Tableau de bord','Dashboard')) ?></a>
<a href="modeles.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>" aria-current="page"><span class="ai-nav-icon">◇</span><?= h(tr('Modèles LLM','Language models')) ?></a>
<a href="taches.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">☷</span><?= h(tr('Tâches et consignes','Tasks and instructions')) ?></a>
<a href="partenaire.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">◎</span><?= h(tr('Espace partenaire','Partner area')) ?></a>
<a href="collecte.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">▤</span><?= h(tr('Collecte des réponses','Response collection')) ?></a>
</nav><div class="ai-side-foot">🦒 &nbsp; 🦥 &nbsp; 🐉 &nbsp; 🦃<p>4 × 4 · 16</p></div></aside>
<main>

<nav>
<a href="dashboard.php">← <?=tr('Tableau de bord','Dashboard')?></a>
<div>
<a href="?lang=fr">FR</a> |
<a href="?lang=en">EN</a>
</div>
</nav>

<h1><?=tr('Modèles de langage','Language models')?></h1>

<p><?=tr(
'Consultez les modèles disponibles ou ajoutez un nouveau LLM.',
'Browse existing models or add a new LLM.'
)?></p>

<?php if(!$enqueteId): ?>
<section><p><?=tr('Pour sélectionner vos quatre modèles, choisissez d’abord une enquête. Vous pouvez toujours consulter le catalogue.','To select your four models, choose an inquiry first. You can still browse the catalogue.')?></p>
<a href="dashboard.php?lang=<?=h($lang)?>"><?=tr('Accéder au tableau de bord','Open dashboard')?> →</a></section>
<?php endif; ?>
<?php if($error): ?>
<p class="error"><?=h($error)?></p>
<?php endif; ?>

<?php
$modelsSaved = (int)($_SESSION['models_saved'] ?? 0);
unset($_SESSION['models_saved']);
?>
<?php if(!$error && $enqueteId && $modelsSaved === $enqueteId && count($selected) === 4): ?>
<p class="success" role="status" style="background:#e8f5ed;padding:16px;border-radius:8px;">
<?=tr(
'Les quatre modèles LLM ont été enregistrés avec succès pour votre enquête active.',
'The four LLM models have been successfully saved for your active inquiry.'
)?>
</p>
<?php endif; ?>

<?php if($created): ?>
<p class="success"><?=tr(
'Modèle créé dans Omeka S.',
'Model created in Omeka S.'
)?></p>
<?php endif; ?>

<section>
<details>
<summary style="cursor:pointer;font-size:21px;font-weight:bold">
+ <?=tr('Ajouter un LLM','Add an LLM')?>
</summary>

<form method="post">
<input type="hidden" name="csrf"
value="<?=h($_SESSION['csrf_token'])?>">

<label for="name"><?=tr('Nom du LLM','LLM name')?></label>
<input id="name" name="name" list="llm-names" required maxlength="200"
placeholder="ChatGPT, Claude, Gemini...">

<label for="provider"><?=tr('Fournisseur','Provider')?></label>
<input id="provider" name="provider" list="llm-providers" required maxlength="200"
placeholder="OpenAI, Anthropic, Google...">

<label for="version"><?=tr('Version','Version')?></label>
<input id="version" name="version" list="llm-versions" maxlength="200">

<?php foreach(['llm-names'=>'dcterms:title','llm-providers'=>'artinq:fournisseur','llm-versions'=>'artinq:version'] as $listId=>$property): ?>
<datalist id="<?=h($listId)?>">
<?php foreach(array_unique(array_map(static fn($m)=>val($m,$property),array_filter($models,static fn($m)=>!empty($m['o:is_public'])))) as $suggestion): if($suggestion==='')continue; ?>
<option value="<?=h($suggestion)?>"></option>
<?php endforeach; ?>
</datalist>
<?php endforeach; ?>
<label for="description"><?=tr('Description','Description')?></label>
<textarea id="description" name="description"
rows="3" maxlength="5000"></textarea>

<button><?=tr('Créer le modèle','Create model')?></button>
</form>
</details>
</section>
<?php if(!empty($_SESSION['resource_updated'])): unset($_SESSION['resource_updated']); ?><p class="success"><?=tr('Ressource modifiée.','Resource updated.')?></p><?php endif; ?>
<?php foreach($models as $edit): if((int)($edit['o:id']??0)!==(int)($_GET['edit']??0) || !resourceOwnedBy($edit,currentUserId())) continue; ?>
<section><h2><?=tr('Modifier ma ressource','Edit my resource')?></h2><form method="post"><input type="hidden" name="action" value="update_resource"><input type="hidden" name="resource_id" value="<?=h($edit['o:id'])?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>">
<label><?=tr('Nom','Name')?></label><input name="name" value="<?=h(val($edit,'dcterms:title'))?>">
<label><?=tr('Fournisseur','Provider')?></label><input name="provider" value="<?=h(val($edit,'artinq:fournisseur'))?>">
<label><?=tr('Version','Version')?></label><input name="version" value="<?=h(val($edit,'artinq:version'))?>">
<label><?=tr('Description','Description')?></label><textarea name="description" rows="5"><?=h(val($edit,'dcterms:description'))?></textarea>
<button type="submit"><?=tr('Enregistrer les modifications','Save changes')?></button> <a href="modeles.php?lang=<?=h($lang)?>"><?=tr('Annuler','Cancel')?></a></form></section><?php endforeach; ?>


<?php if($enqueteId && !$error): ?>
<section>
<h2><?=tr('Modèles enregistrés pour votre enquête','Saved models for your inquiry')?></h2>

<p><strong class="success"><?=count($selected)?>/4
<?=tr('modèles enregistrés','saved models')?></strong></p>

<?php if(!$selected): ?>
<p><?=tr('Aucun modèle enregistré pour le moment.','No models saved yet.')?></p>
<?php endif; ?>

<div class="grid">
<?php foreach($selected as $savedId): ?>
<div class="model">
<?php foreach($models as $savedModel):
if((int)$savedModel['o:id'] !== $savedId) continue; ?>
<h3><?=h($savedModel['o:title'])?></h3>
<p><?=h(val($savedModel,'artinq:fournisseur'))?></p>
<p><?=tr('Version','Version')?> :
<?=h(val($savedModel,'artinq:version'))?></p>
<?php endforeach; ?>
<p class="success">✓ <?=tr('Enregistré','Saved')?></p>
<small>Omeka S #<?=h($savedId)?></small>
<p><a target="_blank" rel="noopener noreferrer"
href="https://humanum-p8.fr/omk_artificialinquiries/admin/item/<?=h($savedId)?>">
<?=tr('Consulter dans Omeka S','View in Omeka S')?> ↗
</a></p>
</div>
<?php endforeach; ?>
</div>
</section>
<?php endif; ?>

<section>
<h2><?=tr('Modèles disponibles','Available models')?>
(<?=count($models)?>)</h2>

<?php if($enqueteId): ?>
<form method="post" id="selection">
<input type="hidden" name="csrf"
value="<?=h($_SESSION['csrf_token'])?>">
<input type="hidden" name="action" value="select_models">
<p><?=tr(
'Choisissez quatre modèles distincts pour votre enquête.',
'Select four distinct models for your inquiry.'
)?></p>
<p><strong id="counter">0/4</strong></p>
<?php else: ?>
<p><?=tr(
'Sélectionnez une enquête dans le tableau de bord.',
'Select an inquiry from the dashboard.'
)?></p>
<?php endif; ?>

<label for="modelSearch"><?=tr("Rechercher un modèle","Search models")?></label><input id="modelSearch" type="search"><label><input style="width:auto" type="checkbox" id="hideIncomplete"> <?=tr("Masquer les modèles incomplets","Hide incomplete models")?></label>
<div class="grid">

<?php foreach($models as $model): ?>
<div class="model" data-resource-id="<?=h($model['o:id'])?>" data-incomplete="<?= (val($model,'artinq:fournisseur') === '' || val($model,'artinq:version') === '') ? '1' : '0' ?>">
<?php if($enqueteId): ?>
<label style="cursor:pointer">
<input type="checkbox" name="models[]"
style="width:auto"
value="<?=h($model['o:id'])?>"
>
<?=tr('Sélectionner','Select')?>
</label>
<?php endif; ?>

<h3><?=h($model['o:title'] ?? '')?></h3>
<?php if(resourceOwnedBy($model,currentUserId())): ?>
<p><a href="modeles.php?lang=<?=h($lang)?>&amp;edit=<?=h($model['o:id'])?>"><?=tr('Modifier','Edit')?></a></p>
<p><button type="submit" form="delete-resource" name="resource_id" value="<?=h($model['o:id'])?>" onclick="return confirm('<?=tr('Supprimer cette ressource ?','Delete this resource?')?>')"><?=tr('Supprimer','Delete')?></button></p>
<?php endif; ?>

<p><?=h(val($model,'artinq:fournisseur'))?></p>

<p><?=tr('Version','Version')?> :
<?=h(val($model,'artinq:version') ?: '—')?></p>

<p><?=h(val($model,'dcterms:description'))?></p>

<small>
<?=tr('Identifiant','Identifier')?> :
<?=h(val($model,'dcterms:identifier') ?: '—')?>
</small>

<p>
<a target="_blank" rel="noopener noreferrer"
href="https://humanum-p8.fr/omk_artificialinquiries/admin/item/<?=h((int)$model['o:id'])?>">
<?=tr('Consulter dans Omeka S','View in Omeka S')?> ↗
</a>
</p>

</div>
<?php endforeach; ?>

</div>

<?php if($enqueteId): ?>
<p>
<button id="saveModels">
<?=tr('Enregistrer les quatre modèles','Save the four models')?>
</button>
</p>
</form>
<?php endif; ?>
</section>

<script>
const boxes = [...document.querySelectorAll(
    'input[name="models[]"]'
)];
function refreshSelection(){
    const n = boxes.filter(b=>b.checked).length;
    const counter = document.getElementById('counter');
    const button = document.getElementById('saveModels');
    if(counter) counter.textContent = n+'/4';
    if(button) button.disabled = n!==4;
    boxes.forEach(b=>b.disabled=n>=4&&!b.checked);
}
boxes.forEach(b=>b.addEventListener('change',refreshSelection));
refreshSelection();
</script>
<form id="delete-resource" method="post"><input type="hidden" name="action" value="delete_resource"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>"></form>
</main>
<script type="application/json" id="ai8-resources"><?=json_encode(array_values(array_map(static fn($m)=>['id'=>(int)$m['o:id'],'name'=>val($m,'dcterms:title'),'provider'=>val($m,'artinq:fournisseur'),'version'=>val($m,'artinq:version'),'description'=>val($m,'dcterms:description')],array_filter($models,static fn($m)=>!empty($m['o:is_public'])))),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?></script>
<script src="enhancements.js?v=6" defer></script>
</body>
</html>
