<?php
// --- LOGIC XỬ LÝ API SPX ---
if (isset($_GET['action']) && $_GET['action'] === 'get_spx_status') {
    header('Content-Type: application/json; charset=utf-8');
    $tracking_code = $_GET['tracking_code'] ?? '';
    if (strpos($tracking_code, '#') === 0) {
        $tracking_code = substr($tracking_code, 1);
    }
    if (empty($tracking_code) || strpos(strtoupper($tracking_code), 'SPX') !== 0) {
        echo json_encode(['success' => false, 'message' => 'Mã vận đơn không hợp lệ.']);
        exit;
    }
    $api_url = "https://spx.vn/shipment/order/open/order/get_order_info?spx_tn=" . urlencode($tracking_code) . "&language_code=vi";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        echo json_encode(['success' => false, 'message' => 'Lỗi kết nối API: ' . curl_error($ch)]);
        curl_close($ch);
        exit;
    }
    curl_close($ch);
    
    echo $response;
    exit;
}

// --- ĐỊNH NGHĨA HÀM translate_status() CHỈ MỘT LẦN ---
function translate_status($status) {
    $map = [
        'new' => 'Đơn mới',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn tất'
    ];
    return $map[$status] ?? ucfirst($status);
}

// --- LOGIC XUẤT BÁO CÁO EXCEL ---
if (isset($_GET['action']) && $_GET['action'] === 'export_excel') {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        die('Chưa đăng nhập');
    }
    
    require_once __DIR__ . '/db.php';
    $pdo = get_pdo();
    
    $month = $_GET['month'] ?? '';
    
    if (!empty($month)) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE DATE_FORMAT(created_at, '%Y-%m') = ? ORDER BY created_at DESC");
        $stmt->execute([$month]);
        $filename_suffix = $month;
    } else {
        $stmt = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC");
        $filename_suffix = date('Y-m-d');
    }
    
    $orders_export = $stmt->fetchAll();
    
    ob_clean();
    
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="bao_cao_don_hang_' . $filename_suffix . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo "\xEF\xBB\xBF";
    
    echo "<table border='1'>";
    echo "<thead>";
    echo "<tr style='background-color: #6366f1; color: white; font-weight: bold;'>";
    echo "<th>Mã đơn hàng</th>";
    echo "<th>Ngày đặt</th>";
    echo "<th>Khách hàng</th>";
    echo "<th>Số điện thoại</th>";
    echo "<th>Địa chỉ</th>";
    echo "<th>Sản phẩm</th>";
    echo "<th>Số lượng</th>";
    echo "<th>Tổng tiền (VND)</th>";
    echo "<th>Thanh toán</th>";
    echo "<th>Trạng thái</th>";
    echo "</tr>";
    echo "</thead>";
    echo "<tbody>";
    
    $total_revenue = 0;
    foreach ($orders_export as $order) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($order['order_code']) . "</td>";
        echo "<td>" . date('d/m/Y H:i', strtotime($order['created_at'])) . "</td>";
        echo "<td>" . htmlspecialchars($order['customer_name']) . "</td>";
        echo "<td>" . htmlspecialchars($order['customer_phone']) . "</td>";
        echo "<td>" . htmlspecialchars($order['customer_address']) . "</td>";
        echo "<td>" . htmlspecialchars($order['product_name']) . "</td>";
        echo "<td style='text-align: center;'>" . htmlspecialchars($order['quantity']) . "</td>";
        echo "<td style='text-align: right;'>" . number_format($order['total_price']) . "</td>";
        echo "<td>" . ($order['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán') . "</td>";
        echo "<td>" . translate_status($order['status']) . "</td>";
        echo "</tr>";
        $total_revenue += $order['total_price'];
    }
    
    echo "<tr style='font-weight: bold; background-color: #f0f0f0;'>";
    echo "<td colspan='7' style='text-align: right;'>TỔNG CỘNG</td>";
    echo "<td style='text-align: right;'>" . number_format($total_revenue) . "</td>";
    echo "<td colspan='2'>" . count($orders_export) . " đơn hàng</td>";
    echo "</tr>";
    
    echo "</tbody>";
    echo "</table>";
    exit;
}

// --- LOGIC CHÍNH CỦA DASHBOARD ---
session_start();
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
}

require_once __DIR__ . '/db.php';
$pdo = get_pdo();

$stats = [
    'new' => ['count' => 0, 'total' => 0],
    'confirmed' => ['count' => 0, 'total' => 0],
    'shipping' => ['count' => 0, 'total' => 0],
    'completed' => ['count' => 0, 'total' => 0],
];
$stmt = $pdo->query("SELECT status, COUNT(*) as c, SUM(total_price) as s FROM orders GROUP BY status");
foreach ($stmt as $row) {
    if (array_key_exists($row['status'], $stats)) {
        $stats[$row['status']] = ['count' => $row['c'], 'total' => $row['s'] ?? 0];
    }
}

$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Quản lý đơn hàng</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
    --primary: #6366f1;
    --primary-dark: #4f46e5;
    --primary-light: #818cf8;
    --secondary: #8b5cf6;
    --success: #10b981;
    --success-dark: #059669;
    --success-light: #34d399;
    --warning: #f59e0b;
    --warning-light: #fbbf24;
    --danger: #ef4444;
    --danger-dark: #dc2626;
    --danger-light: #f87171;
    --info: #3b82f6;
    --info-light: #60a5fa;
    
    --dark-900: #0f172a;
    --dark-800: #1e293b;
    --dark-700: #334155;
    --dark-600: #475569;
    
    --gray-50: #f8fafc;
    --gray-100: #f1f5f9;
    --gray-200: #e2e8f0;
    --gray-300: #cbd5e1;
    --gray-400: #94a3b8;
    --gray-500: #64748b;
    --gray-600: #475569;
    --gray-700: #334155;
    --gray-800: #1e293b;
    --gray-900: #0f172a;
    
    --white: #ffffff;
    --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    --shadow-2xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    --radius: 12px;
    --radius-sm: 8px;
    --radius-lg: 16px;
    --radius-xl: 20px;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    background-attachment: fixed;
    color: var(--gray-700);
    display: flex;
    -webkit-font-smoothing: antialiased;
    min-height: 100vh;
}

/* Sidebar Styling */
.sidebar {
    width: 260px;
    background: var(--dark-900);
    min-height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    bottom: 0;
    display: flex;
    flex-direction: column;
    box-shadow: var(--shadow-xl);
    z-index: 100;
    transition: transform 0.3s ease;
}

.sidebar-header {
    font-size: 24px;
    font-weight: 800;
    padding: 28px 24px;
    margin: 0;
    text-align: center;
    background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
    color: var(--white);
    letter-spacing: 2px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.sidebar ul {
    list-style: none;
    padding: 20px 12px;
    margin: 0;
    flex-grow: 1;
}

.sidebar ul li {
    margin-bottom: 4px;
}

.sidebar ul li a {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 18px;
    text-decoration: none;
    color: var(--gray-400);
    font-size: 15px;
    font-weight: 500;
    border-radius: var(--radius-sm);
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.sidebar ul li a::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 0;
    background: linear-gradient(90deg, var(--primary), var(--secondary));
    transition: width 0.3s ease;
}

.sidebar ul li a:hover,
.sidebar ul li.active a {
    background: rgba(99, 102, 241, 0.15);
    color: var(--white);
    transform: translateX(4px);
}

.sidebar ul li.active a::before {
    width: 4px;
}

/* Main Content Area */
.main {
    margin-left: 260px;
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    background: var(--gray-50);
}

/* Header Styling */
header {
    background: var(--white);
    padding: 20px 32px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid var(--gray-200);
    box-shadow: var(--shadow-sm);
    backdrop-filter: blur(10px);
    position: sticky;
    top: 0;
    z-index: 50;
}

header .page-title {
    font-size: 24px;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    display: flex;
    align-items: center;
    gap: 12px;
}

header .header-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

/* Mobile Menu Toggle */
.mobile-menu-toggle {
    display: none;
    background: var(--primary);
    color: var(--white);
    border: none;
    padding: 8px 12px;
    border-radius: var(--radius-sm);
    font-size: 20px;
    cursor: pointer;
    transition: all 0.3s ease;
    line-height: 1;
}

.mobile-menu-toggle:hover {
    background: var(--primary-dark);
}

/* Overlay cho sidebar mobile */
.sidebar-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 99;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.sidebar-overlay.active {
    display: block;
    opacity: 1;
}

/* Search Bar */
.search-bar {
    position: relative;
    flex: 1;
    max-width: 500px;
    margin: 0 40px;
}

.search-icon {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gray-400);
    pointer-events: none;
    z-index: 1;
}

#searchInput {
    width: 100%;
    padding: 12px 20px 12px 48px;
    border: 2px solid var(--gray-200);
    border-radius: var(--radius);
    font-size: 15px;
    font-family: 'Inter', sans-serif;
    background: var(--gray-50);
    transition: all 0.3s ease;
}

#searchInput:focus {
    outline: none;
    border-color: var(--primary);
    background: var(--white);
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
}

#searchInput::placeholder {
    color: var(--gray-400);
}

/* Buttons */
.btn {
    padding: 10px 20px;
    border: none;
    border-radius: var(--radius-sm);
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: var(--shadow-sm);
    white-space: nowrap;
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: var(--white);
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.btn-primary:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.btn-success {
    background: linear-gradient(135deg, var(--success), var(--success-dark));
    color: var(--white);
}

.btn-success:hover {
    background: var(--success-dark);
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.btn-logout {
    background: #fee2e2;
    color: var(--danger);
    border: 1px solid transparent;
}

.btn-logout:hover {
    background: #fecaca;
    border-color: var(--danger);
    transform: translateY(-2px);
}

.btn-secondary {
    background: var(--gray-200);
    color: var(--gray-700);
}

.btn-secondary:hover {
    background: var(--gray-300);
    color: var(--gray-800);
}

/* Content Area */
.content {
    padding: 32px;
    flex: 1;
}

/* Filter Section */
.filter-section {
    background: var(--white);
    padding: 20px;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow);
    margin-bottom: 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.filter-group label {
    font-weight: 600;
    color: var(--gray-700);
    font-size: 14px;
}

.filter-group input[type="month"] {
    padding: 10px 16px;
    border: 2px solid var(--gray-200);
    border-radius: var(--radius-sm);
    font-size: 15px;
    font-family: 'Inter', sans-serif;
    transition: all 0.3s ease;
    background: var(--gray-50);
}

.filter-group input[type="month"]:focus {
    outline: none;
    border-color: var(--primary);
    background: var(--white);
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
}

.bulk-actions {
    display: none;
    align-items: center;
    gap: 12px;
}

.selected-count {
    font-weight: 600;
    color: var(--primary);
    font-size: 14px;
}

/* Checkbox Styling */
input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: var(--primary);
}

thead input[type="checkbox"] {
    width: 20px;
    height: 20px;
}

/* Stats Cards */
.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 24px;
    margin-bottom: 32px;
}

.stat-box {
    background: var(--white);
    padding: 28px;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow);
    border-left: 5px solid;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat-box::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 100px;
    height: 100px;
    background: radial-gradient(circle, rgba(99, 102, 241, 0.1), transparent);
    border-radius: 50%;
    transform: translate(40%, -40%);
}

.stat-box:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
}

.stat-box.new { border-color: var(--primary); }
.stat-box.confirmed { border-color: var(--warning); }
.stat-box.shipping { border-color: var(--info); }
.stat-box.completed { border-color: var(--success); }

.stat-box h3 {
    margin: 0 0 12px 0;
    font-size: 13px;
    color: var(--gray-500);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.stat-box .count {
    font-size: 36px;
    font-weight: 800;
    margin: 8px 0;
    background: linear-gradient(135deg, var(--gray-800), var(--gray-600));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.stat-box .total {
    font-size: 15px;
    margin-top: 8px;
    color: var(--gray-600);
    font-weight: 500;
}

/* Table Styling */
.table-wrapper {
    background: var(--white);
    border-radius: var(--radius-lg);
    padding: 28px;
    box-shadow: var(--shadow);
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 14px;
}

th, td {
    padding: 18px 16px;
    text-align: left;
    vertical-align: middle;
}

th {
    background: linear-gradient(135deg, var(--gray-50), var(--gray-100));
    font-weight: 700;
    color: var(--gray-700);
    text-transform: uppercase;
    font-size: 12px;
    letter-spacing: 0.5px;
    border-bottom: 2px solid var(--gray-200);
    position: sticky;
    top: 0;
    z-index: 10;
}

tbody tr {
    border-bottom: 1px solid var(--gray-100);
    transition: all 0.2s ease;
}

tbody tr:hover {
    background: var(--gray-50);
    transform: scale(1.01);
    box-shadow: var(--shadow-sm);
}

tbody tr:last-child {
    border-bottom: none;
}

#no-results-row td {
    text-align: center;
    padding: 60px;
    color: var(--gray-500);
    font-size: 16px;
    font-weight: 500;
}

/* Order Code Link */
.order-code {
    color: var(--primary);
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s ease;
    padding: 4px 8px;
    border-radius: var(--radius-sm);
}

.order-code:hover {
    background: rgba(99, 102, 241, 0.1);
    color: var(--primary-dark);
}

/* Status Badges */
.status-badge {
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    display: inline-block;
    white-space: nowrap;
    max-width: 250px;
    overflow: hidden;
    text-overflow: ellipsis;
    vertical-align: middle;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-paid {
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: #065f46;
}

.status-unpaid {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #991b1b;
}

.status-new {
    background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
    color: #3730a3;
}

.status-confirmed {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e;
}

.status-shipping {
    background: linear-gradient(135deg, #dbeafe, #bfdbfe);
    color: #1e40af;
}

.status-completed {
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: #065f46;
}

.status-delivered {
    background: linear-gradient(135deg, #bbf7d0, #86efac) !important;
    color: #14532d !important;
}

.status-pickup_done {
    background: linear-gradient(135deg, #fed7aa, #fdba74) !important;
    color: #7c2d12 !important;
}

.spx-status {
    cursor: pointer;
    background: linear-gradient(135deg, var(--gray-100), var(--gray-200));
    color: var(--gray-700);
    border: 2px solid var(--gray-300);
    transition: all 0.3s ease;
}

.spx-status:hover {
    background: linear-gradient(135deg, var(--gray-200), var(--gray-300));
    transform: scale(1.05);
    box-shadow: var(--shadow);
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 8px;
}

.btn-edit {
    background: var(--white);
    color: var(--gray-700);
    border: 2px solid var(--gray-200);
    padding: 8px 16px;
}

.btn-edit:hover {
    background: var(--gray-50);
    color: var(--gray-900);
    border-color: var(--gray-300);
}

.btn-delete {
    background: #fee2e2;
    color: var(--danger);
    border: 2px solid transparent;
    padding: 8px 16px;
}

.btn-delete:hover {
    background: #fecaca;
    border-color: var(--danger);
    transform: scale(1.05);
}

/* Modal Styling */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(8px);
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background: var(--white);
    margin: 3% auto;
    padding: 0;
    border-radius: var(--radius-lg);
    width: 90%;
    max-width: 650px;
    box-shadow: var(--shadow-xl);
    animation: slideDown 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-50px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 24px 32px;
    border-bottom: 2px solid var(--gray-200);
    background: linear-gradient(135deg, var(--gray-50), var(--white));
}

.modal-header h2 {
    margin: 0;
    font-size: 22px;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.modal-header .close {
    font-size: 28px;
    cursor: pointer;
    color: var(--gray-400);
    transition: all 0.2s ease;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
}

.modal-header .close:hover {
    color: var(--danger);
    background: var(--gray-100);
    transform: rotate(90deg);
}

.modal-body {
    padding: 24px 32px 32px 32px;
    max-height: 70vh;
    overflow-y: auto;
}

.modal-body p {
    line-height: 1.6;
    margin-bottom: 20px;
}

.modal-body p strong {
    color: var(--primary);
}

.modal-body p em {
    font-size: 13px;
    color: var(--gray-600);
}

#detailContent p {
    margin: 0 0 16px;
    line-height: 1.7;
    font-size: 15px;
}

#detailContent p b {
    color: var(--gray-700);
    min-width: 130px;
    display: inline-block;
    font-weight: 700;
}

.modal-footer {
    padding: 20px 32px;
    background: var(--gray-50);
    border-top: 2px solid var(--gray-200);
    border-bottom-left-radius: var(--radius-lg);
    border-bottom-right-radius: var(--radius-lg);
    display: flex;
    justify-content: flex-end;
    gap: 12px;
}

/* Form Styling */
.form-section-title {
    font-size: 17px;
    font-weight: 700;
    margin: 24px 0 16px 0;
    padding-bottom: 10px;
    border-bottom: 2px solid var(--gray-200);
    color: var(--primary);
}

.form-section-title:first-child {
    margin-top: 0;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 16px;
}

.form-group label {
    font-weight: 600;
    font-size: 14px;
    color: var(--gray-700);
}

.form-group input,
.form-group select,
.form-control {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid var(--gray-200);
    border-radius: var(--radius-sm);
    font-size: 15px;
    font-family: 'Inter', sans-serif;
    transition: all 0.3s ease;
    background: var(--gray-50);
    color: var(--gray-700);
}

.form-group input:focus,
.form-group select:focus,
.form-control:focus {
    outline: none;
    border-color: var(--primary);
    background: var(--white);
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
}

.form-group input:disabled {
    background: var(--gray-200);
    color: var(--gray-500);
    cursor: not-allowed;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

/* Status History Modal */
#statusHistoryModal .modal-body ul {
    list-style: none;
    padding: 0;
    margin: 0;
    max-height: 60vh;
    overflow-y: auto;
}

#statusHistoryModal .modal-body li {
    padding: 16px;
    border-bottom: 1px solid var(--gray-200);
    line-height: 1.6;
    transition: background 0.2s ease;
}

#statusHistoryModal .modal-body li:hover {
    background: var(--gray-50);
}

#statusHistoryModal .modal-body li:last-child {
    border-bottom: none;
}

#statusHistoryModal .modal-body .time {
    font-size: 13px;
    color: var(--primary);
    display: block;
    font-weight: 700;
    margin-bottom: 6px;
}

/* Toast Notification */
.toast-notification {
    position: fixed;
    top: 32px;
    right: 32px;
    background: linear-gradient(135deg, var(--success), var(--success-dark));
    color: var(--white);
    padding: 18px 28px;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-xl);
    display: flex;
    align-items: center;
    gap: 14px;
    font-size: 15px;
    font-weight: 600;
    z-index: 2000;
    transform: translateX(calc(100% + 32px));
    opacity: 0;
    transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.4s ease;
}

.toast-notification.show {
    transform: translateX(0);
    opacity: 1;
}

.toast-notification.error {
    background: linear-gradient(135deg, var(--danger), var(--danger-dark));
}

.btn svg {
    vertical-align: middle;
}

#videoModal .modal-content {
    max-width: 900px;
}

#videoContainer {
    background: #000;
    position: relative;
    padding-bottom: 56.25%;
    height: 0;
    overflow: hidden;
}

#videoIframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border: none;
}

/* ============================================
   BOTTOM NAVIGATION MENU - 6 BUTTONS CHUẨN
   ============================================ */

.bottom-nav-menu {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    margin: 0;
    padding: 0 12px;
    width: 100%;
    height: 70px;
    background: var(--dark-900);
    align-items: center;
    justify-content: center;
    z-index: 200;
    box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.3);
    list-style: none;
}

.bottom-nav-item {
    all: unset;
    flex: 1;
    z-index: 100;
    display: flex;
    cursor: pointer;
    position: relative;
    border-radius: 50%;
    align-items: center;
    will-change: transform;
    justify-content: center;
    padding: 14px 0;
    transition: transform 0.7s cubic-bezier(0.4, 0, 0.2, 1);
    max-width: 65px;
}

.bottom-nav-item::before {
    content: "";
    z-index: -1;
    width: 55px;
    height: 55px;
    border-radius: 50%;
    position: absolute;
    transform: scale(0);
    transition: background-color 0.7s ease, transform 0.7s ease;
}

.bottom-nav-item.active {
    transform: translate3d(0, -18px, 0);
}

.bottom-nav-item.active::before {
    transform: scale(1);
    background-color: var(--bgColorItem);
}

.nav-icon {
    width: 26px;
    height: 26px;
    stroke: var(--gray-400);
    fill: transparent;
    stroke-width: 2pt;
    stroke-miterlimit: 10;
    stroke-linecap: round;
    stroke-linejoin: round;
    stroke-dasharray: 400;
    transition: stroke 0.3s ease;
}

.bottom-nav-item.active .nav-icon {
    stroke: var(--white);
    animation: strokeDraw 1.5s reverse;
}
@keyframes strokeDraw {
    100% {
        stroke-dashoffset: 400;
    }
}

.bottom-nav-border {
    left: 0;
    bottom: 99%;
    width: 90px;
    height: 40px;
    position: absolute;
    clip-path: url(#bottom-menu-clip);
    will-change: transform;
    background: var(--dark-900);
    transition: transform 0.7s cubic-bezier(0.4, 0, 0.2, 1);
    pointer-events: none;
}

.svg-container {
    width: 0;
    height: 0;
    position: absolute;
    visibility: hidden;
}
/* Responsive Design - MOBILE TỐI ƯU */
@media (max-width: 1024px) {
    .sidebar {
        width: 220px;
    }

    .main {
        margin-left: 220px;
    }

    .search-bar {
        margin: 0 20px;
        max-width: 300px;
    }
}

@media (max-width: 768px) {
body {
        font-size: 13px;
        overflow-x: hidden;
    }

    .sidebar {
        display: none !important;
    }

    .sidebar-overlay {
        display: none !important;
    }

    .sidebar.mobile-active {
        transform: translateX(0);
    }

    .mobile-menu-toggle {
        display: block;
    }

    .main {
        margin-left: 0;
        width: 100%;
    }

    .content {
        padding: 8px;
        padding-bottom: 85px !important;
        display: flex;
        flex-direction: column;
        height: calc(100vh - 60px);
        overflow: hidden;
    }

    .stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
        margin-bottom: 8px;
        flex-shrink: 0;
    }

    .stat-box {
        padding: 12px;
    }

    .stat-box h3 {
        font-size: 9px;
        margin-bottom: 6px;
    }

    .stat-box .count {
        font-size: 20px;
        margin: 4px 0;
    }

    .stat-box .total {
        font-size: 11px;
        margin-top: 4px;
    }

    header {
        padding: 8px 10px;
        flex-wrap: nowrap;
        position: sticky;
        top: 0;
    }

    header .page-title {
        font-size: 16px;
        gap: 8px;
    }

    .search-bar {
        display: none;
    }

    .header-actions {
        display: flex;
        gap: 6px;
    }

    .header-actions .btn-success,
    .header-actions .btn-logout {
        display: none !important;
    }

    .header-actions .btn {
        padding: 6px 10px;
        font-size: 11px;
    }

    .filter-section {
        padding: 8px;
        margin-bottom: 8px;
        gap: 6px;
        flex-shrink: 0;
    }

    .filter-group {
        width: 100%;
        gap: 6px;
    }

    .filter-group label {
        font-size: 11px;
        display: none;
    }

    .filter-group input[type="month"] {
        width: 100%;
        padding: 6px 10px;
        font-size: 12px;
    }

    .filter-group .btn {
        padding: 6px 10px;
        font-size: 11px;
        flex: 1;
    }

    .bulk-actions {
        width: 100%;
        padding: 6px;
        gap: 6px;
        flex-wrap: wrap;
    }

    .bulk-actions .btn {
        padding: 6px 10px;
        font-size: 11px;
        flex: 1;
    }

    .selected-count {
        font-size: 11px;
        padding: 6px;
        width: 100%;
        text-align: center;
    }

    .table-wrapper {
        padding: 4px;
        flex: 1;
        overflow: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: var(--radius-sm);
    }

    table {
        width: 100%;
        min-width: unset !important;
        font-size: 10px;
        display: block;
        overflow-x: auto;
    }

    thead {
        display: none;
    }

    tbody {
        display: block;
        width: 100%;
    }

    tbody tr {
        display: block;
        margin-bottom: 12px;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-sm);
        padding: 10px;
        background: var(--white);
        position: relative;
    }

    tbody tr:hover {
        transform: none;
        box-shadow: var(--shadow);
    }

    td {
        display: block;
        text-align: left !important;
        padding: 6px 0;
        border: none;
        font-size: 12px;
    }

    td:nth-child(1) {
        position: absolute;
        top: 10px;
        right: 10px;
    }

    td:nth-child(2)::before {
        content: "Mã ĐH: ";
        font-weight: 700;
        color: var(--gray-600);
    }

    td:nth-child(3)::before {
        content: "Ngày: ";
        font-weight: 700;
        color: var(--gray-600);
    }

    td:nth-child(4)::before {
        content: "KH: ";
        font-weight: 700;
        color: var(--gray-600);
    }

    td:nth-child(5)::before {
        content: "SP: ";
        font-weight: 700;
        color: var(--gray-600);
    }

    td:nth-child(6)::before {
        content: "Tổng: ";
        font-weight: 700;
        color: var(--gray-600);
    }

    td:nth-child(7)::before {
        content: "TT: ";
        font-weight: 700;
        color: var(--gray-600);
    }

    td:nth-child(8)::before {
        content: "Trạng thái: ";
        font-weight: 700;
        color: var(--gray-600);
    }

    td:nth-child(9) {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid var(--gray-200);
    }

    .order-code {
        font-size: 12px;
        padding: 3px 6px;
    }

    .status-badge {
        padding: 4px 10px;
        font-size: 10px;
    }

    .action-buttons {
        display: flex;
        flex-direction: row;
        gap: 6px;
    }

    .btn-edit,
    .btn-delete {
        width: 100%;
        padding: 6px 10px;
        font-size: 11px;
    }

    #no-results-row {
        display: block !important;
        text-align: center;
        padding: 40px 20px !important;
    }

    #no-results-row td {
        display: block;
    }

    .modal-content {
        width: 95%;
        margin: 5vh auto;
        max-height: 90vh;
        overflow-y: auto;
    }

    .modal-header {
        padding: 12px 16px;
    }

    .modal-header h2 {
        font-size: 16px;
    }

    .modal-body {
        padding: 12px 16px;
        max-height: 65vh;
    }

    .modal-footer {
        padding: 12px 16px;
        flex-direction: column;
    }

    .modal-footer .btn {
        width: 100%;
        padding: 12px 16px;
        font-size: 14px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group input,
    .form-group select,
    .form-control {
        padding: 10px 12px;
        font-size: 14px;
    }

    .toast-notification {
        top: 10px;
        right: 10px;
        left: 10px;
        padding: 12px 16px;
        font-size: 13px;
    }

    /* HIỂN THỊ BOTTOM NAV TRÊN MOBILE */
    .bottom-nav-menu {
        display: flex !important;
    }
    .bottom-nav-menu {
    display: flex !important;
    height: 65px;
    padding: 0 15px;
}

.bottom-nav-item {
    max-width: 60px;
    padding: 12px 0;
}

.bottom-nav-item.active {
    transform: translate3d(0, -15px, 0);
}

.bottom-nav-item::before {
    width: 50px;
    height: 50px;
}

.nav-icon {
    width: 24px;
    height: 24px;
}

.bottom-nav-border {
    width: 85px;
    height: 38px;
}


    #videoModal .modal-content {
        width: 98%;
        margin: 2vh auto;
    }
    
    #videoContainer {
        padding-bottom: 75%;
    }
}

@media (max-width: 480px) {
    .content {
    height: calc(100vh - 56px);
    padding-bottom: 75px !important;
}


    .stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 6px;
    }

    .stat-box {
        padding: 10px;
    }

    .stat-box .count {
        font-size: 18px;
    }

    .stat-box h3 {
        font-size: 8px;
    }

    .stat-box .total {
        font-size: 10px;
    }

    tbody tr {
        padding: 8px;
        margin-bottom: 10px;
    }

    td {
        font-size: 11px;
        padding: 5px 0;
    }

    .bottom-nav-menu {
    height: 60px;
    padding: 0 8px;
}

.bottom-nav-item {
    max-width: 55px;
    padding: 8px 0;
}

.bottom-nav-item::before {
    width: 45px;
    height: 45px;
}

.nav-icon {
    width: 20px;
    height: 20px;
}

.bottom-nav-border {
    width: 75px;
    height: 32px;
}

}

</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">CONCEPT</div>
    <ul>
        <li class="active"><a href="dashboard.php">📊 Dashboard</a></li>
        <li><a href="reports.php">📈 Báo cáo</a></li>
        <li><a href="admin/users.php">👥 Người dùng</a></li>
        <li><a href="admin/video_record.php">🎥 Quay Video</a></li>
        <li><a href="admin/ai_assistant.php">🤖 AI Trợ lý</a></li>
    </ul>
</div>

<div class="sidebar-overlay"></div>

<div class="main">
    <header>
        <div class="page-title">
            <button class="mobile-menu-toggle"></button>
            Quản lý đơn hàng
        </div>
        <div class="search-bar">
            <span class="search-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </span>
            <input type="text" id="searchInput" placeholder="Tìm theo mã đơn hàng...">
        </div>
        <div class="header-actions">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="admin/users.php" class="btn btn-success">Quản lý quyền</a>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-logout">Đăng xuất</a>
        </div>
    </header>

    <div class="content">
        <div class="filter-section">
            <div class="filter-group">
                <label for="monthFilter">Chọn tháng:</label>
                <input type="month" id="monthFilter" value="<?= date('Y-m') ?>">
                <button class="btn btn-primary" id="btnExportExcel">
                    Xuất Excel
                </button>
                <button class="btn btn-secondary" id="btnExportAll">
                    Xuất tất cả
                </button>
                <button class="btn btn-secondary" id="btnResetFilter">
                    Tất cả
                </button>
            </div>
            <div class="bulk-actions" style="display: none;">
                <button class="btn btn-success" id="btnBulkUpdate">
                    Cập nhật
                </button>
                <button class="btn btn-delete" id="btnBulkDelete">
                    Xóa
                </button>
                <span id="selectedCount" class="selected-count">0 đơn được chọn</span>
            </div>
        </div>

        <div class="stats">
             <div class="stat-box new">
                <h3>ĐƠN HÀNG MỚI</h3>
                <div class="count"><?= $stats['new']['count'] ?></div>
                <div class="total"><?= number_format($stats['new']['total']) ?>đ</div>
            </div>
            <div class="stat-box confirmed">
                <h3>ĐÃ XÁC NHẬN</h3>
                <div class="count"><?= $stats['confirmed']['count'] ?></div>
                <div class="total"><?= number_format($stats['confirmed']['total']) ?>đ</div>
            </div>
            <div class="stat-box shipping">
                <h3>ĐANG VẬN CHUYỂN</h3>
                <div class="count"><?= $stats['shipping']['count'] ?></div>
                <div class="total"><?= number_format($stats['shipping']['total']) ?>đ</div>
            </div>
            <div class="stat-box completed">
                <h3>HOÀN TẤT</h3>
                <div class="count"><?= $stats['completed']['count'] ?></div>
                <div class="total"><?= number_format($stats['completed']['total']) ?>đ</div>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAllCheckbox"></th>
                        <th>Đơn hàng</th>
                        <th>Ngày đặt</th>
                        <th>Khách hàng</th>
                        <th>Sản phẩm</th>
                        <th>Tổng tiền</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody id="ordersTableBody">
                    <?php foreach ($orders as $o): ?>
                    <tr data-created-month="<?= date('Y-m', strtotime($o['created_at'])) ?>">
                        <td><input type="checkbox" class="row-checkbox"></td>
                        <td><a href="#" class="order-code" 
                            data-code="<?= htmlspecialchars($o['order_code']) ?>" 
                            data-name="<?= htmlspecialchars($o['customer_name']) ?>" 
                            data-phone="<?= htmlspecialchars($o['customer_phone']) ?>" 
                            data-address="<?= htmlspecialchars($o['customer_address']) ?>" 
                            data-product="<?= htmlspecialchars($o['product_name']) ?>" 
                            data-qty="<?= htmlspecialchars($o['quantity']) ?>" 
                            data-price="<?= htmlspecialchars($o['total_price']) ?>" 
                            data-payment="<?= htmlspecialchars($o['payment_status']) ?>" 
                            data-status="<?= htmlspecialchars($o['status']) ?>" 
                            data-created="<?= htmlspecialchars($o['created_at']) ?>"
                            data-video="<?= htmlspecialchars($o['video_link'] ?? '') ?>">#<?= htmlspecialchars($o['order_code']) ?></a></td>

                        <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
                        <td><?= htmlspecialchars($o['customer_name']) ?><br><span style="color: #6b7280; font-size: 11px;"><?= htmlspecialchars($o['customer_phone']) ?></span></td>
                        <td><?= htmlspecialchars($o['product_name']) ?> <strong>(x<?= htmlspecialchars($o['quantity']) ?>)</strong></td>
                        <td><?= number_format($o['total_price']) ?>đ</td>
                        <td><span class="status-badge status-<?= htmlspecialchars($o['payment_status']) ?>"><?= $o['payment_status'] === 'paid' ? 'Đã TT' : 'Chưa TT' ?></span></td>
                        <td>
                            <?php if (stripos($o['order_code'], 'SPX') !== false): ?>
                                <span class="status-badge spx-status" data-order-code="<?= htmlspecialchars($o['order_code']) ?>">
                                    Đang tải...
                                </span>
                            <?php else: ?>
                                <span class="status-badge status-<?= htmlspecialchars($o['status']) ?>"><?= translate_status($o['status']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn btn-edit" 
                                    data-id="<?= htmlspecialchars($o['id']) ?>" 
                                    data-code="<?= htmlspecialchars($o['order_code']) ?>" 
                                    data-name="<?= htmlspecialchars($o['customer_name']) ?>" 
                                    data-phone="<?= htmlspecialchars($o['customer_phone']) ?>" 
                                    data-address="<?= htmlspecialchars($o['customer_address']) ?>" 
                                    data-product="<?= htmlspecialchars($o['product_name']) ?>" 
                                    data-qty="<?= htmlspecialchars($o['quantity']) ?>" 
                                    data-price="<?= htmlspecialchars($o['total_price']) ?>" 
                                    data-payment="<?= htmlspecialchars($o['payment_status']) ?>" 
                                    data-status="<?= htmlspecialchars($o['status']) ?>">Sửa</button>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                <button class="btn btn-delete" data-id="<?= htmlspecialchars($o['id']) ?>">Xóa</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr id="no-results-row" style="display: none;">
                        <td colspan="9">Không tìm thấy đơn hàng nào phù hợp.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ANIMATED BOTTOM NAVIGATION - 6 BUTTONS -->
<menu class="bottom-nav-menu">
    <button class="bottom-nav-item active" data-page="dashboard" style="--bgColorItem: #6366f1;">

        <svg class="nav-icon" viewBox="0 0 24 24">
            <rect x="3" y="3" width="7" height="7"></rect>
            <rect x="14" y="3" width="7" height="7"></rect>
            <rect x="14" y="14" width="7" height="7"></rect>
            <rect x="3" y="14" width="7" height="7"></rect>
        </svg>
    </button>

    <button class="bottom-nav-item" data-page="reports" style="--bgColorItem: #8b5cf6;">
        <svg class="nav-icon" viewBox="0 0 24 24">
            <line x1="12" y1="20" x2="12" y2="10"></line>
            <line x1="18" y1="20" x2="18" y2="4"></line>
            <line x1="6" y1="20" x2="6" y2="16"></line>
        </svg>
    </button>

    <button class="bottom-nav-item" data-page="users" style="--bgColorItem: #10b981;">
        <svg class="nav-icon" viewBox="0 0 24 24">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
        </svg>
    </button>

    <button class="bottom-nav-item" data-page="video" style="--bgColorItem: #f59e0b;">
        <svg class="nav-icon" viewBox="0 0 24 24">
            <polygon points="23 7 16 12 23 17 23 7"></polygon>
            <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
        </svg>
    </button>

    <button class="bottom-nav-item" data-page="ai" style="--bgColorItem: #ec4899;">
        <svg class="nav-icon" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10"></circle>
            <circle cx="12" cy="12" r="3"></circle>
            <line x1="12" y1="2" x2="12" y2="6"></line>
            <line x1="12" y1="18" x2="12" y2="22"></line>
            <line x1="4.93" y1="4.93" x2="7.76" y2="7.76"></line>
            <line x1="16.24" y1="16.24" x2="19.07" y2="19.07"></line>
            <line x1="2" y1="12" x2="6" y2="12"></line>
            <line x1="18" y1="12" x2="22" y2="12"></line>
            <line x1="4.93" y1="19.07" x2="7.76" y2="16.24"></line>
            <line x1="16.24" y1="7.76" x2="19.07" y2="4.93"></line>
        </svg>
    </button>

    <button class="bottom-nav-item" data-page="logout" style="--bgColorItem: #ef4444;">
        <svg class="nav-icon" viewBox="0 0 24 24">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
            <polyline points="16 17 21 12 16 7"></polyline>
            <line x1="21" y1="12" x2="9" y2="12"></line>
        </svg>
    </button>

    <div class="bottom-nav-border"></div>
</menu>

<div class="svg-container">
    <svg viewBox="0 0 202.9 45.5">
        <clipPath id="bottom-menu-clip" clipPathUnits="objectBoundingBox" transform="scale(0.0049285362247413 0.021978021978022)">
            <path d="M6.7,45.5c5.7,0.1,14.1-0.4,23.3-4c5.7-2.3,9.9-5,18.1-10.5c10.7-7.1,11.8-9.2,20.6-14.3c5-2.9,9.2-5.2,15.2-7
                c7.1-2.1,13.3-2.3,17.6-2.1c4.2-0.2,10.5,0.1,17.6,2.1c6.1,1.8,10.2,4.1,15.2,7c8.8,5,9.9,7.1,20.6,14.3c8.3,5.5,12.4,8.2,18.1,10.5
                c9.2,3.6,17.6,4.2,23.3,4H6.7z"/>
        </clipPath>
    </svg>
</div>



<!-- Modal chi tiết đơn hàng -->
<div id="detailModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Chi tiết đơn hàng</h2>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <div id="detailContent"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-primary" id="btnWatchPackingVideo">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 6px;">
                    <polygon points="5 3 19 12 5 21 5 3"></polygon>
                </svg>
                Xem video đóng gói
            </button>
            <button class="btn btn-secondary close-modal-btn">Đóng</button>
        </div>
    </div>
</div>

<!-- Modal video đóng gói -->
<div id="videoModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Video đóng gói đơn hàng</h2>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body" style="padding: 0;">
            <div id="videoContainer">
                <iframe id="videoIframe" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary close-modal-btn">Đóng</button>
        </div>
    </div>
</div>

<!-- Modal chỉnh sửa đơn hàng -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <form id="editForm" method="post" action="order_update.php">
            <div class="modal-header">
                <h2>Chỉnh sửa đơn hàng</h2>
                <span class="close">&times;</span>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="e-id">
                <h3 class="form-section-title">Thông tin khách hàng</h3>
                <div class="form-group">
                    <label for="e-code">Mã đơn hàng</label>
                    <input type="text" id="e-code" disabled>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="e-name">Tên khách hàng</label>
                        <input type="text" name="customer_name" id="e-name" required>
                    </div>
                    <div class="form-group">
                        <label for="e-phone">Số điện thoại</label>
                        <input type="text" name="customer_phone" id="e-phone" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="e-address">Địa chỉ</label>
                    <input type="text" name="customer_address" id="e-address">
                </div>
                <h3 class="form-section-title">Thông tin sản phẩm</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="e-product">Tên sản phẩm</label>
                        <input type="text" name="product_name" id="e-product" required>
                    </div>
                    <div class="form-group">
                        <label for="e-qty">Số lượng</label>
                        <input type="number" name="quantity" id="e-qty" required min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label for="e-price">Tổng tiền (VND)</label>
                    <input type="number" name="total_price" id="e-price" required min="0" step="1000">
                </div>
                 <h3 class="form-section-title">Tình trạng đơn hàng</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="e-payment">Trạng thái thanh toán</label>
                        <select name="payment_status" id="e-payment">
                            <option value="unpaid">Chưa thanh toán</option>
                            <option value="paid">Đã thanh toán</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="e-status">Trạng thái đơn hàng</label>
                        <select name="status" id="e-status">
                            <option value="new">Đơn mới</option>
                            <option value="confirmed">Đã xác nhận</option>
                            <option value="shipping">Đang vận chuyển</option>
                            <option value="completed">Hoàn tất</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary close-modal-btn">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal cập nhật hàng loạt -->
<div id="bulkUpdateModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Cập nhật trạng thái hàng loạt</h2>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <p>Nhập trạng thái mới cho <strong id="bulkUpdateCount"></strong> đơn hàng đã chọn:</p>
            
            <div class="form-group">
                <label for="bulkStatusSelect">Trạng thái đơn hàng</label>
                <select id="bulkStatusSelect" class="form-control">
                    <option value="">-- Chọn trạng thái --</option>
                    <option value="new">Đơn mới</option>
                    <option value="confirmed">Đã xác nhận</option>
                    <option value="shipping">Đang vận chuyển</option>
                    <option value="completed">Hoàn tất</option>
                </select>
            </div>

            <div class="form-group">
                <label for="bulkPaymentSelect">Trạng thái thanh toán</label>
                <select id="bulkPaymentSelect" class="form-control">
                    <option value="">-- Không thay đổi --</option>
                    <option value="unpaid">Chưa thanh toán</option>
                    <option value="paid">Đã thanh toán</option>
                </select>
            </div>

            <p style="margin-top: 16px;">
                <em>* Chỉ cập nhật những trường đã chọn, trường "Không thay đổi" sẽ giữ nguyên giá trị hiện tại</em>
            </p>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary close-modal-btn">Hủy</button>
            <button class="btn btn-primary" id="btnConfirmBulkUpdate">Xác nhận</button>
        </div>
    </div>
</div>

<!-- Modal lịch sử vận chuyển -->
<div id="statusHistoryModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="history-modal-title">Lịch sử vận chuyển</h2>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <ul id="history-list"></ul>
        </div>
    </div>
</div>

<!-- Toast notification -->
<div id="toast" class="toast-notification">
    <span id="toast-message"></span>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const detailModal = document.getElementById("detailModal");
    const editModal = document.getElementById("editModal");
    const videoModal = document.getElementById("videoModal");
    const videoIframe = document.getElementById("videoIframe");
    const bulkUpdateModal = document.getElementById('bulkUpdateModal');
    const statusHistoryModal = document.getElementById('statusHistoryModal');
    const editForm = document.getElementById("editForm");
    const modals = document.querySelectorAll(".modal");
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.getElementById('ordersTableBody');
    const allRows = tableBody.querySelectorAll('tr:not(#no-results-row)');
    const noResultsRow = document.getElementById('no-results-row');
    let currentOrderCode = '';
    let currentVideoLink = '';


    function translate_status(status) {
        const map = {
            'new': 'Đơn mới', 'confirmed': 'Đã xác nhận',
            'shipping': 'Đang vận chuyển', 'completed': 'Hoàn tất'
        };
        return map[status] || status;
    }

    let toastTimeout;
    function showToast(message, isSuccess = true) {
        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toast-message');
        clearTimeout(toastTimeout);
        toastMessage.textContent = message;
        if (isSuccess) {
            toast.classList.remove('error');
        } else {
            toast.classList.add('error');
        }
        toast.classList.add('show');
        toastTimeout = setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }

    const closeModal = (modal) => {
        if (modal) {
            modal.style.display = "none";
            if (modal.id === 'videoModal') {
                videoIframe.src = '';
                videoIframe.style.display = 'block';
                const videoContainer = document.getElementById('videoContainer');
                const videoPlayer = videoContainer.querySelector('video');
                if (videoPlayer) {
                    videoPlayer.remove();
                }
            }
        }
    };


    // --- LOGIC CHO CHECKBOX VÀ BULK ACTIONS ---
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    const rowCheckboxes = document.querySelectorAll('.row-checkbox');
    const bulkActionsDiv = document.querySelector('.bulk-actions');
    const selectedCountSpan = document.getElementById('selectedCount');

    function updateSelectedCount() {
        const checkedCount = document.querySelectorAll('.row-checkbox:checked').length;
        selectedCountSpan.textContent = `${checkedCount} đơn được chọn`;
        
        if (checkedCount > 0) {
            bulkActionsDiv.style.display = 'flex';
        } else {
            bulkActionsDiv.style.display = 'none';
        }
        
        if (checkedCount === rowCheckboxes.length && rowCheckboxes.length > 0) {
            selectAllCheckbox.checked = true;
            selectAllCheckbox.indeterminate = false;
        } else if (checkedCount > 0) {
            selectAllCheckbox.indeterminate = true;
        } else {
            selectAllCheckbox.checked = false;
            selectAllCheckbox.indeterminate = false;
        }
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            rowCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
            updateSelectedCount();
        });
    }

    rowCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedCount);
    });

    // --- LOGIC BULK UPDATE VỚI POPUP ---
    const bulkStatusSelect = document.getElementById('bulkStatusSelect');
    const bulkPaymentSelect = document.getElementById('bulkPaymentSelect');
    const bulkUpdateCount = document.getElementById('bulkUpdateCount');
    const btnConfirmBulkUpdate = document.getElementById('btnConfirmBulkUpdate');

    document.getElementById('btnBulkUpdate')?.addEventListener('click', function() {
        const selectedIds = Array.from(document.querySelectorAll('.row-checkbox:checked'))
            .map(cb => cb.closest('tr').querySelector('.btn-edit')?.dataset.id)
            .filter(id => id);
        
        if (selectedIds.length === 0) {
            showToast('Vui lòng chọn ít nhất một đơn hàng', false);
            return;
        }
        
        btnConfirmBulkUpdate.dataset.selectedIds = JSON.stringify(selectedIds);
        bulkUpdateCount.textContent = selectedIds.length;
        bulkStatusSelect.value = '';
        bulkPaymentSelect.value = '';
        bulkUpdateModal.style.display = 'block';
    });

    btnConfirmBulkUpdate?.addEventListener('click', function() {
        const newStatus = bulkStatusSelect.value;
        const newPayment = bulkPaymentSelect.value;
        const selectedIds = JSON.parse(this.dataset.selectedIds || '[]');
        
        if (!newStatus && !newPayment) {
            showToast('Vui lòng chọn ít nhất một trạng thái cần cập nhật', false);
            return;
        }
        
        if (selectedIds.length === 0) {
            showToast('Không có đơn hàng nào được chọn', false);
            return;
        }
        
        const originalText = this.textContent;
        this.textContent = 'Đang xử lý...';
        this.disabled = true;
        
        const formData = new FormData();
        formData.append('action', 'bulk_update');
        formData.append('ids', JSON.stringify(selectedIds));
        if (newStatus) {
            formData.append('status', newStatus);
        }
        if (newPayment) {
            formData.append('payment_status', newPayment);
        }
        
        fetch('order_bulk_actions.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            showToast(data.message, data.success);
            if (data.success) {
                bulkUpdateModal.style.display = 'none';
                setTimeout(() => location.reload(), 1500);
            } else {
                this.textContent = originalText;
                this.disabled = false;
            }
        })
        .catch(error => {
            console.error('Lỗi:', error);
            showToast('Có lỗi xảy ra', false);
            this.textContent = originalText;
            this.disabled = false;
        });
    });

    document.getElementById('btnBulkDelete')?.addEventListener('click', function() {
        const selectedIds = Array.from(document.querySelectorAll('.row-checkbox:checked'))
            .map(cb => cb.closest('tr').querySelector('.btn-delete')?.dataset.id)
            .filter(id => id);
        
        if (selectedIds.length === 0) {
            showToast('Vui lòng chọn ít nhất một đơn hàng', false);
            return;
        }
        
        if (!confirm(`Bạn có chắc chắn muốn xóa ${selectedIds.length} đơn hàng đã chọn?`)) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'bulk_delete');
        formData.append('ids', JSON.stringify(selectedIds));
        
        fetch('order_bulk_actions.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            showToast(data.message, data.success);
            if (data.success) {
                setTimeout(() => location.reload(), 1500);
            }
        })
        .catch(error => {
            console.error('Lỗi:', error);
            showToast('Có lỗi xảy ra', false);
        });
    });

    // --- LOGIC XUẤT EXCEL VÀ LỌC THÁNG ---
    document.getElementById('btnExportExcel')?.addEventListener('click', function() {
        const month = document.getElementById('monthFilter').value;
        if (!month) {
            showToast('Vui lòng chọn tháng', false);
            return;
        }
        window.location.href = `?action=export_excel&month=${month}`;
        showToast('Đang tải xuống báo cáo...', true);
    });

    document.getElementById('btnExportAll')?.addEventListener('click', function() {
        window.location.href = `?action=export_excel`;
        showToast('Đang tải xuống tất cả đơn hàng...', true);
    });

    document.getElementById('btnResetFilter')?.addEventListener('click', function() {
        document.getElementById('monthFilter').value = '';
        allRows.forEach(row => {
            row.style.display = '';
        });
        noResultsRow.style.display = 'none';
    });

    document.getElementById('monthFilter')?.addEventListener('change', function() {
        const selectedMonth = this.value;
        let visibleRows = 0;
        
        if (!selectedMonth) {
            allRows.forEach(row => {
                row.style.display = '';
                visibleRows++;
            });
        } else {
            allRows.forEach(row => {
                const createdMonth = row.dataset.createdMonth;
                if (createdMonth === selectedMonth) {
                    row.style.display = '';
                    visibleRows++;
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        noResultsRow.style.display = (visibleRows === 0) ? 'table-row' : 'none';
    });

    // --- LOGIC MOBILE SIDEBAR TOGGLE ---
    const menuBtn = document.querySelector('.mobile-menu-toggle');
    const overlay = document.querySelector('.sidebar-overlay');
    const sidebar = document.querySelector('.sidebar');

    menuBtn.addEventListener('click', function() {
        sidebar.classList.toggle('mobile-active');
        overlay.classList.toggle('active');
    });

    overlay.addEventListener('click', function() {
        sidebar.classList.remove('mobile-active');
        overlay.classList.remove('active');
    });

    document.querySelectorAll('.sidebar a').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                sidebar.classList.remove('mobile-active');
                overlay.classList.remove('active');
            }
        });
    });

    // --- BOTTOM NAVIGATION MENU LOGIC ---
    const bottomMenu = document.querySelector(".bottom-nav-menu");
    const bottomNavItems = document.querySelectorAll(".bottom-nav-item");
    const bottomNavBorder = document.querySelector(".bottom-nav-border");
    let activeBottomItem = document.querySelector(".bottom-nav-item.active");

    function clickBottomNavItem(item, index) {
        if (activeBottomItem == item) return;
        
        if (activeBottomItem) {
            activeBottomItem.classList.remove("active");
        }
        
        item.classList.add("active");
        activeBottomItem = item;
        offsetBottomNavBorder(activeBottomItem, bottomNavBorder);
        
        const page = item.dataset.page;
        handleBottomNavigation(page);
    }

    function offsetBottomNavBorder(element, border) {
        if (!bottomMenu || !element || !border) return;
        
        const offsetActiveItem = element.getBoundingClientRect();
        const menuRect = bottomMenu.getBoundingClientRect();
        const left = Math.floor(
            offsetActiveItem.left - menuRect.left - 
            (border.offsetWidth - offsetActiveItem.width) / 2
        ) + "px";
        border.style.transform = `translate3d(${left}, 0, 0)`;
    }

function handleBottomNavigation(page) {
    switch(page) {
        case 'dashboard':
            // Đang ở dashboard rồi
            break;
        case 'reports':
            window.location.href = 'reports.php';
            break;
        case 'users':
            window.location.href = 'admin/users.php';
            break;
        case 'video':
            window.location.href = 'admin/video_record.php';
            break;
        case 'ai':
            window.location.href = 'admin/ai_assistant.php';
            break;
        case 'logout':
            if (confirm('Bạn có chắc muốn đăng xuất?')) {
                window.location.href = 'logout.php';
            }
            break;
    }
}




    if (activeBottomItem && bottomNavBorder) {
        setTimeout(() => {
            offsetBottomNavBorder(activeBottomItem, bottomNavBorder);
        }, 100);
    }

    bottomNavItems.forEach((item, index) => {
        item.addEventListener("click", () => clickBottomNavItem(item, index));
    });

    let resizeTimeout;
    window.addEventListener("resize", () => {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(() => {
            if (activeBottomItem && bottomNavBorder) {
                offsetBottomNavBorder(activeBottomItem, bottomNavBorder);
            }
        }, 100);
    });

    // --- LOGIC CHI TIẾT ĐƠN HÀNG ---
    document.querySelectorAll(".order-code").forEach(link => {
        link.addEventListener("click", function(e) {
            e.preventDefault();
            currentOrderCode = this.dataset.code;
            currentVideoLink = this.dataset.video;
            const content = `
                <p><b>Mã đơn:</b> #${this.dataset.code}</p>
                <p><b>Ngày đặt:</b> ${new Date(this.dataset.created).toLocaleString('vi-VN')}</p>
                <p><b>Khách hàng:</b> ${this.dataset.name}</p>
                <p><b>Điện thoại:</b> ${this.dataset.phone}</p>
                <p><b>Địa chỉ:</b> ${this.dataset.address}</p>
                <p><b>Sản phẩm:</b> ${this.dataset.product} (x${this.dataset.qty})</p>
                <p><b>Tổng tiền:</b> ${new Intl.NumberFormat('vi-VN').format(this.dataset.price)}đ</p>
                <p><b>Thanh toán:</b> <span class="status-badge status-${this.dataset.payment}">${this.dataset.payment === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán'}</span></p>
                <p><b>Trạng thái:</b> <span class="status-badge status-${this.dataset.status}">${translate_status(this.dataset.status)}</span></p>
            `;
            document.getElementById("detailContent").innerHTML = content;
            detailModal.style.display = "block";
        });
    });

    const btnWatchPackingVideo = document.getElementById('btnWatchPackingVideo');
    if (btnWatchPackingVideo) {
        btnWatchPackingVideo.addEventListener('click', function() {
            if (!currentOrderCode) {
                showToast('Không tìm thấy thông tin đơn hàng', false);
                return;
            }
            
            if (!currentVideoLink || currentVideoLink === '' || currentVideoLink === 'NULL' || currentVideoLink === 'null') {
                showToast('Đơn hàng này chưa có video đóng gói', false);
                return;
            }
            
            let embedUrl = '';
            
            if (currentVideoLink.includes('drive.google.com')) {
                let fileId = '';
                if (currentVideoLink.includes('/file/d/')) {
                    fileId = currentVideoLink.split('/file/d/')[1].split('/')[0];
                } else if (currentVideoLink.includes('id=')) {
                    fileId = currentVideoLink.split('id=')[1].split('&')[0];
                }
                embedUrl = `https://drive.google.com/file/d/${fileId}/preview`;
            } 
            else if (currentVideoLink.includes('youtube.com') || currentVideoLink.includes('youtu.be')) {
                let videoId = '';
                if (currentVideoLink.includes('youtube.com/watch?v=')) {
                    videoId = currentVideoLink.split('v=')[1].split('&')[0];
                } else if (currentVideoLink.includes('youtu.be/')) {
                    videoId = currentVideoLink.split('youtu.be/')[1].split('?')[0];
                } else if (currentVideoLink.includes('youtube.com/embed/')) {
                    videoId = currentVideoLink.split('embed/')[1].split('?')[0];
                }
                embedUrl = `https://www.youtube.com/embed/${videoId}?autoplay=1`;
            }
            else if (currentVideoLink.match(/\.(mp4|webm|ogg)$/i)) {
                videoIframe.style.display = 'none';
                const videoPlayer = document.createElement('video');
                videoPlayer.src = currentVideoLink;
                videoPlayer.controls = true;
                videoPlayer.autoplay = true;
                videoPlayer.style.width = '100%';
                videoPlayer.style.height = '100%';
                document.getElementById('videoContainer').appendChild(videoPlayer);
            }
            else {
                embedUrl = currentVideoLink;
            }
            
            if (embedUrl) {
                videoIframe.src = embedUrl;
                videoIframe.style.display = 'block';
            }
            
            detailModal.style.display = 'none';
            videoModal.style.display = 'block';
        });
    }


    // --- LOGIC CHỈNH SỬA ---
    document.querySelectorAll(".btn-edit").forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("e-id").value = this.dataset.id;
            document.getElementById("e-code").value = `#${this.dataset.code}`;
            document.getElementById("e-name").value = this.dataset.name;
            document.getElementById("e-phone").value = this.dataset.phone;
            document.getElementById("e-address").value = this.dataset.address;
            document.getElementById("e-product").value = this.dataset.product;
            document.getElementById("e-qty").value = this.dataset.qty;
            document.getElementById("e-price").value = this.dataset.price;
            document.getElementById("e-payment").value = this.dataset.payment;
            document.getElementById("e-status").value = this.dataset.status;
            editModal.style.display = "block";
        });
    });

    if (editForm) {
        editForm.addEventListener("submit", function(e) {
            e.preventDefault();
            const saveButton = this.querySelector('button[type="submit"]');
            const originalButtonText = saveButton.textContent;
            saveButton.textContent = 'Đang lưu...';
            saveButton.disabled = true;
            const formData = new FormData(this);
            fetch('order_update.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                showToast(data.message, data.success);
                if (data.success) {
                    setTimeout(() => location.reload(), 1500);
                } else {
                    saveButton.textContent = originalButtonText;
                    saveButton.disabled = false;
                }
            })
            .catch(error => {
                console.error('Lỗi khi sửa đơn hàng:', error);
                showToast('Có lỗi kết nối, vui lòng thử lại.', false);
                saveButton.textContent = originalButtonText;
                saveButton.disabled = false;
            });
        });
    }

    // --- LOGIC XÓA ---
    document.querySelectorAll('.btn-delete').forEach(button => {
        button.addEventListener('click', function() {
            const orderId = this.dataset.id;
            const row = this.closest('tr');
            if (!confirm('Bạn có chắc chắn muốn xóa vĩnh viễn đơn hàng này không?')) { return; }
            const formData = new FormData();
            formData.append('id', orderId);
            fetch('order_delete.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                showToast(data.message, data.success);
                if (data.success) {
                    row.style.transition = 'opacity 0.3s ease-out';
                    row.style.opacity = '0';
                    setTimeout(() => row.remove(), 300);
                }
            })
            .catch(error => {
                console.error('Lỗi khi xóa đơn hàng:', error);
                showToast('Có lỗi kết nối, vui lòng thử lại.', false);
            });
        });
    });
    
    // --- LOGIC TÌM KIẾM ---
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            let visibleRows = 0;
            allRows.forEach(row => {
                const orderCodeCell = row.querySelector('.order-code');
                if (orderCodeCell) {
                    const orderCode = orderCodeCell.textContent.toLowerCase().trim();
                    if (orderCode.includes(searchTerm)) {
                        row.style.display = '';
                        visibleRows++;
                    } else {
                        row.style.display = 'none';
                    }
                }
            });
            noResultsRow.style.display = (visibleRows === 0) ? 'table-row' : 'none';
        });
    }

    // --- LOGIC CHO TÍNH NĂNG SPX ---
    const historyList = document.getElementById('history-list');
    const historyModalTitle = document.getElementById('history-modal-title');

    async function fetchAndUpdateStatus(element) {
        let orderCode = element.dataset.orderCode;
        if (!orderCode) return;
        
        try {
            const response = await fetch(`?action=get_spx_status&tracking_code=${encodeURIComponent(orderCode)}`);
            const data = await response.json();

            if (data && data.data && data.data.sls_tracking_info && data.data.sls_tracking_info.records) {
                const trackingHistory = data.data.sls_tracking_info.records;
                
                if (trackingHistory.length > 0) {
                    const latestStatus = trackingHistory[0];
                    element.textContent = latestStatus.description;
                    
                    if(latestStatus.tracking_name && latestStatus.tracking_name.toLowerCase().includes('delivered')) element.classList.add('status-delivered');
                    if(latestStatus.tracking_name && latestStatus.tracking_name.toLowerCase().includes('pickup_done')) element.classList.add('status-pickup_done');
                    
                    element.dataset.history = JSON.stringify(trackingHistory);
                } else {
                    element.textContent = 'Chưa có thông tin';
                }
            } else {
                element.textContent = data.msg || data.message || 'Lỗi không xác định';
            }
        } catch (error) {
            console.error('Lỗi khi fetch status:', error);
            element.textContent = 'Lỗi kết nối API';
        }
    }

    document.querySelectorAll('.spx-status').forEach(fetchAndUpdateStatus);

    tableBody.addEventListener('click', function(e) {
        const target = e.target;
        if (target && target.classList.contains('spx-status')) {
            const historyData = target.dataset.history;
            let orderCode = target.dataset.orderCode;
            
            if (historyData) {
                const history = JSON.parse(historyData);
                let html = '';

                history.forEach(item => {
                    const date = new Date(item.actual_time * 1000);
                    const formattedDate = date.toLocaleString('vi-VN', {
                        day: '2-digit', month: '2-digit', year: 'numeric',
                        hour: '2-digit', minute: '2-digit'
                    });
                    html += `<li><span class="time">${formattedDate}</span>${item.description}</li>`;
                });
                
                historyList.innerHTML = html || '<li>Không có dữ liệu lịch sử.</li>';
                historyModalTitle.textContent = `Lịch sử đơn hàng #${orderCode.replace('#','')}`;
                statusHistoryModal.style.display = 'block';
            } else {
                showToast('Chưa có dữ liệu lịch sử cho đơn hàng này.', false);
            }
        }
    });

    // --- LOGIC ĐÓNG MODAL CHUNG ---
    document.querySelectorAll(".close, .close-modal-btn").forEach(btn => {
        btn.addEventListener("click", () => closeModal(btn.closest('.modal')));
    });
    window.addEventListener("click", (e) => {
        modals.forEach(modal => {
            if (e.target === modal) closeModal(modal);
        });
    });
    window.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            modals.forEach(modal => closeModal(modal));
        }
    });
});
</script>

</body>
</html>
