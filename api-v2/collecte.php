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
require_once __DIR__.'/codes-anonymes.php';
require_once __DIR__.'/passations.php';

if (empty($_SESSION['omeka_authenticated'])
    || empty($_SESSION['omeka_user_id'])) {
    header('Location: login-omeka.php');
    exit;
}

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

$lang = ($_GET['lang'] ?? $_SESSION['lang'] ?? 'fr') === 'en' ? 'en' : 'fr';
$_SESSION['lang']=$lang;
$partner = ($_GET['role'] ?? '') === 'partner';

function tr($fr,$en) {
    global $lang;
    return $lang === 'en' ? $en : $fr;
}

function h($v): string {
    return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
}

function val($item,$key): string {
    return (string)($item[$key][0]['@value'] ?? '');
}

function linked($item,$key,$id): bool {
    foreach ($item[$key] ?? [] as $v) {
        if ((int)($v['value_resource_id'] ?? 0)===$id) {
            return true;
        }
    }
    return false;
}

$animals = [
    'giraffe'=>['🦒','Girafe','Giraffe'],
    'sloth'=>['🦥','Paresseux','Sloth'],
    'dragon'=>['🐉','Dragon','Dragon'],
    'turkey'=>['🦃','Dindon','Turkey']
];

$animal = (string)($_GET['animal'] ?? 'giraffe');

if (!isset($animals[$animal])) {
    $animal = 'giraffe';
}

$id = (int)($_SESSION[
    $partner ? 'partner_enquete_id' : 'enquete_id'
] ?? 0);

function pageUrl($animal): string {
    global $lang,$partner;
    return 'collecte.php?animal='.$animal
        .'&lang='.$lang
        .($partner?'&role=partner':'');
}

function loadResponses($id,$partnerId,$tasks,$animals): array {

    $result = [];

    if (!$partnerId) return $result;

    $items = allItems([
        'resource_class_id'=>147,
        'property'=>[
            ['property'=>251,'type'=>'res','text'=>$id]
        ]
    ]);

    foreach ($items as $item) {

        if (!resourceOwnedBy($item,$partnerId)
            || !linked($item,'artinq:porteSur',24)
            || !linked($item,'artinq:porteSur',$id)) {
            continue;
        }

        foreach ($tasks as $taskId=>$task) {

            if (!linked($item,'artinq:aPourTache',$taskId)) {
                continue;
            }

            foreach ($animals as $code=>$label) {

                if (val($item,'dcterms:identifier')
                    ===$task['code'].'/'.$code) {

                    if (isset($result[$code][$taskId])) {
                        throw new RuntimeException('Duplicate response');
                    }

                    $result[$code][$taskId]=$item;
                }
            }
        }
    }

    return $result;
}

$db = anonymousDb();

$error = '';
$authorized = false;
$ready = false;
$tasks = [];
$responses = [];
$partnerId = 0;
$modelTitle = '';

try {
    if ($id <= 0) {
        throw new RuntimeException('No active inquiry');
    }

    if ($partner) {
        requirePartner($id);
    } else {
        requireEnqueteOwner($id);
    }

    $authorized = true;

    $stmt = $db->prepare(
        'SELECT partner_user_id FROM partnerships
         WHERE enquete_id=?'
    );
    $stmt->execute([$id]);
    $partnerId = (int)$stmt->fetchColumn();

    $stmt = $db->prepare(
        'SELECT COUNT(*) FROM assignments WHERE enquete_id=?'
    );
    $stmt->execute([$id]);
    $assigned = (int)$stmt->fetchColumn()===4;

    $stmt = $db->prepare(
        'SELECT task_id FROM selected_tasks WHERE enquete_id=?'
    );
    $stmt->execute([$id]);

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $taskId) {

        $taskId=(int)$taskId;
        $item=omekaRequest('GET','items/'.$taskId);

        $code=val($item,'dcterms:identifier')
            ?:val($item,'artinq:identifiant');

        if ($code==='') {
            throw new RuntimeException('Missing task code');
        }

        $tasks[$taskId]=[
            'code'=>$code,
            'title'=>$item['o:title'] ?? '',
            'instruction'=>val($item,'artinq:consigne')
                ?:val($item,'dcterms:description'),
            'prompts'=>$item['artinq:aPourPrompt'] ?? [],
            'documents'=>$item['artinq:aPourDocument'] ?? []
        ];
    }

    $ready = $assigned && count($tasks)===4;

    if ($partner && $assigned) {
        $mapping=getAssignments($id);
        $model=omekaRequest('GET','items/'.(int)$mapping[$animal]);
        $modelTitle=$model['o:title'] ?? '';
    }

    if ($_SERVER['REQUEST_METHOD']==='POST') {

        if (!$partner || !$ready
            || !hash_equals(
                $_SESSION['csrf_token'],
                (string)($_POST['csrf'] ?? '')
            )) {
            throw new RuntimeException('Access denied');
        }

        if (($_POST['action'] ?? '') === 'sync') {
            $responses=loadResponses($id,$partnerId,$tasks,$animals);
            synchroniserPassation($id,$responses,$tasks,$ready);
            unset($_SESSION['passation_warning'][$id]);
            $_SESSION['collection_notice']='synced';
            header('Location: '.pageUrl($animal),true,303);
            exit;
        }

        $taskId=(int)($_POST['task_id'] ?? 0);

        if (!isset($tasks[$taskId])) {
            throw new RuntimeException('Invalid task');
        }

        $action=$_POST['action'] ?? '';
        $content=(string)($_POST['content'] ?? '');

        if (!in_array($action,['save','delete'],true)) {
            throw new RuntimeException('Invalid action');
        }

        if ($action==='save'
            && (trim($content)==='' || strlen($content)>200000)) {
            throw new RuntimeException('Invalid content');
        }

        $db->exec('BEGIN IMMEDIATE');

        try {

            $stmt=$db->prepare(
                'SELECT task_id FROM selected_tasks
                 WHERE enquete_id=? ORDER BY task_id'
            );
            $stmt->execute([$id]);

            $current=array_map(
                'intval',$stmt->fetchAll(PDO::FETCH_COLUMN)
            );

            $expected=array_keys($tasks);
            sort($expected);

            if ($current!==$expected) {
                throw new RuntimeException('Tasks changed');
            }

            $responses=loadResponses(
                $id,$partnerId,$tasks,$animals
            );

            $existing=$responses[$animal][$taskId] ?? null;

            $identifier=$tasks[$taskId]['code'].'/'.$animal;

            if ($action==='delete') {

                if (!$existing) {
                    throw new RuntimeException('Missing response');
                }

                omekaRequest(
                    'DELETE','items/'.(int)$existing['o:id']
                );

            } elseif ($existing) {

                omekaRequest(
                    'PATCH',
                    'items/'.(int)$existing['o:id'],
                    [
                        'artinq:texte'=>[
                            literalValue(228,$content)
                        ],
                        'dcterms:isPartOf'=>[resourceValue(33,$id)]
                    ]
                );

            } else {

                $anonymousCodeId = ensureAnonymousCode(
                    $id,$animal
                );

                omekaRequest('POST','items',[
                    'o:is_public'=>true,
                    'o:resource_class'=>['o:id'=>147],
                    'o:resource_template'=>['o:id'=>69],

                    'dcterms:title'=>[
                        literalValue(1,$identifier)
                    ],

                    'dcterms:identifier'=>[
                        literalValue(10,$identifier)
                    ],

                    'artinq:texte'=>[
                        literalValue(228,$content)
                    ],

                    'dcterms:isPartOf'=>[resourceValue(33,$id)],
                    'artinq:porteSur'=>[
                        resourceValue(251,24),
                        resourceValue(251,$id)
                    ],

                    'artinq:aPourTache'=>[
                        resourceValue(259,$taskId)
                    ],

                    'artinq:codeAnonyme'=>[
                        resourceValue(279,$anonymousCodeId)
                    ]
                ]);
            }

            $stmt=$db->prepare(
                'INSERT OR IGNORE INTO collection_locks
                 (enquete_id) VALUES (?)'
            );
            $stmt->execute([$id]);

            $db->exec('COMMIT');

        } catch (Throwable $e) {
            $db->exec('ROLLBACK');
            throw $e;
        }

        
        try {

            $responses = loadResponses(
                $id,$partnerId,$tasks,$animals
            );

            synchroniserPassation(
                $id,$responses,$tasks,$ready
            );

            unset($_SESSION['passation_warning'][$id]);

        } catch (Throwable $syncError) {

            if (!is_array($_SESSION['passation_warning'] ?? null)) $_SESSION['passation_warning']=[];
            $_SESSION['passation_warning'][$id] = true;

            error_log('EX8: passation synchronization failed');
        }

        $_SESSION['collection_notice'] =
            $action==='delete'?'deleted':'saved';

        header('Location: '.pageUrl($animal),true,303);
        exit;
    }

    $responses=loadResponses(
        $id,$partnerId,$tasks,$animals
    );

} catch (Throwable $e) {
    $ready=false;
    $error=tr(
        'Opération impossible. Vérifiez les données et vos droits.',
        'Operation failed. Check your data and permissions.'
    );
}

$total=0;

foreach ($responses as $group) {
    $total+=count($group);
}

$exerciseCompleted = false;

if ($authorized && $ready && $total === 16 && !$error) {
    try {
        $items = allItems([
            'resource_class_id' => 136,
            'property' => [
                [
                    'property' => 33,
                    'type' => 'res',
                    'text' => $id
                ]
            ]
        ]);

        $expectedIds = [];

        foreach ($responses as $group) {
            foreach ($group as $response) {
                $rid = (int)($response['o:id'] ?? 0);
                if ($rid > 0) {
                    $expectedIds[] = $rid;
                }
            }
        }

        sort($expectedIds);

        $matches = [];

        foreach ($items as $item) {
            if (
                passationLien($item, 'dcterms:isPartOf', $id)
                && passationLien($item, 'artinq:porteSur', 24)
                && ($item['dcterms:identifier'][0]['@value'] ?? '')
                    === 'EX8-PASSATION-'.$id
            ) {
                $matches[] = $item;
            }
        }

        if (count($matches) === 1) {
            $item = $matches[0];
            $linkedIds = [];

            foreach ($item['artinq:aPourReponse'] ?? [] as $value) {
                $linkedIds[] = (int)($value['value_resource_id'] ?? 0);
            }

            sort($linkedIds);

            $exerciseCompleted =
                ($item['artinq:statut'][0]['@value'] ?? '') === 'completed'
                && count(array_unique($expectedIds)) === 16
                && $linkedIds === $expectedIds
                && empty($_SESSION['passation_warning'][$id]);
        }

    } catch (Throwable $e) {
        $exerciseCompleted = false;
    }
}

$notice=$_SESSION['collection_notice'] ?? '';
unset($_SESSION['collection_notice']);
?>
<!DOCTYPE html>
<html lang="<?=h($lang)?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Gathering Evidence — Collecte</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f4f6fa;color:#172b4d;font-family:Arial,sans-serif}
main{max-width:1000px;margin:auto;padding:25px}
nav{display:flex;justify-content:space-between}
a{color:#244775;text-decoration:none}
section{background:white;border:1px solid #dce3ed;border-radius:14px;padding:24px;margin:20px 0}
.animals{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}
.animal{background:white;border:2px solid #e1e6ee;border-radius:12px;padding:18px;text-align:center}
.animal.active{border-color:#244775;background:#eaf0f9}
.emoji{font-size:42px}
progress{width:100%;accent-color:#244775}
textarea{width:100%;border:1px solid #ccd5e3;border-radius:8px;padding:14px;font:inherit;line-height:1.6}
button{border:0;border-radius:8px;padding:12px 18px;background:#244775;color:white;cursor:pointer;font:inherit;margin-top:10px}
.delete{background:#a12525}
.success{color:#167047}
.error{color:#a12525}
.muted{color:#64748b}
.answer{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.7}
summary{cursor:pointer;font-weight:600}
@media(max-width:600px){
.animals{grid-template-columns:repeat(2,1fr)}
main{padding:16px}
section{padding:16px}
}
</style>
<link rel="stylesheet" href="design.css?v=4">
</head>
<body class="ai-workspace ai-collecte">
<aside class="ai-sidebar"><div class="ai-brand"><span>ai.</span><strong>Artificial Inquiries</strong></div><div class="ai-side-kicker">EXERCISE 08</div><div class="ai-side-title">Gathering Evidence</div><nav aria-label="Navigation"><a href="dashboard.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">▦</span><?= h(tr('Tableau de bord','Dashboard')) ?></a>
<a href="modeles.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">◇</span><?= h(tr('Modèles LLM','Language models')) ?></a>
<a href="taches.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">☷</span><?= h(tr('Tâches et consignes','Tasks and instructions')) ?></a>
<a href="partenaire.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>"><span class="ai-nav-icon">◎</span><?= h(tr('Espace partenaire','Partner area')) ?></a>
<a href="collecte.php?lang=<?= h($_SESSION['lang'] ?? 'fr') ?>" aria-current="page"><span class="ai-nav-icon">▤</span><?= h(tr('Collecte des réponses','Response collection')) ?></a>
</nav><div class="ai-side-foot">🦒 &nbsp; 🦥 &nbsp; 🐉 &nbsp; 🦃<p>4 × 4 · 16</p></div></aside>
<main>

<nav>
<a href="<?=$partner?'partenaire.php':'dashboard.php'?>">
← <?=tr('Retour','Back')?>
</a>
<div>
<a href="?animal=<?=h($animal)?>&lang=fr<?=$partner?'&role=partner':''?>">FR</a> |
<a href="?animal=<?=h($animal)?>&lang=en<?=$partner?'&role=partner':''?>">EN</a>
</div>
</nav>

<h1><?=tr('Collecte des réponses','Gathering Evidence')?></h1>
<p class="muted">Artificial Inquiries — Exercice 8</p>

<?php if($id <= 0): ?>
<section>
<h2><?=tr('Aucune enquête sélectionnée','No inquiry selected')?></h2>
<p><?= $partner ? tr('Rejoignez ou sélectionnez une enquête dans votre espace partenaire.','Join or select an inquiry in your partner area.') : tr('Sélectionnez ou créez une enquête depuis le tableau de bord pour continuer.','Select or create an inquiry from the dashboard to continue.') ?></p>
<p><a href="<?= $partner ? 'partenaire.php' : 'dashboard.php' ?>?lang=<?=h($lang)?>"><?= $partner ? tr('Accéder à l’espace partenaire','Open partner area') : tr('Accéder au tableau de bord','Open dashboard') ?> →</a></p>
</section>
<?php elseif($error): ?>
<p class="error"><?=h($error)?></p>
<?php endif; ?>

<?php if($notice): ?>
<p class="success">
<?=$notice==='synced' ? tr('Suivi synchronisé.','Progress synchronized.') : ($notice==='deleted'
    ?tr('Réponse supprimée.','Response deleted.')
    :tr('Réponse enregistrée dans Omeka S.','Response saved in Omeka S.'))?>
</p>
<?php endif; ?>

<?php if($authorized): ?>

<section>
<h2><?=tr('Progression de l’enquête','Inquiry progress')?></h2>
<strong><?=h($total)?>/16</strong>
<progress value="<?=h($total)?>" max="16"></progress>
</section>

<?php if($exerciseCompleted): ?>

<section style="background:#f0faf4;border:1px solid #b7dfc8;text-align:center;padding:30px 20px;">

<div style="font-size:38px;color:#167047;" aria-hidden="true">✓</div>

<h2 style="color:#167047;margin:10px 0;">
<?=h(tr('Félicitations !','Congratulations!'))?>
</h2>

<p style="font-size:18px;font-weight:bold;">
<?=h(tr(
    'Vous avez terminé l’exercice 8 – Gathering Evidence.',
    'You have completed Exercise 8 – Gathering Evidence.'
))?>
</p>

<p style="font-size:26px;font-weight:bold;color:#167047;">
<?=h(tr('16/16 réponses','16/16 responses'))?>
</p>

<p>
<?=h(tr(
    'Toutes les réponses ont été enregistrées avec succès dans Omeka S et le suivi de votre enquête a été mis à jour.',
    'All responses have been successfully saved in Omeka S and your inquiry progress has been updated.'
))?>
</p>

<a href="<?= $partner ? 'partenaire.php' : 'dashboard.php' ?>?lang=<?=h($lang)?><?= $partner ? '' : '&amp;enquete='.(int)$id ?>"
style="display:inline-block;background:#244775;color:white;padding:13px 22px;border-radius:8px;margin-top:12px;font-weight:bold;">

<?=h($partner
    ? tr('Retour à l’espace partenaire','Return to partner area')
    : tr('Retour à mon enquête','Return to my inquiry'))?>

</a>

</section>

<?php elseif($ready && $total === 16 && !$error): ?>

<section>
<p>
<?=h(tr(
    'Les 16 réponses sont enregistrées. La validation finale du suivi reste à confirmer.',
    'All 16 responses are saved. Final progress validation is still pending.'
))?>
</p>
</section>

<?php endif; ?>



<?php if($partner && $ready): ?>
<?php if(!empty($_SESSION['passation_warning'][$id])): ?>
<p class="error"><?=tr('Réponses enregistrées, mais suivi non synchronisé.','Responses saved, but progress not synchronized.')?></p>
<?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>">
<button name="action" value="sync"><?=tr('Synchroniser le suivi','Synchronize progress')?></button>
</form>
<?php endif; ?>
<div class="animals">
<?php foreach($animals as $code=>$label): ?>
<a class="animal <?=$code===$animal?'active':''?>"
href="<?=h(pageUrl($code))?>">
<div class="emoji"><?=h($label[0])?></div>
<h3><?=h($lang==='en'?$label[2]:$label[1])?></h3>
<p><?=count($responses[$code] ?? [])?>/4</p>
<progress value="<?=count($responses[$code] ?? [])?>" max="4"></progress>
</a>
<?php endforeach; ?>
</div>

<?php if(!$ready): ?>
<section>
<h2><?=tr('Collecte en attente','Collection pending')?></h2>
<p><?=tr(
'Les quatre tâches et les quatre associations anonymes doivent être validées avant la collecte.',
'Four tasks and four anonymous assignments must be validated before collection.'
)?></p>
<a href="taches.php<?=$partner?'?role=partner':''?>">
<?=tr('Consulter les tâches','View tasks')?>
</a>
</section>
<?php endif; ?>

<?php if($partner && $modelTitle): ?>
<section>
<strong><?=tr('Modèle confidentiel','Confidential model')?> :</strong>
<?=h($modelTitle)?>
</section>
<?php endif; ?>

<?php foreach($tasks as $taskId=>$task): ?>
<?php
$response=$responses[$animal][$taskId] ?? null;
$content=$response?val($response,'artinq:texte'):'';
?>

<section>
<p class="muted"><?=h($task['code'].'/'.$animal)?></p>
<h2><?=h($task['title'])?></h2>

<details>
<summary><?=tr('Consignes et documents','Instructions and documents')?></summary>
<p class="answer"><?=h($task['instruction'])?></p>

<?php foreach(array_merge($task['prompts'],$task['documents']) as $doc): ?>
<p><a target="_blank" rel="noopener noreferrer"
href="https://humanum-p8.fr/omk_artificialinquiries/admin/item/<?=h((int)($doc['value_resource_id'] ?? 0))?>">
<?=h($doc['display_title'] ?? 'Document')?>
</a></p>
<?php endforeach; ?>
</details>

<?php if($partner && $ready): ?>

<form method="post">
<input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>">
<input type="hidden" name="task_id" value="<?=h($taskId)?>">
<p><?=tr(
'Collez la première réponse obtenue, sans la reformuler.',
'Paste the first response without rewriting it.'
)?></p>
<textarea name="content" rows="9" required><?=h($content)?></textarea>

<button name="action" value="save">
<?=$response
    ?tr('Modifier la réponse','Update response')
    :tr('Enregistrer la réponse','Save response')?>
</button>
</form>

<?php if($response): ?>
<form method="post" onsubmit="return confirm('Supprimer cette réponse ? / Delete this response?')">
<input type="hidden" name="csrf" value="<?=h($_SESSION['csrf_token'])?>">
<input type="hidden" name="task_id" value="<?=h($taskId)?>">
<button class="delete" name="action" value="delete">
<?=tr('Supprimer','Delete')?>
</button>
</form>
<?php endif; ?>

<?php elseif($response): ?>
<h3><?=tr('Réponse anonymisée','Anonymous response')?></h3>
<div class="answer"><?=h($content)?></div>
<?php else: ?>
<p class="muted"><?=tr('Réponse en attente','Response pending')?></p>
<?php endif; ?>

</section>

<?php endforeach; ?>
<?php endif; ?>

</main>
<script src="enhancements.js?v=6" defer></script>
</body>
</html>
