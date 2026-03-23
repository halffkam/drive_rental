<?php
require_once 'config.php';

$is_user_logged_in = is_logged_in();
$current_role = $is_user_logged_in ? get_user_role() : null;

$page_title = $page_title ?? ($is_user_logged_in ? 'Личный кабинет' : 'Главная');
$site_title = "Индекс Драйв | " . htmlspecialchars($page_title);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $site_title ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
    <?php if (is_admin()): ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>css/admin_dashboard.css">
    <?php elseif (is_client()): ?>
        <link rel="stylesheet" href="<?= BASE_URL ?>css/client_dashboard.css">
    <?php endif; ?>
</head>

<body>
    <header>
        <div>
            <?php if ($is_user_logged_in): ?>
                <span>
                    <a href="<?= BASE_URL ?>index.php">
                        <img src="<?= BASE_URL ?>img/logo.png" alt="Индекс Драйв" class="logo">
                    </a>
                </span>
                <nav>
                    <ul>
                        <?php if ($current_role === 'admin'): ?>
                            <li><a href="<?= BASE_URL ?>admin/orders.php">Заявки</a></li>
                            <li><a href="<?= BASE_URL ?>admin/clients.php">Клиенты</a></li>
                            <li><a href="<?= BASE_URL ?>admin/cars.php">Управление авто</a></li>
                            <li><a href="<?= BASE_URL ?>admin/news.php">Новости</a></li>
                        <?php elseif ($current_role === 'client'): ?>
                            <li><a href="<?= BASE_URL ?>client/catalog.php">Каталог</a></li>
                            <li><a href="<?= BASE_URL ?>client/history.php">Брони</a></li>
                            <li><a href="<?= BASE_URL ?>client/pay.php">Способы оплаты</a></li>
                            <li><a href="<?= BASE_URL ?>client/profile.php">Профиль</a></li>
                        <?php else: ?>
                            <li><a href="<?= BASE_URL ?>index.php">На главную</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <span>
                    <a href="<?= BASE_URL ?>logout.php" class="login">Выйти</a>
                </span>
            <?php else: ?>
                <span>
                    <a href="<?= BASE_URL ?>index.php">
                        <img src="<?= BASE_URL ?>img/logo.png" alt="Индекс Драйв" class="logo">
                    </a>
                </span>
                <nav>
                    <ul>
                        <li><a href="<?= BASE_URL ?>index.php#popular">Популярное</a></li>
                        <li><a href="<?= BASE_URL ?>index.php#booking">Связаться</a></li>
                        <li><a href="<?= BASE_URL ?>index.php#news">Новости</a></li>
                        <li><a href="<?= BASE_URL ?>index.php#about">О компании</a></li>
                        <li><a href="<?= BASE_URL ?>branches.php">Филиалы</a></li>
                    </ul>
                </nav>
                <span>
                    <a href="<?= BASE_URL ?>login.php" class="login">Личный кабинет</a>
                </span>
            <?php endif; ?>
        </div>
    </header>