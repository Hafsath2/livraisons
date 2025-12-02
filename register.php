<?php
session_start();
require_once 'includes/config.php'; // Assurez-vous d'avoir un fichier de configuration pour la connexion à la base de données

$error = '';
$success = '';
$role = $_GET['role'] ?? ($_POST['role'] ?? 'client');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données du formulaire
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_role = $_POST['role'];
    
    // Validation des champs communs
    if (empty($email) || empty($telephone) || empty($password) || empty($confirm_password)) {
        $error = "Tous les champs obligatoires doivent être remplis.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "L'adresse email n'est pas valide.";
    } elseif (strlen($password) < 8) {
        $error = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif ($password !== $confirm_password) {
        $error = "Les mots de passe ne correspondent pas.";
    } elseif (!isset($_POST['terms'])) {
        $error = "Vous devez accepter les conditions générales.";
    } else {
        try {
            // Vérifier si l'email existe déjà
            $stmt = $pdo->prepare("SELECT Id_Utilisateur FROM UTILISATEUR WHERE Email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                $error = "Cette adresse email est déjà utilisée.";
            } else {
                // Commencer une transaction
                $pdo->beginTransaction();
                
                // Hasher le mot de passe
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insérer dans la table UTILISATEUR
                $stmt = $pdo->prepare("
                    INSERT INTO UTILISATEUR (Email, Mot_de_passe, Telephone, Role, Date_create, Date_update) 
                    VALUES (?, ?, ?, ?, NOW(), NOW())
                ");
                $stmt->execute([$email, $hashed_password, $telephone, $user_role]);
                $id_utilisateur = $pdo->lastInsertId();
                
                if ($user_role === 'client') {
                    // Validation des champs spécifiques au client
                    $nom_client = trim($_POST['nom']);
                    $adresse_client = trim($_POST['adresse']);
                    
                    if (empty($nom_client) || empty($adresse_client)) {
                        throw new Exception("Tous les champs du client doivent être remplis.");
                    }
                    
                    // Insérer dans la table Client
                    $stmt = $pdo->prepare("
                        INSERT INTO Client (Nom_Client, Email, Adresse_Client, Id_Utilisateur) 
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([$nom_client, $email, $adresse_client, $id_utilisateur]);
                    
                    $success = "Inscription réussie ! Vous pouvez maintenant vous connecter en tant que client.";
                    
                } elseif ($user_role === 'livreur') {
                    // Validation des champs spécifiques au livreur
                    $nom_livreur = trim($_POST['nom']);
                    $prenom_livreur = trim($_POST['prenom']);
                    $age = intval($_POST['age']);
                    $sexe = trim($_POST['sexe']);
                    
                    if (empty($nom_livreur) || empty($prenom_livreur) || empty($age) || empty($sexe)) {
                        throw new Exception("Tous les champs du livreur doivent être remplis.");
                    }
                    
                    if ($age < 18 || $age > 70) {
                        throw new Exception("L'âge doit être compris entre 18 et 70 ans.");
                    }
                    
                    // Insérer dans la table Livreur
                    $stmt = $pdo->prepare("
                        INSERT INTO Livreur (Nom_Livreur, Prenom_Livreur, Age, Sexe, Id_Utilisateur) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$nom_livreur, $prenom_livreur, $age, $sexe, $id_utilisateur]);
                    
                    $success = "Inscription réussie ! Votre compte livreur est en attente de validation.";
                }
                
                // Valider la transaction
                $pdo->commit();
                
                // Rediriger vers la page de connexion après succès
                if ($success) {
                    header("refresh:3;url=login.php");
                }
            }
        } catch (Exception $e) {
            // Annuler la transaction en cas d'erreur
            $pdo->rollBack();
            $error = "Erreur lors de l'inscription : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription | ColisExpress</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .register-container {
            max-width: 700px;
            margin: 0 auto;
            margin-top: 50px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        .register-header {
            background-color: #0d6efd;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .register-body {
            padding: 30px;
            background-color: white;
        }
        .nav-tabs .nav-link {
            color: #495057;
            font-weight: 500;
        }
        .nav-tabs .nav-link.active {
            font-weight: bold;
        }
        .form-floating label {
            color: #6c757d;
        }
        .role-description {
            background-color: #f8f9fa;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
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
        <div class="register-container">
            <div class="register-header">
                <h2><i class="fas fa-user-plus"></i> Inscription</h2>
                <p class="mb-0">Rejoignez notre plateforme de livraison</p>
            </div>
            
            <div class="register-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php elseif ($success): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <ul class="nav nav-tabs mb-4" id="roleTabs">
                    <li class="nav-item">
                        <a class="nav-link <?= (!$role || $role === 'client') ? 'active' : '' ?>" 
                           href="register.php?role=client">
                            <i class="fas fa-user me-2"></i>Client
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($role === 'livreur') ? 'active' : '' ?>" 
                           href="register.php?role=livreur">
                            <i class="fas fa-motorcycle me-2"></i>Livreur
                        </a>
                    </li>
                </ul>
                
                <div class="role-description">
                    <?php if (!$role || $role === 'client'): ?>
                        <h5><i class="fas fa-box-open me-2"></i>Je veux envoyer des colis</h5>
                        <p class="mb-0">Inscrivez-vous comme client pour pouvoir créer des demandes de livraison et suivre vos colis en temps réel.</p>
                    <?php else: ?>
                        <h5><i class="fas fa-motorcycle me-2"></i>Je veux devenir livreur</h5>
                        <p class="mb-0">Inscrivez-vous comme livreur pour recevoir des demandes de livraison et gagner de l'argent en livrant des colis.</p>
                    <?php endif; ?>
                </div>
                
                <form method="POST" action="register.php">
                    <input type="hidden" name="role" value="<?= htmlspecialchars($role) ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="name@example.com" required 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                                <label for="email"><i class="fas fa-envelope me-2"></i>Adresse email</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="tel" class="form-control" id="telephone" name="telephone" 
                                       placeholder="0600000000" required 
                                       value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                                <label for="telephone"><i class="fas fa-phone me-2"></i>Téléphone</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="Mot de passe" required minlength="8">
                                <label for="password"><i class="fas fa-lock me-2"></i>Mot de passe (8+ caractères)</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirmez le mot de passe" required minlength="8">
                                <label for="confirm_password"><i class="fas fa-lock me-2"></i>Confirmation</label>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!$role || $role === 'client'): ?>
                        <!-- Formulaire Client -->
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="nom" name="nom" 
                                   placeholder="Votre nom" required 
                                   value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                            <label for="nom"><i class="fas fa-user me-2"></i>Nom complet</label>
                        </div>
                        
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="adresse" name="adresse" 
                                   placeholder="Votre adresse" required 
                                   value="<?= htmlspecialchars($_POST['adresse'] ?? '') ?>">
                            <label for="adresse"><i class="fas fa-map-marker-alt me-2"></i>Adresse</label>
                        </div>
                    <?php else: ?>
                        <!-- Formulaire Livreur -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="nom" name="nom" 
                                           placeholder="Votre nom" required 
                                           value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                                    <label for="nom"><i class="fas fa-user me-2"></i>Nom</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="prenom" name="prenom" 
                                           placeholder="Votre prénom" required 
                                           value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
                                    <label for="prenom"><i class="fas fa-user me-2"></i>Prénom</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-floating mb-3">
                                    <input type="number" class="form-control" id="age" name="age" 
                                           min="18" max="70" placeholder="Âge" required 
                                           value="<?= htmlspecialchars($_POST['age'] ?? '') ?>">
                                    <label for="age"><i class="fas fa-birthday-cake me-2"></i>Âge</label>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-floating mb-3">
                                    <select class="form-select" id="sexe" name="sexe" required>
                                        <option value="">Sélectionnez...</option>
                                        <option value="Homme" <?= ($_POST['sexe'] ?? '') === 'Homme' ? 'selected' : '' ?>>Homme</option>
                                        <option value="Femme" <?= ($_POST['sexe'] ?? '') === 'Femme' ? 'selected' : '' ?>>Femme</option>
                                        <option value="Autre" <?= ($_POST['sexe'] ?? '') === 'Autre' ? 'selected' : '' ?>>Autre</option>
                                    </select>
                                    <label for="sexe"><i class="fas fa-venus-mars me-2"></i>Sexe</label>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                        <label class="form-check-label" for="terms">
                            J'accepte les <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">conditions générales</a>
                        </label>
                    </div>
                    
                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus me-2"></i> S'inscrire
                        </button>
                    </div>
                    
                    <div class="text-center">
                        <p class="mb-0">Vous avez déjà un compte ? <a href="login.php">Connectez-vous</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Conditions Générales -->
    <div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="termsModalLabel">Conditions Générales d'Utilisation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Acceptation des conditions</h6>
                    <p>En utilisant notre plateforme, vous acceptez ces conditions d'utilisation...</p>
                    
                    <h6>2. Compte utilisateur</h6>
                    <p>Vous êtes responsable de maintenir la confidentialité de votre compte...</p>
                    
                    <h6>3. Services</h6>
                    <p>Notre plateforme met en relation clients et livreurs pour des services de livraison...</p>
                    
                    <h6>4. Responsabilités</h6>
                    <p>Les livreurs sont responsables des colis qu'ils acceptent de livrer...</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const role = "<?= $role ?>";
            if (role === 'livreur') {
                const tab = new bootstrap.Tab(document.querySelector('a[href="register.php?role=livreur"]'));
                tab.show();
            }
        });
    </script>
</body>
</html>