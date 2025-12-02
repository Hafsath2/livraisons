<?php
require_once __DIR__.'/../../includes/config.php';
require_once '/livreur/livreur_functions.php';

// Vérification session et rôle
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'livreur') {
    header("Location: ../../login.php");
    exit();
}

$livreur = getLivreurData($pdo, $_SESSION['user_id']);
$commandes = getCommandesDisponibles($pdo);

// Traitement acceptation commande
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accepter_commande'])) {
    $commandeId = intval($_POST['commande_id']);
    if (accepterCommande($pdo, $commandeId, $livreur['Id_Livreur'])) {
        $_SESSION['success'] = "Commande acceptée avec succès!";
        header("Location: acceptees.php");
        exit();
    } else {
        $error = "Erreur lors de l'acceptation de la commande";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commandes Disponibles</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../../includes/navbar_livreur.php'; ?>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-boxes me-2"></i>Commandes disponibles</h2>
            <a href="../dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <?php if (empty($commandes)): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>Aucune commande disponible pour le moment</h4>
                <p>Les nouvelles commandes apparaîtront ici automatiquement.</p>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($commandes as $commande): ?>
                <div class="col-md-6 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">Commande #<?= $commande['Id_Commande'] ?></h5>
                        </div>
                        <div class="card-body">
                            <p><strong>Client:</strong> <?= htmlspecialchars($commande['Nom_Client']) ?></p>
                            <p><strong>Description:</strong> <?= htmlspecialchars($commande['Description_colis']) ?></p>
                            <p><strong>Adresse départ:</strong> <?= htmlspecialchars($commande['Adresse_Depart']) ?></p>
                            <p><strong>Adresse livraison:</strong> <?= htmlspecialchars($commande['Adresse_Arrivee']) ?></p>
                            <p><strong>Montant:</strong> <?= number_format($commande['Montant'], 2, ',', ' ') ?> €</p>
                            <p class="text-muted"><small>Créée le: <?= date('d/m/Y H:i', strtotime($commande['Date_Commande'])) ?></small></p>
                        </div>
                        <div class="card-footer">
                            <form method="POST" class="d-grid">
                                <input type="hidden" name="commande_id" value="<?= $commande['Id_Commande'] ?>">
                                <button type="submit" name="accepter_commande" class="btn btn-success">
                                    <i class="fas fa-check me-2"></i>Accepter la commande
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>