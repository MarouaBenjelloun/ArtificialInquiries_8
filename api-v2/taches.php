<?php
declare(strict_types=1);

ini_set('session.use_strict_mode','1');
ini_set('session.cookie_httponly','1');
ini_set('session.cookie_secure','1');
ini_set('session.cookie_samesite','Lax');

session_name('ARTINQ8V2');
session_start();

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

require_once __DIR__.'/selection-modeles.php';

if (empty($_SESSION['omeka_authenticated'])
    || empty($_SESSION['omeka_user_id'])) {
    header('Location: login-omeka.php');
    exit;
}

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

$lang = ($_GET['lang'] ?? $_SESSION['lang'] ?? 'fr') === 'en' ? 'en' : 'fr';
$_SESSION['lang']=$lang;

function tr(string $fr,string $en): string {
    global $lang;
    return $lang === 'en' ? $en : $fr;
}

function h($v): string {
    return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
}

function val(array $item,string $key): string {
    return trim((string)($item[$key][0]['@value'] ?? ''));
}

function taskCode(array $item): string {
    return val($item,'dcterms:identifier')
        ?: val($item,'artinq:identifiant');
}

function taskInstruction(array $item): string {
    return val($item,'artinq:consigne')
        ?: val($item,'dcterms:description');
}

$db = anonymousDb();

$partnerMode = ($_GET['role'] ?? '') === 'partner';

$id = (int)($_SESSION[
    $partnerMode ? 'partner_enquete_id' : 'enquete_id'
] ?? 0);

$error = '';
$tasks = [];
$documents = [];
$selected = [];
$authorized = false;

$url = 'taches.php?lang='.$lang
    .($partnerMode ? '&role=partner' : '');

try {
    if ($id <= 0) {
        throw new RuntimeException('No active inquiry');
    }
    if ($partnerMode) {
        requirePartner($id);
    } else {
        requireEnqueteOwner($id);
    }

    $authorized = true;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if ($partnerMode || !hash_equals(
            $_SESSION['csrf_token'],
            (string)($_POST['csrf'] ?? '')
        )) {
            throw new RuntimeException('Access denied');
        }

        $action = $_POST['action'] ?? '';

        if (($_POST['action'] ?? '') === 'delete_resource') {
            $rid = (int)($_POST['resource_id'] ?? 0);
            $resource = omekaRequest('GET','items/'.$rid);
            if (!resourceOwnedBy($resource,currentUserId())
                || (int)($resource['o:resource_class']['o:id'] ?? 0) !== 141) {
                throw new RuntimeException('Access denied');
            }
            $guard = anonymousDb()->prepare('SELECT COUNT(*) FROM selected_tasks WHERE task_id=?');
            $guard->execute([$rid]);
            if ($guard->fetchColumn() || !empty($resource['@reverse'])) {
                throw new RuntimeException('Resource in use');
            }
            omekaRequest('DELETE','items/'.$rid);
            header('Location: taches.php?lang='.$lang,true,303); exit;
        }
        if ($action === 'create' || $action === 'update_resource') {
            $editId = (int)($_POST['resource_id'] ?? 0);
            $editing = ($_POST['action'] ?? '') === 'update_resource';
            if ($editing) {
                $resource = omekaRequest('GET','items/'.$editId);
                if (!resourceOwnedBy($resource,currentUserId()) || (int)($resource['o:resource_class']['o:id'] ?? 0) !== 141) throw new RuntimeException('Access denied');
                $guard = anonymousDb()->prepare('SELECT COUNT(*) FROM selected_tasks WHERE task_id=?');
                $guard->execute([$editId]);
                if ($guard->fetchColumn() || !empty($resource['@reverse'])) throw new RuntimeException('Resource in use');
            }


            $code = trim((string)($_POST['code'] ?? ''));
            $title = trim((string)($_POST['title'] ?? ''));
            $instruction = trim((string)($_POST['instruction'] ?? ''));

            if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/D',$code)
                || $title === '' || strlen($title)>200
                || $instruction === ''
                || strlen($instruction)>50000) {
                throw new RuntimeException('Invalid task');
            }

            foreach (allItems(['resource_class_id'=>141]) as $task) {
                if ($editing && (int)$task['o:id'] === $editId) continue;
                if (strcasecmp(taskCode($task),$code) === 0) {
                    throw new RuntimeException('Duplicate code');
                }
            }

            $payload = [
                'o:is_public'=>true,
                'o:resource_class'=>['o:id'=>141],
                'o:resource_template'=>['o:id'=>19],
                'dcterms:title'=>[literalValue(1,$title)],
                'dcterms:identifier'=>[literalValue(10,$code)],
                'artinq:consigne'=>[literalValue(246,$instruction)]
            ];

            $docs = array_unique(array_map(
                'intval',(array)($_POST['documents'] ?? [])
            ));

            foreach ($docs as $docId) {
                $doc = omekaRequest('GET','items/'.$docId);

                if ((int)($doc['o:resource_class']['o:id'] ?? 0)!==166
                    || empty($doc['o:is_public'])) {
                    throw new RuntimeException('Invalid document');
                }

                $payload['artinq:aPourDocument'][] =
                    resourceValue(319,$docId);
            }

            if ($editing) {
            $changes = [];
            foreach (['dcterms:title','dcterms:identifier','artinq:consigne'] as $key) $changes[$key] = $payload[$key] ?? [];
            omekaRequest('PATCH','items/'.$editId,$changes);
            $_SESSION['resource_updated'] = true;
            header('Location: taches.php?lang='.$lang,true,303); exit;
        }
        omekaRequest('POST','items',$payload);

            $_SESSION['task_notice'] = 'created';

        } elseif ($action === 'select') {

            $ids = array_values(array_unique(array_map(
                'intval',(array)($_POST['tasks'] ?? [])
            )));

            if (count($ids)!==4) {
                throw new RuntimeException('Four tasks required');
            }

            $codes = [];

            foreach ($ids as $taskId) {
                $task = omekaRequest('GET','items/'.$taskId);

                if ((int)($task['o:resource_class']['o:id'] ?? 0)!==141
                    || empty($task['o:is_public'])
                    || taskCode($task)===''
                    || (taskInstruction($task)===''
                        && empty($task['artinq:aPourPrompt']))) {
                    throw new RuntimeException('Incomplete task');
                }

                $codes[] = strtolower(taskCode($task));
            }

            if (count(array_unique($codes))!==4) {
                throw new RuntimeException('Duplicate code');
            }

            $db->beginTransaction();

            try {
                $stmt = $db->prepare(
                    'DELETE FROM selected_tasks WHERE enquete_id=?'
                );
                $stmt->execute([$id]);

                $stmt = $db->prepare(
                    'INSERT INTO selected_tasks
                    (enquete_id,task_id) VALUES (?,?)'
                );

                foreach ($ids as $taskId) {
                    $stmt->execute([$id,$taskId]);
                }

                $db->commit();

            } catch (Throwable $e) {
                $db->rollBack();
                throw $e;
            }

            $_SESSION['task_notice'] = 'saved';

        } else {
            throw new RuntimeException('Invalid action');
        }

        header('Location: '.$url,true,303);
        exit;
    }

} catch (Throwable $e) {
    $error = match($e->getMessage()) {
        'Access denied' => tr('Accès refusé.','Access denied.'),
        'Resource in use' => tr('Ressource utilisée : modification ou suppression bloquée.','Resource in use: editing or deletion blocked.'),
        'Duplicate code' => tr(
            'Cet identifiant existe déjà.',
            'This identifier already exists.'
        ),
        'Four tasks required' => tr(
            'Sélectionnez exactement quatre tâches.',
            'Select exactly four tasks.'
        ),
        'Incomplete task' => tr(
            'Une tâche est incomplète.',
            'A task is incomplete.'
        ),
        default => tr(
            'Opération impossible. Vérifiez votre enquête et les données.',
            'Operation failed. Check your inquiry and data.'
        )
    };
}

if ($authorized) {
    try {
        $stmt = $db->prepare(
            'SELECT task_id FROM selected_tasks WHERE enquete_id=?'
        );
        $stmt->execute([$id]);

        $selected = array_map(
            'intval',$stmt->fetchAll(PDO::FETCH_COLUMN)
        );

        if ($partnerMode) {
            foreach ($selected as $taskId) {
                $tasks[] = omekaRequest('GET','items/'.$taskId);
            }
        } else {
            $tasks = allItems(['resource_class_id'=>141]);
            $documents = allItems(['resource_class_id'=>166]);
        }

    } catch (Throwable $e) {
        $error = tr(
            'Impossible de charger les tâches.',
            'Unable to load tasks.'
        );
    }
}

$notice = $_SESSION['task_notice'] ?? '';
unset($_SESSION['task_notice']);
?>
<!DOCTYPE html>
<html lang="<?=h($lang)?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Artificial Inquiries — Tasks</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f4f6fa;color:#172b4d;font-family:Arial,sans-serif}
main{max-width:1050px;margin:auto;padding:25px}
nav{display:flex;justify-content:space-between}
a{color:#244775;text-decoration:none}
section{background:white;border:1px solid #e1e6ee;border-radius:14px;padding:24px;margin:20px 0}
label{display:block;margin-top:12px;font-weight:600}
input,textarea,select{width:100%;padding:12px;margin:8px 0;border:1px solid #ccd5e3;border-radius:8px;font:inherit}
input[type=checkbox]{width:auto}
button{background:#244775;color:white;border:0;border-radius:8px;padding:12px 18px;font:inherit;cursor:pointer}
button:disabled{opacity:.45;cursor:not-allowed}
.task{border:1px solid #dce3ed;border-radius:10px;padding:18px;margin:12px 0}
.task h3{margin:8px 0}
summary{cursor:pointer;font-weight:bold}
.success{color:#167047;background:#edf8f1;padding:14px;border-radius:8px}
.error{color:#a12525}
.instruction{white-space:pre-wrap;line-height:1.6}
small{color:#63738a}
</style>
<link rel="stylesheet" href="design.css?v=4">
</head>
<body class="ai-workspace ai-taches">
<aside class="ai-sidebar"><div class="ai-brand"><span>ai.</span><strong>Artificial Inquiries</strong></div><div class="ai-side-kicker">EXERCISE 08</div><div class="ai-side-title">Gathering Evidence</div><nav aria-label="Navigation"><a href="dashboard.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">▦</span><?= h(tr('Tableau de bord','Dashboard')) ?></a>
<a href="modeles.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">◇</span><?= h(tr('Modèles LLM','Language models')) ?></a>
<a href="taches.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>" aria-current="page"><span class="ai-nav-icon">☷</span><?= h(tr('Tâches et consignes','Tasks and instructions')) ?></a>
<a href="partenaire.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">◎</span><?= h(tr('Espace partenaire','Partner area')) ?></a>
<a href="collecte.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">▤</span><?= h(tr('Collecte des réponses','Response collection')) ?></a>
</nav><div class="ai-side-foot">🦒 &nbsp; 🦥 &nbsp; 🐉 &nbsp; 🦃<p>4 × 4 · 16</p></div></aside>
<main>
<nav>
<a href="<?= $partnerMode?'partenaire.php':'dashboard.php' ?>">
← <?=tr('Retour','Back')?>
</a>
<div>
<a href="?lang=fr<?=$partnerMode?'&role=partner':''?>">FR</a> |
<a href="?lang=en<?=$partnerMode?'&role=partner':''?>">EN</a>
</div>
</nav>

<h1><?=tr('Tâches et consignes','Tasks and instructions')?></h1>
<p>Exercice 8 — Gathering Evidence</p>

<?php if($id <= 0): ?>
<section>
<h2><?=tr('Aucune enquête sélectionnée','No inquiry selected')?></h2>
<p><?= $partnerMode ? tr('Rejoignez ou sélectionnez une enquête dans votre espace partenaire.','Join or select an inquiry in your partner area.') : tr('Sélectionnez ou créez une enquête depuis le tableau de bord pour continuer.','Select or create an inquiry from the dashboard to continue.') ?></p>
<p><a href="<?= $partnerMode ? 'partenaire.php' : 'dashboard.php' ?>?lang=<?=h($lang)?>"><?= $partnerMode ? tr('Accéder à l’espace partenaire','Open partner area') : tr('Accéder au tableau de bord','Open dashboard') ?> →</a></p>
</section>
<?php elseif($error): ?>
<p class="error"><?=h($error)?></p>
<?php endif; ?>

<?php if($notice): ?>
<p class="success">
<?= $notice==='created'
    ? tr('Tâche créée dans Omeka S.','Task created in Omeka S.')
    : tr('Les quatre tâches ont été enregistrées.',
         'The four tasks have been saved.') ?>
</p>
<?php endif; ?>

<?php if($authorized): ?>

<p><?=tr('Enquête','Inquiry')?> #<?=h($id)?></p>

<?php if(!$partnerMode): ?>
<section>
<details>
<summary>+ <?=tr('Ajouter une tâche','Add a task')?></summary>

<form method="post">
<input type="hidden" name="csrf"
value="<?=h($_SESSION['csrf_token'])?>">
<input type="hidden" name="action" value="create">

<label><?=tr('Identifiant','Identifier')?></label>
<input name="code" list="task-codes" placeholder="Z7" required maxlength="80">

<label><?=tr('Titre de la tâche','Task title')?></label>
<input name="title" list="task-titles" required maxlength="200">

<datalist id="task-codes"><?php foreach($tasks as $task): if(empty($task['o:is_public']))continue; ?><option value="<?=h(taskCode($task))?>"></option><?php endforeach; ?></datalist>
<datalist id="task-titles"><?php foreach($tasks as $task): if(empty($task['o:is_public']))continue; ?><option value="<?=h($task['o:title']??'')?>"></option><?php endforeach; ?></datalist>
<label><?=tr('Consigne détaillée','Detailed instructions')?></label>
<textarea name="instruction" rows="7" required></textarea>

<label><?=tr('Documents associés','Related documents')?></label>
<?php if(!array_filter($documents,static fn($d)=>!empty($d['o:is_public']))): ?><p><?=tr('Aucun document public disponible dans la liste chargée.','No public documents available in the loaded list.')?></p><?php endif; ?>

<?php foreach($documents as $doc): ?>
<?php if(!empty($doc['o:is_public'])): ?>
<label>
<input type="checkbox" name="documents[]"
value="<?=h($doc['o:id'])?>">
<?=h($doc['o:title'])?>
</label>
<?php endif; ?>
<?php endforeach; ?>

<button><?=tr('Créer la tâche','Create task')?></button>
</form>
</details>
</section>
<?php if(!empty($_SESSION['resource_updated'])): unset($_SESSION['resource_updated']); ?><p class="success"><?=tr('Ressource modifiée.','Resource updated.')?></p><?php endif; ?>
<?php foreach($tasks as $edit): if((int)($edit['o:id']??0)!==(int)($_GET['edit']??0) || !resourceOwnedBy($edit,currentUserId())) continue; ?>
<section><h2><?=tr('Modifier ma ressource','Edit my resource')?></h2><form method="post"><input type="hidden" name="action" value="update_resource"><input type="hidden" name="resource_id" value="<?=h($edit['o:id'])?>"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>">
<label><?=tr('Identifiant','Identifier')?></label><input name="code" value="<?=h(taskCode($edit))?>">
<label><?=tr('Titre','Title')?></label><input name="title" value="<?=h($edit['o:title'])?>">
<label><?=tr('Consigne','Instructions')?></label><textarea name="instruction" rows="5"><?=h(taskInstruction($edit))?></textarea>
<button type="submit"><?=tr('Enregistrer les modifications','Save changes')?></button> <a href="taches.php?lang=<?=h($lang)?>"><?=tr('Annuler','Cancel')?></a></form></section><?php endforeach; ?>

<?php endif; ?>

<?php if(!$partnerMode && count($selected)>0): ?>
<section>
<h2><?=tr('Tâches enregistrées','Saved tasks')?></h2>

<p><strong><?=count($selected)?>/4</strong>
<?=tr('tâches enregistrées','saved tasks')?></p>

<?php foreach($tasks as $savedTask):
if(!in_array((int)$savedTask['o:id'],$selected,true)) continue;
?>
<div class="task-saved" style="border:1px solid #dce3ed;border-radius:10px;padding:18px;margin:12px 0">

<small><?=h(taskCode($savedTask))?></small>
<h3><?=h($savedTask['o:title'])?></h3>

<details>
<summary><?=tr('Voir les consignes','View instructions')?></summary>
<p class="instruction"><?=h(taskInstruction($savedTask))?></p>
</details>

<p><a target="_blank" rel="noopener noreferrer"
href="https://humanum-p8.fr/omk_artificialinquiries/admin/item/<?=h((int)$savedTask['o:id'])?>">
<?=tr('Consulter dans Omeka S','View in Omeka S')?> ↗
</a></p>

</div>
<?php endforeach; ?>
</section>
<?php endif; ?>

<section>
<h2><?= $partnerMode
    ? tr('Tâches transmises','Assigned tasks')
    : tr('Sélectionner quatre tâches','Select four tasks') ?>
</h2>

<?php if(!$partnerMode): ?>
<form method="post">
<input type="hidden" name="csrf"
value="<?=h($_SESSION['csrf_token'])?>">
<input type="hidden" name="action" value="select">
<strong id="counter">0/4</strong>
<label for="taskSearch"><?=tr('Rechercher une tâche','Search tasks')?></label><input id="taskSearch" type="search" placeholder="<?=tr('Titre ou identifiant','Title or identifier')?>">
<label><input type="checkbox" id="showIncomplete"> <?=tr('Afficher aussi les tâches incomplètes','Also show incomplete tasks')?></label>
<?php endif; ?>

<?php foreach($tasks as $task): ?>
<?php
$code = taskCode($task);
$instruction = taskInstruction($task);
$eligible = !empty($task['o:is_public'])
    && $code!==''
    && ($instruction!=='' || !empty($task['artinq:aPourPrompt']));
?>
<div class="task" data-eligible="<?=$eligible?1:0?>">

<?php if(!$partnerMode && $eligible): ?>
<label>
<input type="checkbox" name="tasks[]"
value="<?=h($task['o:id'])?>"
>
<?=tr('Sélectionner','Select')?>
</label>
<?php endif; ?>

<small><?=h($code ?: '—')?></small>
<h3><?=h($task['o:title'])?></h3>
<?php if(!$partnerMode && resourceOwnedBy($task,currentUserId())): ?>
<p><a href="taches.php?lang=<?=h($lang)?>&amp;edit=<?=h($task['o:id'])?>"><?=tr('Modifier','Edit')?></a></p>
<p><button type="submit" form="delete-resource" name="resource_id" value="<?=h($task['o:id'])?>" onclick="return confirm('<?=tr('Supprimer cette ressource ?','Delete this resource?')?>')"><?=tr('Supprimer','Delete')?></button></p>
<?php endif; ?>

<?php if(!$eligible): ?>
<small><?=tr('Tâche incomplète','Incomplete task')?></small>
<?php endif; ?>

<details>
<summary><?=tr('Voir les consignes','View instructions')?></summary>

<p class="instruction"><?=h($instruction)?></p>

<?php foreach($task['artinq:aPourPrompt'] ?? [] as $prompt): ?>
<p>
<?=tr('Prompt associé','Related prompt')?> :
<a target="_blank" rel="noopener noreferrer"
href="https://humanum-p8.fr/omk_artificialinquiries/admin/item/<?=h((int)($prompt['value_resource_id'] ?? 0))?>">
<?=h($prompt['display_title'] ?? 'Prompt')?>
</a>
</p>
<?php endforeach; ?>

<?php foreach($task['artinq:aPourDocument'] ?? [] as $doc): ?>
<p>
<?=tr('Document','Document')?> :
<a target="_blank" rel="noopener noreferrer"
href="https://humanum-p8.fr/omk_artificialinquiries/admin/item/<?=h((int)($doc['value_resource_id'] ?? 0))?>">
<?=h($doc['display_title'] ?? 'Document')?>
</a>
</p>
<?php endforeach; ?>

</details>
</div>
<?php endforeach; ?>

<?php if(!$partnerMode): ?>
<button id="saveTasks">
<?=tr('Enregistrer les quatre tâches','Save the four tasks')?>
</button>
</form>
<?php elseif(!$tasks): ?>
<p><?=tr(
'Le participant n’a pas encore transmis ses tâches.',
'The participant has not submitted the tasks yet.'
)?></p>
<?php endif; ?>

</section>
<?php endif; ?>

<form id="delete-resource" method="post"><input type="hidden" name="action" value="delete_resource"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>"></form>
</main>

<script>
const boxes=[...document.querySelectorAll('input[name="tasks[]"]')];

function refresh(){
    const n=boxes.filter(b=>b.checked).length;
    const counter=document.getElementById('counter');
    const button=document.getElementById('saveTasks');

    if(counter) counter.textContent=n+'/4';
    if(button) button.disabled=n!==4;

    boxes.forEach(b=>b.disabled=n>=4&&!b.checked);
}

boxes.forEach(b=>b.addEventListener('change',refresh));
refresh();
const search=document.getElementById('taskSearch'), incomplete=document.getElementById('showIncomplete');
function filterTasks(){if(!search)return;const q=search.value.toLowerCase();document.querySelectorAll('.task').forEach(t=>{const checked=t.querySelector('input:checked');t.hidden=!checked&&((!incomplete.checked&&t.dataset.eligible==='0')||!t.textContent.toLowerCase().includes(q));});}
if(search){search.addEventListener('input',filterTasks);incomplete.addEventListener('change',filterTasks);boxes.forEach(b=>b.addEventListener('change',filterTasks));filterTasks();}
</script>

<script type="application/json" id="ai8-resources"><?=json_encode(array_values(array_map(static fn($m)=>['id'=>(int)$m['o:id'],'code'=>taskCode($m),'title'=>$m['o:title']??'','instruction'=>taskInstruction($m),'documents'=>array_map(static fn($d)=>(int)($d['value_resource_id']??0),$m['artinq:aPourDocument']??[])],array_filter($tasks,static fn($m)=>!empty($m['o:is_public'])))),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?></script>
<script src="enhancements.js?v=6" defer></script>
</body>
</html>
