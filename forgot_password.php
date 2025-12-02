<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/password_reset.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email']);
    
    $token = generateResetToken($email);
    
    if ($token && sendResetEmail($email, $token)) {
        $message = "Un email de réinitialisation a été envoyé à $email";
    } else {
        $message = "Une erreur est survenue. Veuillez réessayer.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <!-- Même en-tête que login.php -->
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-header bg-warning text-white">
                <h2><i class="fas fa-key"></i> Mot de passe oublié</h2>
            </div>
            
            <div class="login-body">
                <?php if ($message): ?>
                    <div class="alert alert-info"><?= $message ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                        <div class="form-text">Entrez l'email associé à votre compte</div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-paper-plane"></i> Envoyer le lien de réinitialisation
                        </button>
                        <a href="login.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Retour à la connexion
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>