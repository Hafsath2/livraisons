<?php
function getClientProfile(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("
        SELECT CONCAT(c.Nom_Client, ' ', c.Prenom_Client) AS fullname,
               c.Email, c.Adresse_Client AS address,
               DATE_FORMAT(u.Date_create, '%d/%m/%Y') AS created_at
        FROM Client c
        JOIN UTILISATEUR u ON c.Id_Utilisateur = u.Id_Utilisateur
        WHERE u.Id_Utilisateur = ?
    ");
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

function getRecentOrders(PDO $pdo, int $userId, int $limit = 5): array {
    $stmt = $pdo->prepare("
        SELECT Id_Commande AS id, Date_Commande AS date, Statut AS status
        FROM COMMANDE
        WHERE Id_Client = (SELECT Id_Client FROM Client WHERE Id_Utilisateur = ?)
        ORDER BY Date_Commande DESC
        LIMIT ?
    ");
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStatusColor(string $status): string {
    return match($status) {
        'Livrée' => 'success',
        'Annulée' => 'danger',
        'En cours' => 'warning',
        default => 'secondary'
    };
}
?>