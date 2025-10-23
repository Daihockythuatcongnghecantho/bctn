<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// Hàm tiện ích để trả về phản hồi JSON và thoát
function json_response($success, $message) {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

// 1. Kiểm tra xem người dùng đã đăng nhập chưa
if (!isset($_SESSION['user_id'])) {
    json_response(false, 'Bạn cần đăng nhập để thực hiện hành động này.');
}

// 2. Kiểm tra vai trò người dùng, chỉ admin mới được phép xóa
if ($_SESSION['role'] !== 'admin') {
    json_response(false, 'Bạn không có quyền thực hiện chức năng này.');
}

// 3. Chỉ chấp nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Yêu cầu không hợp lệ.');
}

// 4. Lấy và kiểm tra ID đơn hàng
$id = $_POST['id'] ?? null;
if (empty($id) || !is_numeric($id)) {
    json_response(false, 'ID đơn hàng không hợp lệ.');
}

// 5. Thực hiện xóa
require_once __DIR__ . '/db.php';
try {
    $pdo = get_pdo();
    $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        json_response(true, 'Xóa đơn hàng thành công!');
    } else {
        json_response(false, 'Không tìm thấy đơn hàng để xóa.');
    }
} catch (PDOException $e) {
    error_log('PDO Error: ' . $e->getMessage()); 
    json_response(false, 'Lỗi hệ thống, không thể xóa đơn hàng.');
}