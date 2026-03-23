<?php
include_once 'header.php';
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$popular_cars = get_popular_cars(6);
$news_items = get_news(8);
?>
    <div class="container">

        <div class="hero">
            <img src="<?= BASE_URL ?>img/cars/main_car.png" alt="" class="main-car">
            <div class="backgr">
                <div class="content">
                    <h1><b>БУДЬ ВСЕГДА ГОТОВ —</b></h1>
                    <p>Удобная и доступная аренда автомобиля в любое время.<br>
                    Регистрируйся и заполняй анкету бронирования.</p>
                    <div class="btns">
                        <a href="<?= BASE_URL ?>client/catalog.php" class="cat">Каталог авто</a>
                        <a href="<?= BASE_URL ?>reg.php" class="reg">Регистрация</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="arrow">
            <span></span>
            <span></span>
            <span></span>
        </div>

    </div>

    <section class="container">
        <h2>ПОПУЛЯРНЫЕ МОДЕЛИ</h2>

        <?php if (empty($popular_cars)): ?>
            <p style="text-align: center;">Нет доступных автомобилей</p>
        <?php else: ?>
            <div class="carousel">
                <?php foreach ($popular_cars as $car): ?>
                    <div class="card">
                        <div class="class">
                            <?php if (!empty($car['image_path'])): ?>
                                <img src="<?= BASE_URL ?><?= escape_html($car['image_path']) ?>" 
                                    alt="<?= escape_html($car['brand'] . ' ' . $car['model']) ?>" 
                                    class="card_pic">
                            <?php else: ?>
                                <img src="<?= BASE_URL ?>img/cars/default.png" alt="Автомобиль" class="card_pic">
                            <?php endif; ?>
                            <?php if (!empty($car['category'])): ?>
                                <div class="tab" id="<?= escape_html($car['category']) ?>">
                                    <?= escape_html(ucfirst($car['category'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="info">
                            <p><b>Марка:</b> <?= escape_html($car['brand']) ?></p>
                            <p><b>Модель:</b> <?= escape_html($car['model']) ?></p>
                        </div>

                        <div class="cost">
                            <?php if (!empty($car['price_per_hour'])): ?>
                                <p><b><?= number_format($car['price_per_hour'], 0, ',', ' ') ?> руб./час</b></p>
                            <?php endif; ?>
                            <p><b><?= number_format($car['price_per_day'], 0, ',', ' ') ?> руб./сут.</b></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="scroll">
                <button class="carousel-button prev">&#8249;</button>
                <button class="carousel-button next">&#8250;</button>
            </div>
        <?php endif; ?>
    </section>

    <section class="container" id="booking">
        <h2>Выбирайте своё</h2>

        <?php if ($error_message): ?>
            <div class="error_message"><?= escape_html($error_message) ?></div>
        <?php endif; ?>

        <table>
            <tr>
                <td>
                    <form action="call_request.php" method="POST" id="search">
                        <div class="form_contain">
                            <p>Мы подберем лучший вариант и свяжемся с вами в ближайшее время</p>
                        </div>
                        <div class="labels">
                            <input type="text" name="name" placeholder="Имя" class="search-input" required/>
                            <input type="tel" name="phone" placeholder="+7 (000) 000-00-00" pattern="\+7\s?[0-9]{3}\s?[0-9]{3}-?[0-9]{2}-?[0-9]{2}" class="search-input" required/>
                        </div>
                        <div class="form_contain">
                            <button type="submit">Отправить</button>
                        </div>
                    </form>
                </td>
                <td>
                    <div class="empty"></div>
                </td>
                <td>
                    <div class="booking">
                        <h2>Бронируйте</h2>
                        <h2 id="green">через менеджера</h2>
                        <img src="<?= BASE_URL ?>img/arrows/left.svg" alt="" id="left">
                        <h2>или на сайте</h2>
                        <img src="<?= BASE_URL ?>img/arrows/right.svg" alt="" id="right">
                        <a href="<?= BASE_URL ?>client/profile.php" class="cat">Личный кабинет</a>
                    </div>
                </td>
            </tr>
        </table>
    </section>

    <section class="container" id="news">
        <h2>ЧИТАЙТЕ О НАС</h2>

        <?php if (empty($news_items)): ?>
            <p>Новостей пока нет</p>
        <?php else: ?>
            <div class="news-grid">
                <?php foreach ($news_items as $index => $news): ?>
                    <div class="news-item <?= $index >= 4 ? 'hidden' : '' ?>">
                        <?php if (!empty($news['image_path'])): ?>
                            <div class="news-image">
                                <img src="<?= BASE_URL ?><?= escape_html($news['image_path']) ?>" alt="<?= escape_html($news['title']) ?>">
                            </div>
                        <?php endif; ?>
                        <div class="news-content">
                            <h3><b><?= escape_html($news['title']) ?></b></h3>
                            <p><?= escape_html(mb_substr($news['content'], 0, 150)) ?>...</p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($news_items) > 4): ?>
                <button id="show-more">Показать еще</button>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section class="container" id="about">
        <div class="logo" id="about_logo">
            <img src="<?= BASE_URL ?>img/logo.png" alt="Индекс Драйв">
        </div>
        <div class="about_contain">
            <div class="about_text">
                <p>Наша задача - сделать процесс аренды автомобиля<br>
                быстрым, понятным и удобным. Мы ценим ваше время<br>
                и стремимся свести к минимуму формальности, чтобы<br>
                вы сосредоточились на своих планах.<br>
                <br>
                Мы гарантируем техническую исправность каждого<br>
                автомобиля и его идеальное состояние.<br>
                Комфорт и безопасность наших клиентов - наш главный<br>
                приоритет. Вы можете быть уверены, что с I.DRIVE поездка<br>
                будет не только приятной, но и безопасной.<br>
                <br>
                </p>
                <p id="slogan"><b>Откройте для себя новый уровень комфорта и свободы<br>
                передвижения с I.DRIVE!</b>
                </p>
            </div>
            <img src="<?= BASE_URL ?>img/hands.png" alt="Рукопожатие" id="hands">
        </div>
    </section>

<?php include_once 'footer.php'; ?>