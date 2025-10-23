<?php
// --- PHẦN XỬ LÝ LƯU ĐƠN HÀNG TỪ QR CODE ---
// Khối này sẽ chạy KHI JavaScript gửi dữ liệu lên
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'save_qr_order') {
    // Báo cho trình duyệt biết rằng đây là phản hồi dạng JSON
    header('Content-Type: application/json; charset=utf-8');

    // Nạp file kết nối database
    require_once __DIR__ . '/db.php';

    // Hàm tiện ích để trả về phản hồi JSON và thoát
    function json_response($success, $message) {
        echo json_encode(['success' => $success, 'message' => $message]);
        exit; // Dừng thực thi ngay sau khi gửi JSON
    }

    // Lấy dữ liệu JSON từ body của request
    $json_data = file_get_contents('php://input');
    $data = json_decode($json_data, true);

    if ($data === null || empty($data['order_code']) || empty($data['customer_name'])) {
        json_response(false, 'Dữ liệu từ mã QR không hợp lệ.');
    }

    try {
        $pdo = get_pdo();

        // Kiểm tra xem order_code đã tồn tại chưa
        $stmt_check = $pdo->prepare("SELECT id FROM orders WHERE order_code = ?");
        $stmt_check->execute([$data['order_code']]);
        if ($stmt_check->fetch()) {
            json_response(false, 'Mã đơn hàng "' . htmlspecialchars($data['order_code']) . '" đã tồn tại.');
        }

        // Câu lệnh INSERT
        $sql = "INSERT INTO orders (order_code, customer_name, customer_phone, customer_address, product_name, quantity, total_price, payment_method, payment_status, status, created_at) VALUES (:order_code, :customer_name, :customer_phone, :customer_address, :product_name, :quantity, :total_price, :payment_method, :payment_status, :status, :created_at)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':order_code'       => $data['order_code'],
            ':customer_name'    => $data['customer_name'],
            ':customer_phone'   => $data['customer_phone'] ?? '',
            ':customer_address' => $data['customer_address'] ?? '',
            ':product_name'     => $data['product_name'] ?? 'N/A',
            ':quantity'         => (int)($data['quantity'] ?? 1),
            ':total_price'      => (float)($data['total_price'] ?? 0),
            ':payment_method'   => $data['payment_method'] ?? 'COD',
            ':payment_status'   => $data['payment_status'] ?? 'unpaid',
            ':status'           => $data['status'] ?? 'new',
            ':created_at'       => date('Y-m-d H:i:s')
        ]);

        json_response(true, 'Thêm đơn hàng ' . htmlspecialchars($data['order_code']) . ' thành công!');

    } catch (PDOException $e) {
        error_log('PDO Error: ' . $e->getMessage());
        json_response(false, 'Lỗi hệ thống, không thể thêm đơn hàng.');
    }
}

// --- PHẦN LOGIC HIỂN THỊ TRANG HTML ---
// Khối này sẽ chạy KHI người dùng truy cập trang bình thường
session_start();
if (!isset($_SESSION['user_id'])) {
    // Nếu chưa đăng nhập, chuyển hướng về trang login
    // Đây có thể là một lý do gây ra trang trắng nếu file login.php cũng bị lỗi
    header("Location: login.php");
    exit;
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cài đặt - Quét QR Code</title>
    <style>
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; background-color: #f1f5f9; }
        .container { width: 100%; max-width: 600px; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); text-align: center; }
        #qr-reader { width: 100%; max-width: 500px; margin: 20px auto; border: 2px solid #e2e8f0; border-radius: 8px; }
        #start-scan-btn { padding: 12px 25px; font-size: 16px; cursor: pointer; background: #6366f1; color: white; border: none; border-radius: 8px; transition: background 0.3s; }
        #start-scan-btn:hover { background: #4f46e5; }
        #scan-result { margin-top: 20px; font-size: 16px; padding: 15px; border-radius: 8px; display: none; word-wrap: break-word; }
        .success { background-color: #d1fae5; color: #065f46; }
        .error { background-color: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

<div class="container">
    <h1>Thêm đơn hàng bằng mã QR</h1>
    <p>Nhấn nút bên dưới để bắt đầu quét mã QR của đơn hàng.</p>

    <button id="start-scan-btn">Bắt đầu quét</button>
    <div id="qr-reader" style="display: none;"></div>
    <div id="scan-result"></div>
</div>

<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const startButton = document.getElementById('start-scan-btn');
    const qrReaderDiv = document.getElementById('qr-reader');
    const resultDiv = document.getElementById('scan-result');
    let html5QrCode = null;

    function showResult(message, isSuccess) {
        resultDiv.textContent = message;
        resultDiv.className = isSuccess ? 'success' : 'error';
        resultDiv.style.display = 'block';
    }

    function onScanSuccess(decodedText, decodedResult) {
        // Dừng quét
        if (html5QrCode && html5QrCode.isScanning) {
            html5QrCode.stop().then(() => {
                qrReaderDiv.style.display = 'none';
                startButton.style.display = 'block';
            }).catch(err => console.error("Failed to stop scanning.", err));
        }
        
        try {
            const orderData = JSON.parse(decodedText);
            showResult('Đã quét thành công! Đang gửi dữ liệu...', true);
            
            // Gửi dữ liệu lên chính file này, nhưng với tham số action
            fetch('settings.php?action=save_qr_order', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderData)
            })
            .then(response => response.json())
            .then(data => {
                showResult(data.message, data.success);
            })
            .catch(error => {
                console.error('Error:', error);
                showResult('Lỗi: Không thể kết nối đến máy chủ.', false);
            });

        } catch (e) {
            showResult('Lỗi: Mã QR không chứa dữ liệu JSON hợp lệ.', false);
        }
    }

    function onScanFailure(error) { /* Bỏ qua lỗi này */ }

    startButton.addEventListener('click', () => {
        html5QrCode = new Html5Qrcode("qr-reader");
        qrReaderDiv.style.display = 'block';
        startButton.style.display = 'none';
        resultDiv.style.display = 'none';
        
        html5QrCode.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: { width: 250, height: 250 } },
            onScanSuccess,
            onScanFailure
        ).catch(err => {
            showResult('Lỗi: Không thể khởi động camera. Vui lòng cấp quyền truy cập.', false);
            qrReaderDiv.style.display = 'none';
            startButton.style.display = 'block';
        });
    });
});
</script>

</body>
</html>