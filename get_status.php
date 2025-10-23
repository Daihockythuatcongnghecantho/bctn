<?php
/**
 * File: get_status.php
 * Chức năng: Hoạt động như một proxy để lấy thông tin vận đơn từ API bên ngoài.
 * Cách dùng: Gọi từ JavaScript qua URL /get_status.php?tracking_code=SPX...
 */

// Đặt header để trình duyệt biết đây là một phản hồi JSON, hỗ trợ Unicode
header('Content-Type: application/json; charset=utf-8');

// 1. Lấy mã vận đơn từ tham số URL (?tracking_code=...)
$tracking_code = $_GET['tracking_code'] ?? '';

// 2. Kiểm tra tính hợp lệ của mã
// Chỉ xử lý nếu mã không rỗng và bắt đầu bằng "SPX" (không phân biệt hoa thường)
if (empty($tracking_code) || strpos(strtoupper($tracking_code), 'SPX') !== 0) {
    // Trả về thông báo lỗi dạng JSON nếu mã không hợp lệ
    echo json_encode([
        'success' => false,
        'message' => 'Mã vận đơn không hợp lệ hoặc không được hỗ trợ.'
    ]);
    exit; // Dừng thực thi
}

// 3. Xây dựng URL API của đơn vị vận chuyển một cách an toàn
$api_url = "https://spx.vn/shipment/order/open/order/get_order_info?spx_tn=" . urlencode($tracking_code) . "&language_code=vi";

// 4. Gọi đến API bên ngoài và lấy kết quả
// Dấu @ dùng để ngăn hiển thị lỗi Warning nếu API không truy cập được, chúng ta sẽ tự xử lý lỗi bên dưới
$response = @file_get_contents($api_url);

// 5. Xử lý trường hợp không kết nối được đến API
if ($response === FALSE) {
    // Trả về thông báo lỗi dạng JSON
    echo json_encode([
        'success' => false,
        'message' => 'Không thể kết nối đến máy chủ của đơn vị vận chuyển. Vui lòng thử lại sau.'
    ]);
    exit; // Dừng thực thi
}

// 6. Nếu gọi API thành công, trả về nguyên vẹn dữ liệu JSON lấy được cho JavaScript
echo $response;