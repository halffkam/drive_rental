<?php
require_once '../config.php';

if (!is_logged_in() || !is_client()) {
    $_SESSION['error_message'] = 'Доступ запрещен. Войдите как клиент.';
    redirect('../login.php');
}

function get_available_cars() {
    global $conn;
    $sql = "SELECT c.*, b.name AS branch_name 
            FROM cars c 
            LEFT JOIN branches b ON c.branch_id = b.id 
            WHERE c.status = 'available' 
            ORDER BY c.brand, c.model";
    $result = $conn->query($sql);
    $cars = [];
    while ($row = $result->fetch_assoc()) {
        $cars[] = $row;
    }
    return $cars;
}

$cars = get_available_cars();

include_once '../header.php';
?>

<section class="container">
    <div>
        <a href="profile.php" class="back">&#8249;</a>
    </div>
    <h2>КАТАЛОГ АВТО</h2>

    <div class="grid">
        <?php if (empty($cars)): ?>
            <p>На данный момент нет доступных автомобилей.</p>
        <?php else: ?>
            <?php foreach ($cars as $car): ?>
                <div class="card">
                    <div class="class">
                        <?php if (!empty($car['image_path'])): ?>
                            <img src="<?= BASE_URL ?><?= htmlspecialchars($car['image_path']) ?>" 
                                 alt="<?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?>" 
                                 class="card_pic">
                        <?php else: ?>
                            <img src="<?= BASE_URL ?>img/cars/default.png" alt="Автомобиль" class="card_pic">
                        <?php endif; ?>
                        <div class="tab" id="<?= htmlspecialchars($car['category'] ?? 'econom') ?>">
                            <?= htmlspecialchars(ucfirst($car['category'] ?? 'Эконом')) ?>
                        </div>
                    </div>

                    <div class="info">
                        <p><b>Марка:</b> <?= htmlspecialchars($car['brand']) ?></p>
                        <p><b>Модель:</b> <?= htmlspecialchars($car['model']) ?></p>
                        <p><b>Цвет:</b> <?= htmlspecialchars($car['color']) ?></p>
                        <p><b>Двигатель:</b> 
                            <?php 
                                $fuel = $car['fuel_type'] ?? '';
                                if ($fuel == 'petrol') echo 'Бензиновый';
                                elseif ($fuel == 'diesel') echo 'Дизельный';
                                elseif ($fuel == 'electric') echo 'Электрический';
                                elseif ($fuel == 'hybrid') echo 'Гибридный';
                                else echo $fuel;
                            ?>
                        </p>
                        <p><b>Коробка:</b> <?= $car['transmission'] == 'auto' ? 'АКП' : 'МКП' ?></p>
                    </div>
                    
                    <div class="cost">
                        <?php if (!empty($car['price_per_hour'])): ?>
                            <p><b><?= number_format($car['price_per_hour'], 0, ',', ' ') ?> руб./час</b></p>
                        <?php endif; ?>
                        <p><b><?= number_format($car['price_per_day'], 0, ',', ' ') ?> руб./сут.</b></p>
                    </div>

                    <div>
                        <a href="<?= BASE_URL ?>cart.php?add=<?= $car['id'] ?>" class="select">В корзину</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php
include_once '../footer.php';
?>