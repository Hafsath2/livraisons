<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
function getUserRole() {
    return $_SESSION['role'] ?? null;
}
function redirect($url) {
    header("Location: $url");
    exit();
}
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>