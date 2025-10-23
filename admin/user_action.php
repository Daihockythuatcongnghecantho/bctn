<?php
require_once __DIR__ . '/../db.php';
session_start();
header('Content-Type: application/json; charset=utf-8');

function json_response($success, $message, $data = []) {
    echo json_encode(['success' => $success, 'message' => $message] + $data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    json_response(false, 'Yêu cầu không hợp lệ hoặc không có quyền.');
}

$action = $_POST['action'] ?? '';
$id = $_POST['id'] ?? null;

if (empty($action) || empty($id) || !is_numeric($id)) {
    json_response(false, 'Dữ liệu không hợp lệ.');
}

try {
    $pdo = get_pdo();
    
    switch ($action) {
        case 'activate':
        case 'deactivate':
            $is_active = ($action === 'activate') ? 1 : 0;
            $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
            $stmt->execute([$is_active, $id]);

            // Tạo HTML mới để trả về cho JavaScript cập nhật
            $newStatusHtml = '<span class="status-badge status-' . ($is_active ? 'active' : 'inactive') . '">' . ($is_active ? 'Hoạt động' : 'Đã khóa') . '</span>';
            
            $newActionHtml = '<div class="action-buttons">';
            if ($is_active) {
                $newActionHtml .= '<a class="btn btn-deactivate user-action-btn" href="user_action.php?action=deactivate&id='.$id.'">Khóa</a>';
            } else {
                $newActionHtml .= '<a class="btn btn-activate user-action-btn" href="user_action.php?action=activate&id='.$id.'">Mở khóa</a>';
            }
            $newActionHtml .= ' <a class="btn btn-delete user-action-btn" href="user_action.php?action=delete&id='.$id.'">Xóa</a>';
            $newActionHtml .= '</div>';
            
            json_response(true, 'Cập nhật trạng thái thành công!', [
                'newStatusHtml' => $newStatusHtml,
                'newActionHtml' => $newActionHtml
            ]);
            break;

        case 'delete':
            // Ngăn chặn admin tự xóa chính mình
            if ($id == $_SESSION['user_id']) {
                json_response(false, 'Bạn không thể tự xóa tài khoản của mình.');
            }
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->rowCount() > 0) {
                json_response(true, 'Xóa người dùng thành công!');
            } else {
                json_response(false, 'Không tìm thấy người dùng để xóa.');
            }
            break;
        
        default:
            json_response(false, 'Hành động không được hỗ trợ.');
            break;
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    json_response(false, 'Lỗi cơ sở dữ liệu.');
}