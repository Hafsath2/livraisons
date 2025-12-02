<?php 
    session_start();
    include('../includes/config.php');
    
    if($_SESSION['user_id']) {
        // Récupération du livreur connecté
        $livreur_query = $pdo->prepare('SELECT * FROM Livreur WHERE Id_Utilisateur = ?');
        $livreur_query->execute([$_SESSION['user_id']]);
        $livreur = $livreur_query->fetch();
        $id_livreur = $livreur['Id_Livreur'];

        // Récupération des commandes existantes (en attente)
        $REQUET_commande = $pdo->prepare('SELECT * FROM `COMMANDE`, Client WHERE Client.Id_Client = COMMANDE.Id_Client AND Statut = "en attente";');
        $REQUET_commande->execute();
        $resultat_commande = $REQUET_commande->fetchAll();

        // Récupération des commandes par le livreur (en cours)
        $RE_commande = $pdo->prepare('SELECT * FROM `COMMANDE`, Livreur, Client WHERE Livreur.Id_Livreur = COMMANDE.Id_Livreur AND Client.Id_Client = COMMANDE.Id_Client AND Statut = "en cours" AND Livreur.Id_Livreur = ?;');
        $RE_commande->execute([$id_livreur]);
        $resultat_commande_accepter = $RE_commande->fetchAll();

        // Récupération du nombre de commandes en cours
        $REQ_commande = $pdo->prepare('SELECT * FROM `COMMANDE` WHERE Statut = "en cours" AND Id_Livreur = ?;');
        $REQ_commande->execute([$id_livreur]);
        $resultat_commande_livrer = $REQ_commande->rowCount();

        // Récupération des statistiques du mois actuel
        $mois_actuel = date('m');
        $annee_actuelle = date('Y');
        
        // Livraisons ce mois (toutes les commandes du mois)
        $livraisons_mois = $pdo->prepare('
            SELECT COUNT(*) as total 
            FROM COMMANDE 
            WHERE Id_Livreur = ? 
            AND MONTH(Date_Commande) = ? 
            AND YEAR(Date_Commande) = ?
        ');
        $livraisons_mois->execute([$id_livreur, $mois_actuel, $annee_actuelle]);
        $result_livraisons = $livraisons_mois->fetch();
        $total_livraisons_mois = $result_livraisons ? $result_livraisons['total'] : 0;

        // Revenus ce mois (uniquement les commandes terminées)
        $revenus_mois = $pdo->prepare('
            SELECT SUM(Montant) as total_revenu 
            FROM COMMANDE 
            WHERE Id_Livreur = ? 
            AND MONTH(Date_Commande) = ? 
            AND YEAR(Date_Commande) = ?
            AND Statut = "terminé"
        ');
        $revenus_mois->execute([$id_livreur, $mois_actuel, $annee_actuelle]);
        $result_revenus = $revenus_mois->fetch();
        $total_revenus_mois = $result_revenus ? $result_revenus['total_revenu'] : 0;

        // Note moyenne (simulée - à adapter selon votre système de notation)
        $note_moyenne = "4.7";

        // Récupération des livraisons terminées pour le livreur connecté
        $RE_commande_terminer = $pdo->prepare('SELECT * FROM `COMMANDE`, Livreur, Client WHERE Livreur.Id_Livreur = COMMANDE.Id_Livreur AND Client.Id_Client = COMMANDE.Id_Client AND Statut = "terminé" AND Livreur.Id_Livreur = ? ORDER BY Date_Commande DESC LIMIT 10;');
        $RE_commande_terminer->execute([$id_livreur]);
        $resultat_commande_terminer = $RE_commande_terminer->fetchAll();

        // Récupération des informations du livreur connecté
        $RE_profil = $pdo->prepare('
            SELECT u.*, l.* 
            FROM `UTILISATEUR` u 
            INNER JOIN `Livreur` l ON u.Id_Utilisateur = l.Id_Utilisateur 
            WHERE u.Id_Utilisateur = ?
        ');
        $RE_profil->execute([$_SESSION['user_id']]);
        $resultat_profil = $RE_profil->fetch();

        // Vérification si le profil existe
        $profil_existe = ($resultat_profil && is_array($resultat_profil) && count($resultat_profil) > 0);

        // Récupération des statistiques générales du livreur
        $stats_livreur = $pdo->prepare('
            SELECT 
                COUNT(*) as total_livraisons,
                SUM(CASE WHEN Statut = "terminé" THEN 1 ELSE 0 END) as livraisons_terminees,
                AVG(Montant) as moyenne_montant
            FROM COMMANDE 
            WHERE Id_Livreur = ?
        ');
        $stats_livreur->execute([$id_livreur]);
        $resultat_stats = $stats_livreur->fetch();

        // Vérification si les statistiques existent
        $stats_existent = ($resultat_stats && is_array($resultat_stats) && count($resultat_stats) > 0);

        // Récupération de toutes les livraisons en cours pour le menu "Mes livraisons"
        $toutes_livraisons_en_cours = $pdo->prepare('
            SELECT * FROM `COMMANDE`, Client 
            WHERE COMMANDE.Id_Client = Client.Id_Client 
            AND COMMANDE.Id_Livreur = ? 
            AND COMMANDE.Statut = "en cours"
            ORDER BY Date_Commande DESC
        ');
        $toutes_livraisons_en_cours->execute([$id_livreur]);
        $resultat_toutes_livraisons = $toutes_livraisons_en_cours->fetchAll();

        // Récupération de l'historique complet des livraisons pour le livreur connecté
        $historique_livraisons = $pdo->prepare('
            SELECT * FROM `COMMANDE`, Client 
            WHERE COMMANDE.Id_Client = Client.Id_Client 
            AND COMMANDE.Id_Livreur = ? 
            ORDER BY Date_Commande DESC
        ');
        $historique_livraisons->execute([$id_livreur]);
        $resultat_historique = $historique_livraisons->fetchAll();

        // Traitement de la modification du profil
        $message_success = '';
        $message_error = '';
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier'])) {
            $nom_livreur = trim($_POST['Nom_Livreur']);
            $prenom_livreur = trim($_POST['Prenom_Livreur']);
            $email = trim($_POST['Email']);
            $telephone = trim($_POST['Telephone']);
            $age = trim($_POST['Age']);
            $sexe = trim($_POST['Sexe']);
            $mot_de_passe_actuel = $_POST['Mot_de_passe'];
            $nouveau_mot_de_passe = $_POST['Nouveau'];
            $confirmer_mot_de_passe = $_POST['Nouveau_conf'];

            // Validation des champs obligatoires
            if(empty($nom_livreur) || empty($prenom_livreur) || empty($email) || empty($telephone) || empty($age) || empty($sexe)) {
                $message_error = 'Tous les champs obligatoires doivent être remplis!';
            } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $message_error = 'L\'adresse email n\'est pas valide!';
            } elseif(!is_numeric($telephone)) {
                $message_error = 'Le numéro de téléphone doit être numérique!';
            } elseif(!is_numeric($age) || $age < 18 || $age > 65) {
                $message_error = 'L\'âge doit être un nombre entre 18 et 65!';
            } else {
                // Vérifier le mot de passe actuel seulement si un nouveau mot de passe est fourni
                if(!empty($nouveau_mot_de_passe)) {
                    $Modification_verifier = $pdo->prepare('SELECT Mot_de_passe FROM `UTILISATEUR` WHERE Id_Utilisateur = ?;');
                    $Modification_verifier->execute([$_SESSION['user_id']]);
                    $resultat_Modification = $Modification_verifier->fetch();

                    if($resultat_Modification && !password_verify($mot_de_passe_actuel, $resultat_Modification['Mot_de_passe'])) {
                        $message_error = 'Le mot de passe actuel est incorrect!';
                    } elseif($nouveau_mot_de_passe !== $confirmer_mot_de_passe) {
                        $message_error = 'Les nouveaux mots de passe ne correspondent pas!';
                    } elseif(strlen($nouveau_mot_de_passe) < 6) {
                        $message_error = 'Le nouveau mot de passe doit contenir au moins 6 caractères!';
                    }
                }

                // Si aucune erreur, procéder à la mise à jour
                if(empty($message_error)) {
                    try {
                        $pdo->beginTransaction();

                        // Mise à jour dans la table UTILISATEUR
                        if(!empty($nouveau_mot_de_passe)) {
                            // Avec nouveau mot de passe
                            $Modifier_utilisateur = $pdo->prepare('
                                UPDATE `UTILISATEUR` 
                                SET `Email` = ?, `Mot_de_passe` = ?, `Telephone` = ?, `Date_update` = NOW() 
                                WHERE `Id_Utilisateur` = ?
                            ');
                            $nouveau_mot_de_passe_hash = password_hash($nouveau_mot_de_passe, PASSWORD_DEFAULT);
                            $Modifier_utilisateur->execute([$email, $nouveau_mot_de_passe_hash, $telephone, $_SESSION['user_id']]);
                        } else {
                            // Sans changer le mot de passe
                            $Modifier_utilisateur = $pdo->prepare('
                                UPDATE `UTILISATEUR` 
                                SET `Email` = ?, `Telephone` = ?, `Date_update` = NOW() 
                                WHERE `Id_Utilisateur` = ?
                            ');
                            $Modifier_utilisateur->execute([$email, $telephone, $_SESSION['user_id']]);
                        }

                        // Mise à jour dans la table Livreur
                        $Modifier_livreur = $pdo->prepare('
                            UPDATE `Livreur` 
                            SET `Nom_Livreur` = ?, `Prenom_Livreur` = ?, `Age` = ?, `Sexe` = ? 
                            WHERE `Id_Utilisateur` = ?
                        ');
                        $Modifier_livreur->execute([$nom_livreur, $prenom_livreur, $age, $sexe, $_SESSION['user_id']]);

                        $pdo->commit();

                        // Mettre à jour les variables de session
                        $_SESSION['nom'] = $nom_livreur;
                        $_SESSION['prenom'] = $prenom_livreur;
                        $_SESSION['email'] = $email;

                        // Recharger les données du profil
                        $RE_profil->execute([$_SESSION['user_id']]);
                        $resultat_profil = $RE_profil->fetch();
                        $profil_existe = ($resultat_profil && is_array($resultat_profil) && count($resultat_profil) > 0);

                        $message_success = 'Profil mis à jour avec succès!';
                        
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $message_error = 'Erreur lors de la mise à jour du profil: ' . $e->getMessage();
                    }
                }
            }
        }
    } else {
        header("Location: ../login.php");
        exit();
    }
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Livreur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar {
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            min-height: 100vh;
            color: white;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 12px 20px;
            margin: 2px 0;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: #fff;
            background: rgba(52, 152, 219, 0.8);
            transform: translateX(5px);
        }
        .stat-card {
            border-left: 4px solid;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 600;
        }
        .progress {
            height: 8px;
        }
        .command-card {
            transition: all 0.3s ease;
            border: 1px solid #e9ecef;
        }
        .command-card:hover {
            border-color: #007bff;
            box-shadow: 0 2px 10px rgba(0,123,255,0.1);
        }
        .availability-btn {
            transition: all 0.3s ease;
        }
        .badge-status {
            font-size: 0.75em;
            padding: 0.4em 0.8em;
        }
        .section-content {
            display: none;
        }
        .active-section {
            display: block !important;
        }
        .profile-picture {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border: 4px solid #007bff;
        }
        .form-label {
            font-weight: 600;
            color: #495057;
        }
    
@media (max-width: 768px) {
    .sidebar {
        transform: translateX(-100%); /* Cache la sidebar */
        width: 280px;
    }
    .sidebar.show {
        transform: translateX(0); /* Affiche quand classe 'show' */
    }
    .sidebar-overlay {
        display: none;
        /* Overlay sombre derrière */
    }
    .sidebar-overlay.show {
        display: block;
    }
}
.sidebar {
    position: fixed; /* Fixe la sidebar à gauche */
    top: 0;
    left: 0;
    width: 250px; /* Largeur fixe */
    z-index: 1000;
    padding-top: 56px; /* Compense la navbar */
}
.main-content {
    margin-left: 250px; /* Décale le contenu pour la sidebar */
}
.navbar .dropdown-menu {
    position: absolute !important;
    right: 0 !important; /* Aligné à droite */
    left: auto !important;
}
@media (max-width: 576px) {
    .navbar .dropdown-menu {
        position: fixed !important;
        top: 56px !important;
        left: 0 !important;
        right: 0 !important;
        width: 100% !important; /* Prend toute la largeur */
    }
}
.table-responsive {
    overflow-x: auto; /* Scroll horizontal sur petits écrans */
    -webkit-overflow-scrolling: touch; /* Smooth scroll sur iOS */
}

@media (max-width: 768px) {
    table {
        font-size: 0.85rem; /* Taille de police réduite */
    }
    .table th, .table td {
        padding: 0.5rem; /* Padding réduit */
    }
}
.new-order-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 60px;
    height: 60px;
}

@media (max-width: 576px) {
    .new-order-btn {
        width: 50px;  /* Plus petit sur mobile */
        height: 50px;
        bottom: 20px;
        right: 20px;
        font-size: 1.2rem;
    }
}
@media (max-width: 576px) {
    .modal-dialog {
        margin: 0.5rem; /* Marges réduites */
    }
    .modal-content {
        border-radius: 0.3rem; /* Bordures adaptées */
    }
}
@media (max-width: 576px) {
    .form-control, .form-select {
        font-size: 16px; /* Empêche le zoom automatique iOS */
    }
    input, select, textarea {
        font-size: 16px !important;
    }
}
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(0, 123, 255, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(0, 123, 255, 0); }
    100% { box-shadow: 0 0 0 0 rgba(0, 123, 255, 0); }
}
.new-order-btn {
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(0, 123, 255, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(0, 123, 255, 0); }
    100% { box-shadow: 0 0 0 0 rgba(0, 123, 255, 0); }
}
.new-order-btn {
    animation: pulse 2s infinite;
}
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}
::-webkit-scrollbar-track {
    background: #f1f1f1;
}
::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 4px;
}
@media (max-width: 768px) {
    .section-content {
        padding-top: 70px; /* Moins d'espace sur mobile */
    }
    .card-body {
        padding: 1rem; /* Padding réduit */
    }
    .btn-lg {
        padding: 0.5rem 1rem; /* Boutons plus compacts */
    }
}
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-motorcycle me-2"></i>ColisExpress - Livreur
            </a>
           <button class="navbar-toggler navbar-toggler-sidebar d-lg-none" 
        onclick="toggleSidebar()">
    <span class="navbar-toggler-icon"></span>
</button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['prenom'] . " " . $_SESSION['nom']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#profileModal"><i class="fas fa-user me-2"></i>Mon profil</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i>Paramètres</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../deconnexion.php"><i class="fas fa-sign-out-alt me-2"></i>Déconnexion</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar d-md-block collapse" id="sidebarMenu">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#" onclick="showSection('dashboard')">
                                <i class="fas fa-tachometer-alt me-2"></i>Tableau de bord
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('available-orders')">
                                <i class="fas fa-list me-2"></i>Commandes disponibles
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('my-deliveries')">
                                <i class="fas fa-truck me-2"></i>Mes livraisons
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('history')">
                                <i class="fas fa-history me-2"></i>Historique
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('statistics')">
                                <i class="fas fa-chart-bar me-2"></i>Statistiques
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#profileModal">
                                <i class="fas fa-user me-2"></i>Mon profil
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Contenu principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <!-- Section Tableau de bord (par défaut) -->
                <div id="dashboard-section" class="section-content active-section">
                    <!-- En-tête avec statistiques -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <h2>Bonjour, <?php echo htmlspecialchars($_SESSION['prenom']); ?>!</h2>
                                            <p class="mb-0">Prêt pour de nouvelles livraisons ?</p>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <div class="btn-group">
                                                <button class="btn btn-success availability-btn" id="toggleDisponibilite">
                                                    <i class="fas fa-circle me-2"></i>
                                                    <span id="statusText">Disponible</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cartes statistiques -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-primary shadow h-100 py-2" onclick="showSection('statistics')">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                Livraisons ce mois
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $total_livraisons_mois; ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-box fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-success shadow h-100 py-2" onclick="showSection('statistics')">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                Revenus ce mois
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo number_format($total_revenus_mois, 2) . " fcfa"; ?>
                                            </div>
                                        </div>
                                        <!-- <div class="col-auto">
                                            <i class="fas fa-euro-sign fa-2x text-gray-300"></i>
                                        </div> -->
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-info shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                Note moyenne
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $note_moyenne; ?>/5</div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-star fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-warning shadow h-100 py-2" onclick="showSection('my-deliveries')">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                Commandes en cours
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $resultat_commande_livrer; ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-truck fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Commandes en cours -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                    <h6 class="m-0 font-weight-bold text-primary">Mes livraisons en cours</h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>Commande</th>
                                                    <th>Client</th>
                                                    <th>Adresse</th>
                                                    <th>Montant</th>
                                                    <th>Statut</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if($resultat_commande_accepter && count($resultat_commande_accepter) > 0): ?>
                                                    <?php foreach($resultat_commande_accepter as $commande_accepter): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($commande_accepter['Id_Commande']); ?></td>
                                                        <td><?php echo htmlspecialchars($commande_accepter['Nom_Client']); ?></td>
                                                        <td><?php echo htmlspecialchars($commande_accepter['Adresse_Arrivee']); ?></td>
                                                        <td><?php echo htmlspecialchars($commande_accepter['Montant']); ?> fcfa</td>
                                                        <td><span class="badge bg-warning badge-status"><?php echo htmlspecialchars($commande_accepter['Statut']); ?></span></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#detailsModal" onclick="showOrderDetails(<?php echo $commande_accepter['Id_Commande']; ?>)">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <a href="Livraison_commande.php?id=<?php echo $commande_accepter['Id_Commande']; ?>">
                                                                <button class="btn btn-sm btn-success">
                                                                    <i class="fas fa-play"></i>
                                                                </button>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted">
                                                            Aucune livraison en cours pour le moment.
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Commandes terminées -->
                            <div class="card shadow mb-4">
                                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                    <h6 class="m-0 font-weight-bold text-primary">Mes livraisons terminées</h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>Commande</th>
                                                    <th>Client</th>
                                                    <th>Adresse</th>
                                                    <th>Montant</th>
                                                    <th>Statut</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if($resultat_commande_terminer && count($resultat_commande_terminer) > 0): ?>
                                                    <?php foreach($resultat_commande_terminer as $commande_terminer): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($commande_terminer['Id_Commande']); ?></td>
                                                        <td><?php echo htmlspecialchars($commande_terminer['Nom_Client']); ?></td>
                                                        <td><?php echo htmlspecialchars($commande_terminer['Adresse_Arrivee']); ?></td>
                                                        <td><?php echo htmlspecialchars($commande_terminer['Montant']); ?> fcfa</td>
                                                        <td><span class="badge bg-success badge-status"><?php echo htmlspecialchars($commande_terminer['Statut']); ?></span></td>
                                                        <td><?php echo date('d/m/Y', strtotime($commande_terminer['Date_Commande'])); ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted">
                                                            Aucune livraison terminée pour le moment.
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Actions rapides et informations -->
                        <div class="col-lg-4">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Actions rapides</h6>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-primary btn-lg" onclick="showSection('available-orders')">
                                            <i class="fas fa-search me-2"></i>
                                            Commandes disponibles
                                        </button>
                                        <button class="btn btn-info btn-lg" onclick="showSection('statistics')">
                                            <i class="fas fa-chart-bar me-2"></i>
                                            Mes statistiques
                                        </button>
                                        <button class="btn btn-warning btn-lg" onclick="showSection('my-deliveries')">
                                            <i class="fas fa-truck me-2"></i>
                                            Livraisons en cours
                                        </button>
                                        <button class="btn btn-secondary btn-lg" onclick="showSection('history')">
                                            <i class="fas fa-history me-2"></i>
                                            Historique complet
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Informations livreur -->
                            <div class="card shadow mb-4">
                                <div class="card-header py-3">
                                    <h6 class="m-0 font-weight-bold text-primary">Mes informations</h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center mb-3">
                                        <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                                            <i class="fas fa-user text-white fa-2x"></i>
                                        </div>
                                        <h5 class="mt-2 mb-1">
                                            <?php 
                                            if ($profil_existe) {
                                                echo htmlspecialchars($resultat_profil['Prenom_Livreur'] . ' ' . $resultat_profil['Nom_Livreur']);
                                            } else {
                                                echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']);
                                            }
                                            ?>
                                        </h5>
                                        <p class="text-muted mb-2">Livreur confirmé</p>
                                        <div class="text-warning mb-2">
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star-half-alt"></i>
                                            <span class="text-muted ms-1"><?php echo $note_moyenne; ?>/5</span>
                                        </div>
                                    </div>
                                    <div class="row text-center">
                                        <div class="col-6">
                                            <div class="border-end">
                                                <div class="h5 mb-0"><?php echo $stats_existent ? ($resultat_stats['total_livraisons'] ?? 0) : 0; ?></div>
                                                <small class="text-muted">Livraisons</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="h5 mb-0">
                                                <?php 
                                                if ($stats_existent && $resultat_stats['total_livraisons'] > 0) {
                                                    echo round(($resultat_stats['livraisons_terminees'] / $resultat_stats['total_livraisons']) * 100) . '%';
                                                } else {
                                                    echo '0%';
                                                }
                                                ?>
                                            </div>
                                            <small class="text-muted">Taux de réussite</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Commandes disponibles -->
                <div id="available-orders-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="text-primary"><i class="fas fa-list me-2"></i>Commandes disponibles</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="row" id="available-orders-container">
                        <?php if($resultat_commande && count($resultat_commande) > 0): ?>
                            <?php foreach($resultat_commande as $commande): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card command-card h-100">
                                        <div class="card-body">
                                            <h6 class="card-title text-primary">Commande #<?php echo htmlspecialchars($commande['Id_Commande']); ?></h6>
                                            <p class="card-text mb-2">
                                                <strong>Client:</strong> <?php echo htmlspecialchars($commande['Nom_Client']); ?><br>
                                                <small class="text-muted">
                                                    <i class="fas fa-map-marker-alt me-1"></i>
                                                    <?php echo htmlspecialchars($commande['Adresse_Arrivee']); ?>
                                                </small>
                                            </p>
                                            <p class="card-text"><?php echo htmlspecialchars($commande['Description_colis']); ?></p>
                                            <div class="row mb-2">
                                                <div class="col-12">
                                                    <small><strong>Date de demande:</strong> <?php echo date('d/m/Y H:i', strtotime($commande['Date_create_commande'])); ?></small>
                                                </div>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="fw-bold text-success fs-5"><?php echo htmlspecialchars($commande['Montant']); ?> fcfa</span>
                                                <a href="Accepter_commande.php?id=<?php echo $commande['Id_Commande']; ?>">
                                                    <button class="btn btn-success btn-sm" name="accepter">
                                                        <i class="fas fa-check me-1"></i>Accepter
                                                    </button>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="alert alert-info text-center">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Aucune commande disponible pour le moment.
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Section Mes livraisons -->
                <div id="my-deliveries-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="text-primary"><i class="fas fa-truck me-2"></i>Mes livraisons en cours</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Commande</th>
                                    <th>Client</th>
                                    <th>Adresse de livraison</th>
                                    <th>Montant</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($resultat_toutes_livraisons && count($resultat_toutes_livraisons) > 0): ?>
                                    <?php foreach($resultat_toutes_livraisons as $livraison): ?>
                                        <tr>
                                            <td>#<?php echo htmlspecialchars($livraison['Id_Commande']); ?></td>
                                            <td><?php echo htmlspecialchars($livraison['Nom_Client']); ?></td>
                                            <td><?php echo htmlspecialchars($livraison['Adresse_Arrivee']); ?></td>
                                            <td><?php echo htmlspecialchars($livraison['Montant']); ?> fcfa</td>
                                            <td><span class="badge bg-warning badge-status"><?php echo htmlspecialchars($livraison['Statut']); ?></span></td>
                                            <td><?php echo date('d/m/Y', strtotime($livraison['Date_Commande'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#detailsModal" onclick="showOrderDetails(<?php echo $livraison['Id_Commande']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <a href="Livraison_commande.php?id=<?php echo $livraison['Id_Commande']; ?>">
                                                    <button class="btn btn-sm btn-success">
                                                        <i class="fas fa-play"></i>
                                                    </button>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            Aucune livraison en cours pour le moment.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Section Historique -->
                <div id="history-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="text-primary"><i class="fas fa-history me-2"></i>Historique des livraisons</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Commande</th>
                                    <th>Client</th>
                                    <th>Adresse de livraison</th>
                                    <th>Montant</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($resultat_historique && count($resultat_historique) > 0): ?>
                                    <?php foreach($resultat_historique as $historique): ?>
                                        <tr>
                                            <td>#<?php echo htmlspecialchars($historique['Id_Commande']); ?></td>
                                            <td><?php echo htmlspecialchars($historique['Nom_Client']); ?></td>
                                            <td><?php echo htmlspecialchars($historique['Adresse_Arrivee']); ?></td>
                                            <td><?php echo htmlspecialchars($historique['Montant']); ?> fcfa</td>
                                            <td>
                                                <?php 
                                                $badge_class = '';
                                                switch($historique['Statut']) {
                                                    case 'terminé': $badge_class = 'bg-success'; break;
                                                    case 'en cours': $badge_class = 'bg-warning'; break;
                                                    case 'en attente': $badge_class = 'bg-secondary'; break;
                                                    default: $badge_class = 'bg-info';
                                                }
                                                ?>
                                                <span class="badge <?php echo $badge_class; ?> badge-status"><?php echo htmlspecialchars($historique['Statut']); ?></span>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($historique['Date_Commande'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            Aucun historique de livraison disponible.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Section Statistiques -->
                <div id="statistics-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="text-primary"><i class="fas fa-chart-bar me-2"></i>Mes statistiques</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h3 class="text-primary"><?php echo $stats_existent ? ($resultat_stats['total_livraisons'] ?? 0) : 0; ?></h3>
                                    <p class="text-muted">Total Livraisons</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h3 class="text-success"><?php echo $stats_existent ? ($resultat_stats['livraisons_terminees'] ?? 0) : 0; ?></h3>
                                    <p class="text-muted">Livraisons Terminées</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h3 class="text-info"><?php echo $stats_existent ? number_format($resultat_stats['moyenne_montant'] ?? 0, 2) : '0.00'; ?> fcfa</h3>
                                    <p class="text-muted">Moyenne par Livraison</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h6>Performance mensuelle</h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="performanceChart" width="400" height="200"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h6>Répartition des livraisons</h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="deliveryChart" width="400" height="200"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modales -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails de la commande</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="orderDetailsContent">
                    <!-- Contenu chargé dynamiquement -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Profil -->
    <div class="modal fade" id="profileModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Mon profil</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if($message_success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $message_success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($message_error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo $message_error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form action="" method="post">
                        <div class="text-center mb-4">
                            <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 100px; height: 100px;">
                                <i class="fas fa-user text-white fa-3x"></i>
                            </div>
                            <h5>
                                <?php 
                                if ($profil_existe) {
                                    echo htmlspecialchars($resultat_profil['Prenom_Livreur'] . ' ' . $resultat_profil['Nom_Livreur']);
                                } else {
                                    echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']);
                                }
                                ?>
                            </h5>
                            <p class="text-muted">
                                Livreur depuis 
                                <?php 
                                if ($profil_existe && isset($resultat_profil['Date_create'])) {
                                    echo date('F Y', strtotime($resultat_profil['Date_create']));
                                } else {
                                    echo date('F Y');
                                }
                                ?>
                            </p>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><strong>Nom <span class="text-danger">*</span></strong></label>
                                <input type="text" class="form-control" name="Nom_Livreur" value="<?php echo $profil_existe ? htmlspecialchars($resultat_profil['Nom_Livreur']) : htmlspecialchars($_SESSION['nom']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><strong>Prénom <span class="text-danger">*</span></strong></label>
                                <input type="text" class="form-control" name="Prenom_Livreur" value="<?php echo $profil_existe ? htmlspecialchars($resultat_profil['Prenom_Livreur']) : htmlspecialchars($_SESSION['prenom']); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><strong>Email <span class="text-danger">*</span></strong></label>
                                <input type="email" class="form-control" name="Email" value="<?php echo $profil_existe ? htmlspecialchars($resultat_profil['Email']) : htmlspecialchars($_SESSION['email'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><strong>Téléphone <span class="text-danger">*</span></strong></label>
                                <input type="tel" class="form-control" name="Telephone" value="<?php echo $profil_existe ? htmlspecialchars($resultat_profil['Telephone']) : ''; ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><strong>Âge <span class="text-danger">*</span></strong></label>
                                <input type="number" class="form-control" name="Age" value="<?php echo $profil_existe ? htmlspecialchars($resultat_profil['Age']) : ''; ?>" min="18" max="65" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><strong>Sexe <span class="text-danger">*</span></strong></label>
                                <select class="form-control" name="Sexe" required>
                                    <option value="M" <?php echo ($profil_existe && $resultat_profil['Sexe'] == 'M') ? 'selected' : ''; ?>>Masculin</option>
                                    <option value="F" <?php echo ($profil_existe && $resultat_profil['Sexe'] == 'F') ? 'selected' : ''; ?>>Féminin</option>
                                    <option value="Autre" <?php echo ($profil_existe && $resultat_profil['Sexe'] == 'Autre') ? 'selected' : ''; ?>>Autre</option>
                                </select>
                            </div>
                        </div>

                        <hr class="my-4">
                        <h6 class="mb-3">Changer le mot de passe</h6>
                        <p class="text-muted small mb-3">Laissez ces champs vides si vous ne souhaitez pas changer votre mot de passe.</p>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><strong>Mot de passe actuel</strong></label>
                                <input type="password" class="form-control" name="Mot_de_passe" placeholder="Entrez votre mot de passe actuel">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><strong>Nouveau mot de passe</strong></label>
                                <input type="password" class="form-control" name="Nouveau" placeholder="Nouveau mot de passe">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label"><strong>Confirmer le mot de passe</strong></label>
                                <input type="password" class="form-control" name="Nouveau_conf" placeholder="Confirmer le nouveau mot de passe">
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                            <button type="submit" class="btn btn-primary" name="modifier">
                                <i class="fas fa-save me-2"></i>Enregistrer les modifications
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Fonctions principales
        function showSection(sectionName) {
            // Masquer toutes les sections
            document.querySelectorAll('.section-content').forEach(section => {
                section.classList.remove('active-section');
            });
            
            // Afficher la section demandée
            const section = document.getElementById(sectionName + '-section');
            if (section) {
                section.classList.add('active-section');
            }
            
            // Mettre à jour le menu actif
            document.querySelectorAll('.sidebar .nav-link').forEach(link => {
                link.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        function showOrderDetails(orderId) {
            // Simulation des détails de commande - À adapter avec vos données réelles
            const content = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Informations commande</h6>
                        <p><strong>ID:</strong> ${orderId}<br>
                        <strong>Statut:</strong> En cours</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Actions</h6>
                        <p>Détails spécifiques à implémenter selon vos besoins</p>
                    </div>
                </div>
            `;
            document.getElementById('orderDetailsContent').innerHTML = content;
        }

        function loadStatistics() {
            // Graphique de performance
            const perfCtx = document.getElementById('performanceChart').getContext('2d');
            if (perfCtx) {
                new Chart(perfCtx, {
                    type: 'line',
                    data: {
                        labels: ['Sem1', 'Sem2', 'Sem3', 'Sem4'],
                        datasets: [{
                            label: 'Livraisons par semaine',
                            data: [18, 22, 25, 24],
                            borderColor: '#007bff',
                            backgroundColor: 'rgba(0,123,255,0.1)',
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                display: false
                            }
                        }
                    }
                });
            }

            // Graphique de répartition
            const delCtx = document.getElementById('deliveryChart').getContext('2d');
            if (delCtx) {
                new Chart(delCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Livrées', 'En cours', 'Annulées'],
                        datasets: [{
                            data: [85, 10, 5],
                            backgroundColor: ['#28a745', '#ffc107', '#dc3545']
                        }]
                    }
                });
            }
        }

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Gestion de la disponibilité
            const toggleBtn = document.getElementById('toggleDisponibilite');
            if (toggleBtn) {
                toggleBtn.addEventListener('click', function() {
                    const statusText = document.getElementById('statusText');
                    const button = this;
                    
                    if (button.classList.contains('btn-success')) {
                        button.classList.remove('btn-success');
                        button.classList.add('btn-secondary');
                        statusText.textContent = 'Indisponible';
                        alert('Vous êtes maintenant indisponible pour les nouvelles livraisons');
                    } else {
                        button.classList.remove('btn-secondary');
                        button.classList.add('btn-success');
                        statusText.textContent = 'Disponible';
                        alert('Vous êtes maintenant disponible pour les nouvelles livraisons');
                    }
                });
            }

            // Charger les statistiques au démarrage
            loadStatistics();

            // Gestion des messages d'alerte
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
        function toggleSidebar() {
    const sidebar = document.getElementById('sidebarMenu');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('show');
    overlay.classList.toggle('show');
}

// Fermer la sidebar sur mobile après clic
function toggleSidebarMobile() {
    if (window.innerWidth <= 768) {
        toggleSidebar();
    }
}

// Ajuster dynamiquement
function handleResponsive() {
    if (window.innerWidth > 768) {
        // Sur desktop, s'assurer que la sidebar est visible
        document.getElementById('sidebarMenu').classList.remove('show');
        document.getElementById('sidebarOverlay').classList.remove('show');
    }
}
window.addEventListener('resize', handleResponsive);
    </script>
</body>
</html>