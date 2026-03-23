<?php
require_once 'config.php';
if (!is_logged_in()) {
    redirect('login.php');
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$_SESSION = array();
session_destroy();

$_SESSION['message'] = "Вы вышли из системы.";
$_SESSION['message_type'] = "success";

redirect('index.php');

?>