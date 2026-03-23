<?php
require_once '../config.php';

if (!is_admin()) {
    redirect('../index.php');
}

$message = '';
$message_type = '';

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $client_id = (int) $_GET['delete'];

    $check = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $check->bind_param('i', $client_id);
    $check->execute();
    $user = $check->get_result()->fetch_assoc();

    if ($user && $user['role'] === 'client') {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param('i', $client_id);
        if ($stmt->execute()) {
            $message = 'Клиент успешно удалён';
            $message_type = 'success';
        } else {
            $message = 'Ошибка при удалении клиента';
            $message_type = 'error';
        }
    } else {
        $message = 'Некорректный пользователь';
        $message_type = 'error';
    }
}

$clients = [];
$result = $conn->query("SELECT id, full_name, email, phone, created_at FROM users WHERE role = 'client' ORDER BY id DESC");
while ($row = $result->fetch_assoc()) {
    $order_stmt = $conn->prepare("SELECT COUNT(*) AS orders_count FROM orders WHERE user_id = ?");
    $order_stmt->bind_param('i', $row['id']);
    $order_stmt->execute();
    $order_data = $order_stmt->get_result()->fetch_assoc();
    $row['orders_count'] = $order_data['orders_count'];
    $clients[] = $row;
}

$page_title = 'Клиенты';
include '../header.php';
?>

<section class="container">
    <div class="block">
        <h2>Управление клиентами</h2>

        <?php if ($message): ?>
            <div class="alert <?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($clients)): ?>
            <p>Нет зарегистрированных клиентов.</p>
        <?php else: ?>
            <div class="clients-list">
                <?php foreach ($clients as $client): ?>
                    <div class="client-card">
                        <div class="client-info">
                            <p><strong>ФИО:</strong> <?= htmlspecialchars($client['full_name']) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($client['email']) ?></p>
                            <p><strong>Телефон:</strong> <?= htmlspecialchars($client['phone']) ?></p>
                            <p><strong>Дата регистрации:</strong> <?= date('d.m.Y', strtotime($client['created_at'])) ?></p>
                            <p><strong>Количество заявок:</strong> <?= $client['orders_count'] ?></p>
                        </div>
                        <div class="client-actions">
                            <a href="?delete=<?= $client['id'] ?>" class="delete-btn" onclick="return confirm('Удалить клиента «<?= htmlspecialchars($client['full_name']) ?>»? Все его заявки и данные будут удалены.')">Удалить</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../footer.php'; ?>