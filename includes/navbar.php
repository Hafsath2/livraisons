<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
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
</body>
</html>