<?php
declare(strict_types=1);

require_once __DIR__.'/selection-modeles.php';

function ensureAnonymousCode(
    int $enqueteId,
    string $animal
): int {

    requirePartner($enqueteId);

    $animals = [
        'giraffe'=>'🦒 Giraffe',
        'sloth'=>'🦥 Sloth',
        'dragon'=>'🐉 Dragon',
        'turkey'=>'🦃 Turkey'
    ];

    if (!isset($animals[$animal])) {
        throw new RuntimeException('Invalid animal');
    }

    $mapping = getAssignments($enqueteId);

    if (count($mapping)!==4
        || !isset($mapping[$animal])) {
        throw new RuntimeException('Assignment required');
    }

    $identifier = 'EX8-'.$enqueteId.'-'.$animal;

    $items = allItems([
        'resource_class_id'=>148,
        'property'=>[
            [
                'property'=>10,
                'type'=>'eq',
                'text'=>$identifier
            ]
        ]
    ]);

    $matches = [];

    foreach ($items as $item) {

        if (
            (int)($item['o:owner']['o:id'] ?? 0)
                ===currentUserId()
            && !empty($item['o:is_public'])
            && ($item['dcterms:identifier'][0]['@value'] ?? '')
                ===$identifier
        ) {
            foreach ($item['artinq:porteSur'] ?? [] as $relation) {
                if ((int)($relation['value_resource_id'] ?? 0)
                    ===$enqueteId) {
                    $matches[] = (int)$item['o:id'];
                    break;
                }
            }
        }
    }

    if (count($matches)>1) {
        throw new RuntimeException('Duplicate anonymous code');
    }

    if (count($matches)===1) {
        return $matches[0];
    }

    $item = omekaRequest('POST','items',[
        'o:is_public'=>true,
        'o:resource_class'=>['o:id'=>148],

        'dcterms:title'=>[
            literalValue(1,$animals[$animal])
        ],

        'dcterms:identifier'=>[
            literalValue(10,$identifier)
        ],

        'artinq:porteSur'=>[
            resourceValue(251,$enqueteId)
        ]
    ]);

    $id = (int)($item['o:id'] ?? 0);

    if ($id<=0) {
        throw new RuntimeException('Anonymous code not created');
    }

    return $id;
}
