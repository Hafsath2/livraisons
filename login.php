<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';
// echo(password_hash("Administrateur",PASSWORD_DEFAULT));
// Redirection si déjà connecté
if (isLoggedIn()) {
    redirectBasedOnRole();
}

$error = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email']);
    $password = sanitizeInput($_POST['password']);

    try {
      $stmt = $pdo->prepare("SELECT * FROM UTILISATEUR WHERE Email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user && password_verify($_POST['password'], $user['Mot_de_passe'])) {
    // Connexion réussie
}
        
        if ($user && password_verify($password, $user['Mot_de_passe'])) {
            // Création de la session
            $_SESSION['user_id'] = $user['Id_Utilisateur'];
            $_SESSION['role'] = $user['Role'];
            $_SESSION['email'] = $user['Email'];
            //recuperer les information personnel du client
            $REQUET=$pdo->prepare('SELECT * FROM `Client` WHERE Id_Utilisateur=?');
            $REQUET->execute([ $_SESSION['user_id']]);
            $resultat=$REQUET->fetch();
            $_SESSION['adresse_client'] = $resultat['Adresse_Client'];
            $_SESSION['nom_client'] = $resulta['Nom_client'];
             //recuperer les information personnel du Livreur
            $req=$pdo->prepare('SELECT * FROM `Livreur` WHERE Id_Utilisateur=?');
            $req->execute([ $_SESSION['user_id']]);
            $resultat=$req->fetch();
            $_SESSION['prenom'] = $resultat['Prenom_Livreur'];
            $_SESSION['nom'] = $resulta['Nom_Livreur'];
            $_SESSION['age'] = $resulta['Age'];
            $_SESSION['sexe'] = $resulta['Sexe'];
            // Redirection selon le rôle
            redirectBasedOnRole();
        } else {
            $error = "Email ou mot de passe incorrect";
        }
    } catch (PDOException $e) {
        $error = "Une erreur est survenue lors de la connexion";
    }
}

function redirectBasedOnRole() {
    if ($_SESSION['role'] === 'client') {
      
        
        header("Location: client/dashboard_client.php");
    } else {
      
       if ($_SESSION['role'] === 'Admin') {
            header("Location: admin/dashboard_admin.php");
       }else {
            header("Location: livreur/dashboard_livreur.php");
       }
        
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | ColisExpress</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-container {
            max-width: 500px;
            margin: 0 auto;
            margin-top: 100px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        .login-header {
            background-color: #0d6efd;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .login-body {
            padding: 30px;
            background-color: white;
        }
        .form-floating label {
            color: #6c757d;
        }
        .lien{
            text-decoration: none;
        }
        .lien:hover{
            color: white;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">

     <button class="btn btn-outline-primary">
                            <a href="index.php" class="lien"><i class="fas fa-arrow-left me-2"></i>Retour</a>
    </button>

        <div class="login-container">
            <div class="login-header">
                <h2><i class="fas fa-sign-in-alt"></i> Connexion</h2>
                <p class="mb-0">Accédez à votre espace personnel</p>
            </div>
            
            <div class="login-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <form method="POST" action="login.php">
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="email" name="email" 
                               placeholder="name@example.com" required value="<?= $_POST['email'] ?? '' ?>">
                        <label for="email"><i class="fas fa-envelope me-2"></i>Adresse email</label>
                    </div>
                    
                    <div class="form-floating mb-4">
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Mot de passe" required>
                        <label for="password"><i class="fas fa-lock me-2"></i>Mot de passe</label>
                    </div>
                    
                    <div class="d-grid mb-3">
                       <button type="submit" class="btn btn-primary btn-lg">
                         <i class="fas fa-sign-in-alt me-2"></i> Se connecter
                       </button>
                    </div>
                    
                    <div class="text-center mb-3">
                        <a href="forgot_password.php" class="text-decoration-none">
                            Mot de passe oublié ?
                        </a>
                    </div>
                  




                    <hr>
                    
                    <div class="text-center">
                        <p class="mb-0">Vous n'avez pas de compte ?</p>
                        <a href="register.php" class="btn btn-outline-primary mt-2">
                            <i class="fas fa-user-plus me-2"></i> Créer un compte
                        </a>
                    </div>
                    <!-- login.php -->
<div class="social-auth-placeholder">
    <p>Connexion via réseaux sociaux (bientôt disponible)</p>
    <!-- Espace réservé pour les boutons Facebook/Google -->
</div>
                    <div class="d-grid gap-2 mb-4">
    <a href="<?= $fb->getRedirectLoginHelper()->getLoginUrl('https://votresite.com/facebook_callback.php') ?>" 
       class="btn btn-primary" style="background-color: #3b5998;">
        <i class="fab fa-facebook-f me-2"></i> Continuer avec Facebook
    </a>
    
    <a href="<?= $googleClient->createAuthUrl() ?>" 
       class="btn btn-danger">
        <i class="fab fa-google me-2"></i> Continuer avec Google
    </a>
</div>

<hr class="my-4">

<p class="text-center">Ou connectez-vous avec votre email</p>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>