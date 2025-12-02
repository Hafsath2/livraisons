<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';


// Vérification session et rôle
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: ../../login.php");
    exit();
}

// Récupération des données client
$clientId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM Client WHERE Id_Utilisateur = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch();

// Initialisation des variables
$errors = [];
$success = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation des champs requis
    $requiredFields = [
        'description' => 'Description du colis',
        'adresse_depart' => 'Adresse de départ', 
        'adresse_arrivee' => 'Adresse de destination',
       // 'poids' => 'Poids du colis',
        //'dimensions' => 'Dimensions du colis'
    ];
    
    foreach ($requiredFields as $field => $label) {
        if (empty(trim($_POST[$field] ?? ''))) {
            $errors[$field] = "Le champ '$label' est obligatoire";
        }
    }
    
    // Validation spécifique du poids
   // if (isset($_POST['poids']) && $_POST['poids'] <= 0) {
      //  $errors['poids'] = "Le poids doit être supérieur à 0";
   // }
    
    // Validation des dimensions
   // if (isset($_POST['dimensions']) && !preg_match('/^\d+x\d+x\d+$/', $_POST['dimensions'])) {
   //     $errors['dimensions'] = "Format invalide (ex: 30x20x15)";
   // }

    // Si aucune erreur, procéder à l'insertion
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Calcul du montant estimé (vous pouvez adapter cette logique)
      //      $montant = calculerMontant($_POST['poids'], $_POST['dimensions'], $_POST['adresse_depart'], $_POST['adresse_arrivee']);
            
            // Insertion de la commande
            $stmt = $pdo->prepare("
                INSERT INTO COMMANDE 
                (Description_colis, Adresse_Depart, Adresse_Arrivee,  
                 Montant, Statut, Id_Client, Date_Commande, Date_create_commande)
                VALUES (?, ?, ?, ?, 'En attente', ?, NOW(), NOW())
            ");
            
            $stmt->execute([
                trim($_POST['description']),
                trim($_POST['adresse_depart']),
                trim($_POST['adresse_arrivee']),
               floatval($_POST['poids']),
               trim($_POST['dimensions']),
                $montant,
                $client['Id_Client']
            ]);
            
            $commandeId = $pdo->lastInsertId();
            $pdo->commit();
            
            // Message de succès
            $_SESSION['flash_success'] = "Commande #$commandeId créée avec succès !";
            header("Location: liste.php");
            exit();
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors['database'] = "Erreur lors de la création de la commande : " . $e->getMessage();
            error_log("Erreur nouvelle commande: " . $e->getMessage());
        }
    }
}

/**
 * Fonction pour calculer le montant estimé de la livraison
 */
//function calculerMontant($poids, $dimensions, $depart, $arrivee) {
    // Logique de calcul basique - à adapter selon vos besoins
   // $prixBase = 5.00; // Prix de base
    //$prixPoids = floatval($poids) * 0.5; // 0.50€ par kg
   // $prixDistance = 2.00; // Estimation fixe pour la distance
    
   // return round($prixBase + $prixPoids + $prixDistance, 2);
//}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle Commande - ColisExpress</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="../../assets/css/commandes.css">
</head>
<body>
     <?php include '../includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <!-- En-tête de page -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-1">
                            <i class="fas fa-box-open text-primary me-2"></i>
                            Nouvelle commande
                        </h1>
                        <p class="text-muted mb-0">Remplissez les informations pour créer une nouvelle demande de livraison</p>
                    </div>
                    <a href="liste.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i> Retour
                    </a>
                </div>

                <!-- Messages d'alerte -->
                <?php if (!empty($errors['database'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?= $errors['database'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Carte principale du formulaire -->
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-primary text-white py-3">
                        <h4 class="mb-0">
                            <i class="fas fa-shipping-fast me-2"></i>
                            Informations de livraison
                        </h4>
                    </div>
                    
                    <div class="card-body p-4">
                        <form id="commandeForm" method="POST" novalidate>
                            <!-- Section Adresses -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-map-marker-alt me-2"></i>
                                        Adresses
                                    </h5>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="adresse_depart" class="form-label fw-semibold">
                                        Adresse de départ <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="fas fa-home text-primary"></i>
                                        </span>
                                        <input type="text" 
                                               class="form-control <?= isset($errors['adresse_depart']) ? 'is-invalid' : '' ?>" 
                                               id="adresse_depart" 
                                               name="adresse_depart" 
                                               value="<?= htmlspecialchars($_POST['adresse_depart'] ?? $client['Adresse_Client']) ?>"
                                               placeholder="Ex: 123 Rue de la Livraison, 75000 Paris">
                                        <?php if (isset($errors['adresse_depart'])): ?>
                                            <div class="invalid-feedback"><?= $errors['adresse_depart'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-text">Votre adresse de collecte</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="adresse_arrivee" class="form-label fw-semibold">
                                        Adresse de destination <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light">
                                            <i class="fas fa-flag-checkered text-success"></i>
                                        </span>
                                        <input type="text" 
                                               class="form-control <?= isset($errors['adresse_arrivee']) ? 'is-invalid' : '' ?>" 
                                               id="adresse_arrivee" 
                                               name="adresse_arrivee" 
                                               value="<?= htmlspecialchars($_POST['adresse_arrivee'] ?? '') ?>"
                                               placeholder="Ex: 456 Avenue de la Destination, 69000 Lyon">
                                        <?php if (isset($errors['adresse_arrivee'])): ?>
                                            <div class="invalid-feedback"><?= $errors['adresse_arrivee'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-text">Adresse de livraison finale</div>
                                </div>
                            </div>

                            <!-- Section Colis -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-box me-2"></i>
                                        Informations du colis
                                    </h5>
                                </div>
                                
                                <div class="col-12 mb-3">
                                    <label for="description" class="form-label fw-semibold">
                                        Description du colis <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" 
                                              id="description" 
                                              name="description" 
                                              rows="3"
                                              placeholder="Décrivez le contenu de votre colis (ex: Vêtements, documents, équipement électronique...)"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                                    <?php if (isset($errors['description'])): ?>
                                        <div class="invalid-feedback"><?= $errors['description'] ?></div>
                                    <?php endif; ?>
                                    <div class="form-text">Décrivez précisément le contenu pour une meilleure prise en charge</div>
                                </div>
                                 <!-- 
                                <div class="col-md-4 mb-3">
                                    <label for="poids" class="form-label fw-semibold">
                                        Poids (kg) <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="number" 
                                               step="0.1" 
                                               min="0.1" 
                                               max="50"
                                               class="form-control <?= isset($errors['poids']) ? 'is-invalid' : '' ?>" 
                                               id="poids" 
                                               name="poids" 
                                               value="<?= htmlspecialchars($_POST['poids'] ?? '') ?>"
                                               placeholder="0.0">
                                        <span class="input-group-text bg-light">kg</span>
                                        <?php if (isset($errors['poids'])): ?>
                                            <div class="invalid-feedback"><?= $errors['poids'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-text">Poids estimé en kilogrammes</div>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="dimensions" class="form-label fw-semibold">
                                        Dimensions (cm) <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="text" 
                                               class="form-control <?= isset($errors['dimensions']) ? 'is-invalid' : '' ?>" 
                                               id="dimensions" 
                                               name="dimensions" 
                                               value="<?= htmlspecialchars($_POST['dimensions'] ?? '') ?>"
                                               placeholder="LxlxH">
                                        <span class="input-group-text bg-light">cm</span>
                                        <?php if (isset($errors['dimensions'])): ?>
                                            <div class="invalid-feedback"><?= $errors['dimensions'] ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-text">Format: Longueur x largeur x hauteur (ex: 30x20x15)</div>
                                </div>
                                -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Options</label>
                                    <div class="card bg-light border-0">
                                        <div class="card-body py-3">
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" id="fragile" name="fragile" <?= isset($_POST['fragile']) ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="fragile">
                                                    <i class="fas fa-glass-cheers text-warning me-1"></i>
                                                    Colis fragile
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="urgence" name="urgence" <?= isset($_POST['urgence']) ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="urgence">
                                                    <i class="fas fa-bolt text-danger me-1"></i>
                                                    Livraison urgente
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section Instructions -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <h5 class="text-primary mb-3">
                                        <i class="fas fa-clipboard-list me-2"></i>
                                        Instructions supplémentaires
                                    </h5>
                                    <div class="mb-3">
                                        <label for="instructions" class="form-label fw-semibold">
                                            Instructions spéciales
                                        </label>
                                        <textarea class="form-control" 
                                                  id="instructions" 
                                                  name="instructions" 
                                                  rows="2"
                                                  placeholder="Instructions particulières pour le livreur (ex: Sonner au 2ème étage, déposer chez le concierge...)"><?= htmlspecialchars($_POST['instructions'] ?? '') ?></textarea>
                                        <div class="form-text">Ces instructions seront communiquées au livreur</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Estimation des coûts -->
                            <div class="card bg-light border-0 mb-4">
                                <div class="card-body">
                                    <div class="row align-items-center">
                                        <div class="col-md-8">
                                            <h6 class="mb-1">
                                                <i class="fas fa-calculator me-2 text-primary"></i>
                                                Estimation du coût
                                            </h6>
                                            <p class="text-muted mb-0" id="estimationText">
                                                Remplissez les informations pour obtenir une estimation
                                            </p>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <div id="estimationMontant" class="h4 text-primary mb-0">-- fcfa</div>
                                            <small class="text-muted" id="estimationDelai">Délai estimé: --</small>
                                        </div>
                                    </div>
                                    <div class="progress mt-2" style="height: 6px;">
                                        <div id="estimationProgress" class="progress-bar bg-info" style="width: 0%"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Boutons d'action -->
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <button type="reset" class="btn btn-outline-secondary me-md-2">
                                    <i class="fas fa-undo me-2"></i> Effacer
                                </button>
                                <button type="submit" class="btn btn-primary btn-lg px-5">
                                    <i class="fas fa-paper-plane me-2"></i> Créer la commande
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/fr.js"></script>
    <script src="../../assets/js/nouvelle_commande.js"></script>
</body>
</html>
