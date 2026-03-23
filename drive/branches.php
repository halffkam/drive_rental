<?php
require_once 'config.php';

$branches = [];
$stmt = $conn->prepare("SELECT id, name, address, phone, map_image FROM branches ORDER BY id");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $branches[] = $row;
}

$cars_by_branch = [];
foreach ($branches as $branch) {
    $stmt = $conn->prepare("SELECT brand, model, category FROM cars WHERE branch_id = ?");
    $stmt->bind_param('i', $branch['id']);
    $stmt->execute();
    $car_result = $stmt->get_result();
    $cars = [];
    while ($car = $car_result->fetch_assoc()) {
        $cars[] = $car;
    }
    $cars_by_branch[$branch['id']] = $cars;
}
?>

<?php include_once 'header.php'; ?>

<section class="container">
    <h2>ФИЛИАЛЫ</h2>

    <div class="branches-container">
        <div class="branch-selector">
            <?php foreach ($branches as $index => $branch): ?>
                <label>
                    <input type="radio" 
                           name="city" 
                           value="<?= $branch['id'] ?>" 
                           <?= $index === 0 ? 'checked' : '' ?>
                           id="branch-<?= $branch['id'] ?>">
                    <?= htmlspecialchars($branch['name']) ?>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="branch-info">
            <div class="branch-map">
                <?php foreach ($branches as $index => $branch): ?>
                    <img src="<?= htmlspecialchars($branch['map_image'] ?? 'img/map/default.png') ?>" 
                         alt="Карта <?= htmlspecialchars($branch['name']) ?>"
                         data-branch="<?= $branch['id'] ?>"
                         class="<?= $index === 0 ? 'active' : '' ?>">
                <?php endforeach; ?>
            </div>

            <div class="branch-details">
                <?php foreach ($branches as $index => $branch): ?>
                    <div class="branch-details-content" 
                         data-branch="<?= $branch['id'] ?>"
                         <?= $index === 0 ? 'class="branch-details-content active"' : '' ?>>
                        <h3>Филиал в <?= htmlspecialchars($branch['name']) ?>е</h3>
                        <p><b>Адрес:</b> <?= htmlspecialchars($branch['address']) ?></p>
                        <p><b>Телефон:</b> <?= htmlspecialchars($branch['phone']) ?></p>
                        <p><b>Автомобили:</b><br>
                            <?php if (!empty($cars_by_branch[$branch['id']])): ?>
                                <?php foreach ($cars_by_branch[$branch['id']] as $car): ?>
                                    <?= htmlspecialchars($car['brand'] . ' ' . $car['model']) ?>
                                    (<?= htmlspecialchars(ucfirst($car['category'] ?? 'стандарт')) ?>)<br>
                                <?php endforeach; ?>
                            <?php else: ?>
                                Автомобили временно отсутствуют
                            <?php endif; ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php include_once 'footer.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const radioButtons = document.querySelectorAll('input[type="radio"][name="city"]');
        const mapImages = document.querySelectorAll('.branch-map img');
        const branchDetails = document.querySelectorAll('.branch-details-content');

        function setActiveBranch(branchId) {
            mapImages.forEach(img => img.classList.remove('active'));
            branchDetails.forEach(detail => detail.classList.remove('active'));

            mapImages.forEach(img => {
                if (img.dataset.branch === branchId) {
                    img.classList.add('active');
                }
            });
            branchDetails.forEach(detail => {
                if (detail.dataset.branch === branchId) {
                    detail.classList.add('active');
                }
            });
        }

        radioButtons.forEach(radioButton => {
            radioButton.addEventListener('change', function() {
                setActiveBranch(this.value);
            });
        });
    });
</script>