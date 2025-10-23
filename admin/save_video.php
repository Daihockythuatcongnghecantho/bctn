<?php
require_once __DIR__ . '/../db.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_FILES['video'])) {
    echo json_encode(['success' => false, 'message' => 'Không có file video']);
    exit;
}

$uploadDir = __DIR__ . '/../uploads/videos/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$file = $_FILES['video'];
$fileName = uniqid('video_') . '_' . time() . '.webm';
$filePath = $uploadDir . $fileName;

if (move_uploaded_file($file['tmp_name'], $filePath)) {
    try {
        $pdo = get_pdo();
        
        // Tạo bảng nếu chưa có
        $pdo->exec("CREATE TABLE IF NOT EXISTS recorded_videos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            filename VARCHAR(255) NOT NULL,
            filepath VARCHAR(500) NOT NULL,
            filesize INT NOT NULL,
            user_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        $stmt = $pdo->prepare("INSERT INTO recorded_videos (filename, filepath, filesize, user_id) 
                               VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $fileName,
            'uploads/videos/' . $fileName,
            filesize($filePath),
            $_SESSION['user_id']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Video đã được lưu thành công',
            'filename' => $fileName
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi database: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi khi upload file'
    ]);
}
?>
