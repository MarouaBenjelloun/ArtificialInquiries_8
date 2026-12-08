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
    // OAuth identity is verified by the provider callback, never by URL parameters.
    $github = $_SESSION['github_identity'] ?? null;
    $google = $_SESSION['google_identity'] ?? null;
    $cas = $_SESSION['cas_identity'] ?? null;
    if ($github || $google || $cas) {
        unset($_SESSION['participant_id']);
        if (count(array_filter([$github, $google, $cas])) !== 1) {
            throw new RuntimeException('Identite OAuth ambigue.');
        }
        $service = $github ? 'GitHub' : ($google ? 'Google' : 'CAS Paris 8');
        $identity = $github ?: ($google ?: $cas);
        $accounts = array_unique(array_filter([
            (string)($identity['id'] ?? ''),
            (string)($identity[$github ? 'login' : 'email'] ?? '')
        ]));
        $matches = [];
        foreach ($accounts as $account) {
            foreach (allItems([
                'resource_class_id' => 133,
                'property' => [['property' => 176, 'type' => 'eq', 'text' => $account]]
            ]) as $p) {
                $actualAccount = (string)($p['foaf:account'][0]['@value'] ?? '');
                $actualService = (string)($p['foaf:accountServiceHomepage'][0]['@value'] ?? '');
                if ($actualAccount === $account && strcasecmp($actualService, $service) === 0
                    && (int)($p['o:resource_class']['o:id'] ?? 0) === 133
                    && (int)($p['o:id'] ?? 0) > 0) {
                    $matches[(int)$p['o:id']] = $p;
                }
            }
        }
        if (count($matches) === 0) {
            $account = trim((string)($identity['id'] ?? ''));
            if ($account === '') {
                throw new RuntimeException('Identite de connexion invalide.');
            }

            $participant = omekaRequest('POST', 'items', [
                'o:is_public' => true,
                'o:resource_class' => ['o:id' => 133],
                'dcterms:title' => [
                    literalValue(1, $account . ' - ' . $service)
                ],
                'foaf:account' => [
                    literalValue(176, $account)
                ],
                'foaf:accountServiceHomepage' => [
                    literalValue(178, $service)
                ],
                'artinq:pseudo' => [
                    literalValue(234, $identity['login'] ?? $identity['name'] ?? $account)
                ],
                'artinq:dateInscription' => [
                    literalValue(237, date('Y-m-d'))
                ],
                'dcterms:creator' => [
                    literalValue(2, ($github ? 'github' : ($google ? 'google' : 'cas')).':'.($github ? ($identity['login'] ?? $account) : $account))
                ]
            ]);

            $pid = (int)($participant['o:id'] ?? 0);
            if ($pid <= 0 ||
                (int)($participant['o:owner']['o:id'] ?? 0) !== $userId ||
                (int)($participant['o:resource_class']['o:id'] ?? 0) !== 133) {
                throw new RuntimeException('Participant invalide.');
            }

            $matches[$pid] = $participant;
        }

        // Do not silently create duplicates or fall back to another identity.
        if (count($matches) !== 1) {
            error_log('EX8 PARTICIPANT: service='.$service.' correspondances='.count($matches));

            unset($_SESSION['enquete_id']);
            throw new RuntimeException('Participant OAuth introuvable ou ambigu.');
        }
        $participant = reset($matches);
        $_SESSION['participant_id'] = (int)$participant['o:id'];
        return $participant;
    }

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
