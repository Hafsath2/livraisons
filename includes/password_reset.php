<?php

function generateResetToken($email) {
    global $pdo;
    
    // Vérifier si l'email existe
    $stmt = $pdo->prepare("SELECT Id_Utilisateur FROM UTILISATEUR WHERE Email = ?");
    $stmt->execute([$email]);
    
    if (!$stmt->fetch()) {
        return false;
    }
    
    // Générer un token unique
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    // Stocker le token en base
    $stmt = $pdo->prepare("
        INSERT INTO password_resets (email, token, expires_at) 
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE token = ?, expires_at = ?
    ");
    $stmt->execute([$email, $token, $expires, $token, $expires]);
    
    return $token;
}

function sendResetEmail($email, $token) {
    $resetLink = "https://votresite.com/reset_password.php?token=$token";
    
    $subject = "Réinitialisation de votre mot de passe";
    $message = "
        <h2>Réinitialisation de mot de passe</h2>
        <p>Vous avez demandé à réinitialiser votre mot de passe. Cliquez sur le lien ci-dessous :</p>
        <a href='$resetLink'>$resetLink</a>
        <p>Ce lien expirera dans 1 heure.</p>
        <p>Si vous n'avez pas fait cette demande, ignorez cet email.</p>
    ";
    
    $headers = "From: no-reply@votresite.com\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    return mail($email, $subject, $message, $headers);
}

function isValidToken($token) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT email FROM password_resets 
        WHERE token = ? AND expires_at > NOW()
    ");
    $stmt->execute([$token]);
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>


mielmira@2025