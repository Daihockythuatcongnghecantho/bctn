<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../config.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Chưa đăng nhập']);
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Không có quyền truy cập']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$userMessage = $input['message'] ?? '';

if (empty($userMessage)) {
    echo json_encode(['success' => false, 'error' => 'Tin nhắn trống']);
    exit;
}

try {
    $pdo = get_pdo();
    $context = buildDatabaseContext($pdo);
    $aiResponse = callPerplexityAPI($userMessage, $context);
    
    echo json_encode([
        'success' => true,
        'response' => formatSimpleResponse($aiResponse)
    ]);
    
} catch (Exception $e) {
    error_log('[AI Backend Error] ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Lỗi: ' . $e->getMessage()
    ]);
}

function buildDatabaseContext($pdo) {
    $context = "# DỮ LIỆU SHOP HIỆN TẠI\n\n";
    
    // Tổng quan
    $totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $totalRevenue = $pdo->query("SELECT SUM(total_price) FROM orders")->fetchColumn() ?? 0;
    $newOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'new'")->fetchColumn();
    $confirmedOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'confirmed'")->fetchColumn();
    $shippingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'shipping'")->fetchColumn();
    $completedOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn();
    
    $context .= "Tổng quan hệ thống:\n";
    $context .= "Tổng đơn hàng: {$totalOrders}\n";
    $context .= "Tổng doanh thu: " . number_format($totalRevenue, 0, ',', '.') . " VNĐ\n";
    $context .= "Đơn mới: {$newOrders}\n";
    $context .= "Đã xác nhận: {$confirmedOrders}\n";
    $context .= "Đang giao: {$shippingOrders}\n";
    $context .= "Hoàn thành: {$completedOrders}\n\n";
    
    // Hôm nay
    $todayOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $todayRevenue = $pdo->query("SELECT SUM(total_price) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn() ?? 0;
    
    $context .= "Hôm nay (" . date('d/m/Y') . "):\n";
    $context .= "Số đơn: {$todayOrders}\n";
    $context .= "Doanh thu: " . number_format($todayRevenue, 0, ',', '.') . " VNĐ\n\n";
    
    // Tháng này
    $monthOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetchColumn();
    $monthRevenue = $pdo->query("SELECT SUM(total_price) FROM orders WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetchColumn() ?? 0;
    
    $context .= "Tháng " . date('m/Y') . ":\n";
    $context .= "Số đơn: {$monthOrders}\n";
    $context .= "Doanh thu: " . number_format($monthRevenue, 0, ',', '.') . " VNĐ\n\n";
    
    // Top sản phẩm
    $topProducts = $pdo->query("
        SELECT product_name, SUM(quantity) as total_qty, COUNT(*) as order_count 
        FROM orders 
        GROUP BY product_name 
        ORDER BY total_qty DESC 
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $context .= "Top sản phẩm bán chạy:\n";
    foreach ($topProducts as $product) {
        $context .= "{$product['product_name']}: {$product['total_qty']} sản phẩm ({$product['order_count']} đơn)\n";
    }
    $context .= "\n";
    
    // Top khách hàng
    $topCustomers = $pdo->query("
        SELECT customer_name, customer_phone, COUNT(*) as order_count, SUM(total_price) as total_spent 
        FROM orders 
        GROUP BY customer_name, customer_phone 
        ORDER BY total_spent DESC 
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $context .= "Khách hàng mua nhiều nhất:\n";
    foreach ($topCustomers as $customer) {
        $context .= "{$customer['customer_name']} ({$customer['customer_phone']}): {$customer['order_count']} đơn, tổng " . number_format($customer['total_spent'], 0, ',', '.') . " VNĐ\n";
    }
    
    return $context;
}

function callPerplexityAPI($userMessage, $context) {
    $apiKey = env('PERPLEXITY_API_KEY');
    
    if (empty($apiKey)) {
        throw new Exception('API key không tồn tại');
    }
    
    $url = 'https://api.perplexity.ai/chat/completions';
    
    $systemPrompt = "Bạn là AI trợ lý cho shop quản lý đơn hàng.

NHIỆM VỤ CHÍNH:
- Ưu tiên trả lời về TÌNH TRẠNG DATABASE, DOANH THU, ĐƠN HÀNG của shop
- Phân tích dữ liệu và đưa ra insights kinh doanh
- Đưa ra gợi ý cải thiện doanh số

QUY TẮC TRẢ LỜI:
1. Ngắn gọn, súc tích (tối đa 200 từ)
2. Sử dụng emoji đơn giản (📦 💰 👤 📊 🔥 ⚠️ ✅)
3. Format: Tiêu đề ngắn, sau đó liệt kê thông tin KHÔNG CÓ dấu chấm hoặc bullet
4. Highlight số quan trọng bằng cách đặt trong cặp dấu **số**
5. Chỉ dùng dữ liệu được cung cấp, KHÔNG bịa đặt
6. Trả lời bằng tiếng Việt

DỮ LIỆU SHOP:
{$context}";

    $data = [
        'model' => 'sonar',
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userMessage]
        ],
        'temperature' => 0.2,
        'max_tokens' => 800,
        'stream' => false
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception('Lỗi kết nối: ' . $error);
    }
    
    curl_close($ch);
    
    if ($httpCode !== 200) {
        error_log('[API Error] ' . $response);
        throw new Exception('Lỗi API (HTTP ' . $httpCode . ')');
    }
    
    $result = json_decode($response, true);
    
    if (!isset($result['choices'][0]['message']['content'])) {
        throw new Exception('Response không hợp lệ');
    }
    
    return $result['choices'][0]['message']['content'];
}

function formatSimpleResponse($text) {
    // Xử lý headers (## Title → <div class="section-title">)
    $text = preg_replace('/^## (.+)$/m', '<div class="section-title">$1</div>', $text);
    
    // Xử lý bold (**text** → <strong>)
    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);
    
    // BỎ dấu chấm đầu dòng, bullet points
    $text = preg_replace('/^[•\-*]\s+/m', '', $text);
    
    // Highlight số quan trọng
    $text = preg_replace_callback('/(\d{1,3}(?:[.,]\d{3})*)\s*(VNĐ|vnđ|đơn|sản phẩm|khách)/i', function($m) {
        return '<span class="number">' . $m[1] . '</span> ' . $m[2];
    }, $text);
    
    // Highlight emoji quan trọng
    $text = str_replace(
        ['📦', '💰', '👤', '📊', '🔥', '⚠️', '✅'], 
        [
            '<span class="emoji">📦</span>', 
            '<span class="emoji">💰</span>', 
            '<span class="emoji">👤</span>', 
            '<span class="emoji">📊</span>', 
            '<span class="emoji">🔥</span>', 
            '<span class="emoji">⚠️</span>', 
            '<span class="emoji">✅</span>'
        ], 
        $text
    );
    
    return nl2br($text);
}
?>
