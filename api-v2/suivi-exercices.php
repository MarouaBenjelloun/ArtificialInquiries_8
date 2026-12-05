<?php
declare(strict_types=1);

require_once __DIR__.'/selection-modeles.php';

function suiviLien(array $item,string $property,int $id): bool {
    foreach ($item[$property] ?? [] as $value) {
        if ((int)($value['value_resource_id'] ?? 0)===$id) {
            return true;
        }
    }
    return false;
}

function exerciseSortKey(string $title): array {
    if (preg_match('/(?:exercice|exercise|ex\.)\s*(\d+)(?:[.\s-]*([a-z])\b)?/i', $title, $m)) return [(int)$m[1],strtolower($m[2]??''),$title];
    return [PHP_INT_MAX,'',$title];
}

function afficherSuiviExercices(int $enqueteId): void {

    $en = ($_GET['lang'] ?? $_SESSION['lang'] ?? 'fr') === 'en';

    $escape = static function($value): string {
        return htmlspecialchars(
            (string)$value, ENT_QUOTES, 'UTF-8'
        );
    };

    try {

        requireEnqueteOwner($enqueteId);

        $participantId=(int)$_SESSION['participant_id'];

        $exercices=allItems([
            'resource_class_id'=>134
        ]);

        $passations=allItems([
            'resource_class_id'=>136,
            'property'=>[
                [
                    'property'=>33,
                    'type'=>'res',
                    'text'=>$enqueteId
                ]
            ]
        ]);

        // A linked response is evidence of activity, not proof of completion.
        $activity = [];
        try {
            $responses = allItems(['resource_class_id'=>147,'property'=>[['property'=>33,'type'=>'res','text'=>$enqueteId]]]);
            foreach ($responses as $response) {
                if (!suiviLien($response,'dcterms:isPartOf',$enqueteId)) continue;
                foreach ($response['artinq:porteSur'] ?? [] as $link) {
                    $exerciseId = (int)($link['value_resource_id'] ?? 0);
                    if ($exerciseId > 0) $activity[$exerciseId] = true;
                }
            }
        } catch (Throwable $e) { /* Passation-based progress remains available. */ }

        usort($exercices,function($a,$b){
            return strnatcasecmp(
                $a['o:title'] ?? '',
                $b['o:title'] ?? ''
            );
        });

         $related=[]; foreach ($exercices as $ex) { if ((int)$ex['o:id']===24) foreach ($ex['dcterms:relation']??[] as $r) $related[]=(int)($r['value_resource_id']??0); }
        $completed=0;
        $rows=[];

        foreach ($exercices as $exercice) {

            $id=(int)$exercice['o:id'];
            $status='unknown';

            foreach ($passations as $passation) {

                if (
                    !suiviLien(
                        $passation,
                        'dcterms:isPartOf',
                        $enqueteId
                    )
                    || !suiviLien(
                        $passation,
                        'artinq:realiseePar',
                        $participantId
                    )
                    || !suiviLien(
                        $passation,
                        'artinq:porteSur',
                        $id
                    )
                ) {
                    continue;
                }

                $value=strtolower(trim(
                    $passation['artinq:statut'][0]['@value']
                    ?? ''
                ));

                if ($value==='completed') {
                    $status='completed';
                    break;
                }

                $status='progress';
            }

            if ($status==='unknown' && isset($activity[$id])) $status='progress';

            if ($id===24 && $status!=='completed') {
                $status='progress';
            }

            if ($status==='completed') {
                $completed++;
            }

            $rows[]=[
                'id'=>$id,
                'title'=>$exercice['o:title'] ?? '',
                'status'=>$status,
                'editor'=>implode(', ',array_filter(array_column($exercice['bibo:editor']??[],'@value'))),
                'related'=>in_array($id,$related,true),
                'url'=>$exercice['artinq:aPourExemple'][0]['@id']
                    ?? ''
            ];
        }

        $labels=$en
            ? [
                'completed'=>'Completed',
                'progress'=>'In progress',
                'unknown'=>'Not confirmed'
            ]
            : [
                'completed'=>'Terminé',
                'progress'=>'En cours',
                'unknown'=>'Non confirmé'
            ];

        echo '<section style="background:white;border-radius:14px;
        padding:24px;margin:20px 0;border:1px solid #dce3ed">';

        echo '<details id="suivi-enquete" open>'; 
        echo '<summary style="cursor:pointer;font-size:18px;font-weight:600">
        '.($en
            ? 'My inquiry — Exercise progress'
            : 'Suivi de mon enquête').'</summary>';

        echo '<p style="color:#64748b;font-size:14px">'.($en
            ? 'View the progress of all exercises in your inquiry.'
            : 'Consultez la progression des exercices de votre enquête.').'</p>';

        echo '<p>'.$completed.' / '.count($rows).' '.($en
            ? 'confirmed completed exercises'
            : 'exercices confirmés comme terminés').'</p>';

        echo '<progress style="width:100%;accent-color:#244775"
        value="'.$completed.'" max="'.max(1,count($rows)).'">
        </progress>';

        if (!array_filter($rows,static fn($r)=>preg_match('/7[. ]a\b/i',$r['title']))) {
            $rows[]=['id'=>0,'title'=>'Exercice 7.a — Writing Guidelines','status'=>'unknown','editor'=>'','related'=>true,'url'=>''];
            
        }
        usort($rows,static fn($a,$b)=>exerciseSortKey($a['title']) <=> exerciseSortKey($b['title']));
        foreach ($rows as $row) {

            $color=[
                'completed'=>'#167047',
                'progress'=>'#946200',
                'unknown'=>'#64748b'
            ][$row['status']];

            $url=$row['id']===24
                ? 'collecte.php?lang='.($en?'en':'fr')
                : $row['url'];

            echo '<div style="display:flex;align-items:center;
            justify-content:space-between;gap:12px;
            flex-wrap:wrap;padding:15px 12px;'.($row['id']===24?'background:#e2edff;border-left:4px solid #244775;border-radius:8px;':($row['related']?'background:#eef4fc;border-radius:8px;':'')).' 
            border-bottom:1px solid #e5e9ef">';

            echo '<div><strong>'.
                $escape($en?preg_replace('/^Exercice\b/i','Exercise',$row['title']):$row['title']).
                '</strong><br>';
            if ($row['id']===24) echo '<small>'.($en?'Current exercise — Gathering Evidence':'Exercice actuel — Gathering Evidence').'</small><br>';
            if ($row['editor']!=='') echo '<small>'.$escape($row['editor']).'</small><br>';
            if ($row['related']) echo '<small style="color:#244775">'.($en?'Related to exercise 8':'Lié à l’exercice 8').'</small><br>'; 

            echo '<small style="color:'.$color.'">'.
                $escape($labels[$row['status']]).
                '</small></div>';

            if (
                $row['id']===24
                || (
                    filter_var($url,FILTER_VALIDATE_URL)
                    && parse_url($url,PHP_URL_SCHEME)==='https'
                )
            ) {

                if ($row['id']!==24) { $parts=explode('#',$url,2); $url=$parts[0].(str_contains($parts[0],'?')?'&':'?').http_build_query(['enquete'=>$enqueteId,'lang'=>$en?'en':'fr']).(isset($parts[1])?'#'.$parts[1]:''); }
                echo '<a href="'.$escape($url).'"';

                if ($row['id']!==24) {
                    echo ' target="_blank"
                    rel="noopener noreferrer"';
                }

                echo '>'.($en
                    ? 'Open exercise'
                    : 'Accéder à l’exercice').' →</a>';
            }

            if ($row['id']===0) echo '<small>'.($en?'Link not confirmed':'Lien à confirmer').'</small>';
            echo '</div>';
        }


        echo '</details></section>'; 

    } catch (Throwable $e) {

        echo '<p>'.($en
            ? 'Exercise progress temporarily unavailable.'
            : 'Suivi des exercices temporairement indisponible.')
            .'</p>';
    }
}
