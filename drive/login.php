<?php
require_once 'config.php';

if (is_logged_in()) {
    if (is_admin()) {
        redirect('admin/orders.php');
    } else {
        redirect('client/catalog.php');
    }
}

$error = '';
$email='';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Заполните все поля!';
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, password, \nrole FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                redirect('admin/orders.php');
            } else {
                redirect('client/catalog.php');
            }
        } else {
            $error = 'Неверный логин или пароль';
        }
    }
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Индекс Драйв | Вход</title>
    <link rel="stylesheet" type="text/css" href="css/login.css">
</head>
<body>
    
    <section class="container">
        
        <h1>Вход на I.DRIVE</h1>

        <?php if ($error): ?>
            <div class="error_message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" id="register">
            <div class="labels">
                <input type="email" name="email" id="email" placeholder="name@mail.ru" value="<?= htmlspecialchars($email) ?>" required/>
                <input type="password" name="password" id="password" placeholder="Пароль" required/>
            </div>
            <div class="form_contain">
                <button type="submit">Войти</button>
            </div>
        </form>

        <p>Нет аккаунта? <a href="reg.php">Зарегистрироваться</a></p>

    </section>

</body>
</html>