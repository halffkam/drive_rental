<?php
require_once '../config.php';

if (!is_admin()) {
    redirect('../index.php');
}

$message = '';
$message_type = '';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$car_id = isset($_POST['car_id']) ? (int)$_POST['car_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $year = (int)($_POST['year'] ?? 0);
    $color = trim($_POST['color'] ?? '');
    $license_plate = trim($_POST['license_plate'] ?? '');
    $transmission = $_POST['transmission'] ?? 'manual';
    $fuel_type = $_POST['fuel_type'] ?? 'petrol';
    $seats = (int)($_POST['seats'] ?? 0);
    $price_per_hour = (float)($_POST['price_per_hour'] ?? 0);
    $price_per_day = (float)($_POST['price_per_day'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $branch_id = (int)($_POST['branch_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    $errors = [];
    if (empty($brand)) $errors[] = 'Марка обязательна';
    if (empty($model)) $errors[] = 'Модель обязательна';
    if (empty($license_plate)) $errors[] = 'Госномер обязателен';
    if ($price_per_day <= 0) $errors[] = 'Цена за сутки должна быть больше 0';
    if ($branch_id <= 0) $errors[] = 'Выберите филиал';

    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../img/cars/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        $destination = $upload_dir . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
            $image_path = 'img/cars/' . $filename;
        } else {
            $errors[] = 'Ошибка загрузки изображения';
        }
    }

    if (empty($errors)) {
        if ($action === 'add') {
            $check = $conn->prepare("SELECT id FROM cars WHERE license_plate = ?");
            $check->bind_param('s', $license_plate);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $errors[] = 'Автомобиль с таким госномером уже существует';
            } else {
                $stmt = $conn->prepare("INSERT INTO cars (brand, model, year, color, license_plate, transmission, fuel_type, seats, price_per_hour, price_per_day, category, branch_id, image_path, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('ssissssiidsiss', $brand, $model, $year, $color, $license_plate, $transmission, $fuel_type, $seats, $price_per_hour, $price_per_day, $category, $branch_id, $image_path, $description);
                if ($stmt->execute()) {
                    $message = 'Автомобиль успешно добавлен';
                    $message_type = 'success';
                } else {
                    $errors[] = 'Ошибка базы данных: ' . $conn->error;
                }
            }
        } elseif ($action === 'edit') {
            $current_car = get_car_by_id($car_id);
            if (!$current_car) {
                $errors[] = 'Автомобиль не найден';
            } else {
                if (empty($image_path)) {
                    $image_path = $current_car['image_path'];
                }
                $stmt = $conn->prepare("UPDATE cars SET brand=?, model=?, year=?, color=?, license_plate=?, transmission=?, fuel_type=?, seats=?, price_per_hour=?, price_per_day=?, category=?, branch_id=?, image_path=?, description=? WHERE id=?");
                $stmt->bind_param('ssissssiidsissi', $brand, $model, $year, $color, $license_plate, $transmission, $fuel_type, $seats, $price_per_hour, $price_per_day, $category, $branch_id, $image_path, $description, $car_id);
                if ($stmt->execute()) {
                    $message = 'Автомобиль успешно обновлён';
                    $message_type = 'success';
                } else {
                    $errors[] = 'Ошибка базы данных: ' . $conn->error;
                }
            }
        }
    }

    if (!empty($errors)) {
        $message = implode('<br>', $errors);
        $message_type = 'error';
    }

    redirect('cars.php' . ($message ? '?msg=' . urlencode($message) . '&type=' . $message_type : ''));
}

if (($action === 'delete') && $car_id) {
    $check_orders = $conn->prepare("SELECT id FROM orders WHERE car_id = ? AND status IN ('pending', 'confirmed')");
    $check_orders->bind_param('i', $car_id);
    $check_orders->execute();
    if ($check_orders->get_result()->num_rows > 0) {
        $message = 'Нельзя удалить автомобиль, у которого есть активные заказы';
        $message_type = 'error';
    } else {
        $car = get_car_by_id($car_id);
        if ($car && !empty($car['image_path']) && file_exists('../' . $car['image_path'])) {
            unlink('../' . $car['image_path']);
        }
        $stmt = $conn->prepare("DELETE FROM cars WHERE id = ?");
        $stmt->bind_param('i', $car_id);
        if ($stmt->execute()) {
            $message = 'Автомобиль удалён';
            $message_type = 'success';
        } else {
            $message = 'Ошибка удаления';
            $message_type = 'error';
        }
    }
    redirect('cars.php' . ($message ? '?msg=' . urlencode($message) . '&type=' . $message_type : ''));
}

if ($action === 'change_status' && $car_id) {
    $new_status = $_POST['status'] ?? $_GET['status'] ?? '';
    $allowed = ['available', 'rented', 'maintenance'];
    if (in_array($new_status, $allowed)) {
        $stmt = $conn->prepare("UPDATE cars SET status = ? WHERE id = ?");
        $stmt->bind_param('si', $new_status, $car_id);
        if ($stmt->execute()) {
            $message = 'Статус автомобиля изменён';
            $message_type = 'success';
        } else {
            $message = 'Ошибка обновления статуса';
            $message_type = 'error';
        }
    } else {
        $message = 'Некорректный статус';
        $message_type = 'error';
    }
    redirect('cars.php' . ($message ? '?msg=' . urlencode($message) . '&type=' . $message_type : ''));
}

if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $message_type = $_GET['type'] ?? 'info';
}

$cars = [];
$stmt = $conn->query("SELECT c.*, b.name AS branch_name FROM cars c LEFT JOIN branches b ON c.branch_id = b.id ORDER BY c.id DESC");
while ($row = $stmt->fetch_assoc()) {
    $cars[] = $row;
}

$branches = [];
$result = $conn->query("SELECT id, name FROM branches ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $branches[] = $row;
}

function get_car_by_id($id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM cars WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

$page_title = 'Управление автомобилями';
include '../header.php';
?>

<section class="container">
    <div class="block">
        <h2>Управление автомобилями</h2>

        <?php if ($message): ?>
            <div class="alert <?= htmlspecialchars($message_type) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="btns" style="text-align: center;">
            <a href="#addCarModal" class="add" style="display: inline-block;">+</a>
        </div>

        <?php if (empty($cars)): ?>
            <p align=center>Нет добавленных автомобилей.</p>
        <?php else: ?>
            <div class="cars-grid">
                <?php foreach ($cars as $car): ?>
                    <div class="car-card">
                        <div class="car-image">
                            <?php if (!empty($car['image_path'])): ?>
                                <img src="../<?= htmlspecialchars($car['image_path']) ?>" alt="<?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?>">
                            <?php else: ?>
                                <img src="../img/cars/default.png" alt="Нет фото">
                            <?php endif; ?>
                        </div>
                        <div class="car-info">
                            <h3><?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?></h3>
                            <p><strong>Год:</strong> <?= $car['year'] ?></p>
                            <p><strong>Цвет:</strong> <?= htmlspecialchars($car['color']) ?></p>
                            <p><strong>Госномер:</strong> <?= htmlspecialchars($car['license_plate']) ?></p>
                            <p><strong>КПП:</strong> <?= $car['transmission'] == 'auto' ? 'АКП' : 'МКП' ?></p>
                            <p><strong>Топливо:</strong> 
                                <?php
                                $fuel = [
                                    'petrol' => 'Бензин',
                                    'diesel' => 'Дизель',
                                    'electric' => 'Электро',
                                    'hybrid' => 'Гибрид'
                                ];
                                echo $fuel[$car['fuel_type']] ?? $car['fuel_type'];
                                ?>
                            </p>
                            <p><strong>Мест:</strong> <?= $car['seats'] ?></p>
                            <p><strong>Цена/час:</strong> <?= number_format($car['price_per_hour'], 0, ',', ' ') ?> руб.</p>
                            <p><strong>Цена/сутки:</strong> <?= number_format($car['price_per_day'], 0, ',', ' ') ?> руб.</p>
                            <p><strong>Класс:</strong> <?= htmlspecialchars(ucfirst($car['category'] ?? 'Стандарт')) ?></p>
                            <p><strong>Филиал:</strong> <?= htmlspecialchars($car['branch_name'] ?? 'Не указан') ?></p>
                            <p><strong>Статус:</strong> 
                                <span class="status status-<?= $car['status'] ?>">
                                    <?php
                                    $status_text = [
                                        'available' => 'Доступен',
                                        'rented' => 'Арендован',
                                        'maintenance' => 'На техобслуживании',
                                    ];
                                    echo $status_text[$car['status']] ?? $car['status'];
                                    ?>
                                </span>
                            </p>
                            <div class="car-actions">
                                <a href="#editCarModal-<?= $car['id'] ?>" class="btn edit-btn">Редактировать</a>
                                <a href="?action=delete&id=<?= $car['id'] ?>" class="btn delete-btn" onclick="return confirm('Удалить автомобиль <?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?>?')">Удалить</a>
                                <form method="POST" style="display: inline-block;">
                                    <input type="hidden" name="action" value="change_status">
                                    <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                                    <select name="status" onchange="this.form.submit()">
                                        <option value="available" <?= $car['status'] == 'available' ? 'selected' : '' ?>>Доступен</option>
                                        <option value="rented" <?= $car['status'] == 'rented' ? 'selected' : '' ?>>Арендован</option>
                                        <option value="maintenance" <?= $car['status'] == 'maintenance' ? 'selected' : '' ?>>На техобслуживании</option>
                                    </select>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div id="editCarModal-<?= $car['id'] ?>" class="modal">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h3>Редактирование автомобиля</h3>
                                    <a href="#" class="close">×</a>
                                </div>
                                <div class="modal-body">
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="car_id" value="<?= $car['id'] ?>">
                                        <div class="labels">
                                            <input type="text" name="brand" value="<?= htmlspecialchars($car['brand']) ?>" placeholder="Марка" required>
                                            <input type="text" name="model" value="<?= htmlspecialchars($car['model']) ?>" placeholder="Модель" required>
                                            <input type="number" name="year" value="<?= $car['year'] ?>" placeholder="Год выпуска">
                                            <input type="text" name="color" value="<?= htmlspecialchars($car['color']) ?>" placeholder="Цвет">
                                            <input type="text" name="license_plate" value="<?= htmlspecialchars($car['license_plate']) ?>" placeholder="Госномер" required>
                                            <select name="transmission">
                                                <option value="manual" <?= $car['transmission'] == 'manual' ? 'selected' : '' ?>>МКП</option>
                                                <option value="auto" <?= $car['transmission'] == 'auto' ? 'selected' : '' ?>>АКП</option>
                                            </select>
                                            <select name="fuel_type">
                                                <option value="petrol" <?= $car['fuel_type'] == 'petrol' ? 'selected' : '' ?>>Бензин</option>
                                                <option value="diesel" <?= $car['fuel_type'] == 'diesel' ? 'selected' : '' ?>>Дизель</option>
                                                <option value="electric" <?= $car['fuel_type'] == 'electric' ? 'selected' : '' ?>>Электро</option>
                                                <option value="hybrid" <?= $car['fuel_type'] == 'hybrid' ? 'selected' : '' ?>>Гибрид</option>
                                            </select>
                                            <input type="number" name="seats" value="<?= $car['seats'] ?>" placeholder="Количество мест">
                                            <input type="number" step="0.01" name="price_per_hour" value="<?= $car['price_per_hour'] ?>" placeholder="Цена за час">
                                            <input type="number" step="0.01" name="price_per_day" value="<?= $car['price_per_day'] ?>" placeholder="Цена за сутки" required>
                                            <input type="text" name="category" value="<?= htmlspecialchars($car['category']) ?>" placeholder="Класс (premium/econom/business)">
                                            <select name="branch_id">
                                                <option value="0">-- Выберите филиал --</option>
                                                <?php foreach ($branches as $branch): ?>
                                                    <option value="<?= $branch['id'] ?>" <?= $car['branch_id'] == $branch['id'] ? 'selected' : '' ?>><?= htmlspecialchars($branch['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <textarea name="description" placeholder="Описание"><?= htmlspecialchars($car['description']) ?></textarea>
                                            <input type="file" name="image" accept="image/*">
                                            <?php if (!empty($car['image_path'])): ?>
                                                <p>Текущее фото: <img src="../<?= htmlspecialchars($car['image_path']) ?>" width="100"></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="car-actions">
                                            <button type="submit" class="btn edit-btn">Сохранить</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<div id="addCarModal" class="modal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Добавление автомобиля</h3>
                <a href="#" class="close">×</a>
            </div>
            <div class="modal-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div class="labels">
                        <input type="text" name="brand" placeholder="Марка" required>
                        <input type="text" name="model" placeholder="Модель" required>
                        <input type="number" name="year" placeholder="Год выпуска">
                        <input type="text" name="color" placeholder="Цвет">
                        <input type="text" name="license_plate" placeholder="Госномер" required>
                        <select name="transmission">
                            <option value="manual">МКП</option>
                            <option value="auto">АКП</option>
                        </select>
                        <select name="fuel_type">
                            <option value="petrol">Бензин</option>
                            <option value="diesel">Дизель</option>
                            <option value="electric">Электро</option>
                            <option value="hybrid">Гибрид</option>
                        </select>
                        <input type="number" name="seats" placeholder="Количество мест">
                        <input type="number" step="0.01" name="price_per_hour" placeholder="Цена за час">
                        <input type="number" step="0.01" name="price_per_day" placeholder="Цена за сутки" required>
                        <input type="text" name="category" placeholder="Класс (premium/econom/business)">
                        <select name="branch_id" required>
                            <option value="0">-- Выберите филиал --</option>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?= $branch['id'] ?>"><?= htmlspecialchars($branch['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <textarea name="description" placeholder="Описание"></textarea>
                        <input type="file" name="image" accept="image/*">
                    </div>
                    <div class="car-actions">
                        <button type="submit" class="btn edit-btn">Добавить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>