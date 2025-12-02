<?php
session_start();
function authenticateUser($email, $password) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM UTILISATEUR WHERE Email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['Mot_de_passe'])) {
            $_SESSION['user_id'] = $user['Id_Utilisateur'];
            $_SESSION['role'] = $user['Role'];
            $_SESSION['email'] = $user['Email'];
            
            // Redirection selon le rôle
            if ($user['Role'] === 'client') {
                header("Location: ../client/dashboard_client.php");
            } else {
                header("Location: ../livreur/dashboard_livreur.php");
            }
            exit();
        }
        
        return "Email ou mot de passe incorrect";
    } catch (PDOException $e) {
        return "Erreur lors de l'authentification";
    }
}

function registerUser($data) {
    global $pdo;
    
    // Validation des données
    $required = ['Email', 'Mot_de_passe', 'Telephone', 'Role'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            return "Le champ $field est requis";
        }
    }
    try {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT Id_Utilisateur FROM UTILISATEUR WHERE Email = ?");
        $stmt->execute([$data['Email']]);
        
        if ($stmt->fetch()) {
            return "Cet email est déjà utilisé";
        }
        
        // Hash du mot de passe
        $hashedPassword = password_hash($data['Mot_de_passe'], PASSWORD_DEFAULT);
        
        // Insertion dans UTILISATEUR
        $stmt = $pdo->prepare("INSERT INTO UTILISATEUR (Email, Mot_de_passe, Telephone, Role) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $data['Email'],
            $hashedPassword,
            $data['Telephone'],
            $data['Role']
        ]);
        
        $userId = $pdo->lastInsertId();
        
        // Création du profil spécifique
        if ($data['Role'] === 'client') {
            $stmt = $pdo->prepare("INSERT INTO Client (Nom_Client, Email, Adresse_Client, Id_Utilisateur) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $data['Nom_Client'],
                $data['Email'],
                $data['Adresse_Client'],
                $userId
            ]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO Livreur (Nom_Livreur, Prenom_Livreur, Age, Sexe, Id_Utilisateur) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['Nom_Livreur'],
                $data['Prenom_Livreur'],
                $data['Age'],
                $data['Sexe'],
                $userId
            ]);
        }
        
        // Authentification automatique après inscription
        $_SESSION['user_id'] = $userId;
        $_SESSION['role'] = $data['Role'];
        $_SESSION['email'] = $data['Email'];
        
        return true;
    } catch (PDOException $e) {
        return "Erreur lors de l'inscription: " . $e->getMessage();
    }
}
?>