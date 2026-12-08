<?php
declare(strict_types=1);

require_once __DIR__.'/anonymisation.php';
require_once __DIR__.'/enquetes.php';

function requireEnqueteOwner(int $id): void {
    $userId = (int)($_SESSION['omeka_user_id']??0);

    getParticipant();

    foreach (getEnquetes() as $item) {
        if (
            (int)$item['o:id'] === $id
            && (
                !empty($_SESSION['github_identity']) || !empty($_SESSION['google_identity']) || !empty($_SESSION['cas_identity'])
                || (int)($item['o:owner']['o:id'] ?? 0) === $userId
            )
        ) {
            return;
        }
    }

    throw new RuntimeException('Enquete non autorisee.');
}

function selectedModelIds(int $id): array {
    $stmt = anonymousDb()->prepare(
        'SELECT model_id FROM selected_models
         WHERE enquete_id = ? ORDER BY model_id'
    );

    $stmt->execute([$id]);

    return array_map(
        'intval',
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );
}

function saveSelectedModels(int $id, array $models): void {
    requireEnqueteOwner($id);

    $models = array_values(array_unique(
        array_map('intval', $models)
    ));

    if (count($models) !== 4) {
        throw new RuntimeException('Four models required');
    }

    $signatures = [];

    foreach ($models as $modelId) {
        if ($modelId <= 0) {
            throw new RuntimeException('Invalid model');
        }

        $item = omekaRequest('GET', 'items/'.$modelId);

        if ((int)($item['o:resource_class']['o:id'] ?? 0) !== 144) {
            throw new RuntimeException('Invalid model');
        }

        $name = trim((string)($item['o:title'] ?? ''));
        $provider = trim((string)(
            $item['artinq:fournisseur'][0]['@value'] ?? ''
        ));
        $version = trim((string)(
            $item['artinq:version'][0]['@value'] ?? ''
        ));

        if ($name === '') {
            throw new RuntimeException('Invalid model name');
        }

        $signature = strtolower($provider.'|'.$name.'|'.$version);

        if (in_array($signature, $signatures, true)) {
            throw new RuntimeException('Duplicate model');
        }

        $signatures[] = $signature;
    }

    $db = anonymousDb();
    $db->exec('BEGIN IMMEDIATE');

    try {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM partnerships
             WHERE enquete_id = ?'
        );
        $stmt->execute([$id]);

        if ((int)$stmt->fetchColumn() > 0) {
            throw new RuntimeException('Selection locked');
        }

        $stmt = $db->prepare(
            'DELETE FROM selected_models WHERE enquete_id = ?'
        );
        $stmt->execute([$id]);

        $stmt = $db->prepare(
            'INSERT INTO selected_models
             (enquete_id, model_id) VALUES (?, ?)'
        );

        foreach ($models as $modelId) {
            $stmt->execute([$id, $modelId]);
        }

        $db->exec('COMMIT');

    } catch (Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
}
