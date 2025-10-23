<?php
require_once __DIR__ . '/../db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu ID video']);
    exit;
}

$videoId = intval($_POST['id']);

try {
    $pdo = get_pdo();
    
    // Lấy thông tin video
    $stmt = $pdo->prepare("SELECT filepath FROM recorded_videos WHERE id = ?");
    $stmt->execute([$videoId]);
    $video = $stmt->fetch();
    
    if (!$video) {
        echo json_encode(['success' => false, 'message' => 'Video không tồn tại']);
        exit;
    }
    
    // Xóa file vật lý
    $fullPath = __DIR__ . '/../' . $video['filepath'];
    if (file_exists($fullPath)) {
        unlink($fullPath);
    }
    
    // Xóa record trong database
    $stmt = $pdo->prepare("DELETE FROM recorded_videos WHERE id = ?");
    $stmt->execute([$videoId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Video đã được xóa thành công'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ]);
}
?>
