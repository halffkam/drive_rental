<footer>
    <div class="foot_items">
        <?php if (is_logged_in()): ?>
            <a href="<?= BASE_URL ?>index.php">
                <img src="<?= BASE_URL ?>img/white_logo.png" alt="Индекс Драйв" class="logo">
            </a>
        <?php else: ?>
            <a href="index.php">
                <img src="<?= BASE_URL ?>img/white_logo.png" alt="Индекс Драйв" class="logo">
            </a>
        <?php endif; ?>
        <p id="autor">ООО «Индекс Драйв»<br>© 2026-2027</p>
        <a href="tel:+78005553535" class="tel"><b>8 (800) 555-35-35</b></a>
    </div>

    <div class="foot_items">
        <?php if (is_admin()): ?>
            <a href="<?= BASE_URL ?>admin/orders.php"><b>Заявки</b></a>
            <a href="<?= BASE_URL ?>admin/clients.php"><b>Клиенты</b></a>
            <a href="<?= BASE_URL ?>admin/cars.php"><b>Управление авто</b></a>
            <a href="<?= BASE_URL ?>admin/news.php"><b>Новости</b></a>
        <?php elseif (is_client()): ?>
            <a href="<?= BASE_URL ?>client/catalog.php"><b>Каталог</b></a>
            <a href="<?= BASE_URL ?>client/history.php"><b>Мои брони</b></a>
            <a href="<?= BASE_URL ?>client/pay.php"><b>Способы оплаты</b></a>
            <a href="<?= BASE_URL ?>client/profile.php"><b>Профиль</b></a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>index.php#about"><b>О компании</b></a>
            <a href="<?= BASE_URL ?>branches.php"><b>Филиалы</b></a>
            <a href="<?= BASE_URL ?>index.php#news"><b>Новости</b></a>
        <?php endif; ?>
    </div>

    <div class="foot_items">
        <?php if (is_logged_in()): ?>
            <a href="<?= BASE_URL ?>logout.php"><b>Выйти</b></a>
            <?php if (is_admin()): ?>
                <a href="<?= BASE_URL ?>admin/orders.php"><b>Панель управления</b></a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>client/profile.php"><b>Личный кабинет</b></a>
            <?php endif; ?>
        <?php else: ?>
            <a href="<?= BASE_URL ?>reg.php"><b>Регистрация</b></a>
            <a href="<?= BASE_URL ?>login.php"><b>Вход</b></a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>index.php"><b>На главную</b></a>
    </div>

    <div class="foot_items">
        <a href="<?= BASE_URL ?>index.php#booking"><b>Связаться</b></a>
        <a href="<?= BASE_URL ?>privacy.php">Политика конфиденциальности</a>
        <a href="<?= BASE_URL ?>offer.php">Публичная оферта</a>
    </div>
</footer>
<?php if (is_client() && !empty($_SESSION['cart'])): ?>
<div class="cart-flyout" id="cart-flyout">
    <div class="cart-header">
        <h4>Корзина</h4>
    </div>
    <div class="cart-items">
        <?php $cart_items = get_cart_items(); ?>
        <?php foreach ($cart_items as $item): ?>
        <div class="cart-item">
            <div class="cart-item-info">
                <strong><?= htmlspecialchars($item['brand'] . ' ' . $item['model']) ?></strong>
                <span><?= number_format($item['price_per_day'], 0, ',', ' ') ?> руб./сут.</span>
            </div>
            <div class="cart-item-actions">
                <a href="<?= BASE_URL ?>cart.php?remove=<?= $item['id'] ?>" class="cart-remove">Удалить</a>
                <a href="book.php?car_id=<?= $item['id'] ?>" class="cart-book">Забронировать</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="cart-total">
        <strong>Итого:</strong> <?= number_format(get_cart_total(), 0, ',', ' ') ?> руб.
    </div>
    <div class="cart-actions">
        <a href="<?= BASE_URL ?>cart.php?clear=1" class="cart-clear">Очистить</a>
    </div>
</div>
<?php endif; ?>
<script>
    const carousel = document.querySelector('.carousel');
    const prevButton = document.querySelector('.carousel-button.prev');
    const nextButton = document.querySelector('.carousel-button.next');

    if (carousel && prevButton && nextButton) {
        nextButton.addEventListener('click', () => {
            carousel.scrollLeft += 420;
        });

        prevButton.addEventListener('click', () => {
            carousel.scrollLeft -= 420;
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        const showMoreButton = document.getElementById('show-more');
        if (showMoreButton) {
            showMoreButton.addEventListener('click', function() {
                const hiddenNews = document.querySelectorAll('.news-item.hidden');
                hiddenNews.forEach(function(item) {
                    item.classList.remove('hidden');
                });
                showMoreButton.style.display = 'none';
            });
        }
    });
</script>
</body>
</html>