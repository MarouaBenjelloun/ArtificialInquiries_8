<?php
declare(strict_types=1);
ini_set('session.use_strict_mode','1');
ini_set('session.cookie_httponly','1');
ini_set('session.cookie_secure','1');
ini_set('session.cookie_samesite','Lax');
session_name('ARTINQ8V2'); session_start();
header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer');
$base='https://cas.univ-paris8.fr/cas';
$service='https://maroua-artinq8.alwaysdata.net/api-v2/cas-login.php';
function failCas(): void { error_log('CAS EX8: echec ligne '.debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0]['line']); unset($_SESSION['cas_pending'],$_SESSION['cas_started']); header('Location: login-omeka.php?cas_error=1',true,303); exit; }
if (!isset($_GET['ticket'])) {
 unset($_SESSION['cas_pending'],$_SESSION['github_pending'],$_SESSION['google_pending'],$_SESSION['github_oauth_state'],$_SESSION['google_oauth_state'],$_SESSION['google_verifier']);
 $_SESSION['cas_started']=time();
 header('Location: '.$base.'/login?'.http_build_query(['service'=>$service]),true,303); exit;
}
$ticket=$_GET['ticket']; $started=$_SESSION['cas_started']??0; unset($_SESSION['cas_started']);
if (!is_string($ticket)||strlen($ticket)>2048||!str_starts_with($ticket,'ST-')||time()-$started>600) failCas();
$ch=curl_init($base.'/serviceValidate?'.http_build_query(['service'=>$service,'ticket'=>$ticket]));
curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_ENCODING=>"",CURLOPT_TIMEOUT=>15,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
$body=curl_exec($ch); $status=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
if ($status!==200||!is_string($body)) failCas();
libxml_use_internal_errors(true);
$xml=simplexml_load_string($body,'SimpleXMLElement',LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
if ($xml === false) {
    $format = 'inconnu';
    if (json_decode($body, true) !== null) {
        $format = 'JSON';
    } elseif (preg_match('/^\\s*<\\?xml|^\\s*<cas:/i', $body)) {
        $format = 'XML';
    } elseif (preg_match('/^\\s*(yes|no)\\b/i', $body)) {
        $format = 'CAS texte';
    }
    error_log('CAS FORMAT: '.$format);
    foreach (libxml_get_errors() as $err) {
        error_log('CAS XML: code='.$err->code.' ligne='.$err->line);
    }

    error_log('CAS EX8: HTTP='.$status.
        ' taille='.strlen($body).
        ' HTML='.(stripos($body, '<html') !== false ? 'oui' : 'non'));
    failCas();
}
$xml->registerXPathNamespace('cas','http://www.yale.edu/tp/cas');
$users=$xml->xpath('/cas:serviceResponse/cas:authenticationSuccess/cas:user');
if (count($users?:[])!==1||trim((string)$users[0])==='') failCas();
session_regenerate_id(true);
$_SESSION['cas_pending']=['id'=>trim((string)$users[0]),'verified_at'=>time()];
require_once __DIR__.'/direct-auth.php';
directLogin('cas', $_SESSION['cas_pending']);
