<?php
declare(strict_types=1);
require_once __DIR__.'/enquetes.php';
function directLogin(string $provider, array $identity): void {
    $destination=['lang'=>$_SESSION['lang']??'fr'];
    if (!empty($_SESSION['pending_enquete'])) $destination['enquete']=$_SESSION['pending_enquete'];
    $_SESSION=[];
    session_regenerate_id(true);
    $_SESSION[$provider.'_identity']=$identity;
    $_SESSION['omeka_authenticated']=true;
    $_SESSION['omeka_user_id']=9;
    $_SESSION['direct_auth']=true;
    $_SESSION['csrf_token']=bin2hex(random_bytes(32));
    try {
        getParticipant();
        header('Location: dashboard.php?'.http_build_query($destination),true,303);
    } catch (Throwable $e) {
        $_SESSION=[];
        header('Location: login-omeka.php?direct_error=1',true,303);
    }
    exit;
}
