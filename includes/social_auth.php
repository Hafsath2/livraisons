<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Vérification si déjà connecté (après le session_start)
if (isLoggedIn()) {
    redirectBasedOnRole();
    exit();
}

$error = '';
$success = '';
$role = $_GET['role'] ?? ''; // 'client' ou 'livreur'

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation des données
    $data = [
        'Email' => sanitizeInput($_POST['email']),
        'Mot_de_passe' => $_POST['password'], // On ne sanitize pas les mots de passe
        'Telephone' => sanitizeInput($_POST['telephone']),
        'Role' => sanitizeInput($_POST['role']),
    ];
    
    // Données spécifiques au rôle
    if ($data['Role'] === 'client') {
        $data['Nom_Client'] = sanitizeInput($_POST['nom']);
        $data['Adresse_Client'] = sanitizeInput($_POST['adresse']);
    } else {
        $data['Nom_Livreur'] = sanitizeInput($_POST['nom']);
        $data['Prenom_Livreur'] = sanitizeInput($_POST['prenom']);
        $data['Age'] = intval($_POST['age']);
        $data['Sexe'] = sanitizeInput($_POST['sexe']);
    }
    
    // Validation
    if (strlen($data['Mot_de_passe']) < 8) {
        $error = "Le mot de passe doit contenir au moins 8 caractères";
    } elseif ($_POST['password'] !== $_POST['confirm_password']) {
        $error = "Les mots de passe ne correspondent pas";
    } else {
        try {
            $pdo->beginTransaction();
            
            // 1. Insertion dans UTILISATEUR
            $hashedPassword = password_hash($data['Mot_de_passe'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO UTILISATEUR 
                (Email, Mot_de_passe, Telephone, Role, Date_create) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $data['Email'],
                $hashedPassword,
                $data['Telephone'],
                $data['Role']
            ]);
            $userId = $pdo->lastInsertId();
            
            // 2. Insertion dans le profil spécifique
            if ($data['Role'] === 'client') {
                $stmt = $pdo->prepare("
                    INSERT INTO Client 
                    (Nom_Client, Adresse_Client, Email, Id_Utilisateur) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $data['Nom_Client'],
                    $data['Adresse_Client'],
                    $data['Email'],
                    $userId
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO Livreur 
                    (Nom_Livreur, Prenom_Livreur, Age, Sexe, Id_Utilisateur) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $data['Nom_Livreur'],
                    $data['Prenom_Livreur'],
                    $data['Age'],
                    $data['Sexe'],
                    $userId
                ]);
            }
            
            $pdo->commit();
            
            // Connexion automatique
            $_SESSION['user_id'] = $userId;
            $_SESSION['email'] = $data['Email'];
            $_SESSION['role'] = $data['Role'];
            
            $success = "Inscription réussie! Redirection en cours...";
            header("Refresh: 2; url=" . ($data['Role'] === 'client' ? 'client/dashboard.php' : 'livreur/dashboard.php'));
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Erreur lors de l'inscription : " . $e->getMessage();
            error_log("Erreur inscription : " . $e->getMessage());
        }
    }
    
    // DEBUG : Afficher les données enregistrées
    if (isset($userId)) {
        $debugStmt = $pdo->prepare("
            SELECT u.*, 
                   c.Nom_Client, c.Adresse_Client,
                   l.Nom_Livreur, l.Prenom_Livreur  
            FROM UTILISATEUR u
            LEFT JOIN Client c ON u.Id_Utilisateur = c.Id_Utilisateur
            LEFT JOIN Livreur l ON u.Id_Utilisateur = l.Id_Utilisateur
            WHERE u.Id_Utilisateur = ?
        ");
        $debugStmt->execute([$userId]);
        error_log("DEBUG Inscription : " . print_r($debugStmt->fetch(PDO::FETCH_ASSOC), true));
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
    <link rel="stylesheet" href="assets/css/style.css">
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
        .form-floating label {
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-container">
            <div class="register-header">
                <h2><i class="fas fa-user-plus"></i> Inscription</h2>
                <p class="mb-0">Rejoignez notre plateforme de livraison</p>
            </div>
            
            <div class="register-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php elseif ($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="role" value="<?= $role ?: 'client' ?>">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" id="email" name="email" 
                                       required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                                <label for="email"><i class="fas fa-envelope me-2"></i>Email</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="tel" class="form-control" id="telephone" name="telephone" 
                                       required value="<?= htmlspecialchars($_POST['telephone'] ?? '') ?>">
                                <label for="telephone"><i class="fas fa-phone me-2"></i>Téléphone</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" id="password" name="password" required>
                                <label for="password"><i class="fas fa-lock me-2"></i>Mot de passe</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <label for="confirm_password"><i class="fas fa-lock me-2"></i>Confirmation</label>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!$role || $role === 'client'): ?>
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="nom" name="nom" 
                                   required value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                            <label for="nom"><i class="fas fa-user me-2"></i>Nom complet</label>
                        </div>
                        
                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="adresse" name="adresse" 
                                   required value="<?= htmlspecialchars($_POST['adresse'] ?? '') ?>">
                            <label for="adresse"><i class="fas fa-map-marker-alt me-2"></i>Adresse</label>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="nom" name="nom" 
                                           required value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                                    <label for="nom"><i class="fas fa-user me-2"></i>Nom</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="prenom" name="prenom" 
                                           required value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
                                    <label for="prenom"><i class="fas fa-user me-2"></i>Prénom</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-floating mb-3">
                                    <input type="number" class="form-control" id="age" name="age" 
                                           min="18" max="70" required value="<?= htmlspecialchars($_POST['age'] ?? '') ?>">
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
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus me-2"></i> S'inscrire
                        </button>
                        <a href="login.php" class="btn btn-outline-secondary">
                            <i class="fas fa-sign-in-alt me-2"></i> Déjà un compte ?
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>