<?php
require_once 'config.php';

if (!is_logged_in() || !is_client()) {
    redirect('login.php');
}

if (isset($_GET['add'])) {
    add_to_cart((int)$_GET['add']);
} elseif (isset($_GET['remove'])) {
    remove_from_cart((int)$_GET['remove']);
} elseif (isset($_GET['clear'])) {
    clear_cart();
}

$referer = $_SERVER['HTTP_REFERER'] ?? 'client/catalog.php';
redirect($referer);