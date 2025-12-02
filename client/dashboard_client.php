<?php 
    session_start();
    include('../includes/config.php');
    
    if($_SESSION['user_id']) {
        // Récupération du client connecté
        $client_query = $pdo->prepare('SELECT * FROM Client WHERE Id_Utilisateur = ?');
        $client_query->execute([$_SESSION['user_id']]);
        $client = $client_query->fetch();
        $id_client = $client['Id_Client'];

        // Récupération des commandes du client
        $commandes_client = $pdo->prepare('
            SELECT * FROM COMMANDE 
            WHERE Id_Client = ? 
            ORDER BY Date_Commande DESC
        ');
        $commandes_client->execute([$id_client]);
        $resultat_commandes = $commandes_client->fetchAll();

        // Récupération des commandes en attente
        $commandes_attente = $pdo->prepare('
            SELECT * FROM COMMANDE 
            WHERE Id_Client = ? AND Statut = "en attente"
            ORDER BY Date_Commande DESC
        ');
        $commandes_attente->execute([$id_client]);
        $resultat_attente = $commandes_attente->fetchAll();

        // Récupération des commandes en cours
        $commandes_cours = $pdo->prepare('
            SELECT * FROM COMMANDE 
            WHERE Id_Client = ? AND Statut = "en cours"
            ORDER BY Date_Commande DESC
        ');
        $commandes_cours->execute([$id_client]);
        $resultat_cours = $commandes_cours->fetchAll();

        // Récupération des commandes terminées
        $commandes_terminees = $pdo->prepare('
            SELECT * FROM COMMANDE 
            WHERE Id_Client = ? AND Statut = "terminé"
            ORDER BY Date_Commande DESC
        ');
        $commandes_terminees->execute([$id_client]);
        $resultat_terminees = $commandes_terminees->fetchAll();

        // Récupération des statistiques du client
        $mois_actuel = date('m');
        $annee_actuelle = date('Y');
        
        // Commandes ce mois
        $commandes_mois = $pdo->prepare('
            SELECT COUNT(*) as total 
            FROM COMMANDE 
            WHERE Id_Client = ? 
            AND MONTH(Date_Commande) = ? 
            AND YEAR(Date_Commande) = ?
        ');
        $commandes_mois->execute([$id_client, $mois_actuel, $annee_actuelle]);
        $result_commandes = $commandes_mois->fetch();
        $total_commandes_mois = $result_commandes ? $result_commandes['total'] : 0;

        // Dépenses ce mois
        $depenses_mois = $pdo->prepare('
            SELECT SUM(Montant) as total_depenses 
            FROM COMMANDE 
            WHERE Id_Client = ? 
            AND MONTH(Date_Commande) = ? 
            AND YEAR(Date_Commande) = ?
        ');
        $depenses_mois->execute([$id_client, $mois_actuel, $annee_actuelle]);
        $result_depenses = $depenses_mois->fetch();
        $total_depenses_mois = $result_depenses ? $result_depenses['total_depenses'] : 0;

        // Récupération des informations du client connecté
        $RE_profil = $pdo->prepare('
            SELECT u.*, c.* 
            FROM `UTILISATEUR` u 
            INNER JOIN `Client` c ON u.Id_Utilisateur = c.Id_Utilisateur 
            WHERE u.Id_Utilisateur = ?
        ');
        $RE_profil->execute([$_SESSION['user_id']]);
        $resultat_profil = $RE_profil->fetch();

        // Vérification si le profil existe
        $profil_existe = ($resultat_profil && is_array($resultat_profil) && count($resultat_profil) > 0);

        // Récupération des statistiques générales du client
        $stats_client = $pdo->prepare('
            SELECT 
                COUNT(*) as total_commandes,
                SUM(CASE WHEN Statut = "terminé" THEN 1 ELSE 0 END) as commandes_terminees,
                AVG(Montant) as moyenne_montant,
                SUM(Montant) as total_depenses
            FROM COMMANDE 
            WHERE Id_Client = ?
        ');
        $stats_client->execute([$id_client]);
        $resultat_stats = $stats_client->fetch();

        // Vérification si les statistiques existent
        $stats_existent = ($resultat_stats && is_array($resultat_stats) && count($resultat_stats) > 0);

        // Traitement de la nouvelle commande
        $message_commande_success = '';
        $message_commande_error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['creer_commande'])) {
            $description_colis = trim($_POST['description_colis']);
            $adresse_depart = trim($_POST['adresse_depart']);
            $adresse_arrivee = trim($_POST['adresse_arrivee']);
            $montant = trim($_POST['montant']);

            // Validation des champs
            if(empty($description_colis) || empty($adresse_depart) || empty($adresse_arrivee) || empty($montant)) {
                $message_commande_error = 'Tous les champs obligatoires doivent être remplis!';
            } elseif(!is_numeric($montant) || $montant <= 0) {
                $message_commande_error = 'Le montant doit être un nombre positif!';
            } else {
                try {
                    // Vérifier d'abord s'il existe un livreur disponible (avec Id_Livreur = 1 par défaut)
                    $verif_livreur = $pdo->prepare('SELECT Id_Livreur FROM Livreur WHERE Id_Livreur = 1 LIMIT 1');
                    $verif_livreur->execute();
                    $livreur_existe = $verif_livreur->fetch();

                    if (!$livreur_existe) {
                        // Créer un livreur par défaut si aucun n'existe
                        $creer_livreur = $pdo->prepare('
                            INSERT INTO Livreur (Nom_Livreur, Prenom_Livreur, Age, Sexe, Id_Utilisateur) 
                            VALUES ("Livreur", "Par Défaut", 30, "M", 1)
                        ');
                        $creer_livreur->execute();
                    }

                    // Vérifier s'il existe une facture par défaut (Id_Facture = 1)
                    $verif_facture = $pdo->prepare('SELECT Id_Facture FROM Facture WHERE Id_Facture = 1 LIMIT 1');
                    $verif_facture->execute();
                    $facture_existe = $verif_facture->fetch();

                    if (!$facture_existe) {
                        // Créer une facture par défaut
                        $creer_facture = $pdo->prepare('
                            INSERT INTO Facture (Date_Facture, Date_Modification, Récapitulatif) 
                            VALUES (NOW(), NOW(), NOW())
                        ');
                        $creer_facture->execute();
                    }

                    // Vérifier s'il existe un paiement par défaut (Id_Paiement = 1)
                    $verif_paiement = $pdo->prepare('SELECT Id_Paiement FROM Paiement WHERE Id_Paiement = 1 LIMIT 1');
                    $verif_paiement->execute();
                    $paiement_existe = $verif_paiement->fetch();

                    if (!$paiement_existe) {
                        // Créer un paiement par défaut
                        $creer_paiement = $pdo->prepare('
                            INSERT INTO Paiement (date_paiement, Statut_paiement, mode_paiement, montant_paie, Id_Facture) 
                            VALUES (NOW(), "en attente", "espèces", 0, 1)
                        ');
                        $creer_paiement->execute();
                    }

                    // Insertion de la nouvelle commande avec des valeurs valides pour les clés étrangères
                    $insert_commande = $pdo->prepare('
                        INSERT INTO COMMANDE 
                        (Date_Commande, Description_colis, Adresse_Depart, Adresse_Arrivee, Statut, Montant, Id_Client, Id_Livreur, Id_Paiement, Date_create_commande, Date_update_commande) 
                        VALUES (NOW(), ?, ?, ?, "en attente", ?, ?, 1, 1, NOW(), NOW())
                    ');
                    
                    $insert_commande->execute([
                        $description_colis,
                        $adresse_depart,
                        $adresse_arrivee,
                        $montant,
                        $id_client
                    ]);

                    $message_commande_success = 'Commande créée avec succès! Un livreur sera assigné prochainement.';

                    // Recharger les données pour mettre à jour l'affichage
                    $commandes_client->execute([$id_client]);
                    $resultat_commandes = $commandes_client->fetchAll();

                    $commandes_attente->execute([$id_client]);
                    $resultat_attente = $commandes_attente->fetchAll();

                    // Mettre à jour les statistiques
                    $commandes_mois->execute([$id_client, $mois_actuel, $annee_actuelle]);
                    $result_commandes = $commandes_mois->fetch();
                    $total_commandes_mois = $result_commandes ? $result_commandes['total'] : 0;

                    $depenses_mois->execute([$id_client, $mois_actuel, $annee_actuelle]);
                    $result_depenses = $depenses_mois->fetch();
                    $total_depenses_mois = $result_depenses ? $result_depenses['total_depenses'] : 0;

                } catch (Exception $e) {
                    $message_commande_error = 'Erreur lors de la création de la commande: ' . $e->getMessage();
                }
            }
        }

        // Traitement de la modification du profil
        $message_success = '';
        $message_error = '';
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['modifier'])) {
            $nom_client = trim($_POST['Nom_Client']);
            $email = trim($_POST['Email']);
            $telephone = trim($_POST['Telephone']);
            $adresse_client = trim($_POST['Adresse_Client']);
            $mot_de_passe_actuel = $_POST['Mot_de_passe'];
            $nouveau_mot_de_passe = $_POST['Nouveau'];
            $confirmer_mot_de_passe = $_POST['Nouveau_conf'];

            // Validation des champs obligatoires
            if(empty($nom_client) || empty($email) || empty($telephone) || empty($adresse_client)) {
                $message_error = 'Tous les champs obligatoires doivent être remplis!';
            } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $message_error = 'L\'adresse email n\'est pas valide!';
            } elseif(!is_numeric($telephone)) {
                $message_error = 'Le numéro de téléphone doit être numérique!';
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

                        // Mise à jour dans la table Client
                        $Modifier_client = $pdo->prepare('
                            UPDATE `Client` 
                            SET `Nom_Client` = ?, `Adresse_Client` = ? 
                            WHERE `Id_Utilisateur` = ?
                        ');
                        $Modifier_client->execute([$nom_client, $adresse_client, $_SESSION['user_id']]);

                        $pdo->commit();

                        // Mettre à jour les variables de session
                        $_SESSION['nom'] = $nom_client;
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
    <title>Tableau de bord - Client</title>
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
        .command-card {
            transition: all 0.3s ease;
            border: 1px solid #e9ecef;
        }
        .command-card:hover {
            border-color: #007bff;
            box-shadow: 0 2px 10px rgba(0,123,255,0.1);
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
        .new-order-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .alert-fixed {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1050;
            min-width: 300px;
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
                <i class="fas fa-box me-2"></i>ColisExpress - Client
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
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

    <!-- Messages d'alerte pour les commandes -->
    <?php if($message_commande_success): ?>
        <div class="alert alert-success alert-dismissible fade show alert-fixed" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $message_commande_success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if($message_commande_error): ?>
        <div class="alert alert-danger alert-dismissible fade show alert-fixed" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $message_commande_error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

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
                            <a class="nav-link" href="#" onclick="showSection('new-order')">
                                <i class="fas fa-plus-circle me-2"></i>Nouvelle commande
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('pending-orders')">
                                <i class="fas fa-clock me-2"></i>Commandes en attente
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('in-progress')">
                                <i class="fas fa-truck me-2"></i>En cours de livraison
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('order-history')">
                                <i class="fas fa-history me-2"></i>Historique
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
                                            <p class="mb-0">Bienvenue sur votre espace client ColisExpress</p>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <button class="btn btn-light" onclick="showSection('new-order')">
                                                <i class="fas fa-plus me-2"></i>Nouvelle commande
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cartes statistiques -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-primary shadow h-100 py-2" onclick="showSection('order-history')">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                Commandes ce mois
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $total_commandes_mois; ?>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-shopping-cart fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-success shadow h-100 py-2" onclick="showSection('order-history')">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                Dépenses ce mois
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo number_format($total_depenses_mois, 2) . "fcfa"; ?>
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
                            <div class="card stat-card border-left-warning shadow h-100 py-2" onclick="showSection('pending-orders')">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                En attente
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($resultat_attente); ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-info shadow h-100 py-2" onclick="showSection('in-progress')">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                En cours
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($resultat_cours); ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-truck fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Commandes récentes -->
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="card shadow mb-4">
                                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                                    <h6 class="m-0 font-weight-bold text-primary">Mes commandes récentes</h6>
                                    <button class="btn btn-sm btn-outline-primary" onclick="showSection('order-history')">
                                        Voir tout
                                    </button>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>Commande</th>
                                                    <th>Description</th>
                                                    <th>Adresse</th>
                                                    <th>Montant</th>
                                                    <th>Statut</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if($resultat_commandes && count($resultat_commandes) > 0): ?>
                                                    <?php 
                                                    $commandes_affichees = array_slice($resultat_commandes, 0, 5);
                                                    foreach($commandes_affichees as $commande): 
                                                    ?>
                                                    <tr>
                                                        <td>#<?php echo htmlspecialchars($commande['Id_Commande']); ?></td>
                                                        <td><?php echo htmlspecialchars($commande['Description_colis']); ?></td>
                                                        <td><?php echo htmlspecialchars($commande['Adresse_Arrivee']); ?></td>
                                                        <td><?php echo htmlspecialchars($commande['Montant']); ?>fcfa</td>
                                                        <td>
                                                            <?php 
                                                            $badge_class = '';
                                                            switch($commande['Statut']) {
                                                                case 'terminé': $badge_class = 'bg-success'; break;
                                                                case 'en cours': $badge_class = 'bg-warning'; break;
                                                                case 'en attente': $badge_class = 'bg-secondary'; break;
                                                                default: $badge_class = 'bg-info';
                                                            }
                                                            ?>
                                                            <span class="badge <?php echo $badge_class; ?> badge-status"><?php echo htmlspecialchars($commande['Statut']); ?></span>
                                                        </td>
                                                        <td><?php echo date('d/m/Y', strtotime($commande['Date_Commande'])); ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted">
                                                            Aucune commande pour le moment.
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
                                        <button class="btn btn-primary btn-lg" onclick="showSection('new-order')">
                                            <i class="fas fa-plus me-2"></i>
                                            Nouvelle commande
                                        </button>
                                        <button class="btn btn-info btn-lg" onclick="showSection('pending-orders')">
                                            <i class="fas fa-clock me-2"></i>
                                            Commandes en attente
                                        </button>
                                        <button class="btn btn-warning btn-lg" onclick="showSection('in-progress')">
                                            <i class="fas fa-truck me-2"></i>
                                            En cours de livraison
                                        </button>
                                        <button class="btn btn-secondary btn-lg" onclick="showSection('order-history')">
                                            <i class="fas fa-history me-2"></i>
                                            Historique complet
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Informations client -->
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
                                                echo htmlspecialchars($resultat_profil['Nom_Client']);
                                            } else {
                                                echo htmlspecialchars($_SESSION['nom']);
                                            }
                                            ?>
                                        </h5>
                                        <p class="text-muted mb-2">Client fidèle</p>
                                    </div>
                                    <div class="row text-center">
                                        <div class="col-6">
                                            <div class="border-end">
                                                <div class="h5 mb-0"><?php echo $stats_existent ? ($resultat_stats['total_commandes'] ?? 0) : 0; ?></div>
                                                <small class="text-muted">Commandes</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="h5 mb-0"><?php echo $stats_existent ? number_format($resultat_stats['total_depenses'] ?? 0, 2) : '0.00'; ?>fcfa</div>
                                            <small class="text-muted">Total dépensé</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Nouvelle commande -->
                <div id="new-order-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="text-primary"><i class="fas fa-plus-circle me-2"></i>Nouvelle commande</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card shadow">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Détails de la commande</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <div class="row">
                                            <div class="col-md-12 mb-3">
                                                <label class="form-label"><strong>Description du colis <span class="text-danger">*</span></strong></label>
                                                <textarea class="form-control" name="description_colis" rows="3" placeholder="Décrivez précisément le contenu du colis (dimensions, poids, nature des articles...)" required><?php echo isset($_POST['description_colis']) ? htmlspecialchars($_POST['description_colis']) : ''; ?></textarea>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><strong>Adresse de départ <span class="text-danger">*</span></strong></label>
                                                <input type="text" class="form-control" name="adresse_depart" value="<?php echo isset($_POST['adresse_depart']) ? htmlspecialchars($_POST['adresse_depart']) : ($profil_existe ? htmlspecialchars($resultat_profil['Adresse_Client']) : ''); ?>" placeholder="Adresse où le colis sera pris en charge" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><strong>Adresse de livraison <span class="text-danger">*</span></strong></label>
                                                <input type="text" class="form-control" name="adresse_arrivee" value="<?php echo isset($_POST['adresse_arrivee']) ? htmlspecialchars($_POST['adresse_arrivee']) : ''; ?>" placeholder="Adresse où le colis doit être livré" required>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label"><strong>Montant (€) <span class="text-danger">*</span></strong></label>
                                                <input type="number" class="form-control" name="montant" step="0.01" min="0" value="<?php echo isset($_POST['montant']) ? htmlspecialchars($_POST['montant']) : ''; ?>" placeholder="0.00" required>
                                                <small class="form-text text-muted">Montant total de la commande</small>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-12">
                                                <button type="submit" name="creer_commande" class="btn btn-success btn-lg">
                                                    <i class="fas fa-paper-plane me-2"></i>Créer la commande
                                                </button>
                                                <button type="reset" class="btn btn-outline-secondary btn-lg ms-2">
                                                    <i class="fas fa-redo me-2"></i>Réinitialiser
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card shadow mb-4">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-info-circle me-2"></i>Informations importantes</h6>
                                </div>
                                <div class="card-body">
                                    <!-- <div class="alert alert-info"> -->
                                        <h6>Instructions pour votre commande :</h6>
                                        <ul class="mb-0 ps-3">
                                            <li><strong>Description :</strong> Décrivez précisément votre colis</li>
                                            <li><strong>Adresses :</strong> Vérifiez bien les adresses de départ et livraison</li>
                                            <li><strong>Montant :</strong> Indiquez le montant réel de la commande</li>
                                            <li><strong>Statut :</strong> Votre commande sera en "en attente" jusqu'à l'assignation d'un livreur</li>
                                        </ul>
                                    <!-- </div> -->
                                    <div class="alert alert-warning">
                                        <h6><i class="fas fa-exclamation-triangle me-2"></i>Important</h6>
                                        <p class="mb-0">Un livreur sera assigné à votre commande dans les 24 heures. Vous recevrez une notification.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="card shadow">
                                <div class="card-header">
                                    <h6 class="card-title mb-0"><i class="fas fa-tags me-2"></i>Nos tarifs</h6>
                                </div>
                                <div class="card-body">
                                    <!-- <div class="alert alert-success"> -->
                                        <h6>Les tarifs de livraison :</h6>
                                        <ul class="mb-0 ps-3">
                                            <li><strong>AGONTIKON :</strong> 600</li>
                                            <li><strong>AGLA :</strong> 800</li>
                                            <li><strong>AKPAKPA :</strong> 1000</li>
                                            <li><strong>CADJEHOUN :</strong> 600</li>
                                            <li><strong>CALAVI :</strong> 1000-1500</li>
                                            <li><strong>FIDJROSSE :</strong> 1000</li>
                                            <li><strong>FIFADJI :</strong> 900</li>
                                            <li><strong>GANHI :</strong> 500</li>
                                            <li><strong>GODOMEY :</strong> 1000-1500</li>
                                            <li><strong>JERICHO :</strong> 600</li>
                                            <li><strong>MENOTIN :</strong> 1000</li>
                                            <li><strong>MISSEBO :</strong> 600</li>
                                            <li><strong>SAINTE-RITA :</strong> 500</li>
                                            <li><strong>SAINT-CECILE :</strong> 500</li>
                                            <li><strong>VEDOKO :</strong> 600</li>
                                            <li><strong>VODJE :</strong> 600</li>
                                            <li><strong>ZONGO :</strong> 500</li>
                                        </ul>
                                    <!-- </div> -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Commandes en attente -->
                <div id="pending-orders-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="text-primary"><i class="fas fa-clock me-2"></i>Commandes en attente</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Commande</th>
                                    <th>Description</th>
                                    <th>Adresse de livraison</th>
                                    <th>Montant</th>
                                    <th>Date</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($resultat_attente && count($resultat_attente) > 0): ?>
                                    <?php foreach($resultat_attente as $commande): ?>
                                        <tr>
                                            <td>#<?php echo htmlspecialchars($commande['Id_Commande']); ?></td>
                                            <td><?php echo htmlspecialchars($commande['Description_colis']); ?></td>
                                            <td><?php echo htmlspecialchars($commande['Adresse_Arrivee']); ?></td>
                                            <td><?php echo htmlspecialchars($commande['Montant']); ?>fcfa</td>
                                            <td><?php echo date('d/m/Y', strtotime($commande['Date_Commande'])); ?></td>
                                            <td><span class="badge bg-secondary badge-status"><?php echo htmlspecialchars($commande['Statut']); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            Aucune commande en attente.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Section En cours de livraison -->
                <div id="in-progress-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="text-primary"><i class="fas fa-truck me-2"></i>En cours de livraison</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Commande</th>
                                    <th>Description</th>
                                    <th>Adresse de livraison</th>
                                    <th>Montant</th>
                                    <th>Date</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($resultat_cours && count($resultat_cours) > 0): ?>
                                    <?php foreach($resultat_cours as $commande): ?>
                                        <tr>
                                            <td>#<?php echo htmlspecialchars($commande['Id_Commande']); ?></td>
                                            <td><?php echo htmlspecialchars($commande['Description_colis']); ?></td>
                                            <td><?php echo htmlspecialchars($commande['Adresse_Arrivee']); ?></td>
                                            <td><?php echo htmlspecialchars($commande['Montant']); ?>fcfa</td>
                                            <td><?php echo date('d/m/Y', strtotime($commande['Date_Commande'])); ?></td>
                                            <td><span class="badge bg-warning badge-status"><?php echo htmlspecialchars($commande['Statut']); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            Aucune commande en cours de livraison.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Section Historique -->
                <div id="order-history-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="text-primary"><i class="fas fa-history me-2"></i>Historique des commandes</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Commande</th>
                                    <th>Description</th>
                                    <th>Adresse de livraison</th>
                                    <th>Montant</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($resultat_commandes && count($resultat_commandes) > 0): ?>
                                    <?php foreach($resultat_commandes as $commande): ?>
                                        <tr>
                                            <td>#<?php echo htmlspecialchars($commande['Id_Commande']); ?></td>
                                            <td><?php echo htmlspecialchars($commande['Description_colis']); ?></td>
                                            <td><?php echo htmlspecialchars($commande['Adresse_Arrivee']); ?></td>
                                            <td><?php echo htmlspecialchars($commande['Montant']); ?>fcfa</td>
                                            <td>
                                                <?php 
                                                $badge_class = '';
                                                switch($commande['Statut']) {
                                                    case 'terminé': $badge_class = 'bg-success'; break;
                                                    case 'en cours': $badge_class = 'bg-warning'; break;
                                                    case 'en attente': $badge_class = 'bg-secondary'; break;
                                                    default: $badge_class = 'bg-info';
                                                }
                                                ?>
                                                <span class="badge <?php echo $badge_class; ?> badge-status"><?php echo htmlspecialchars($commande['Statut']); ?></span>
                                            </td>
                                            <td><?php echo date('d/m/Y', strtotime($commande['Date_Commande'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            Aucune commande dans l'historique.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Bouton nouvelle commande flottant -->
    <button class="btn btn-primary new-order-btn" onclick="showSection('new-order')" title="Nouvelle commande">
        <i class="fas fa-plus"></i>
    </button>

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
                                    echo htmlspecialchars($resultat_profil['Nom_Client']);
                                } else {
                                    echo htmlspecialchars($_SESSION['nom']);
                                }
                                ?>
                            </h5>
                            <p class="text-muted">
                                Client depuis 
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
                                <input type="text" class="form-control" name="Nom_Client" value="<?php echo $profil_existe ? htmlspecialchars($resultat_profil['Nom_Client']) : htmlspecialchars($_SESSION['nom']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><strong>Email <span class="text-danger">*</span></strong></label>
                                <input type="email" class="form-control" name="Email" value="<?php echo $profil_existe ? htmlspecialchars($resultat_profil['Email']) : htmlspecialchars($_SESSION['email'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><strong>Téléphone <span class="text-danger">*</span></strong></label>
                                <input type="tel" class="form-control" name="Telephone" value="<?php echo $profil_existe ? htmlspecialchars($resultat_profil['Telephone']) : ''; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label"><strong>Adresse <span class="text-danger">*</span></strong></label>
                                <input type="text" class="form-control" name="Adresse_Client" value="<?php echo $profil_existe ? htmlspecialchars($resultat_profil['Adresse_Client']) : ''; ?>" required>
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

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Gestion des messages d'alerte
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>
</html>