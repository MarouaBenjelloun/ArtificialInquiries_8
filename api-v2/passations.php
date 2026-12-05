<?php
declare(strict_types=1);

require_once __DIR__.'/selection-modeles.php';

function passationLien(
    array $item,string $property,int $id
): bool {
    foreach ($item[$property] ?? [] as $value) {
        if ((int)($value['value_resource_id'] ?? 0)===$id) {
            return true;
        }
    }
    return false;
}

function synchroniserPassation(
    int $enqueteId,
    array $responses,
    array $tasks,
    bool $ready
): void {

    requirePartner($enqueteId);

    $enquete=omekaRequest('GET','items/'.$enqueteId);

    $participantId=(int)(
        $enquete['artinq:hasParticipant'][0]['value_resource_id']
        ?? 0
    );

    if (!$participantId) {
        throw new RuntimeException('Participant missing');
    }

    $animals=['giraffe','sloth','dragon','turkey'];
    $responseIds=[];

    foreach ($animals as $animal) {
        foreach ($tasks as $taskId=>$task) {

            $response=$responses[$animal][$taskId] ?? null;

            if (!$response) continue;

            $responseId=(int)($response['o:id'] ?? 0);

            $content=trim(
                $response['artinq:texte'][0]['@value'] ?? ''
            );

            if ($responseId>0 && $content!=='') {
                $responseIds[$responseId]=$responseId;
            }
        }
    }

    $completed=$ready
        && count($tasks)===4
        && count($responseIds)===16;

    $status=$completed?'completed':'in_progress';

    $identifier='EX8-PASSATION-'.$enqueteId;

    $items=allItems([
        'resource_class_id'=>136,
        'property'=>[
            [
                'property'=>33,
                'type'=>'res',
                'text'=>$enqueteId
            ]
        ]
    ]);

    $matches=[];

    foreach ($items as $item) {

        if (
            passationLien($item,'dcterms:isPartOf',$enqueteId)
            && passationLien($item,'artinq:porteSur',24)
            && passationLien(
                $item,'artinq:realiseePar',$participantId
            )
        ) {
            $matches[]=$item;
        }
    }

    if (count($matches)>1) {
        throw new RuntimeException('Duplicate passation');
    }

    $existing=$matches[0] ?? null;

    if ($existing && (
        (int)($existing['o:owner']['o:id'] ?? 0)
            !==currentUserId()
        || ($existing['dcterms:identifier'][0]['@value'] ?? '')
            !==$identifier
    )) {
        throw new RuntimeException('Passation ownership conflict');
    }

    if (!$existing && count($responseIds)===0) {
        return;
    }

    $relations=[];

    foreach ($responseIds as $responseId) {
        $relations[]=resourceValue(252,$responseId);
    }

    $payload=[
        'o:is_public'=>true,
        'o:resource_class'=>['o:id'=>136],

        'dcterms:title'=>[
            literalValue(
                1,
                'Passation - Exercice 8 - Enquete '.$enqueteId
            )
        ],

        'dcterms:identifier'=>[
            literalValue(10,$identifier)
        ],

        'dcterms:isPartOf'=>[
            resourceValue(33,$enqueteId)
        ],

        'artinq:porteSur'=>[
            resourceValue(251,24)
        ],

        'artinq:realiseePar'=>[
            resourceValue(250,$participantId)
        ],

        'artinq:date'=>[
            literalValue(226,date('Y-m-d'))
        ],

        'artinq:statut'=>[
            literalValue(233,$status)
        ],

        'artinq:aPourReponse'=>$relations
    ];

    if ($existing) {

        omekaRequest(
            'PUT',
            'items/'.(int)$existing['o:id'],
            $payload
        );

    } else {

        omekaRequest('POST','items',$payload);
    }
}
