<?php
require_once '../config.php';

if (!is_logged_in() || !is_client()) {
    $_SESSION['error_message'] = 'Доступ запрещен';
    redirect('../login.php');
}

$car_id = isset($_GET['car_id']) ? (int)$_GET['car_id'] : 0;
if ($car_id <= 0) {
    $_SESSION['error_message'] = 'Автомобиль не выбран';
    redirect('catalog.php');
}

$stmt = $conn->prepare("SELECT c.*, b.name AS branch_name, b.address AS branch_address 
                        FROM cars c 
                        LEFT JOIN branches b ON c.branch_id = b.id 
                        WHERE c.id = ? AND c.status = 'available'");
$stmt->bind_param('i', $car_id);
$stmt->execute();
$car = $stmt->get_result()->fetch_assoc();

if (!$car) {
    $_SESSION['error_message'] = 'Автомобиль не найден или недоступен';
    redirect('catalog.php');
}

$user = get_logged_user();

$cards = [];
$stmt = $conn->prepare("SELECT id, card_number, is_default FROM payment_methods WHERE user_id = ?");
$stmt->bind_param('i', $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $cards[] = $row;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $passport = trim($_POST['passport'] ?? '');
    $birth_date = trim($_POST['birth_date'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $card_id = (int)($_POST['card_id'] ?? 0);
    
    if (empty($passport) || empty($birth_date) || empty($start_date) || empty($end_date) || $card_id <= 0) {
        $error = 'Заполните все поля';
    } else {
        $start = strtotime($start_date);
        $end = strtotime($end_date);
        $today = strtotime(date('Y-m-d'));
        if ($start < $today) {
            $error = 'Дата начала не может быть раньше сегодняшнего дня';
        } elseif ($end <= $start) {
            $error = 'Дата возврата должна быть позже даты начала';
        } else {
            if (!is_car_available($car_id, $start_date, $end_date)) {
                $error = 'Автомобиль уже забронирован на выбранные даты';
            } else {
                $days = ceil(($end - $start) / (60 * 60 * 24));
                $price_per_day = $car['price_per_day'];
                $total = $price_per_day * $days;
                
                $full_three_day_blocks = floor($days / 3);
                $discount_percent = min($full_three_day_blocks * 5, 25);
                $discount = $total * $discount_percent / 100;
                $final_price = $total - $discount;
                
                $stmt = $conn->prepare("INSERT INTO orders (user_id, car_id, payment_method_id, start_date, end_date, total_price, status) 
                                        VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->bind_param('iiissd', $_SESSION['user_id'], $car_id, $card_id, $start_date, $end_date, $final_price);
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = 'Бронирование успешно создано! Ожидайте подтверждения.';
                    remove_from_cart($car_id);
                    redirect('history.php');
                } else {
                    $error = 'Ошибка при создании бронирования. Попробуйте позже.';
                }
            }
        }
    }
}

include_once '../header.php';
?>

<section class="container">
    <div>
        <a href="catalog.php" class="back">&#8249;</a>
    </div>
    <h2>БРОНИРОВАНИЕ АВТО</h2>

    <?php if ($error): ?>
        <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="data">
        <div>
            <div class="auto">
                <h4 class="book">Данные авто</h4>
                <div class="labels">
                    <p><b>Идентификатор:</b> <?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?> (ID: <?= $car['id'] ?>)</p>
                    <p><b>Марка:</b> <?= htmlspecialchars($car['brand']) ?></p>
                    <p><b>Модель:</b> <?= htmlspecialchars($car['model']) ?></p>
                    <p><b>Номер:</b> <?= htmlspecialchars($car['license_plate']) ?></p>
                    <p><b>Стоимость в сут.:</b> <?= number_format($car['price_per_day'], 0, ',', ' ') ?> руб.</p>
                    <p><b>Филиал:</b> <?= htmlspecialchars($car['branch_name'] ?? 'Не указан') ?></p>
                    <p><b>Адрес:</b> <?= htmlspecialchars($car['branch_address'] ?? '') ?></p>
                </div>
                <h4 class="book">Финальная стоимость</h4>
                <h6>Скидка 5% за каждые 3-е суток брони (не более 25%)</h6>
                <h5 id="final-price">0 руб.</h5>
                <div class="labels">
                    <a href="catalog.php" class="select">Выбрать другое</a>
                </div>
            </div>
        </div>

        <div>
            <form method="POST" action="book.php?car_id=<?= $car_id ?>" id="client">
                <h4 class="book">Ваши данные</h4>
                <div class="labels">
                    <input type="text" name="last_name" value="<?= htmlspecialchars(explode(' ', $user['full_name'])[1] ?? '') ?>" placeholder="Фамилия" required disabled>
                    <input type="text" name="first_name" value="<?= htmlspecialchars(explode(' ', $user['full_name'])[0] ?? '') ?>" placeholder="Имя" required disabled>
                    <input type="text" name="middle_name" value="<?= htmlspecialchars(explode(' ', $user['full_name'])[2] ?? '') ?>" placeholder="Отчество" disabled>
                    <input type="text" name="passport" id="passport" placeholder="Номер паспорта" required>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" placeholder="7(000)000-00-00" pattern="7\([0-9]{3}\)[0-9]{3}-[0-9]{2}-[0-9]{2}" required disabled>
                    <input type="date" name="birth_date" id="birth_date" required>
                    
                    <label align=center><b>Дата начала аренды:</b></label>
                    <input type="date" name="start_date" id="start_date" required>
                    <label align=center><b>Дата возврата:</b></label>
                    <input type="date" name="end_date" id="end_date" required>
                    
                    <h4 class="book">Способ оплаты</h4>
                    <select name="card_id" id="cards" required>
                        <?php if (empty($cards)): ?>
                            <option value="">Нет сохранённых карт</option>
                        <?php else: ?>
                            <?php foreach ($cards as $card): ?>
                                <option value="<?= $card['id'] ?>" <?= $card['is_default'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($card['card_number']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="labels">
                    <button type="submit" class="select">Забронировать</button>
                </div>
            </form>
        </div>
    </div>
</section>

<script>
const pricePerDay = <?= $car['price_per_day'] ?>;
const startDateInput = document.getElementById('start_date');
const endDateInput = document.getElementById('end_date');
const finalPriceSpan = document.getElementById('final-price');

function calculatePrice() {
    const start = new Date(startDateInput.value);
    const end = new Date(endDateInput.value);
    if (isNaN(start) || isNaN(end) || end <= start) {
        finalPriceSpan.textContent = '0 руб.';
        return;
    }
    const days = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
    let total = pricePerDay * days;
    const fullThreeDayBlocks = Math.floor(days / 3);
    let discountPercent = Math.min(fullThreeDayBlocks * 5, 25);
    let discount = total * discountPercent / 100;
    let finalPrice = total - discount;
    finalPriceSpan.textContent = finalPrice.toLocaleString('ru-RU') + ' руб.';
}

startDateInput.addEventListener('change', calculatePrice);
endDateInput.addEventListener('change', calculatePrice);
</script>

<?php include_once '../footer.php'; ?>