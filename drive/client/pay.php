<?php
require_once '../config.php';

if (!is_logged_in() || !is_client()) {
    $_SESSION['error_message'] = 'Доступ запрещен';
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_card') {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM payment_methods WHERE user_id = ?");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $stmt->bind_result($cards_count);
        $stmt->fetch();
        $stmt->close();
        
        if ($cards_count >= 2) {
            $_SESSION['error_message'] = 'Вы можете добавить не более 2 способов оплаты';
            redirect('pay.php');
        }
        $card_number_full = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
        $card_holder = trim($_POST['card_holder'] ?? '');
        $expiry_month = (int)($_POST['expiry_month'] ?? 0);
        $expiry_year = (int)($_POST['expiry_year'] ?? 0);
        
        $card_number_masked = '**** **** **** ' . substr($card_number_full, -4);
        
        $errors = [];
        if (strlen($card_number_full) < 13 || strlen($card_number_full) > 19) {
            $errors[] = 'Некорректный номер карты';
        }
        if (empty($card_holder)) {
            $errors[] = 'Укажите имя держателя';
        }
        if ($expiry_month < 1 || $expiry_month > 12) {
            $errors[] = 'Некорректный месяц';
        }
        if ($expiry_year < date('Y')) {
            $errors[] = 'Карта просрочена';
        }
        
        if (empty($errors)) {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM payment_methods WHERE user_id = ?");
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $stmt->bind_result($count);
            $stmt->fetch();
            $is_default = ($count == 0) ? 1 : 0;
            $stmt->close();
            
            $stmt = $conn->prepare("
                INSERT INTO payment_methods (user_id, card_number, card_holder, expiry_month, expiry_year, is_default)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param('issiii', $user_id, $card_number_masked, $card_holder, $expiry_month, $expiry_year, $is_default);
            if ($stmt->execute()) {
                $_SESSION['success_message'] = 'Карта успешно добавлена';
            } else {
                $_SESSION['error_message'] = 'Ошибка добавления карты';
            }
            redirect('pay.php');
        } else {
            $message = implode('<br>', $errors);
        }
    }
    
    elseif ($_POST['action'] === 'delete_card' && isset($_POST['card_id'])) {
        $card_id = (int)$_POST['card_id'];
        $stmt = $conn->prepare("DELETE FROM payment_methods WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $card_id, $user_id);
        if ($stmt->execute()) {
            $_SESSION['success_message'] = 'Карта удалена';
        } else {
            $_SESSION['error_message'] = 'Ошибка удаления';
        }
        redirect('pay.php');
    }
    
    elseif ($_POST['action'] === 'set_default' && isset($_POST['card_id'])) {
        $card_id = (int)$_POST['card_id'];
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE payment_methods SET is_default = 0 WHERE user_id = ?");
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $stmt = $conn->prepare("UPDATE payment_methods SET is_default = 1 WHERE id = ? AND user_id = ?");
            $stmt->bind_param('ii', $card_id, $user_id);
            $stmt->execute();
            $conn->commit();
            $_SESSION['success_message'] = 'Основная карта обновлена';
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error_message'] = 'Ошибка обновления';
        }
        redirect('pay.php');
    }
}

$cards = [];
$stmt = $conn->prepare("
    SELECT id, card_number, card_holder, expiry_month, expiry_year, is_default
    FROM payment_methods
    WHERE user_id = ?
    ORDER BY is_default DESC, id DESC
");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $cards[] = $row;
}

include_once '../header.php';
?>

<section class="container">
    <div>
        <a href="profile.php" class="back">&#8249;</a>
    </div>

    <h2>СОХРАНЕННЫЕ КАРТЫ</h2>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert success"><?= htmlspecialchars($_SESSION['success_message']) ?></div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert error"><?= htmlspecialchars($_SESSION['error_message']) ?></div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
    <?php if ($message): ?>
        <div class="alert error"><?= $message ?></div>
    <?php endif; ?>

    <div class="data">
        <?php if (empty($cards)): ?>
            <p style="margin: 0 auto;">У вас нет сохранённых карт. Добавьте новую, нажав на +</p>
        <?php else: ?>
            <?php foreach ($cards as $card): ?>
                <div class="auto">
                    <h4 class="is_default"><?= $card['is_default'] ? 'Основная карта' : 'Дополнительная карта' ?></h4>
                    <div class="labels">
                        <p><b>Номер карты:</b> <?= htmlspecialchars($card['card_number']) ?></p>
                        <p><b>Система:</b> 
                            <?php
                            $prefix = substr(preg_replace('/\D/', '', $card['card_number']), 0, 2);
                            if ($prefix == '4') echo 'VISA';
                            elseif (in_array($prefix, ['51','52','53','54','55','22','23','24','25','26','27'])) echo 'MasterCard';
                            else echo 'Другая';
                            ?>
                        </p>
                        <p><b>Срок действия:</b> <?= str_pad($card['expiry_month'], 2, '0', STR_PAD_LEFT) ?>/<?= $card['expiry_year'] ?></p>
                        <p><b>Держатель:</b> <?= htmlspecialchars($card['card_holder']) ?></p>
                    </div>
                    <div class="labels">
                        <form method="POST" action="pay.php">
                            <input type="hidden" name="action" value="delete_card">
                            <input type="hidden" name="card_id" value="<?= $card['id'] ?>">
                            <button type="submit" class="select" onclick="return confirm('Удалить эту карту?');">Удалить</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div>
            <a href="#openModal" class="add">+</a>
        </div>
    </div>

    <div id="openModal" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Добавление карты</h3>
                    <a href="#close" title="Close" class="close">×</a>
                </div>
                <div class="modal-body">    
                    <form method="POST" action="pay.php" id="add-card-form">
                        <input type="hidden" name="action" value="add_card">
                        <div class="addCard">
                            <input class="input_number" type="text" name="card_number" placeholder="0000 0000 0000 0000" pattern="\d{4} \d{4} \d{4} \d{4}" required>
                            <input class="input_month" type="number" name="expiry_month" placeholder="MM" min="1" max="12" required>
                            <input class="input_year" type="number" name="expiry_year" placeholder="ГГГГ" min="<?= date('Y') ?>" required>
                            <input class="input_CVC" type="text" placeholder="CVC" pattern="\d{3}">
                            <input class="input_name" type="text" name="card_holder" placeholder="Ivan Ivanov" required>
                        </div>
                        <button type="submit" class="add-card">Добавить</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</section>

<?php
include_once '../footer.php';
?>