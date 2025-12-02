<?php
require_once __DIR__.'/../../includes/config.php';
require_once __DIR__.'/../../includes/functions.php';

// Vérification authentification et rôle
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: ../../login.php");
    exit();
}

// Récupération des données client
$clientId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM Client WHERE Id_Utilisateur = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch();

// Traitement du formulaire
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation des données
    $requiredFields = ['description', 'adresse_depart', 'adresse_arrivee', 'poids', 'dimensions'];
    foreach ($requiredFields as $field) {
        if (empty($_POST[$field])) {
            $errors[$field] = "Ce champ est obligatoire";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Insertion de la commande
            $stmt = $pdo->prepare("
                INSERT INTO COMMANDE 
                (Description_colis, Adresse_Depart, Adresse_Arrivee, Poids, Dimensions, Statut, Id_Client, Date_create_commande)
                VALUES (?, ?, ?, ?, ?, 'En attente', ?, NOW())
            ");
            $stmt->execute([
                $_POST['description'],
                $_POST['adresse_depart'],
                $_POST['adresse_arrivee'],
                floatval($_POST['poids']),
                $_POST['dimensions'],
                $client['Id_Client']
            ]);
            
            $commandeId = $pdo->lastInsertId();
            $pdo->commit();
            
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => "Commande #$commandeId créée avec succès!"
            ];
            header("Location: liste.php");
            exit();
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors['database'] = "Erreur lors de la création : " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle commande</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="../../assets/css/commandes.css">
</head>
<body>
    <?php include '../../includes/navbar_client.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-lg">
                    <div class="card-header bg-primary text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h3 class="mb-0">Nouvelle commande</h3>
                            <a href="liste.php" class="btn btn-light btn-sm">
                                <i class="fas fa-arrow-left"></i> Retour
                            </a>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <?php if (!empty($errors['database'])): ?>
                            <div class="alert alert-danger"><?= $errors['database'] ?></div>
                        <?php endif; ?>
                        
                        <form id="commandeForm" method="POST" novalidate>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="adresse_depart" class="form-label">Adresse de départ</label>
                                    <input type="text" class="form-control <?= isset($errors['adresse_depart']) ? 'is-invalid' : '' ?>" 
                                           id="adresse_depart" name="adresse_depart" 
                                           value="<?= htmlspecialchars($_POST['adresse_depart'] ?? $client['Adresse_Client']) ?>">
                                    <?php if (isset($errors['adresse_depart'])): ?>
                                        <div class="invalid-feedback"><?= $errors['adresse_depart'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="adresse_arrivee" class="form-label">Adresse de destination</label>
                                    <input type="text" class="form-control <?= isset($errors['adresse_arrivee']) ? 'is-invalid' : '' ?>" 
                                           id="adresse_arrivee" name="adresse_arrivee" 
                                           value="<?= htmlspecialchars($_POST['adresse_arrivee'] ?? '') ?>">
                                    <?php if (isset($errors['adresse_arrivee'])): ?>
                                        <div class="invalid-feedback"><?= $errors['adresse_arrivee'] ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description du colis</label>
                                <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" 
                                          id="description" name="description" rows="3"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                <?php if (isset($errors['description'])): ?>
                                    <div class="invalid-feedback"><?= $errors['description'] ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="poids" class="form-label">Poids (kg)</label>
                                    <input type="number" step="0.1" class="form-control <?= isset($errors['poids']) ? 'is-invalid' : '' ?>" 
                                           id="poids" name="poids" value="<?= htmlspecialchars($_POST['poids'] ?? '') ?>">
                                    <?php if (isset($errors['poids'])): ?>
                                        <div class="invalid-feedback"><?= $errors['poids'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="dimensions" class="form-label">Dimensions (L x l x H en cm)</label>
                                    <input type="text" class="form-control <?= isset($errors['dimensions']) ? 'is-invalid' : '' ?>" 
                                           id="dimensions" name="dimensions" placeholder="30x20x15" 
                                           value="<?= htmlspecialchars($_POST['dimensions'] ?? '') ?>">
                                    <?php if (isset($errors['dimensions'])): ?>
                                        <div class="invalid-feedback"><?= $errors['dimensions'] ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="fragile" class="form-label">Options</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="fragile" name="fragile" <?= isset($_POST['fragile']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="fragile">
                                            Colis fragile
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="instructions" class="form-label">Instructions spéciales</label>
                                <textarea class="form-control" id="instructions" name="instructions" rows="2"><?= htmlspecialchars($_POST['instructions'] ?? '') ?></textarea>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i> Soumettre la commande
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Estimation des coûts -->
                <div class="card mt-4 shadow-sm">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Estimation des coûts</h5>
                    </div>
                    <div class="card-body">
                        <div id="estimationResult" class="text-center py-3">
                            <p class="text-muted">Remplissez les informations pour obtenir une estimation</p>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div id="estimationProgress" class="progress-bar bg-info" role="progressbar" style="width: 0%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="../../assets/js/commande.js"></script>
</body>
</html>