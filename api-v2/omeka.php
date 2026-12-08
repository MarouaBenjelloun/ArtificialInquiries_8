<?php
declare(strict_types=1);

require_once __DIR__.'/ownership.php';

function omekaRequest(
    string $method,
    string $endpoint,
    ?array $data = null
): array {
    $config = require getenv('HOME')
        . '/private/omeka-config.php';

    $identity = $_SESSION['omeka_key_identity'] ?? '';
    $credential = $_SESSION['omeka_key_credential'] ?? '';
    if (!empty($_SESSION['direct_auth'])) {
        $identity=$config['key_identity'];
        $credential=$config['key_credential'];
    }

    if (!$identity || !$credential) {
        throw new RuntimeException('Connexion requise.');
    }

    $url = rtrim($config['api_url'], '/')
        . '/' . ltrim($endpoint, '/');

    $url .= (str_contains($url, '?') ? '&' : '?')
        . http_build_query([
            'key_identity' => $identity,
            'key_credential' => $credential
        ]);

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json'
        ]
    ]);

    if ($data !== null) {
        curl_setopt(
            $ch,
            CURLOPT_POSTFIELDS,
            json_encode($data, JSON_THROW_ON_ERROR)
        );
    }

    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status < 200 || $status >= 300) {
        throw new RuntimeException(
            'Erreur Omeka S : HTTP ' . $status
        );
    }

    $result=json_decode((string)$body,true) ?? [];
    if ($method==='POST' && $endpoint==='items' && in_array((int)($data['o:resource_class']['o:id']??0),[141,144,147,148,136],true)) {
        $rid=(int)($result['o:id']??0);
        if (!$rid) throw new RuntimeException('Resource creation failed');
        $stmt=ownershipDb()->prepare('INSERT INTO resource_owners(resource_id,actor_id) VALUES (?,?)');
        $stmt->execute([$rid,actorId()]);
    }
    return $result;
}

function literalValue(int $id, string $value): array {
    return [
        'type' => 'literal',
        'property_id' => $id,
        '@value' => $value
    ];
}

function resourceValue(int $id, int $resource): array {
    return [
        'type' => 'resource',
        'property_id' => $id,
        'value_resource_id' => $resource
    ];
}
