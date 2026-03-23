<?php
require_once '../config.php';

if (!is_admin()) {
    redirect('../index.php');
}

$message = '';
$message_type = '';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$news_id = isset($_POST['news_id']) ? (int)$_POST['news_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $created_at = $_POST['created_at'] ?? date('Y-m-d H:i:s');

    $errors = [];
    if (empty($title)) $errors[] = 'Заголовок обязателен';
    if (empty($content)) $errors[] = 'Содержание обязательно';

    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../img/news/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($ext, $allowed)) {
            $errors[] = 'Разрешены только изображения (jpg, jpeg, png, gif)';
        } else {
            $filename = uniqid() . '.' . $ext;
            $destination = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                $image_path = 'img/news/' . $filename;
            } else {
                $errors[] = 'Ошибка загрузки изображения';
            }
        }
    }

    if (empty($errors)) {
        if ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO news (title, content, image_path, created_at) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $title, $content, $image_path, $created_at);
            if ($stmt->execute()) {
                $message = 'Новость успешно добавлена';
                $message_type = 'success';
            } else {
                $errors[] = 'Ошибка базы данных: ' . $conn->error;
            }
        } elseif ($action === 'edit') {
            $current = get_news_by_id($news_id);
            if (!$current) {
                $errors[] = 'Новость не найдена';
            } else {
                if (empty($image_path)) {
                    $image_path = $current['image_path'];
                }
                $stmt = $conn->prepare("UPDATE news SET title=?, content=?, image_path=?, created_at=? WHERE id=?");
                $stmt->bind_param('ssssi', $title, $content, $image_path, $created_at, $news_id);
                if ($stmt->execute()) {
                    $message = 'Новость обновлена';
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

    redirect('news.php' . ($message ? '?msg=' . urlencode($message) . '&type=' . $message_type : ''));
}

if ($action === 'delete' && $news_id) {
    $news = get_news_by_id($news_id);
    if ($news) {
        if (!empty($news['image_path']) && file_exists('../' . $news['image_path'])) {
            unlink('../' . $news['image_path']);
        }
        $stmt = $conn->prepare("DELETE FROM news WHERE id = ?");
        $stmt->bind_param('i', $news_id);
        if ($stmt->execute()) {
            $message = 'Новость удалена';
            $message_type = 'success';
        } else {
            $message = 'Ошибка удаления';
            $message_type = 'error';
        }
    } else {
        $message = 'Новость не найдена';
        $message_type = 'error';
    }
    redirect('news.php' . ($message ? '?msg=' . urlencode($message) . '&type=' . $message_type : ''));
}

if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
    $message_type = $_GET['type'] ?? 'info';
}

$news_list = [];
$stmt = $conn->query("SELECT * FROM news ORDER BY created_at DESC");
while ($row = $stmt->fetch_assoc()) {
    $news_list[] = $row;
}

function get_news_by_id($id) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM news WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

$page_title = 'Управление новостями';
include '../header.php';
?>

<section class="container">
    <div class="block">
        <h2>Управление новостями</h2>

        <?php if ($message): ?>
            <div class="alert <?= htmlspecialchars($message_type) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="btns" style="text-align: center;">
            <a href="#addNewsModal" class="add" style="display: inline-block;">+</a>
        </div>

        <?php if (empty($news_list)): ?>
            <p align=center>Новостей пока нет.</p>
        <?php else: ?>
            <div class="news-grid-admin">
                <?php foreach ($news_list as $news): ?>
                    <div class="news-card">
                        <div class="news-image">
                            <?php if (!empty($news['image_path'])): ?>
                                <img src="../<?= htmlspecialchars($news['image_path']) ?>" alt="<?= htmlspecialchars($news['title']) ?>">
                            <?php else: ?>
                                <img src="../img/news/default.png" alt="Нет фото">
                            <?php endif; ?>
                        </div>
                        <div class="news-info">
                            <h3><?= htmlspecialchars($news['title']) ?></h3>
                            <p class="news-date"><?= date('d.m.Y H:i', strtotime($news['created_at'])) ?></p>
                            <p class="news-content-preview"><?= htmlspecialchars(mb_substr($news['content'], 0, 150)) ?>...</p>
                            <div class="news-actions">
                                <a href="#editNewsModal-<?= $news['id'] ?>" class="btn edit-btn">Редактировать</a>
                                <a href="?action=delete&id=<?= $news['id'] ?>" class="btn delete-btn" onclick="return confirm('Удалить новость «<?= htmlspecialchars($news['title']) ?>»?')">Удалить</a>
                            </div>
                        </div>
                    </div>

                    <div id="editNewsModal-<?= $news['id'] ?>" class="modal">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h3>Редактирование новости</h3>
                                    <a href="#" class="close">×</a>
                                </div>
                                <div class="modal-body">
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="news_id" value="<?= $news['id'] ?>">
                                        <div class="labels">
                                            <input type="text" name="title" value="<?= htmlspecialchars($news['title']) ?>" placeholder="Заголовок" required>
                                            <textarea name="content" placeholder="Содержание" rows="8" required><?= htmlspecialchars($news['content']) ?></textarea>
                                            <label>Дата создания (Y-m-d H:i:s)</label>
                                            <input type="text" name="created_at" value="<?= htmlspecialchars($news['created_at']) ?>" placeholder="ГГГГ-ММ-ДД ЧЧ:ММ:СС">
                                            <input type="file" name="image" accept="image/*">
                                            <?php if (!empty($news['image_path'])): ?>
                                                <p>Текущее фото: <img src="../<?= htmlspecialchars($news['image_path']) ?>" width="100"></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="news-actions">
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

<div id="addNewsModal" class="modal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Добавление новости</h3>
                <a href="#" class="close">×</a>
            </div>
            <div class="modal-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div class="labels">
                        <input type="text" name="title" placeholder="Заголовок" required>
                        <textarea name="content" placeholder="Содержание" rows="8" required></textarea>
                        <label>Дата создания (оставьте пустым для текущей)</label>
                        <input type="text" name="created_at" placeholder="ГГГГ-ММ-ДД ЧЧ:ММ:СС">
                        <input type="file" name="image" accept="image/*">
                    </div>
                    <div class="news-actions">
                        <button type="submit" class="btn edit-btn">Добавить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../footer.php'; ?>