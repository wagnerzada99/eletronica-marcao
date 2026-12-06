<?php
require_once 'config.php';
removerToken($pdo);
session_destroy();
header('Location: home.php');
exit;
?>
