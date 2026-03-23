<?php
require_once '../config.php';

if (!is_admin()) {
    redirect('../index.php');
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['order_id'])) {
    $order_id = (int) $_POST['order_id'];
    $action = $_POST['action'];
    $new_status = null;

    if ($action === 'pay') {
        $new_status = 'confirmed';
    } elseif ($action === 'complete') {
        $new_status = 'completed';
    } elseif ($action === 'cancel') {
        $new_status = 'cancelled';
    }

    if ($new_status) {
        $stmt = $conn->prepare("SELECT status FROM orders WHERE id = ?");
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();

        if ($order) {
            if ($action === 'pay' && $order['status'] !== 'pending') {
                $message = 'Списание возможно только для заявок в статусе "Ожидает"';
                $message_type = 'error';
            } else {
                $update = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $update->bind_param('si', $new_status, $order_id);
                if ($update->execute()) {
                    $message = 'Статус заявки успешно изменён';
                    $message_type = 'success';
                } else {
                    $message = 'Ошибка при изменении статуса';
                    $message_type = 'error';
                }
            }
        } else {
            $message = 'Заявка не найдена';
            $message_type = 'error';
        }
    } else {
        $message = 'Некорректное действие';
        $message_type = 'error';
    }
}

$orders = [];
$filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$sql = "SELECT o.*, 
               u.full_name AS client_name, u.email AS client_email, u.phone AS client_phone,
               c.brand, c.model, c.license_plate
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN cars c ON o.car_id = c.id";

if ($filter !== 'all') {
    $sql .= " WHERE o.status = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $filter);
} else {
    $stmt = $conn->prepare($sql);
}
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

$page_title = 'Заявки';
include '../header.php';
?>

<section class="container">
    <div class="block">
        <h2>Управление заявками</h2>

        <?php if ($message): ?>
            <div class="alert <?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="filter">
            <a href="?status=all" class="filter-link <?= $filter === 'all' ? 'active' : '' ?>">Все</a>
            <a href="?status=pending" class="filter-link <?= $filter === 'pending' ? 'active' : '' ?>">Ожидают</a>
            <a href="?status=confirmed" class="filter-link <?= $filter === 'confirmed' ? 'active' : '' ?>">Подтверждены</a>
            <a href="?status=completed" class="filter-link <?= $filter === 'completed' ? 'active' : '' ?>">Завершены</a>
            <a href="?status=cancelled" class="filter-link <?= $filter === 'cancelled' ? 'active' : '' ?>">Отменены</a>
        </div>

        <?php if (empty($orders)): ?>
            <p align=center>Нет заявок.</p>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-info">
                            <p><strong>№ <?= $order['id'] ?></strong> от <?= date('d.m.Y', strtotime($order['created_at'])) ?></p>
                            <p><strong>Клиент:</strong> <?= htmlspecialchars($order['client_name']) ?> (<?= htmlspecialchars($order['client_email']) ?>, <?= htmlspecialchars($order['client_phone']) ?>)</p>
                            <p><strong>Автомобиль:</strong> <?= htmlspecialchars($order['brand'] . ' ' . $order['model']) ?> (<?= htmlspecialchars($order['license_plate']) ?>)</p>
                            <p><strong>Период:</strong> <?= date('d.m.Y', strtotime($order['start_date'])) ?> — <?= date('d.m.Y', strtotime($order['end_date'])) ?></p>
                            <p><strong>Сумма:</strong> <?= number_format($order['total_price'], 0, ',', ' ') ?> руб.</p>
                            <p><strong>Статус:</strong> 
                                <span class="status status-<?= $order['status'] ?>">
                                    <?php
                                    $status_text = [
                                        'pending' => 'Ожидает оплаты',
                                        'confirmed' => 'Подтверждена (оплачена)',
                                        'completed' => 'Завершена',
                                        'cancelled' => 'Отменена',
                                    ];
                                    echo $status_text[$order['status']] ?? $order['status'];
                                    ?>
                                </span>
                            </p>
                        </div>
                        <div class="order-actions">
                            <?php if ($order['status'] === 'pending'): ?>
                                <form method="POST" style="display: inline-block;">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <input type="hidden" name="action" value="pay">
                                    <button type="submit" class="btn pay-btn">Списать оплату</button>
                                </form>
                                <form method="POST" style="display: inline-block;">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn cancel-btn">Отменить</button>
                                </form>
                            <?php elseif ($order['status'] === 'confirmed'): ?>
                                <form method="POST" style="display: inline-block;">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <button type="submit" class="btn complete-btn">Завершить</button>
                                </form>
                                <form method="POST" style="display: inline-block;">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <input type="hidden" name="action" value="cancel">
                                    <button type="submit" class="btn cancel-btn">Отменить</button>
                                </form>
                            <?php elseif ($order['status'] === 'completed' || $order['status'] === 'cancelled'): ?>
                                <span class="inactive">Изменение недоступно</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include '../footer.php'; ?>