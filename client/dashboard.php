<?php
require_once __DIR__.'/../includes/config.php';
require_once __DIR__.'/includes/client_functions.php';

// Vérification session et rôle
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: ../login.php");
    exit();
}

// Récupération données client
$client = getClientData($pdo, $_SESSION['user_id']);
$commandes = getRecentOrders($pdo, $client['Id_Client']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Client</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/client.css">
</head>
<body>
    <?php include '../includes/navbar_client.php'; ?>

    <div class="container mt-5">
        <div class="row">
            <!-- Colonne profil -->
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Mon profil</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Nom :</strong> <?= htmlspecialchars($client['Nom_Client']) ?></p>
                        <p><strong>Email :</strong> <?= htmlspecialchars($client['Email']) ?></p>
                        <p><strong>Adresse :</strong> <?= htmlspecialchars($client['Adresse_Client']) ?></p>
                        <a href="profil/edit.php" class="btn btn-outline-primary btn-sm mt-2">
                            <i class="fas fa-edit"></i> Modifier
                        </a>
                    </div>
                </div>
            </div>

            <!-- Colonne commandes -->
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Mes dernières commandes</h5>
                            <a href="commandes/nouvelle.php" class="btn btn-light btn-sm">
                                <i class="fas fa-plus-circle"></i> Nouvelle
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($commandes)): ?>
                            <div class="alert alert-info">Aucune commande récente</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>N°</th>
                                            <th>Date</th>
                                            <th>Statut</th>
                                            <th>Montant</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($commandes as $cmd): ?>
                                        <tr>
                                            <td>#<?= $cmd['Id_Commande'] ?></td>
                                            <td><?= date('d/m/Y', strtotime($cmd['Date_Commande'])) ?></td>
                                            <td>
                                                <span class="badge <?= getStatusBadgeClass($cmd['Statut']) ?>">
                                                    <?= $cmd['Statut'] ?>
                                                </span>
                                            </td>
                                            <td><?= number_format($cmd['Montant'], 2, ',', ' ') ?> €</td>
                                            <td>
                                                <a href="commandes/details.php?id=<?= $cmd['Id_Commande'] ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/client.js"></script>
</body>
</html>