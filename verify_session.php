<?php
session_start();
echo "Donnée lue depuis session: " . ($_SESSION['test_time'] ?? 'Session non détectée');
?>