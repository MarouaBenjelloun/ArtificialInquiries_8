<?php
declare(strict_types=1);
function ownershipDb(): PDO {
    umask(0077);
    $db=new PDO('sqlite:'.getenv('HOME').'/private/artinq8/resource-owners.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec('CREATE TABLE IF NOT EXISTS resource_owners (resource_id INTEGER PRIMARY KEY, actor_id INTEGER NOT NULL)');
    return $db;
}
function actorId(): int {
    if (empty($_SESSION['omeka_authenticated'])) throw new RuntimeException('Connexion requise.');
    $id=(int)($_SESSION['omeka_user_id']??0);
    if (!empty($_SESSION['direct_auth'])) {
        $p=(int)($_SESSION['participant_id']??0);
        if ($p<=0) throw new RuntimeException('Participant requis.');
        return -$p;
    }
    if ($id<=0) throw new RuntimeException('Connexion requise.');
    return $id;
}
function resourceOwnedBy(array $item,int $actor): bool {
    if (!$actor || empty($item['o:id'])) return false;
    $stmt=ownershipDb()->prepare('SELECT actor_id FROM resource_owners WHERE resource_id=?');
    $stmt->execute([(int)$item['o:id']]);
    $owner=$stmt->fetchColumn();
    if ($owner!==false) return (int)$owner===$actor;
    return $actor>0 && (int)($item['o:owner']['o:id']??0)===$actor;
}
