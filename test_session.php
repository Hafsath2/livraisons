<?php
session_start();
echo "Session ID: " . session_id() . "<br>";
echo "Session data: ";
print_r($_SESSION);
?>