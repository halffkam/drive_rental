<?php
require_once 'config.php';
if (is_logged_in()) {
    if (is_admin()) {
        redirect('admin/orders.php');
    } else {
        redirect('client/catalog.php');
    }
}

$errors = [];
$full_name = $phone = $email = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_repeat = $_POST['password_repeat'] ?? '';

    if (empty($full_name) || empty($phone) || empty($email) || empty($password)) {
        $errors[] = 'Заполните все поля';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный формат email :/';
    }
    if ($password !== $password_repeat) {
        $errors[] = 'Пароли не совпадают :/';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $errors[] = 'Уже существует профиль на этой почте :/';
        }
    }

    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'client';
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone, \nrole) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('sssss', $full_name, $email, $password_hash, $phone, $role);

        if ($stmt->execute()) {
            $_SESSION['success_message'] = 'Ура! Вы зарегистрированы, хороших поездок! :)';
            redirect('login.php');
        } else {
            $errors[] = 'Ошибка при регистрации :(';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Индекс Драйв | Регистрация</title>
    <link rel="stylesheet" type="text/css" href="css/login.css">
</head>

<body>
    
    <section class="container">

        <h1>Регистрация на I.DRIVE</h1>

        <?php if (!empty($errors)): ?>
            <div class="error_message">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="reg.php" id="register">
            <div class="labels">
                <input type="text" id="full_name" name="full_name" placeholder="ФИО" value="<?= htmlspecialchars($full_name) ?>" required/>
                <input type="tel" id="phone" name="phone" placeholder="+7 (000) 000-00-00" pattern="\+7\s?[0-9]{3}\s?[0-9]{3}-?[0-9]{2}-?[0-9]{2}" value="<?= htmlspecialchars($phone) ?>" required/>
                <input type="email" id="email" name="email" placeholder="name@mail.ru" value="<?= htmlspecialchars($email) ?>" required/>
                <input type="password" name="password" id="password" placeholder="Пароль" required/>
                <input type="password" name="password_repeat"id="repeat" placeholder="Повторите пароль" required/>
            </div>
            <div class="form_contain">
                <button type="submit">Зарегистрироваться</button>
            </div>
        </form>
        <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>

    </section>

</body>
</html>
