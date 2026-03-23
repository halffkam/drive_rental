<?php
require_once '../config.php';

if (!is_logged_in() || !is_client()) {
    $_SESSION['error_message'] = 'Доступ запрещен';
    redirect('../login.php');
}

$user = get_logged_user();

$user_id = $_SESSION['user_id'];
$current_date = date('Y-m-d');

$stmt = $conn->prepare("
    SELECT o.id, o.start_date, o.end_date, o.total_price, o.status,
           c.brand, c.model, c.license_plate,
           b.name AS branch_name, b.address AS branch_address
    FROM orders o
    JOIN cars c ON o.car_id = c.id
    LEFT JOIN branches b ON c.branch_id = b.id
    WHERE o.user_id = ? 
      AND o.status IN ('pending', 'confirmed') 
      AND o.end_date >= ?
    ORDER BY o.start_date ASC
");
$stmt->bind_param('is', $user_id, $current_date);
$stmt->execute();
$active_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include_once '../header.php';
?>

<section class="container">
    <h2>ЛИЧНЫЙ КАБИНЕТ</h2>

    <div class="block">
        <p><b>ФИО:</b> <?= escape_html($user['full_name']) ?></p>
        <p><b>Телефон:</b> <?= escape_html($user['phone']) ?></p>
        <p><b>Почта:</b> <?= escape_html($user['email']) ?></p>
    </div>

    <div class="btns">
        <a href="pay.php" class="btn">Мои карты</a>
        <a href="history.php" class="btn">История бронирований</a>
    </div>

    <h3>Активные бронирования:</h3>

    <div class="bookings">
        <?php if (empty($active_bookings)): ?>
            <p style="margin: 0 auto; text-align:center;">У вас нет активных бронирований.</p>
        <?php else: ?>
            <?php foreach ($active_bookings as $booking): ?>
                <div class="bkn">
                    <h4>Бронирование #<?= $booking['id'] ?></h4>
                    <p><b>Код:</b> BKN-<?= str_pad($booking['id'], 3, '0', STR_PAD_LEFT) ?></p>
                    <p><b>Авто:</b> <?= escape_html($booking['brand'] . ' ' . $booking['model']) ?> (<?= escape_html($booking['license_plate']) ?>)</p>
                    <p><b>Даты:</b> <?= date('d.m.Y', strtotime($booking['start_date'])) ?> - <?= date('d.m.Y', strtotime($booking['end_date'])) ?></p>
                    <p><b>Филиал:</b> <?= escape_html($booking['branch_name'] ?? 'Не указан') ?></p>
                    <p><b>Статус:</b> 
                        <?php if ($booking['status'] == 'confirmed'): ?>
                            <span class="status confirmed">Подтверждено</span>
                        <?php elseif ($booking['status'] == 'pending'): ?>
                            <span class="status pending">Ожидает подтверждения</span>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php
include_once '../footer.php';
?>