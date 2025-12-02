<?php
session_start();
require __DIR__.'/includes/social_auth.php';

try {
    $helper = $fb->getRedirectLoginHelper();
    $accessToken = $helper->getAccessToken();
    
    if (!$accessToken) {
        throw new Exception("Erreur d'authentification Facebook");
    }

    $response = $fb->get('/me?fields=id,name,email,picture', $accessToken);
    $fbUser = $response->getGraphUser();

    if (handleSocialAuth('facebook', [
        'email' => $fbUser->getEmail(),
        'name' => $fbUser->getName()
    ])) {
        header("Location: /dashboard.php");
    } else {
        header("Location: /login.php?error=fb_auth_failed");
    }
} catch (Exception $e) {
    error_log("Facebook Auth Error: ".$e->getMessage());
    header("Location: /login.php?error=fb_error");
}
exit();