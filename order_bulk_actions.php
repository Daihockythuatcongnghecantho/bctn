<?php
session_start();

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Chưa đăng nhập']);
    exit;
}

require_once __DIR__ . '/db.php';

// Chỉ cho phép admin thực hiện bulk actions
if ($_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Bạn không có quyền thực hiện hành động này']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'bulk_update') {
    // Cập nhật trạng thái hàng loạt
    $ids = json_decode($_POST['ids'] ?? '[]', true);
    $new_status = $_POST['status'] ?? '';
    $new_payment_status = $_POST['payment_status'] ?? '';
    
    if (empty($ids) || !is_array($ids)) {
        echo json_encode(['success' => false, 'message' => 'Không có đơn hàng nào được chọn']);
        exit;
    }
    
    // Kiểm tra ít nhất 1 trường được cập nhật
    if (empty($new_status) && empty($new_payment_status)) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng chọn ít nhất một trạng thái cần cập nhật']);
        exit;
    }
    
    // Validate status nếu có
    if (!empty($new_status) && !in_array($new_status, ['new', 'confirmed', 'shipping', 'completed'])) {
        echo json_encode(['success' => false, 'message' => 'Trạng thái đơn hàng không hợp lệ']);
        exit;
    }
    
    // Validate payment status nếu có
    if (!empty($new_payment_status) && !in_array($new_payment_status, ['paid', 'unpaid'])) {
        echo json_encode(['success' => false, 'message' => 'Trạng thái thanh toán không hợp lệ']);
        exit;
    }
    
    try {
        $pdo = get_pdo();
        
        // Xây dựng câu SQL động
        $set_clauses = [];
        $params = [];
        
        if (!empty($new_status)) {
            $set_clauses[] = "status = ?";
            $params[] = $new_status;
        }
        
        if (!empty($new_payment_status)) {
            $set_clauses[] = "payment_status = ?";
            $params[] = $new_payment_status;
        }
        
        // Thêm IDs vào params
        $params = array_merge($params, $ids);
        
        // Tạo placeholders cho IN clause
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $sql = "UPDATE orders SET " . implode(', ', $set_clauses) . " WHERE id IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $affected_rows = $stmt->rowCount();
        
        if ($affected_rows > 0) {
            $updated_fields = [];
            if (!empty($new_status)) {
                $status_map = [
                    'new' => 'Đơn mới',
                    'confirmed' => 'Đã xác nhận',
                    'shipping' => 'Đang vận chuyển',
                    'completed' => 'Hoàn tất'
                ];
                $updated_fields[] = "trạng thái đơn hàng sang '" . $status_map[$new_status] . "'";
            }
            if (!empty($new_payment_status)) {
                $payment_map = ['paid' => 'Đã thanh toán', 'unpaid' => 'Chưa thanh toán'];
                $updated_fields[] = "trạng thái thanh toán sang '" . $payment_map[$new_payment_status] . "'";
            }
            
            $message = "Đã cập nhật " . implode(' và ', $updated_fields) . " cho $affected_rows đơn hàng";
            
            echo json_encode([
                'success' => true, 
                'message' => $message
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Không có đơn hàng nào được cập nhật'
            ]);
        }
        
    } catch (PDOException $e) {
        error_log("Bulk update error: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Có lỗi xảy ra khi cập nhật: ' . $e->getMessage()
        ]);
    }
    
} elseif ($action === 'bulk_delete') {
    // Xóa hàng loạt
    $ids = json_decode($_POST['ids'] ?? '[]', true);
    
    if (empty($ids) || !is_array($ids)) {
        echo json_encode(['success' => false, 'message' => 'Không có đơn hàng nào được chọn']);
        exit;
    }
    
    try {
        $pdo = get_pdo();
        
        // Tạo placeholders cho prepared statement
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        
        $sql = "DELETE FROM orders WHERE id IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($ids);
        
        $affected_rows = $stmt->rowCount();
        
        if ($affected_rows > 0) {
            echo json_encode([
                'success' => true, 
                'message' => "Đã xóa $affected_rows đơn hàng"
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Không có đơn hàng nào được xóa'
            ]);
        }
        
    } catch (PDOException $e) {
        error_log("Bulk delete error: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Có lỗi xảy ra khi xóa: ' . $e->getMessage()
        ]);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ']);
}
?>
