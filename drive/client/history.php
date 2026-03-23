<?php
require_once '../config.php';

if (!is_logged_in() || !is_client()) {
    $_SESSION['error_message'] = 'Доступ запрещен';
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

$active_query = "
    SELECT o.*, 
           c.brand, c.model, c.license_plate, c.image_path,
           b.name AS branch_name
    FROM orders o
    JOIN cars c ON o.car_id = c.id
    LEFT JOIN branches b ON c.branch_id = b.id
    WHERE o.user_id = ? 
      AND o.status IN ('pending', 'confirmed')
      AND o.end_date >= ?
    ORDER BY o.start_date ASC
";
$stmt = $conn->prepare($active_query);
$stmt->bind_param('is', $user_id, $today);
$stmt->execute();
$active_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$completed_query = "
    SELECT o.*, 
           c.brand, c.model, c.license_plate, c.image_path,
           b.name AS branch_name
    FROM orders o
    JOIN cars c ON o.car_id = c.id
    LEFT JOIN branches b ON c.branch_id = b.id
    WHERE o.user_id = ? 
      AND (o.status IN ('completed', 'cancelled') OR o.end_date < ?)
    ORDER BY o.start_date DESC
";
$stmt = $conn->prepare($completed_query);
$stmt->bind_param('is', $user_id, $today);
$stmt->execute();
$completed_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include_once '../header.php';
?>

<section class="container">
    <div>
        <a href="profile.php" class="back">&#8249;</a>
    </div>
    <h2>ИСТОРИЯ БРОНИРОВАНИЙ</h2>

    <div class="active-bookings">
        <h3>Текущие бронирования</h3>
        <?php if (empty($active_bookings)): ?>
            <p style="margin: 0 auto; text-align:center;">У вас нет активных бронирований.</p>
        <?php else: ?>
            <div class="bookings">
                <?php foreach ($active_bookings as $booking): ?>
                    <div class="bkn <?= $booking['status'] ?>">
                        <?php if (!empty($booking['image_path'])): ?>
                            <img src="<?= BASE_URL . htmlspecialchars($booking['image_path']) ?>" 
                                    alt="<?= htmlspecialchars($booking['brand'] . ' ' . $booking['model']) ?>" class="car-thumb">
                        <?php else: ?>
                            <img src="<?= BASE_URL ?>img/cars/default.png" alt="Авто" class="car-thumb">
                        <?php endif; ?>
                            <h4 style="text-align: center; margin-top: 5px;"><?= htmlspecialchars($booking['brand'] . ' ' . $booking['model']) ?></h4>
                            <p><b>Госномер:</b> <?= htmlspecialchars($booking['license_plate']) ?></p>
                            <p><b>Филиал:</b> <?= htmlspecialchars($booking['branch_name'] ?? 'Не указан') ?></p>
                        <p><b>Дата брони:</b> <?= date('d.m.Y', strtotime($booking['start_date'])) ?></p>
                        <p><b>Дата возврата:</b> <?= date('d.m.Y', strtotime($booking['end_date'])) ?></p>
                        <p><b>Статус:</b> 
                            <?php if ($booking['status'] == 'confirmed'): ?>
                                <span class="status confirmed">Подтверждено</span>
                            <?php elseif ($booking['status'] == 'pending'): ?>
                                <span class="status pending">Ожидает подтверждения</span>
                            <?php endif; ?>
                        </p>
                        <p><b>Сумма: </b><?= number_format($booking['total_price'], 0, ',', ' ') ?> руб.</p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="completed-bookings">
        <h3>Прошедшие бронирования</h3>
        <?php if (empty($completed_bookings)): ?>
            <p style="margin: 0 auto; text-align:center;">История пуста.</p>
        <?php else: ?>
            <div class="bookings">
                <?php foreach ($completed_bookings as $booking): ?>
                    <div class="bkn <?= $booking['status'] ?>">
                        <?php if (!empty($booking['image_path'])): ?>
                            <img src="<?= BASE_URL . htmlspecialchars($booking['image_path']) ?>" 
                                    alt="<?= htmlspecialchars($booking['brand'] . ' ' . $booking['model']) ?>"
                                    class="car-thumb">
                        <?php else: ?>
                            <img src="<?= BASE_URL ?>img/cars/default.png" alt="Авто" class="car-thumb">
                        <?php endif; ?>
                            <h4 style="text-align: center; margin-top: 5px;"><?= htmlspecialchars($booking['brand'] . ' ' . $booking['model']) ?></h4>
                            <p><b>Госномер:</b> <?= htmlspecialchars($booking['license_plate']) ?></p>
                            <p><b>Филиал:</b> <?= htmlspecialchars($booking['branch_name'] ?? 'Не указан') ?></p>
                            <p><b>Дата брони::</b> <?= date('d.m.Y', strtotime($booking['start_date'])) ?></p>
                            <p><b>Дата возврата::</b> <?= date('d.m.Y', strtotime($booking['end_date'])) ?></p>
                            <p><b>Статус:</b>
                                <?php if ($booking['status'] == 'completed'): ?>
                                    <span class="status completed">Завершено</span>
                                <?php elseif ($booking['status'] == 'cancelled'): ?>
                                    <span class="status cancelled">Отменено</span>
                                <?php else: ?>
                                    <span class="status expired">Истекло</span>
                                <?php endif; ?>
                            </p>
                            <p><b>Сумма: </b><?= number_format($booking['total_price'], 0, ',', ' ') ?> руб.</p>
                        <div style="margin-bottom:15px;">
                            <a href="book.php?car_id=<?= $booking['car_id'] ?>" class="select">Повторить</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include_once '../footer.php'; ?>