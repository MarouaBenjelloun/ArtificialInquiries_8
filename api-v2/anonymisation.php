<?php
declare(strict_types=1);

function anonymousDb(): PDO {
    umask(0077);

    $db = new PDO(
        'sqlite:/home/maroua-artinq8/private/artinq8/anonymisation.sqlite'
    );

    $db->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 5000');

    $db->exec("
        CREATE TABLE IF NOT EXISTS partnerships (
            enquete_id INTEGER PRIMARY KEY,
            participant_user_id INTEGER NOT NULL,
            partner_user_id INTEGER,
            invitation_hash TEXT UNIQUE,
            expires_at INTEGER,
            CHECK (
                partner_user_id IS NULL
                OR partner_user_id != participant_user_id
            )
        )
    ");

    $db->exec("
        CREATE TABLE IF NOT EXISTS assignments (
            enquete_id INTEGER NOT NULL,
            animal TEXT NOT NULL CHECK (
                animal IN ('giraffe','sloth','dragon','turkey')
            ),
            model_id INTEGER NOT NULL,
            PRIMARY KEY (enquete_id, animal),
            UNIQUE (enquete_id, model_id),
            FOREIGN KEY (enquete_id)
                REFERENCES partnerships(enquete_id)
        )
    ");

    return $db;
}

function currentUserId(): int {
    $id = (int)($_SESSION['omeka_user_id'] ?? 0);

    if (empty($_SESSION['omeka_authenticated']) || $id <= 0) {
        throw new RuntimeException('Connexion requise.');
    }

    return $id;
}

function requirePartner(int $enqueteId): void {
    $db = anonymousDb();

    $stmt = $db->prepare("
        SELECT partner_user_id
        FROM partnerships
        WHERE enquete_id = ?
    ");

    $stmt->execute([$enqueteId]);

    if ((int)$stmt->fetchColumn() !== currentUserId()) {
        throw new RuntimeException('Acces partenaire requis.');
    }
}

function createInvitation(int $enqueteId): string {
    require_once __DIR__ . '/enquetes.php';

    $userId = currentUserId();
    $participant = getParticipant();

    $allowed = false;

    foreach (getEnquetes() as $enquete) {
        if (
            (int)$enquete['o:id'] === $enqueteId
            && (int)($enquete['o:owner']['o:id'] ?? 0) === $userId
        ) {
            $allowed = true;
            break;
        }
    }

    if (!$allowed) {
        throw new RuntimeException('Enquete non autorisee.');
    }

    require_once __DIR__.'/selection-modeles.php';

    if (count(selectedModelIds($enqueteId)) !== 4) {
        throw new RuntimeException('Four selected models required');
    }

    $token = bin2hex(random_bytes(32));
    $db = anonymousDb();

    $stmt = $db->prepare("
        INSERT INTO partnerships (
            enquete_id, participant_user_id,
            invitation_hash, expires_at
        ) VALUES (?, ?, ?, ?)
        ON CONFLICT(enquete_id) DO UPDATE SET
            invitation_hash = excluded.invitation_hash,
            expires_at = excluded.expires_at
        WHERE partnerships.participant_user_id =
            excluded.participant_user_id
        AND partnerships.partner_user_id IS NULL
    ");

    $stmt->execute([
        $enqueteId,
        $userId,
        hash('sha256', $token),
        time() + 86400
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException(
            'Invitation impossible ou partenaire deja associe.'
        );
    }

    return $token;
}

function acceptInvitation(string $token): int {
    $userId = currentUserId();

    if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
        throw new RuntimeException('Invitation invalide.');
    }

    $db = anonymousDb();

    $stmt = $db->prepare("
        UPDATE partnerships
        SET partner_user_id = ?,
            invitation_hash = NULL,
            expires_at = NULL
        WHERE invitation_hash = ?
          AND expires_at > ?
          AND participant_user_id != ?
          AND partner_user_id IS NULL
        RETURNING enquete_id
    ");

    $stmt->execute([
        $userId,
        hash('sha256', $token),
        time(),
        $userId
    ]);

    $id = $stmt->fetchColumn();
    $stmt->closeCursor();

    if (!$id) {
        throw new RuntimeException(
            'Invitation invalide, expiree ou deja utilisee.'
        );
    }

    return (int)$id;
}

function saveAssignments(
    int $enqueteId,
    array $assignments
): void {
    requirePartner($enqueteId);
    require_once __DIR__ . '/omeka.php';

    $animals = ['giraffe','sloth','dragon','turkey'];
    $models = [];

    if (count($assignments) !== 4) {
        throw new RuntimeException('Quatre modeles requis.');
    }

    foreach ($animals as $animal) {
        $id = filter_var(
            $assignments[$animal] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            throw new RuntimeException('Modele invalide.');
        }

        $item = omekaRequest('GET', 'items/' . $id);

        if ((int)($item['o:resource_class']['o:id'] ?? 0) !== 144) {
            throw new RuntimeException('Ressource non LLM.');
        }

        $models[$animal] = $id;
    }

    if (count(array_unique($models)) !== 4) {
        throw new RuntimeException(
            'Les quatre identifiants doivent etre distincts.'
        );
    }

    require_once __DIR__.'/selection-modeles.php';

    $expected = selectedModelIds($enqueteId);
    $actual = array_values($models);

    sort($expected);
    sort($actual);

    if ($expected !== $actual || count($expected) !== 4) {
        throw new RuntimeException('Invalid model selection');
    }

    $db = anonymousDb();
    $db->beginTransaction();

    try {
        $stmt = $db->prepare("
            INSERT INTO assignments
            (enquete_id, animal, model_id)
            VALUES (?, ?, ?)
        ");

        foreach ($models as $animal => $id) {
            $stmt->execute([$enqueteId, $animal, $id]);
        }

        $db->commit();

    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function getAssignments(int $enqueteId): array {
    requirePartner($enqueteId);

    $db = anonymousDb();

    $stmt = $db->prepare("
        SELECT animal, model_id
        FROM assignments
        WHERE enquete_id = ?
    ");

    $stmt->execute([$enqueteId]);

    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}
