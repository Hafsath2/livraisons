
<?php 
    session_start();
    include('../includes/config.php');
    
    // Vérification que l'utilisateur est admin
    if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
        header("Location: ../login.php");
        exit();
    }

    // Récupération des statistiques générales
    // Nombre total de clients
    $clients_total = $pdo->query('SELECT COUNT(*) as total FROM Client')->fetch();
    $total_clients = $clients_total ? $clients_total['total'] : 0;

    // Nombre total de livreurs
    $livreurs_total = $pdo->query('SELECT COUNT(*) as total FROM Livreur')->fetch();
    $total_livreurs = $livreurs_total ? $livreurs_total['total'] : 0;

    // Nombre total de commandes
    $commandes_total = $pdo->query('SELECT COUNT(*) as total FROM COMMANDE')->fetch();
    $total_commandes = $commandes_total ? $commandes_total['total'] : 0;

    // Chiffre d'affaires total
    $ca_total = $pdo->query('SELECT SUM(Montant) as total FROM COMMANDE WHERE Statut = "terminé"')->fetch();
    $total_ca = $ca_total ? $ca_total['total'] : 0;

    // Statistiques du mois actuel
    $mois_actuel = date('m');
    $annee_actuelle = date('Y');

    // Commandes ce mois
    $commandes_mois = $pdo->prepare('
        SELECT COUNT(*) as total 
        FROM COMMANDE 
        WHERE MONTH(Date_Commande) = ? 
        AND YEAR(Date_Commande) = ?
    ');
    $commandes_mois->execute([$mois_actuel, $annee_actuelle]);
    $result_commandes_mois = $commandes_mois->fetch();
    $total_commandes_mois = $result_commandes_mois ? $result_commandes_mois['total'] : 0;

    // CA ce mois
    $ca_mois = $pdo->prepare('
        SELECT SUM(Montant) as total 
        FROM COMMANDE 
        WHERE MONTH(Date_Commande) = ? 
        AND YEAR(Date_Commande) = ?
        AND Statut = "terminé"
    ');
    $ca_mois->execute([$mois_actuel, $annee_actuelle]);
    $result_ca_mois = $ca_mois->fetch();
    $total_ca_mois = $result_ca_mois ? $result_ca_mois['total'] : 0;

    // Nouveaux clients ce mois
    $nouveaux_clients = $pdo->prepare('
        SELECT COUNT(*) as total 
        FROM Client c 
        INNER JOIN UTILISATEUR u ON c.Id_Utilisateur = u.Id_Utilisateur 
        WHERE MONTH(u.Date_create) = ? 
        AND YEAR(u.Date_create) = ?
    ');
    $nouveaux_clients->execute([$mois_actuel, $annee_actuelle]);
    $result_nouveaux_clients = $nouveaux_clients->fetch();
    $total_nouveaux_clients = $result_nouveaux_clients ? $result_nouveaux_clients['total'] : 0;

    // Récupération des commandes récentes
    $commandes_recentes = $pdo->query('
        SELECT c.*, cl.Nom_Client, l.Nom_Livreur, l.Prenom_Livreur 
        FROM COMMANDE c 
        LEFT JOIN Client cl ON c.Id_Client = cl.Id_Client 
        LEFT JOIN Livreur l ON c.Id_Livreur = l.Id_Livreur 
        ORDER BY c.Date_Commande DESC 
        LIMIT 10
    ')->fetchAll();

    // Récupération des commandes par statut
    $commandes_attente = $pdo->query('SELECT COUNT(*) as total FROM COMMANDE WHERE Statut = "en attente"')->fetch();
    $commandes_cours = $pdo->query('SELECT COUNT(*) as total FROM COMMANDE WHERE Statut = "en cours"')->fetch();
    $commandes_terminees = $pdo->query('SELECT COUNT(*) as total FROM COMMANDE WHERE Statut = "terminé"')->fetch();

    // Récupération des meilleurs livreurs
    $meilleurs_livreurs = $pdo->query('
        SELECT l.Nom_Livreur, l.Prenom_Livreur, COUNT(c.Id_Commande) as nb_livraisons, 
               SUM(c.Montant) as total_ca 
        FROM Livreur l 
        LEFT JOIN COMMANDE c ON l.Id_Livreur = c.Id_Livreur AND c.Statut = "terminé" 
        GROUP BY l.Id_Livreur 
        ORDER BY nb_livraisons DESC 
        LIMIT 5
    ')->fetchAll();

    // Récupération des clients actifs
    $clients_actifs = $pdo->query('
        SELECT c.*, u.Email, u.Telephone, COUNT(co.Id_Commande) as nb_commandes, 
               SUM(co.Montant) as total_depense 
        FROM Client c 
        INNER JOIN UTILISATEUR u ON c.Id_Utilisateur = u.Id_Utilisateur
        LEFT JOIN COMMANDE co ON c.Id_Client = co.Id_Client 
        GROUP BY c.Id_Client 
        ORDER BY nb_commandes DESC 
        LIMIT 5
    ')->fetchAll();

    // Récupération de tous les livreurs pour les selects
    $tous_livreurs = $pdo->query('SELECT * FROM Livreur')->fetchAll();

    // Récupération de tous les clients détaillés
    $tous_clients_details = $pdo->query('
        SELECT c.*, u.Email, u.Telephone, u.Date_create,
               COUNT(co.Id_Commande) as nb_commandes,
               SUM(co.Montant) as total_depense
        FROM Client c 
        INNER JOIN UTILISATEUR u ON c.Id_Utilisateur = u.Id_Utilisateur
        LEFT JOIN COMMANDE co ON c.Id_Client = co.Id_Client 
        GROUP BY c.Id_Client 
        ORDER BY c.Nom_Client
    ')->fetchAll();

    // Récupération de toutes les commandes pour la gestion
    $toutes_commandes = $pdo->query('
        SELECT c.*, cl.Nom_Client, l.Nom_Livreur, l.Prenom_Livreur 
        FROM COMMANDE c 
        LEFT JOIN Client cl ON c.Id_Client = cl.Id_Client 
        LEFT JOIN Livreur l ON c.Id_Livreur = l.Id_Livreur 
        ORDER BY c.Date_Commande DESC
    ')->fetchAll();

    // Récupération de tous les livreurs détaillés
    $tous_livreurs_details = $pdo->query('
        SELECT l.*, u.Email, u.Telephone 
        FROM Livreur l 
        INNER JOIN UTILISATEUR u ON l.Id_Utilisateur = u.Id_Utilisateur
    ')->fetchAll();

    // Traitement des actions admin
    $message_success = '';
    $message_error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Ajout d'un livreur
        if (isset($_POST['ajouter_livreur'])) {
            $nom_livreur = trim($_POST['nom_livreur']);
            $prenom_livreur = trim($_POST['prenom_livreur']);
            $email = trim($_POST['email']);
            $telephone = trim($_POST['telephone']);
            $age = trim($_POST['age']);
            $sexe = trim($_POST['sexe']);
            $mot_de_passe = trim($_POST['mot_de_passe']);

            if(empty($nom_livreur) || empty($prenom_livreur) || empty($email) || empty($telephone) || empty($age) || empty($sexe) || empty($mot_de_passe)) {
                $message_error = 'Tous les champs sont obligatoires!';
            } else {
                try {
                    $pdo->beginTransaction();

                    // Vérifier si l'email existe déjà
                    $verif_email = $pdo->prepare('SELECT Id_Utilisateur FROM UTILISATEUR WHERE Email = ?');
                    $verif_email->execute([$email]);
                    if($verif_email->fetch()) {
                        $message_error = 'Cet email est déjà utilisé!';
                    } else {
                        // Création de l'utilisateur
                        $insert_utilisateur = $pdo->prepare('
                            INSERT INTO UTILISATEUR (Email, Mot_de_passe, Telephone, Role, Date_create, Date_update) 
                            VALUES (?, ?, ?, "livreur", NOW(), NOW())
                        ');
                        $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                        $insert_utilisateur->execute([$email, $mot_de_passe_hash, $telephone]);
                        $id_utilisateur = $pdo->lastInsertId();

                        // Création du livreur
                        $insert_livreur = $pdo->prepare('
                            INSERT INTO Livreur (Nom_Livreur, Prenom_Livreur, Age, Sexe, Id_Utilisateur) 
                            VALUES (?, ?, ?, ?, ?)
                        ');
                        $insert_livreur->execute([$nom_livreur, $prenom_livreur, $age, $sexe, $id_utilisateur]);

                        $pdo->commit();
                        $message_success = 'Livreur ajouté avec succès!';

                        // Recharger les données
                        $tous_livreurs = $pdo->query('SELECT * FROM Livreur')->fetchAll();
                        $tous_livreurs_details = $pdo->query('
                            SELECT l.*, u.Email, u.Telephone 
                            FROM Livreur l 
                            INNER JOIN UTILISATEUR u ON l.Id_Utilisateur = u.Id_Utilisateur
                        ')->fetchAll();
                    }

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message_error = 'Erreur lors de l\'ajout du livreur: ' . $e->getMessage();
                }
            }
        }

        // Modification d'un livreur
        if (isset($_POST['modifier_livreur'])) {
            $id_livreur = $_POST['id_livreur'];
            $nom_livreur = trim($_POST['nom_livreur']);
            $prenom_livreur = trim($_POST['prenom_livreur']);
            $email = trim($_POST['email']);
            $telephone = trim($_POST['telephone']);
            $age = trim($_POST['age']);
            $sexe = trim($_POST['sexe']);

            if(empty($nom_livreur) || empty($prenom_livreur) || empty($email) || empty($telephone) || empty($age) || empty($sexe)) {
                $message_error = 'Tous les champs sont obligatoires!';
            } else {
                try {
                    $pdo->beginTransaction();

                    // Récupérer l'Id_Utilisateur du livreur
                    $get_user_id = $pdo->prepare('SELECT Id_Utilisateur FROM Livreur WHERE Id_Livreur = ?');
                    $get_user_id->execute([$id_livreur]);
                    $livreur_data = $get_user_id->fetch();
                    
                    if($livreur_data) {
                        $id_utilisateur = $livreur_data['Id_Utilisateur'];

                        // Mise à jour de l'utilisateur
                        $update_utilisateur = $pdo->prepare('
                            UPDATE UTILISATEUR 
                            SET Email = ?, Telephone = ?, Date_update = NOW() 
                            WHERE Id_Utilisateur = ?
                        ');
                        $update_utilisateur->execute([$email, $telephone, $id_utilisateur]);

                        // Mise à jour du livreur
                        $update_livreur = $pdo->prepare('
                            UPDATE Livreur 
                            SET Nom_Livreur = ?, Prenom_Livreur = ?, Age = ?, Sexe = ? 
                            WHERE Id_Livreur = ?
                        ');
                        $update_livreur->execute([$nom_livreur, $prenom_livreur, $age, $sexe, $id_livreur]);

                        $pdo->commit();
                        $message_success = 'Livreur modifié avec succès!';

                        // Recharger les données
                        $tous_livreurs = $pdo->query('SELECT * FROM Livreur')->fetchAll();
                        $tous_livreurs_details = $pdo->query('
                            SELECT l.*, u.Email, u.Telephone 
                            FROM Livreur l 
                            INNER JOIN UTILISATEUR u ON l.Id_Utilisateur = u.Id_Utilisateur
                        ')->fetchAll();
                    } else {
                        $message_error = 'Livreur non trouvé!';
                    }

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message_error = 'Erreur lors de la modification du livreur: ' . $e->getMessage();
                }
            }
        }

        // Suppression d'un livreur
        if (isset($_POST['supprimer_livreur'])) {
            $id_livreur = $_POST['id_livreur'];

            try {
                $pdo->beginTransaction();

                // Récupérer l'Id_Utilisateur du livreur
                $get_user_id = $pdo->prepare('SELECT Id_Utilisateur FROM Livreur WHERE Id_Livreur = ?');
                $get_user_id->execute([$id_livreur]);
                $livreur_data = $get_user_id->fetch();
                
                if($livreur_data) {
                    $id_utilisateur = $livreur_data['Id_Utilisateur'];

                    // Vérifier si le livreur a des commandes en cours
                    $commandes_livreur = $pdo->prepare('SELECT COUNT(*) as total FROM COMMANDE WHERE Id_Livreur = ? AND Statut = "en cours"');
                    $commandes_livreur->execute([$id_livreur]);
                    $nb_commandes = $commandes_livreur->fetch()['total'];

                    if($nb_commandes > 0) {
                        $message_error = 'Impossible de supprimer ce livreur: il a des commandes en cours!';
                    } else {
                        // Supprimer le livreur
                        $delete_livreur = $pdo->prepare('DELETE FROM Livreur WHERE Id_Livreur = ?');
                        $delete_livreur->execute([$id_livreur]);

                        // Supprimer l'utilisateur
                        $delete_utilisateur = $pdo->prepare('DELETE FROM UTILISATEUR WHERE Id_Utilisateur = ?');
                        $delete_utilisateur->execute([$id_utilisateur]);

                        $pdo->commit();
                        $message_success = 'Livreur supprimé avec succès!';

                        // Recharger les données
                        $tous_livreurs = $pdo->query('SELECT * FROM Livreur')->fetchAll();
                        $tous_livreurs_details = $pdo->query('
                            SELECT l.*, u.Email, u.Telephone 
                            FROM Livreur l 
                            INNER JOIN UTILISATEUR u ON l.Id_Utilisateur = u.Id_Utilisateur
                        ')->fetchAll();
                    }
                } else {
                    $message_error = 'Livreur non trouvé!';
                }

            } catch (Exception $e) {
                $pdo->rollBack();
                $message_error = 'Erreur lors de la suppression du livreur: ' . $e->getMessage();
            }
        }

        // Modification d'un client
        if (isset($_POST['modifier_client'])) {
            $id_client = $_POST['id_client'];
            $nom_client = trim($_POST['nom_client']);
            $email = trim($_POST['email']);
            $telephone = trim($_POST['telephone']);
            $adresse_client = trim($_POST['adresse_client']);

            if(empty($nom_client) || empty($email) || empty($telephone) || empty($adresse_client)) {
                $message_error = 'Tous les champs sont obligatoires!';
            } else {
                try {
                    $pdo->beginTransaction();

                    // Récupérer l'Id_Utilisateur du client
                    $get_user_id = $pdo->prepare('SELECT Id_Utilisateur FROM Client WHERE Id_Client = ?');
                    $get_user_id->execute([$id_client]);
                    $client_data = $get_user_id->fetch();
                    
                    if($client_data) {
                        $id_utilisateur = $client_data['Id_Utilisateur'];

                        // Mise à jour de l'utilisateur
                        $update_utilisateur = $pdo->prepare('
                            UPDATE UTILISATEUR 
                            SET Email = ?, Telephone = ?, Date_update = NOW() 
                            WHERE Id_Utilisateur = ?
                        ');
                        $update_utilisateur->execute([$email, $telephone, $id_utilisateur]);

                        // Mise à jour du client
                        $update_client = $pdo->prepare('
                            UPDATE Client 
                            SET Nom_Client = ?, Adresse_Client = ? 
                            WHERE Id_Client = ?
                        ');
                        $update_client->execute([$nom_client, $adresse_client, $id_client]);

                        $pdo->commit();
                        $message_success = 'Client modifié avec succès!';

                        // Recharger les données
                        $tous_clients_details = $pdo->query('
                            SELECT c.*, u.Email, u.Telephone, u.Date_create,
                                   COUNT(co.Id_Commande) as nb_commandes,
                                   SUM(co.Montant) as total_depense
                            FROM Client c 
                            INNER JOIN UTILISATEUR u ON c.Id_Utilisateur = u.Id_Utilisateur
                            LEFT JOIN COMMANDE co ON c.Id_Client = co.Id_Client 
                            GROUP BY c.Id_Client 
                            ORDER BY c.Nom_Client
                        ')->fetchAll();
                    } else {
                        $message_error = 'Client non trouvé!';
                    }

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $message_error = 'Erreur lors de la modification du client: ' . $e->getMessage();
                }
            }
        }

        // Suppression d'un client
        if (isset($_POST['supprimer_client'])) {
            $id_client = $_POST['id_client'];

            try {
                $pdo->beginTransaction();

                // Récupérer l'Id_Utilisateur du client
                $get_user_id = $pdo->prepare('SELECT Id_Utilisateur FROM Client WHERE Id_Client = ?');
                $get_user_id->execute([$id_client]);
                $client_data = $get_user_id->fetch();
                
                if($client_data) {
                    $id_utilisateur = $client_data['Id_Utilisateur'];

                    // Vérifier si le client a des commandes
                    $commandes_client = $pdo->prepare('SELECT COUNT(*) as total FROM COMMANDE WHERE Id_Client = ?');
                    $commandes_client->execute([$id_client]);
                    $nb_commandes = $commandes_client->fetch()['total'];

                    if($nb_commandes > 0) {
                        $message_error = 'Impossible de supprimer ce client: il a des commandes associées!';
                    } else {
                        // Supprimer le client
                        $delete_client = $pdo->prepare('DELETE FROM Client WHERE Id_Client = ?');
                        $delete_client->execute([$id_client]);

                        // Supprimer l'utilisateur
                        $delete_utilisateur = $pdo->prepare('DELETE FROM UTILISATEUR WHERE Id_Utilisateur = ?');
                        $delete_utilisateur->execute([$id_utilisateur]);

                        $pdo->commit();
                        $message_success = 'Client supprimé avec succès!';

                        // Recharger les données
                        $tous_clients_details = $pdo->query('
                            SELECT c.*, u.Email, u.Telephone, u.Date_create,
                                   COUNT(co.Id_Commande) as nb_commandes,
                                   SUM(co.Montant) as total_depense
                            FROM Client c 
                            INNER JOIN UTILISATEUR u ON c.Id_Utilisateur = u.Id_Utilisateur
                            LEFT JOIN COMMANDE co ON c.Id_Client = co.Id_Client 
                            GROUP BY c.Id_Client 
                            ORDER BY c.Nom_Client
                        ')->fetchAll();
                    }
                } else {
                    $message_error = 'Client non trouvé!';
                }

            } catch (Exception $e) {
                $pdo->rollBack();
                $message_error = 'Erreur lors de la suppression du client: ' . $e->getMessage();
            }
        }

        // Modification d'une commande
        if (isset($_POST['modifier_commande'])) {
            $id_commande = $_POST['id_commande'];
            $statut = $_POST['statut'];
            $id_livreur = $_POST['id_livreur'];

            try {
                $update_commande = $pdo->prepare('
                    UPDATE COMMANDE 
                    SET Statut = ?, Id_Livreur = ?, Date_update_commande = NOW() 
                    WHERE Id_Commande = ?
                ');
                $update_commande->execute([$statut, $id_livreur, $id_commande]);
                $message_success = 'Commande mise à jour avec succès!';

                // Recharger les données
                $commandes_recentes = $pdo->query('
                    SELECT c.*, cl.Nom_Client, l.Nom_Livreur, l.Prenom_Livreur 
                    FROM COMMANDE c 
                    LEFT JOIN Client cl ON c.Id_Client = cl.Id_Client 
                    LEFT JOIN Livreur l ON c.Id_Livreur = l.Id_Livreur 
                    ORDER BY c.Date_Commande DESC 
                    LIMIT 10
                ')->fetchAll();

                $toutes_commandes = $pdo->query('
                    SELECT c.*, cl.Nom_Client, l.Nom_Livreur, l.Prenom_Livreur 
                    FROM COMMANDE c 
                    LEFT JOIN Client cl ON c.Id_Client = cl.Id_Client 
                    LEFT JOIN Livreur l ON c.Id_Livreur = l.Id_Livreur 
                    ORDER BY c.Date_Commande DESC
                ')->fetchAll();

            } catch (Exception $e) {
                $message_error = 'Erreur lors de la mise à jour de la commande: ' . $e->getMessage();
            }
        }
    }
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Administrateur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar {
            background: linear-gradient(180deg, #2c3e50 0%, #1a252f 100%);
            min-height: 100vh;
            color: white;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            z-index: 1000;
            overflow-y: auto;
            transition: all 0.3s;
        }
        
        .sidebar.collapsed {
            transform: translateX(-100%);
        }
        
        .sidebar .nav-link {
            color: #ecf0f1;
            padding: 12px 20px;
            margin: 2px 0;
            border-radius: 5px;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: #fff;
            background: rgba(231, 76, 60, 0.8);
            transform: translateX(5px);
        }
        .stat-card {
            border-left: 4px solid;
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 600;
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
        .admin-header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }
        .progress {
            height: 8px;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(231, 76, 60, 0.1);
        }
        .alert-fixed {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1050;
            min-width: 300px;
            max-width: 90vw;
        }
        
        /* Responsive styles */
        @media (max-width: 991.98px) {
            .sidebar {
                width: 250px;
            }
            
            .sidebar:not(.show) {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0 !important;
                width: 100%;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .table td, .table th {
                padding: 0.5rem;
            }
            
            .btn-sm {
                padding: 0.25rem 0.5rem;
                font-size: 0.8rem;
            }
            
            .modal-dialog {
                margin: 1rem;
            }
            
            .dropdown-menu {
                position: absolute;
                right: 0;
                left: auto;
                min-width: 200px;
            }
        }
        
        @media (max-width: 768px) {
            .stat-card .h5 {
                font-size: 1.25rem;
            }
            
            .stat-card .text-xs {
                font-size: 0.75rem;
            }
            
            .card-header h6 {
                font-size: 1rem;
            }
            
            .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .btn-group-vertical {
                display: flex;
                flex-direction: column;
            }
            
            .btn-group-vertical .btn {
                margin-bottom: 0.25rem;
                width: 100%;
            }
            
            .d-flex {
                flex-direction: column;
            }
            
            .d-flex .me-2 {
                margin-right: 0 !important;
                margin-bottom: 0.5rem;
            }
            
            .alert-fixed {
                left: 10px;
                right: 10px;
                min-width: auto;
            }
        }
        
        @media (max-width: 576px) {
            .container-fluid {
                padding-left: 10px;
                padding-right: 10px;
            }
            
            .px-md-4 {
                padding-left: 15px !important;
                padding-right: 15px !important;
            }
            
            .py-4 {
                padding-top: 1rem !important;
                padding-bottom: 1rem !important;
            }
            
            .modal-dialog {
                margin: 0.5rem;
            }
            
            .modal-content {
                padding: 10px;
            }
            
            .navbar-brand {
                font-size: 1rem;
            }
            
            h3 {
                font-size: 1.5rem;
            }
            
            h5 {
                font-size: 1.25rem;
            }
            
            .btn {
                padding: 0.375rem 0.75rem;
                font-size: 0.875rem;
            }
        }
        
        @media (max-width: 360px) {
            .navbar-brand span {
                display: none;
            }
            
            .navbar-brand i {
                margin-right: 0 !important;
            }
            
            .badge {
                font-size: 0.7em;
                padding: 0.3em 0.6em;
            }
        }
        
        .main-content {
            margin-left: 250px;
            transition: all 0.3s;
            width: calc(100% - 250px);
        }
        
        .main-content.expanded {
            margin-left: 0;
            width: 100%;
        }
        
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 999;
            background: rgba(231, 76, 60, 0.9);
            border: none;
            border-radius: 5px;
            color: white;
            padding: 8px 12px;
            cursor: pointer;
        }
        
        @media (max-width: 991.98px) {
            .sidebar-toggle {
                display: block;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
        }
        
        .dropdown-menu-end {
            right: 0;
            left: auto;
        }
        
        .mobile-actions {
            display: none;
        }
        
        @media (max-width: 768px) {
            .desktop-actions {
                display: none;
            }
            
            .mobile-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
                margin-top: 10px;
            }
            
            .mobile-actions .btn {
                flex: 1;
                min-width: 80px;
                margin: 2px;
            }
        }
        
        /* Optimisation des tables pour mobile */
        .table-responsive-sm {
            min-height: 300px;
        }
        
        .table-sm td, .table-sm th {
            padding: 0.3rem;
        }
        
        /* Amélioration du dropdown profile */
        .dropdown-menu {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            border: none;
        }
        
        .dropdown-item {
            padding: 0.5rem 1rem;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
        }
        
        /* Style pour les petits écrans */
        .mobile-hidden {
            display: table-cell;
        }
        
        @media (max-width: 768px) {
            .mobile-hidden {
                display: none;
            }
        }
        
        .mobile-visible {
            display: none;
        }
        
        @media (max-width: 768px) {
            .mobile-visible {
                display: table-cell;
            }
        }
    </style>
</head>
<body>
    <!-- Bouton toggle sidebar pour mobile -->
    <button class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark admin-header sticky-top">
        <div class="container-fluid">
            <button class="navbar-toggler d-lg-none me-2" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <a class="navbar-brand" href="#">
                <i class="fas fa-crown me-2"></i><span>ColisExpress - Admin</span>
            </a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" data-bs-display="static">
                            <i class="fas fa-user-shield me-2"></i>
                            <span class="d-none d-sm-inline"><?php echo htmlspecialchars($_SESSION['prenom'] . " " . $_SESSION['nom']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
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

    <!-- Messages d'alerte -->
    <?php if($message_success): ?>
        <div class="alert alert-success alert-dismissible fade show alert-fixed" role="alert">
            <i class="fas fa-check-circle me-2"></i><?php echo $message_success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if($message_error): ?>
        <div class="alert alert-danger alert-dismissible fade show alert-fixed" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?php echo $message_error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2 sidebar d-lg-block" id="sidebarMenu">
                <div class="position-sticky pt-3">
                    <div class="sidebar-header d-flex justify-content-between align-items-center px-3 pb-3 mb-3 border-bottom">
                        <h5 class="mb-0">Menu Admin</h5>
                        <button class="btn btn-sm btn-outline-light d-lg-none" id="closeSidebar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#" onclick="showSection('dashboard')">
                                <i class="fas fa-tachometer-alt me-2"></i>Tableau de bord
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('gestion-commandes')">
                                <i class="fas fa-shopping-cart me-2"></i>Gestion Commandes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('gestion-livreurs')">
                                <i class="fas fa-motorcycle me-2"></i>Gestion Livreurs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('gestion-clients')">
                                <i class="fas fa-users me-2"></i>Gestion Clients
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('statistiques')">
                                <i class="fas fa-chart-bar me-2"></i>Statistiques
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSection('rapports')">
                                <i class="fas fa-file-alt me-2"></i>Rapports
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Contenu principal -->
            <main class="col-lg-10 main-content px-lg-4 py-4">
                <!-- Section Tableau de bord (par défaut) -->
                <div id="dashboard-section" class="section-content active-section">
                    <!-- En-tête avec statistiques -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card admin-header text-white">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <h2>Bonjour, Administrateur!</h2>
                                            <p class="mb-0">Vue d'ensemble de la plateforme ColisExpress</p>
                                        </div>
                                        <div class="col-md-4 text-md-end mt-2 mt-md-0">
                                            <small>Mise à jour: <?php echo date('d/m/Y H:i'); ?></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cartes statistiques principales -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                Total Clients
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $total_clients; ?>
                                            </div>
                                            <div class="mt-2 mb-0 text-muted text-xs">
                                                <span class="text-success me-2"><?php echo $total_nouveaux_clients; ?> nouveaux ce mois</span>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-users fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stat-card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                Total Livreurs
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $total_livreurs; ?>
                                            </div>
                                            <div class="mt-2 mb-0 text-muted text-xs">
                                                <span class="text-info">5 actifs</span>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-motorcycle fa-2x text-gray-300"></i>
                                        </div>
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
                                                Commandes
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo $total_commandes; ?>
                                            </div>
                                            <div class="mt-2 mb-0 text-muted text-xs">
                                                <span class="text-success me-2"><?php echo $total_commandes_mois; ?> ce mois</span>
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
                            <div class="card stat-card border-left-warning shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                Chiffre d'Affaires
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                <?php echo number_format($total_ca, 2); ?> fcfa
                                            </div>
                                            <div class="mt-2 mb-0 text-muted text-xs">
                                                <span class="text-success me-2"><?php echo number_format($total_ca_mois, 2); ?> fcfa ce mois</span>
                                            </div>
                                        </div>
                                        <!-- <div class="col-auto">
                                            <i class="fas fa-euro-sign fa-2x text-gray-300"></i>
                                        </div> -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Statistiques des commandes -->
                    <div class="row mb-4">
                        <div class="col-xl-8 col-md-7 mb-4">
                            <div class="card shadow">
                                <div class="card-header">
                                    <h6 class="m-0 font-weight-bold text-primary">Commandes récentes</h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive table-responsive-sm">
                                        <table class="table table-bordered table-hover">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th class="mobile-hidden">Client</th>
                                                    <th class="mobile-hidden">Livreur</th>
                                                    <th>Montant</th>
                                                    <th>Statut</th>
                                                    <th class="mobile-hidden">Date</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if($commandes_recentes && count($commandes_recentes) > 0): ?>
                                                    <?php foreach($commandes_recentes as $commande): ?>
                                                    <tr>
                                                        <td>#<?php echo htmlspecialchars($commande['Id_Commande']); ?></td>
                                                        <td class="mobile-hidden"><?php echo htmlspecialchars($commande['Nom_Client']); ?></td>
                                                        <td class="mobile-hidden">
                                                            <?php 
                                                            if($commande['Nom_Livreur']) {
                                                                echo htmlspecialchars($commande['Prenom_Livreur'] . ' ' . $commande['Nom_Livreur']);
                                                            } else {
                                                                echo '<span class="text-muted">Non assigné</span>';
                                                            }
                                                            ?>
                                                        </td>
                                                        <td><?php echo htmlspecialchars($commande['Montant']); ?> fcfa</td>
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
                                                        <td class="mobile-hidden"><?php echo date('d/m/Y', strtotime($commande['Date_Commande'])); ?></td>
                                                        <td>
                                                            <div class="desktop-actions">
                                                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editCommandeModal" onclick="setEditCommande(<?php echo $commande['Id_Commande']; ?>, '<?php echo $commande['Statut']; ?>', <?php echo $commande['Id_Livreur'] ?: 'null'; ?>)">
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                            </div>
                                                            <div class="mobile-actions">
                                                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editCommandeModal" onclick="setEditCommande(<?php echo $commande['Id_Commande']; ?>, '<?php echo $commande['Statut']; ?>', <?php echo $commande['Id_Livreur'] ?: 'null'; ?>)">
                                                                    <i class="fas fa-edit"></i> Modifier
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="7" class="text-center text-muted">
                                                            Aucune commande récente.
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-4 col-md-5">
                            <!-- Statut des commandes -->
                            <div class="card shadow mb-4">
                                <div class="card-header">
                                    <h6 class="m-0 font-weight-bold text-primary">Statut des Commandes</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>En attente</span>
                                            <span><?php echo $commandes_attente['total']; ?></span>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-secondary" style="width: <?php echo $total_commandes > 0 ? ($commandes_attente['total'] / $total_commandes * 100) : 0; ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>En cours</span>
                                            <span><?php echo $commandes_cours['total']; ?></span>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-warning" style="width: <?php echo $total_commandes > 0 ? ($commandes_cours['total'] / $total_commandes * 100) : 0; ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span>Terminées</span>
                                            <span><?php echo $commandes_terminees['total']; ?></span>
                                        </div>
                                        <div class="progress">
                                            <div class="progress-bar bg-success" style="width: <?php echo $total_commandes > 0 ? ($commandes_terminees['total'] / $total_commandes * 100) : 0; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Meilleurs livreurs -->
                            <div class="card shadow">
                                <div class="card-header">
                                    <h6 class="m-0 font-weight-bold text-primary">Top Livreurs</h6>
                                </div>
                                <div class="card-body">
                                    <?php if($meilleurs_livreurs && count($meilleurs_livreurs) > 0): ?>
                                        <?php foreach($meilleurs_livreurs as $index => $livreur): ?>
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="flex-shrink-0">
                                                <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                    <span class="text-white fw-bold"><?php echo $index + 1; ?></span>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1 ms-3">
                                                <h6 class="mb-0"><?php echo htmlspecialchars($livreur['Prenom_Livreur'] . ' ' . $livreur['Nom_Livreur']); ?></h6>
                                                <small class="text-muted"><?php echo $livreur['nb_livraisons']; ?> livraisons</small>
                                            </div>
                                            <div class="flex-shrink-0">
                                                <span class="fw-bold text-success"><?php echo number_format($livreur['total_ca'] ?? 0, 2); ?> fcfa</span>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="text-muted text-center">Aucun livreur actif</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Gestion des commandes -->
                <div id="gestion-commandes-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-column flex-md-row">
                        <h3 class="text-primary mb-3 mb-md-0"><i class="fas fa-shopping-cart me-2"></i>Gestion des Commandes</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="card shadow">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Toutes les commandes</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive table-responsive-sm">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th class="mobile-hidden">Client</th>
                                            <th class="mobile-hidden">Description</th>
                                            <th>Montant</th>
                                            <th>Statut</th>
                                            <th class="mobile-hidden">Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($toutes_commandes && count($toutes_commandes) > 0): ?>
                                            <?php foreach($toutes_commandes as $commande): ?>
                                                <tr>
                                                    <td>#<?php echo htmlspecialchars($commande['Id_Commande']); ?></td>
                                                    <td class="mobile-hidden"><?php echo htmlspecialchars($commande['Nom_Client']); ?></td>
                                                    <td class="mobile-hidden"><?php echo htmlspecialchars($commande['Description_colis']); ?></td>
                                                    <td><?php echo htmlspecialchars($commande['Montant']); ?> fcfa</td>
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
                                                    <td class="mobile-hidden"><?php echo date('d/m/Y', strtotime($commande['Date_Commande'])); ?></td>
                                                    <td>
                                                        <div class="desktop-actions">
                                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editCommandeModal" onclick="setEditCommande(<?php echo $commande['Id_Commande']; ?>, '<?php echo $commande['Statut']; ?>', <?php echo $commande['Id_Livreur'] ?: 'null'; ?>)">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                        </div>
                                                        <div class="mobile-actions">
                                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editCommandeModal" onclick="setEditCommande(<?php echo $commande['Id_Commande']; ?>, '<?php echo $commande['Statut']; ?>', <?php echo $commande['Id_Livreur'] ?: 'null'; ?>)">
                                                                <i class="fas fa-edit"></i> Modifier
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center text-muted">
                                                    Aucune commande dans le système.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Gestion des livreurs -->
                <div id="gestion-livreurs-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-column flex-md-row">
                        <h3 class="text-primary mb-3 mb-md-0"><i class="fas fa-motorcycle me-2"></i>Gestion des Livreurs</h3>
                        <div>
                            <button class="btn btn-outline-primary me-2 mb-2 mb-md-0" onclick="showSection('dashboard')">
                                <i class="fas fa-arrow-left me-2"></i>Retour
                            </button>
                            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addLivreurModal">
                                <i class="fas fa-plus me-2"></i>Ajouter un livreur
                            </button>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card shadow">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Liste des livreurs</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive table-responsive-sm">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Nom</th>
                                                    <th class="mobile-hidden">Prénom</th>
                                                    <th class="mobile-hidden">Email</th>
                                                    <th>Téléphone</th>
                                                    <th class="mobile-hidden">Âge</th>
                                                    <th class="mobile-hidden">Sexe</th>
                                                    <th>Statut</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if($tous_livreurs_details && count($tous_livreurs_details) > 0): ?>
                                                    <?php foreach($tous_livreurs_details as $livreur): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($livreur['Id_Livreur']); ?></td>
                                                            <td><?php echo htmlspecialchars($livreur['Nom_Livreur']); ?></td>
                                                            <td class="mobile-hidden"><?php echo htmlspecialchars($livreur['Prenom_Livreur']); ?></td>
                                                            <td class="mobile-hidden"><?php echo htmlspecialchars($livreur['Email']); ?></td>
                                                            <td><?php echo htmlspecialchars($livreur['Telephone']); ?></td>
                                                            <td class="mobile-hidden"><?php echo htmlspecialchars($livreur['Age']); ?></td>
                                                            <td class="mobile-hidden"><?php echo htmlspecialchars($livreur['Sexe']); ?></td>
                                                            <td>
                                                                <?php 
                                                                // Compter les commandes en cours du livreur
                                                                $commandes_livreur = $pdo->prepare('SELECT COUNT(*) as total FROM COMMANDE WHERE Id_Livreur = ? AND Statut = "en cours"');
                                                                $commandes_livreur->execute([$livreur['Id_Livreur']]);
                                                                $nb_commandes = $commandes_livreur->fetch()['total'];
                                                                ?>
                                                                <span class="badge <?php echo $nb_commandes > 0 ? 'bg-success' : 'bg-secondary'; ?> badge-status">
                                                                    <?php echo $nb_commandes > 0 ? 'Actif' : 'Inactif'; ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <div class="desktop-actions">
                                                                    <button class="btn btn-sm btn-warning me-1" data-bs-toggle="modal" data-bs-target="#editLivreurModal" 
                                                                            onclick="setEditLivreur(
                                                                                <?php echo $livreur['Id_Livreur']; ?>,
                                                                                '<?php echo $livreur['Nom_Livreur']; ?>',
                                                                                '<?php echo $livreur['Prenom_Livreur']; ?>',
                                                                                '<?php echo $livreur['Email']; ?>',
                                                                                '<?php echo $livreur['Telephone']; ?>',
                                                                                <?php echo $livreur['Age']; ?>,
                                                                                '<?php echo $livreur['Sexe']; ?>'
                                                                            )">
                                                                        <i class="fas fa-edit"></i>
                                                                    </button>
                                                                    <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteLivreurModal" 
                                                                            onclick="setDeleteLivreur(<?php echo $livreur['Id_Livreur']; ?>, '<?php echo $livreur['Prenom_Livreur'] . ' ' . $livreur['Nom_Livreur']; ?>')">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </div>
                                                                <div class="mobile-actions">
                                                                    <button class="btn btn-sm btn-warning mb-1" data-bs-toggle="modal" data-bs-target="#editLivreurModal" 
                                                                            onclick="setEditLivreur(
                                                                                <?php echo $livreur['Id_Livreur']; ?>,
                                                                                '<?php echo $livreur['Nom_Livreur']; ?>',
                                                                                '<?php echo $livreur['Prenom_Livreur']; ?>',
                                                                                '<?php echo $livreur['Email']; ?>',
                                                                                '<?php echo $livreur['Telephone']; ?>',
                                                                                <?php echo $livreur['Age']; ?>,
                                                                                '<?php echo $livreur['Sexe']; ?>'
                                                                            )">
                                                                        <i class="fas fa-edit"></i> Modifier
                                                                    </button>
                                                                    <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteLivreurModal" 
                                                                            onclick="setDeleteLivreur(<?php echo $livreur['Id_Livreur']; ?>, '<?php echo $livreur['Prenom_Livreur'] . ' ' . $livreur['Nom_Livreur']; ?>')">
                                                                        <i class="fas fa-trash"></i> Supprimer
                                                                    </button>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="9" class="text-center text-muted">
                                                            Aucun livreur enregistré.
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Gestion des clients -->
                <div id="gestion-clients-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-column flex-md-row">
                        <h3 class="text-primary mb-3 mb-md-0"><i class="fas fa-users me-2"></i>Gestion des Clients</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="card shadow">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Liste des clients</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive table-responsive-sm">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nom</th>
                                            <th class="mobile-hidden">Email</th>
                                            <th>Téléphone</th>
                                            <th class="mobile-hidden">Commandes</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if($tous_clients_details && count($tous_clients_details) > 0): ?>
                                            <?php foreach($tous_clients_details as $client): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($client['Id_Client']); ?></td>
                                                    <td><?php echo htmlspecialchars($client['Nom_Client']); ?></td>
                                                    <td class="mobile-hidden"><?php echo htmlspecialchars($client['Email']); ?></td>
                                                    <td><?php echo htmlspecialchars($client['Telephone']); ?></td>
                                                    <td class="mobile-hidden"><?php echo htmlspecialchars($client['nb_commandes']); ?></td>
                                                    <td>
                                                        <div class="desktop-actions">
                                                            <button class="btn btn-sm btn-info me-1" data-bs-toggle="modal" data-bs-target="#viewClientModal" 
                                                                    onclick="setViewClient(
                                                                        <?php echo $client['Id_Client']; ?>,
                                                                        '<?php echo $client['Nom_Client']; ?>',
                                                                        '<?php echo $client['Email']; ?>',
                                                                        '<?php echo $client['Telephone']; ?>',
                                                                        '<?php echo $client['Adresse_Client']; ?>',
                                                                        <?php echo $client['nb_commandes']; ?>,
                                                                        <?php echo $client['total_depense'] ?? 0; ?>,
                                                                        '<?php echo $client['Date_create']; ?>'
                                                                    )">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-warning me-1" data-bs-toggle="modal" data-bs-target="#editClientModal" 
                                                                    onclick="setEditClient(
                                                                        <?php echo $client['Id_Client']; ?>,
                                                                        '<?php echo $client['Nom_Client']; ?>',
                                                                        '<?php echo $client['Email']; ?>',
                                                                        '<?php echo $client['Telephone']; ?>',
                                                                        '<?php echo $client['Adresse_Client']; ?>'
                                                                    )">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteClientModal" 
                                                                    onclick="setDeleteClient(<?php echo $client['Id_Client']; ?>, '<?php echo $client['Nom_Client']; ?>')">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                        <div class="mobile-actions">
                                                            <button class="btn btn-sm btn-info mb-1" data-bs-toggle="modal" data-bs-target="#viewClientModal" 
                                                                    onclick="setViewClient(
                                                                        <?php echo $client['Id_Client']; ?>,
                                                                        '<?php echo $client['Nom_Client']; ?>',
                                                                        '<?php echo $client['Email']; ?>',
                                                                        '<?php echo $client['Telephone']; ?>',
                                                                        '<?php echo $client['Adresse_Client']; ?>',
                                                                        <?php echo $client['nb_commandes']; ?>,
                                                                        <?php echo $client['total_depense'] ?? 0; ?>,
                                                                        '<?php echo $client['Date_create']; ?>'
                                                                    )">
                                                                <i class="fas fa-eye"></i> Voir
                                                            </button>
                                                            <button class="btn btn-sm btn-warning mb-1" data-bs-toggle="modal" data-bs-target="#editClientModal" 
                                                                    onclick="setEditClient(
                                                                        <?php echo $client['Id_Client']; ?>,
                                                                        '<?php echo $client['Nom_Client']; ?>',
                                                                        '<?php echo $client['Email']; ?>',
                                                                        '<?php echo $client['Telephone']; ?>',
                                                                        '<?php echo $client['Adresse_Client']; ?>'
                                                                    )">
                                                                <i class="fas fa-edit"></i> Modifier
                                                            </button>
                                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteClientModal" 
                                                                    onclick="setDeleteClient(<?php echo $client['Id_Client']; ?>, '<?php echo $client['Nom_Client']; ?>')">
                                                                <i class="fas fa-trash"></i> Supprimer
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted">
                                                    Aucun client enregistré.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Statistiques -->
                <div id="statistiques-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-column flex-md-row">
                        <h3 class="text-primary mb-3 mb-md-0"><i class="fas fa-chart-bar me-2"></i>Statistiques détaillées</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="row">
                        <div class="col-lg-6 col-md-12 mb-4">
                            <div class="card shadow h-100">
                                <div class="card-header">
                                    <h6>Évolution des commandes</h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="performanceChart" width="400" height="200"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-12 mb-4">
                            <div class="card shadow h-100">
                                <div class="card-header">
                                    <h6>Répartition du CA</h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="deliveryChart" width="400" height="200"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="card shadow">
                                <div class="card-header">
                                    <h6>Performances des livreurs</h6>
                                </div>
                                <div class="card-body">
                                    <canvas id="livreursChart" width="400" height="150"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section Rapports -->
                <div id="rapports-section" class="section-content">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-column flex-md-row">
                        <h3 class="text-primary mb-3 mb-md-0"><i class="fas fa-file-alt me-2"></i>Rapports et Analytics</h3>
                        <button class="btn btn-outline-primary" onclick="showSection('dashboard')">
                            <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
                        </button>
                    </div>
                    
                    <div class="row">
                        <div class="col-lg-6 col-md-12 mb-4">
                            <div class="card shadow h-100">
                                <div class="card-header">
                                    <h6>Générer un rapport</h6>
                                </div>
                                <div class="card-body">
                                    <form>
                                        <div class="mb-3">
                                            <label class="form-label">Type de rapport</label>
                                            <select class="form-control">
                                                <option>Rapport mensuel</option>
                                                <option>Rapport trimestriel</option>
                                                <option>Rapport annuel</option>
                                                <option>Rapport des livreurs</option>
                                                <option>Rapport des clients</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Période</label>
                                            <input type="month" class="form-control">
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-download me-2"></i>Générer le rapport
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6 col-md-12 mb-4">
                            <div class="card shadow h-100">
                                <div class="card-header">
                                    <h6>Indicateurs de performance</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-6 mb-3">
                                            <div class="h4 text-primary"><?php echo $total_commandes_mois; ?></div>
                                            <small class="text-muted">Commandes ce mois</small>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <div class="h4 text-success"><?php echo number_format($total_ca_mois, 2); ?> fcfa</div>
                                            <small class="text-muted">CA ce mois</small>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <div class="h4 text-info"><?php echo $total_nouveaux_clients; ?></div>
                                            <small class="text-muted">Nouveaux clients</small>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <div class="h4 text-warning">
                                                <?php 
                                                $taux_reussite = $total_commandes > 0 ? ($commandes_terminees['total'] / $total_commandes * 100) : 0;
                                                echo round($taux_reussite) . '%';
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
            </main>
        </div>
    </div>

    <!-- Modales -->
    <!-- Modal Ajouter Livreur -->
    <div class="modal fade" id="addLivreurModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter un livreur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom</label>
                                <input type="text" class="form-control" name="nom_livreur" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Prénom</label>
                                <input type="text" class="form-control" name="prenom_livreur" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Téléphone</label>
                                <input type="tel" class="form-control" name="telephone" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Âge</label>
                                <input type="number" class="form-control" name="age" min="18" max="65" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sexe</label>
                                <select class="form-control" name="sexe" required>
                                    <option value="M">Masculin</option>
                                    <option value="F">Féminin</option>
                                    <option value="Autre">Autre</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" name="mot_de_passe" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" name="ajouter_livreur">Ajouter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Modifier Livreur -->
    <div class="modal fade" id="editLivreurModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier le livreur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id_livreur" id="edit_livreur_id">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Nom</label>
                                <input type="text" class="form-control" name="nom_livreur" id="edit_livreur_nom" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Prénom</label>
                                <input type="text" class="form-control" name="prenom_livreur" id="edit_livreur_prenom" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" id="edit_livreur_email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Téléphone</label>
                                <input type="tel" class="form-control" name="telephone" id="edit_livreur_telephone" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Âge</label>
                                <input type="number" class="form-control" name="age" id="edit_livreur_age" min="18" max="65" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Sexe</label>
                                <select class="form-control" name="sexe" id="edit_livreur_sexe" required>
                                    <option value="M">Masculin</option>
                                    <option value="F">Féminin</option>
                                    <option value="Autre">Autre</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" name="modifier_livreur">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Supprimer Livreur -->
    <div class="modal fade" id="deleteLivreurModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Supprimer le livreur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body text-center">
                        <input type="hidden" name="id_livreur" id="delete_livreur_id">
                        <i class="fas fa-exclamation-triangle text-warning fa-3x mb-3"></i>
                        <p>Êtes-vous sûr de vouloir supprimer le livreur <strong id="delete_livreur_nom"></strong> ?</p>
                        <p class="text-danger"><small>Cette action est irréversible. Si le livreur a des commandes en cours, la suppression sera impossible.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger" name="supprimer_livreur">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Voir Client -->
    <div class="modal fade" id="viewClientModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails du client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Nom:</strong> <span id="view_client_nom"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Email:</strong> <span id="view_client_email"></span>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Téléphone:</strong> <span id="view_client_telephone"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Adresse:</strong> <span id="view_client_adresse"></span>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Commandes:</strong> <span id="view_client_commandes"></span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Dépenses totales:</strong> <span id="view_client_depenses"></span> fcfa
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <strong>Date d'inscription:</strong> <span id="view_client_inscription"></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Modifier Client -->
    <div class="modal fade" id="editClientModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier le client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id_client" id="edit_client_id">
                        <div class="mb-3">
                            <label class="form-label">Nom</label>
                            <input type="text" class="form-control" name="nom_client" id="edit_client_nom" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="edit_client_email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" class="form-control" name="telephone" id="edit_client_telephone" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Adresse</label>
                            <input type="text" class="form-control" name="adresse_client" id="edit_client_adresse" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" name="modifier_client">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Supprimer Client -->
    <div class="modal fade" id="deleteClientModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Supprimer le client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body text-center">
                        <input type="hidden" name="id_client" id="delete_client_id">
                        <i class="fas fa-exclamation-triangle text-warning fa-3x mb-3"></i>
                        <p>Êtes-vous sûr de vouloir supprimer le client <strong id="delete_client_nom"></strong> ?</p>
                        <p class="text-danger"><small>Cette action est irréversible. Si le client a des commandes, la suppression sera impossible.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger" name="supprimer_client">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Modifier Commande -->
    <div class="modal fade" id="editCommandeModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier la commande</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id_commande" id="edit_commande_id">
                        <div class="mb-3">
                            <label class="form-label">Statut</label>
                            <select class="form-control" name="statut" id="edit_commande_statut" required>
                                <option value="en attente">En attente</option>
                                <option value="en cours">En cours</option>
                                <option value="terminé">Terminé</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Assigner à un livreur</label>
                            <select class="form-control" name="id_livreur" id="edit_commande_livreur">
                                <option value="">Non assigné</option>
                                <?php foreach($tous_livreurs as $livreur): ?>
                                    <option value="<?php echo $livreur['Id_Livreur']; ?>">
                                        <?php echo htmlspecialchars($livreur['Prenom_Livreur'] . ' ' . $livreur['Nom_Livreur']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary" name="modifier_commande">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Fonctions principales
        function showSection(sectionName) {
            document.querySelectorAll('.section-content').forEach(section => {
                section.classList.remove('active-section');
            });
            
            const section = document.getElementById(sectionName + '-section');
            if (section) {
                section.classList.add('active-section');
            }
            
            // Fermer la sidebar sur mobile
            if (window.innerWidth < 992) {
                closeSidebar();
            }
            
            // Mettre à jour les liens actifs
            document.querySelectorAll('.sidebar .nav-link').forEach(link => {
                link.classList.remove('active');
                if (link.getAttribute('onclick') && link.getAttribute('onclick').includes(sectionName)) {
                    link.classList.add('active');
                }
            });
        }

        // Gestion de la sidebar responsive
        const sidebar = document.getElementById('sidebarMenu');
        const mainContent = document.querySelector('.main-content');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const closeSidebarBtn = document.getElementById('closeSidebar');

        function toggleSidebar() {
            sidebar.classList.toggle('show');
            sidebarToggle.classList.toggle('active');
            
            // Empêcher le défilement du body quand la sidebar est ouverte
            if (sidebar.classList.contains('show')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        }

        function closeSidebar() {
            sidebar.classList.remove('show');
            sidebarToggle.classList.remove('active');
            document.body.style.overflow = '';
        }

        sidebarToggle.addEventListener('click', toggleSidebar);
        if (closeSidebarBtn) {
            closeSidebarBtn.addEventListener('click', closeSidebar);
        }

        // Fermer la sidebar en cliquant à l'extérieur
        document.addEventListener('click', function(event) {
            if (window.innerWidth < 992 && 
                sidebar.classList.contains('show') && 
                !sidebar.contains(event.target) && 
                !sidebarToggle.contains(event.target)) {
                closeSidebar();
            }
        });

        // Fermer la sidebar lors du redimensionnement
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 992) {
                sidebar.classList.remove('show');
                document.body.style.overflow = '';
            }
        });

        function setEditCommande(id, statut, livreurId) {
            document.getElementById('edit_commande_id').value = id;
            document.getElementById('edit_commande_statut').value = statut;
            document.getElementById('edit_commande_livreur').value = livreurId || '';
        }

        // Fonctions pour les livreurs
        function setEditLivreur(id, nom, prenom, email, telephone, age, sexe) {
            document.getElementById('edit_livreur_id').value = id;
            document.getElementById('edit_livreur_nom').value = nom;
            document.getElementById('edit_livreur_prenom').value = prenom;
            document.getElementById('edit_livreur_email').value = email;
            document.getElementById('edit_livreur_telephone').value = telephone;
            document.getElementById('edit_livreur_age').value = age;
            document.getElementById('edit_livreur_sexe').value = sexe;
        }

        function setDeleteLivreur(id, nom) {
            document.getElementById('delete_livreur_id').value = id;
            document.getElementById('delete_livreur_nom').textContent = nom;
        }

        // Fonctions pour les clients
        function setViewClient(id, nom, email, telephone, adresse, commandes, depenses, inscription) {
            document.getElementById('view_client_nom').textContent = nom;
            document.getElementById('view_client_email').textContent = email;
            document.getElementById('view_client_telephone').textContent = telephone;
            document.getElementById('view_client_adresse').textContent = adresse;
            document.getElementById('view_client_commandes').textContent = commandes;
            document.getElementById('view_client_depenses').textContent = depenses.toFixed(2);
            document.getElementById('view_client_inscription').textContent = new Date(inscription).toLocaleDateString('fr-FR');
        }

        function setEditClient(id, nom, email, telephone, adresse) {
            document.getElementById('edit_client_id').value = id;
            document.getElementById('edit_client_nom').value = nom;
            document.getElementById('edit_client_email').value = email;
            document.getElementById('edit_client_telephone').value = telephone;
            document.getElementById('edit_client_adresse').value = adresse;
        }

        function setDeleteClient(id, nom) {
            document.getElementById('delete_client_id').value = id;
            document.getElementById('delete_client_nom').textContent = nom;
        }

        function loadCharts() {
            // Graphique de performance
            const perfCtx = document.getElementById('performanceChart');
            if (perfCtx) {
                new Chart(perfCtx, {
                    type: 'line',
                    data: {
                        labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun'],
                        datasets: [{
                            label: 'Commandes',
                            data: [65, 59, 80, 81, 56, 55],
                            borderColor: '#007bff',
                            backgroundColor: 'rgba(0,123,255,0.1)',
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true
                    }
                });
            }

            // Graphique de répartition
            const delCtx = document.getElementById('deliveryChart');
            if (delCtx) {
                new Chart(delCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Livrées', 'En cours', 'Annulées'],
                        datasets: [{
                            data: [85, 10, 5],
                            backgroundColor: ['#28a745', '#ffc107', '#dc3545']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true
                    }
                });
            }

            // Graphique des livreurs
            const livreursCtx = document.getElementById('livreursChart');
            if (livreursCtx) {
                new Chart(livreursCtx, {
                    type: 'bar',
                    data: {
                        labels: ['Livreur 1', 'Livreur 2', 'Livreur 3', 'Livreur 4', 'Livreur 5'],
                        datasets: [{
                            label: 'Livraisons terminées',
                            data: [45, 38, 52, 29, 41],
                            backgroundColor: '#17a2b8'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true
                    }
                });
            }
        }

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            loadCharts();

            // Gestion des messages d'alerte
            const alerts = document.querySelectorAll('.alert-fixed.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });

            // Initialiser les tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Ajuster la hauteur des cartes sur mobile
            if (window.innerWidth < 768) {
                document.querySelectorAll('.stat-card .fa-2x').forEach(icon => {
                    icon.classList.remove('fa-2x');
                    icon.classList.add('fa-lg');
                });
            }
        });

        // Redimensionnement dynamique
        window.addEventListener('resize', function() {
            // Recharger les graphiques si nécessaire
            if (window.innerWidth < 768) {
                document.querySelectorAll('.stat-card .fa-2x').forEach(icon => {
                    if (!icon.classList.contains('fa-lg')) {
                        icon.classList.remove('fa-2x');
                        icon.classList.add('fa-lg');
                    }
                });
            } else {
                document.querySelectorAll('.stat-card .fa-lg').forEach(icon => {
                    icon.classList.remove('fa-lg');
                    icon.classList.add('fa-2x');
                });
            }
        });
    </script>
</body>
</html>
[file content end]