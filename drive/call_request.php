<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $error = '';
    if (empty($name) || empty($phone)){
        $error = 'Заполните все поля';
    }
    if (empty($error)) {
        $stmt = $conn->prepare("INSERT INTO call_requests (name, phone) VALUES (?, ?)");
        $stmt->bind_param('ss', $name, $phone);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = 'Спасибо! Заявка отправлена, мы свяжемся с вами в ближайшее время!';
        } else {
            $_SESSION['error_message'] = 'Ой! Произошла ошибка при отправке, попробуйте еще раз.';
        }
    } else {
        $_SESSION['error_message'] = $error;
    }
} else {
    $_SESSION['error_message'] = 'Неверный метод запроса';
}

redirect('index.php#booking');
?>
