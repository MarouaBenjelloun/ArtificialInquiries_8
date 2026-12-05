<?php
declare(strict_types=1);

require_once __DIR__ . '/omeka.php';

function allItems(array $filters): array {
    $items = [];
    for ($page = 1; ; $page++) {
        $batch = omekaRequest(
            'GET',
            'items?' . http_build_query(
                array_merge($filters, [
                    'page' => $page,
                    'per_page' => 50
                ])
            )
        );
        $items = array_merge($items, $batch);
        if (count($batch) < 50) {
            return $items;
        }
    }
}

function getParticipant(): array {
    $userId = (int)($_SESSION['omeka_user_id'] ?? 0);

    if (empty($_SESSION['omeka_authenticated']) || !$userId) {
        throw new RuntimeException('Connexion requise.');
    }

    unset($_SESSION['participant_id']);
    $account = (string)$userId;
    $service = 'Omeka S';

    $participants = allItems([
        'resource_class_id' => 133,
        'property' => [[
            'property' => 176,
            'type' => 'eq',
            'text' => $account
        ]]
    ]);

    $matches = [];

    foreach ($participants as $p) {
        if (
            ($p['foaf:account'][0]['@value'] ?? '') === $account
            && ($p['foaf:accountServiceHomepage'][0]['@value'] ?? '') === $service
        ) {
            if ((int)($p['o:owner']['o:id'] ?? 0) === $userId) {
                $matches[] = $p;
            }
        }
    }

    if (count($matches) > 1) {
        throw new RuntimeException('Participants en double.');
    }

    if (count($matches) === 1) {
        $participant = $matches[0];
    } else {
        $participant = omekaRequest('POST', 'items', [
            'o:is_public' => true,
            'o:resource_class' => ['o:id' => 133],
            'dcterms:title' => [
                literalValue(1, $account . ' - Omeka S')
            ],
            'foaf:account' => [
                literalValue(176, $account)
            ],
            'foaf:accountServiceHomepage' => [
                literalValue(178, $service)
            ]
        ]);
    }

    if ((int)($participant['o:owner']['o:id'] ?? 0) !== $userId || (int)($participant['o:id'] ?? 0) <= 0 || (int)($participant['o:resource_class']['o:id'] ?? 0) !== 133) {
        throw new RuntimeException('Participant invalide.');
    }
    $_SESSION['participant_id'] = (int)$participant['o:id'];

    return $participant;
}

function getEnquetes(): array {
    $participantId = (int)($_SESSION['participant_id'] ?? 0);

    if (!$participantId) {
        throw new RuntimeException('Participant requis.');
    }

    $items = allItems([
        'resource_class_id' => 173,
        'property' => [[
            'property' => 353,
            'type' => 'res',
            'text' => $participantId
        ]]
    ]);

    return array_values(array_filter(
        $items,
        function ($item) use ($participantId) {
            foreach ($item['artinq:hasParticipant'] ?? [] as $v) {
                if ((int)($v['value_resource_id'] ?? 0) === $participantId) {
                    return true;
                }
            }
            return false;
        }
    ));
}

function createEnquete(string $title): array {
    $participantId = (int)($_SESSION['participant_id'] ?? 0);
    $title = trim($title);

    if (!$participantId || $title === '' || strlen($title) > 200) {
        throw new RuntimeException('Enquete invalide.');
    }

    $enquete = omekaRequest('POST', 'items', [
        'o:is_public' => true,
        'o:resource_class' => ['o:id' => 173],
        'dcterms:title' => [
            literalValue(1, $title)
        ],
        'artinq:hasParticipant' => [
            resourceValue(353, $participantId)
        ]
    ]);

    $_SESSION['enquete_id'] = (int)$enquete['o:id'];

    return $enquete;
}

function selectEnquete(int $id): void {
    foreach (getEnquetes() as $enquete) {
        if ((int)$enquete['o:id'] === $id) {
            $_SESSION['enquete_id'] = $id;
            return;
        }
    }

    throw new RuntimeException('Enquete non autorisee.');
}
