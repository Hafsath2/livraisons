<?php
require 'includes/config.php';

// 1. Nettoyage préalable
$pdo->exec("DELETE FROM UTILISATEUR WHERE Email LIKE 'test_%@example.com'");

// 2. Test d'inscription
$testEmail = "test_" . rand(1000,9999) . "@example.com";
$testPassword = "Test1234!";

// Simule $_POST
$_POST = [
    'email' => $testEmail,
    'password' => $testPassword,
    'role' => 'client'
];

// Include votre register.php
ob_start();
include 'register.php';
$output = ob_get_clean();

// 3. Vérification en base
$user = $pdo->query("SELECT * FROM UTILISATEUR WHERE Email = '$testEmail'")->fetch();

echo "<h2>Résultat du test</h2>";
echo "<pre>Inscription : " . ($user ? "SUCCÈS" : "ÉCHEC") . "</pre>";
echo "<pre>Données en base : " . print_r($user, true) . "</pre>";
echo "<pre>Password match : " . 
    (password_verify($testPassword, $user['Mot_de_passe'] ?? '') ? "OK" : "INCORRECT") . 
"</pre>";