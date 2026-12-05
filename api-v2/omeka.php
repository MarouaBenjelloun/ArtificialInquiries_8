<?php
declare(strict_types=1);

function omekaRequest(
    string $method,
    string $endpoint,
    ?array $data = null
): array {
    $config = require getenv('HOME')
        . '/private/omeka-config.php';

    $identity = $_SESSION['omeka_key_identity'] ?? '';
    $credential = $_SESSION['omeka_key_credential'] ?? '';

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

    return json_decode((string)$body, true) ?? [];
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
