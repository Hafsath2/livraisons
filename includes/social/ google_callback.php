<?php
session_start();
require __DIR__.'/includes/social_auth.php';

try {
    $code = $_GET['code'] ?? null;
    if (!$code) {
        throw new Exception("Code d'autorisation manquant");
    }

    $token = $googleClient->fetchAccessTokenWithAuthCode($code);
    $googleClient->setAccessToken($token);

    $oauth = new Google\Service\Oauth2($googleClient);
    $googleUser = $oauth->userinfo->get();

    if (handleSocialAuth('google', [
        'email' => $googleUser->email,
        'name' => $googleUser->name
    ])) {
        header("Location: /dashboard.php");
    } else {
        header("Location: /login.php?error=google_auth_failed");
    }
} catch (Exception $e) {
    error_log("Google Auth Error: ".$e->getMessage());
    header("Location: /login.php?error=google_error");
}
exit();