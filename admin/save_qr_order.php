<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../db.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

// Log để debug
function logError($message) {
    error_log('[QR Scanner] ' . $message);
}

try {
    // Kiểm tra đăng nhập
    if (!isset($_SESSION['user_id'])) {
        logError('User not logged in');
        echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
        exit;
    }

    // Kiểm tra quyền admin
    if ($_SESSION['role'] !== 'admin') {
        logError('User not admin: ' . $_SESSION['role']);
        echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập']);
        exit;
    }

    // Kiểm tra request hợp lệ
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        logError('Invalid request method: ' . $_SERVER['REQUEST_METHOD']);
        echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ']);
        exit;
    }

    if (!isset($_POST['action']) || $_POST['action'] !== 'save_from_qr') {
        logError('Invalid action: ' . ($_POST['action'] ?? 'none'));
        echo json_encode(['success' => false, 'message' => 'Action không hợp lệ']);
        exit;
    }

    if (!isset($_POST['order_data'])) {
        logError('No order_data in POST');
        echo json_encode(['success' => false, 'message' => 'Thiếu dữ liệu order_data']);
        exit;
    }

    // Parse dữ liệu JSON từ QR code
    $orderData = json_decode($_POST['order_data'], true);
    
    if (!$orderData) {
        logError('JSON decode failed: ' . json_last_error_msg());
        echo json_encode(['success' => false, 'message' => 'Dữ liệu JSON không hợp lệ: ' . json_last_error_msg()]);
        exit;
    }
    
    logError('Received order data: ' . print_r($orderData, true));
    
    // Validate các trường bắt buộc
    $required_fields = ['order_code', 'customer_name', 'customer_phone', 'customer_address', 'product_name', 'quantity', 'total_price'];
    
    foreach ($required_fields as $field) {
        if (!isset($orderData[$field]) || $orderData[$field] === '') {
            logError("Missing required field: $field");
            echo json_encode(['success' => false, 'message' => "Thiếu trường bắt buộc: $field"]);
            exit;
        }
    }
    
    $pdo = get_pdo();
    
    // Kiểm tra mã đơn hàng đã tồn tại chưa
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_code = ?");
    $stmt->execute([$orderData['order_code']]);
    
    if ($stmt->fetchColumn() > 0) {
        logError('Duplicate order_code: ' . $orderData['order_code']);
        echo json_encode(['success' => false, 'message' => 'Mã đơn hàng ' . $orderData['order_code'] . ' đã tồn tại trong hệ thống']);
        exit;
    }
    
    // Insert đơn hàng mới vào database
    $sql = "INSERT INTO orders (order_code, customer_name, customer_phone, customer_address, product_name, quantity, total_price, payment_status, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'unpaid', 'new', NOW())";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        $orderData['order_code'],
        $orderData['customer_name'],
        $orderData['customer_phone'],
        $orderData['customer_address'],
        $orderData['product_name'],
        (int)$orderData['quantity'],
        (float)$orderData['total_price']
    ]);
    
    if ($result) {
        $orderId = $pdo->lastInsertId();
        logError('Order saved successfully. ID: ' . $orderId);
        echo json_encode([
            'success' => true, 
            'message' => 'Đơn hàng ' . $orderData['order_code'] . ' đã được lưu thành công!',
            'order_id' => $orderId
        ]);
    } else {
        logError('Insert failed');
        echo json_encode(['success' => false, 'message' => 'Lỗi khi lưu đơn hàng vào database']);
    }
    
} catch (PDOException $e) {
    logError('PDO Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Lỗi database: ' . $e->getMessage()]);
} catch (Exception $e) {
    logError('Exception: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>
