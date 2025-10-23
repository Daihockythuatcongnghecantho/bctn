<?php
// Báo cho trình duyệt biết rằng đây là phản hồi dạng JSON, sử dụng UTF-8
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

// Hàm tiện ích để trả về phản hồi JSON và thoát
function json_response($success, $message) {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

// Chỉ chấp nhận phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'Yêu cầu không hợp lệ.');
}

try {
    // Lấy dữ liệu từ form và gán giá trị mặc định nếu thiếu
    // Điều này ngăn lỗi khi truyền NULL vào cột NOT NULL
    $id = $_POST['id'] ?? null;
    $name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['customer_phone'] ?? '');
    $address = trim($_POST['customer_address'] ?? '');
    $product = trim($_POST['product_name'] ?? '');
    $qty = (int)($_POST['quantity'] ?? 0);
    $price = (float)($_POST['total_price'] ?? 0.0);
    $payment = $_POST['payment_status'] ?? 'unpaid';
    $status = $_POST['status'] ?? 'new';

    // Kiểm tra các trường dữ liệu quan trọng
    if (empty($id)) {
        json_response(false, 'Thiếu ID của đơn hàng.');
    }
    if (empty($name) || empty($phone) || empty($product) || $qty <= 0) {
        json_response(false, 'Vui lòng điền đầy đủ thông tin khách hàng, sản phẩm và số lượng.');
    }

    $pdo = get_pdo();
    $sql = "UPDATE orders SET 
                customer_name = ?, 
                customer_phone = ?, 
                customer_address = ?, 
                product_name = ?, 
                quantity = ?, 
                total_price = ?, 
                payment_status = ?, 
                status = ? 
            WHERE id = ?";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$name, $phone, $address, $product, $qty, $price, $payment, $status, $id]);

    // Kiểm tra xem có dòng nào thực sự được cập nhật không
    if ($stmt->rowCount() > 0) {
        json_response(true, 'Cập nhật đơn hàng thành công!');
    } else {
        json_response(false, 'Không có thay đổi nào được ghi nhận hoặc không tìm thấy đơn hàng.');
    }

} catch (PDOException $e) {
    // Ghi lỗi ra file log để lập trình viên xem, không hiển thị cho người dùng
    error_log('PDO Error: ' . $e->getMessage()); 
    // Trả về một thông báo lỗi chung
    json_response(false, 'Lỗi hệ thống, không thể cập nhật. Vui lòng thử lại sau.');
}