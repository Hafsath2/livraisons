<?php

session_start();
require_once 'includes/config.php';
require_once 'includes/functions.php';


// Récupérer les statistiques pour la page d'accueil
$commandesLivrees = 0;
$livreursActifs = 0;

try {
    // Statistique 1: Nombre total de commandes livrées
    $stmt = $pdo->query("SELECT COUNT(*) FROM COMMANDE WHERE Statut = 'Livrée'");
    $commandesLivrees = $stmt->fetchColumn();
    
    // Statistique 2: Nombre de livreurs actifs
    $stmt = $pdo->query("SELECT COUNT(*) FROM Livreur");
    $livreursActifs = $stmt->fetchColumn();
} catch (PDOException $e) {
    // En production, vous pourriez logger cette erreur
    $commandesLivrees = "N/A";
    $livreursActifs = "N/A";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ColisExpress - Plateforme de Livraison de Colis</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- CSS personnalisé -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Barre de navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-box-open"></i> ColisExpress
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#services">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#about">À propos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Contact</a>
                    </li>
                </ul>
                <div class="d-flex">
                    <?php if (isLoggedIn()): ?>
                        <?php if (getUserRole() === 'client'): ?>
                            <a href="client/dashboard_client.php" class="btn btn-light me-2">
                                <i class="fas fa-user"></i> Mon espace
                            </a>
                        <?php elseif (getUserRole() === 'livreur'): ?>
                            <a href="livreur/dashboard_livreur.php" class="btn btn-light me-2">
                                <i class="fas fa-motorcycle"></i> Tableau de bord
                            </a>
                        <?php endif; ?>
                        <a href="includes/logout.php" class="btn btn-outline-light">
                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-light me-2">
                            <i class="fas fa-sign-in-alt"></i> Connexion
                        </a>
                        <a href="register.php" class="btn btn-outline-light">
                            <i class="fas fa-user-plus"></i> Inscription
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="hero-section bg-light py-5">
        <div class="container text-center py-5">
            <h1 class="display-4 fw-bold mb-4">Livrez et recevez vos colis en toute simplicité</h1>
            <p class="lead mb-5">Notre plateforme connecte clients et livreurs pour des livraisons rapides et fiables</p>
            <?php if (!isLoggedIn()): ?>
                <div class="d-flex justify-content-center gap-3">
                    <a href="register.php?role=client" class="btn btn-primary btn-lg px-4">
                        <i class="fas fa-box me-2"></i> Je veux envoyer un colis
                    </a>
                    <a href="register.php?role=livreur" class="btn btn-success btn-lg px-4">
                        <i class="fas fa-motorcycle me-2"></i> Je veux devenir livreur
                    </a>
                </div>
            <?php elseif (getUserRole() === 'client'): ?>
                <a href="client/dashboard_client.php" class="btn btn-primary btn-lg px-4">
                    <i class="fas fa-plus-circle me-2"></i> Nouvelle commande
                </a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Statistiques -->
    <section class="stats-section py-4 bg-primary text-white">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-6">
                    <h3 class="stat-number"><?= number_format($commandesLivrees, 0, ',', ' ') ?></h3>
                    <p class="stat-label">Colis livrés</p>
                </div>
                <div class="col-md-6">
                    <h3 class="stat-number"><?= number_format($livreursActifs, 0, ',', ' ') ?></h3>
                    <p class="stat-label">Livreurs actifs</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Comment ça marche -->
    <section id="services" class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Comment ça marche</h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="icon-circle bg-primary text-white mb-4 mx-auto">
                                <i class="fas fa-box-open fa-2x"></i>
                            </div>
                            <h4>1. Créez votre commande</h4>
                            <p>Décrivez votre colis et indiquez les adresses de départ et de livraison.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="icon-circle bg-success text-white mb-4 mx-auto">
                                <i class="fas fa-user-check fa-2x"></i>
                            </div>
                            <h4>2. Un livreur accepte</h4>
                            <p>Nos livreurs disponibles reçoivent votre demande et l'un d'eux l'accepte.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="icon-circle bg-info text-white mb-4 mx-auto">
                                <i class="fas fa-truck fa-2x"></i>
                            </div>
                            <h4>3. Suivez la livraison</h4>
                            <p>Suivez en temps réel l'avancement de votre livraison jusqu'à destination.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- À propos -->
    <section id="about" class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-4 mb-lg-0">
                    <h2 class="mb-4">À propos de ColisExpress</h2>
                    <p>ColisExpress est une plateforme innovante qui connecte directement les particuliers et les professionnels ayant besoin de livrer des colis avec des livreurs disponibles dans leur région.</p>
                    <p>Notre mission est de simplifier le processus de livraison tout en offrant des tarifs compétitifs et un service de qualité.</p>
                    <div class="d-flex gap-3 mt-4">
                        <div class="feature-icon bg-primary text-white rounded-circle p-3">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <div>
                            <h5>Rapidité</h5>
                            <p class="mb-0">Livraisons express avec suivi en temps réel</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <img src="premium_photo-1682090260563-191f8160ca48.avif" alt="Livreur" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Contact -->
     
    <section id="contact" class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Contactez-nous</h2>
            <div class="row">
                <div class="col-md-6 mb-4 mb-md-0">
                    <form action="includes/process_contact.php" method="POST">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nom complet</label>
                            <input type="text" class="form-control" id="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" rows="4" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Envoyer</button>
                    </form>
                </div>
                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title">Nos coordonnées</h5>
                            <ul class="list-unstyled">
                                <li class="mb-3">
                                    <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                    Cotonou, Benin
                                </li>
                                <li class="mb-3">
                                    <i class="fas fa-phone text-primary me-2"></i>
                                    +229 01 61 74 14 02
                                </li>
                                <li class="mb-3">
                                    <i class="fas fa-envelope text-primary me-2"></i>
                                    contact@colisexpress.fr
                                </li>
                                <li class="mb-3">
                                    <i class="fas fa-clock text-primary me-2"></i>
                                    Lundi-Vendredi: 9h-19h
                                </li>
                            </ul>
                            <div class="social-icons mt-4">
                                <a href="#" class="text-decoration-none me-3">
                                    <i class="fab fa-facebook-f fa-lg"></i>
                                </a>
                                <a href="#" class="text-decoration-none me-3">
                                    <i class="fab fa-twitter fa-lg"></i>
                                </a>
                                <a href="#" class="text-decoration-none me-3">
                                    <i class="fab fa-instagram fa-lg"></i>
                                </a>
                                <a href="#" class="text-decoration-none">
                                    <i class="fab fa-linkedin-in fa-lg"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4 mb-md-0">
                    <h5 class="mb-3">ColisExpress</h5>
                    <p>La solution simple et efficace pour toutes vos livraisons de colis.</p>
                </div>
                <div class="col-md-2 mb-4 mb-md-0">
                    <h5 class="mb-3">Liens</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php" class="text-white text-decoration-none">Accueil</a></li>
                        <li class="mb-2"><a href="#services" class="text-white text-decoration-none">Services</a></li>
                        <li class="mb-2"><a href="#about" class="text-white text-decoration-none">À propos</a></li>
                        <li><a href="#contact" class="text-white text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-2 mb-4 mb-md-0">
                    <h5 class="mb-3">Compte</h5>
                    <ul class="list-unstyled">
                        <?php if (!isLoggedIn()): ?>
                            <li class="mb-2"><a href="login.php" class="text-white text-decoration-none">Connexion</a></li>
                            <li><a href="register.php" class="text-white text-decoration-none">Inscription</a></li>
                        <?php else: ?>
                            <li class="mb-2"><a href="<?= getUserRole() === 'client' ? 'client/dashboard_client.php' : 'livreur/dashboard_livreur.php' ?>" class="text-white text-decoration-none">Tableau de bord</a></li>
                            <li><a href="includes/logout.php" class="text-white text-decoration-none">Déconnexion</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5 class="mb-3">Newsletter</h5>
                    <p>Abonnez-vous pour recevoir nos dernières actualités.</p>
                    <form class="d-flex">
                        <input type="email" class="form-control me-2" placeholder="Votre email">
                        <button type="submit" class="btn btn-primary">OK</button>
                    </form>
                </div>
            </div>
            <hr class="my-4 bg-secondary">
            <div class="text-center">
                <p class="mb-0">&copy; <?= date('Y') ?> ColisExpress. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Votre JS personnalisé -->
    <script src="assets/js/script.js"></script>
</body>
</html>