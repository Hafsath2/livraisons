<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
require_once 'includes/password_reset.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

// Vérifier le token
$tokenData = isValidToken($token);
if (!$tokenData) {
    $error = "Lien invalide ou expiré";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenData) {
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    
    if (strlen($password) < 8) {
        $error = "Le mot de passe doit contenir au moins 8 caractères";
    } elseif ($password !== $confirm) {
        $error = "Les mots de passe ne correspondent pas";
    } else {
        // Mettre à jour le mot de passe
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE UTILISATEUR SET Mot_de_passe = ? WHERE Email = ?");
        $stmt->execute([$hashedPassword, $tokenData['email']]);
        
        // Supprimer le token
        $pdo->prepare("DELETE FROM password_resets WHERE token = ?")->execute([$token]);
        
        $success = "Votre mot de passe a été réinitialisé. Vous pouvez maintenant vous connecter.";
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
            <div class="login-header bg-success text-white">
                <h2><i class="fas fa-key"></i> Nouveau mot de passe</h2>
            </div>
            
            <div class="login-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php elseif ($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                
                <?php if ($tokenData && !$success): ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="password" class="form-label">Nouveau mot de passe</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text">Minimum 8 caractères</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirmez le mot de passe</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save"></i> Enregistrer
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
                
                <div class="text-center mt-3">
                    <a href="login.php" class="btn btn-outline-primary">
                        <i class="fas fa-sign-in-alt"></i> Page de connexion
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>