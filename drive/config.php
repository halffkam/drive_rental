<?php
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'drive_rental';

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    if ($conn->connect_errno) {
        throw new Exception("Не удалось подключиться к базе данных: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
} catch (Exception $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', '/www/drive/');

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function get_user_role() {
    return $_SESSION['role'] ?? null;
}

function is_admin() {
    return is_logged_in() && get_user_role() === 'admin';
}

function is_client() {
    return is_logged_in() && get_user_role() === 'client';
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function escape_html($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function get_cars() {
    global $conn;
    $sql = "SELECT c.*, b.name AS branch_name, b.address AS branch_address 
            FROM cars c 
            LEFT JOIN branches b ON c.branch_id = b.id 
            ORDER BY c.brand, c.model";
    $result = $conn->query($sql);
    $cars = [];
    while ($row = $result->fetch_assoc()) {
        $cars[] = $row;
    }
    return $cars;
}

function get_popular_cars($limit = 3) {
    global $conn;
    $sql = "SELECT c.*, b.name AS branch_name 
            FROM cars c 
            LEFT JOIN branches b ON c.branch_id = b.id 
            WHERE c.status = 'available' 
            ORDER BY c.created_at DESC 
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $cars = [];
    while ($row = $result->fetch_assoc()) {
        $cars[] = $row;
    }
    return $cars;
}

function get_news($limit = 5) {
    global $conn;
    $sql = "SELECT n.* 
            FROM news n 
            ORDER BY n.created_at DESC 
            LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $news = [];
    while ($row = $result->fetch_assoc()) {
        $news[] = $row;
    }
    return $news;
}

function get_logged_user() {
    global $conn;
    if (!is_logged_in()) return null;
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT id, full_name, email, phone, role FROM users WHERE id = ?");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

function is_car_available($car_id, $start_date, $end_date, $exclude_order_id = 0) {
    global $conn;
    $sql = "SELECT id FROM orders 
            WHERE car_id = ? 
              AND status IN ('pending', 'confirmed') 
              AND (
                  (start_date <= ? AND end_date >= ?) OR
                  (start_date <= ? AND end_date >= ?) OR
                  (start_date >= ? AND end_date <= ?)
              )
              AND id != ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('issssssi', $car_id, $end_date, $start_date, $start_date, $start_date, $start_date, $end_date, $exclude_order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows === 0;
}

function save_call_request($name, $phone) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO call_requests (name, phone) VALUES (?, ?)");
    $stmt->bind_param('ss', $name, $phone);
    return $stmt->execute();
}

function add_to_cart($car_id) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    if (!in_array($car_id, $_SESSION['cart'])) {
        $_SESSION['cart'][] = (int)$car_id;
    }
}

function remove_from_cart($car_id) {
    if (isset($_SESSION['cart'])) {
        $key = array_search((int)$car_id, $_SESSION['cart']);
        if ($key !== false) {
            unset($_SESSION['cart'][$key]);
            $_SESSION['cart'] = array_values($_SESSION['cart']);
        }
    }
}

function clear_cart() {
    unset($_SESSION['cart']);
}

function get_cart_items() {
    global $conn;
    if (empty($_SESSION['cart'])) {
        return [];
    }
    $ids = implode(',', array_map('intval', $_SESSION['cart']));
    $sql = "SELECT id, brand, model, price_per_day, image_path 
            FROM cars 
            WHERE id IN ($ids)";
    $result = $conn->query($sql);
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
    return $items;
}

function get_cart_total() {
    $total = 0;
    foreach (get_cart_items() as $item) {
        $total += $item['price_per_day'];
    }
    return $total;
}