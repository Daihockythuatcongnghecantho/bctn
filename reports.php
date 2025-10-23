<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/db.php';
$pdo = get_pdo();

/* --- DOANH THU TỔNG QUAN --- */
$revenueToday = $pdo->query("SELECT SUM(total_price) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn() ?? 0;
$revenueYesterday = $pdo->query("SELECT SUM(total_price) FROM orders WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)")->fetchColumn() ?? 0;
$revenueThisMonth = $pdo->query("SELECT SUM(total_price) FROM orders WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())")->fetchColumn() ?? 0;
$revenueLastMonth = $pdo->query("SELECT SUM(total_price) FROM orders WHERE YEAR(created_at) = YEAR(CURDATE() - INTERVAL 1 MONTH) AND MONTH(created_at) = MONTH(CURDATE() - INTERVAL 1 MONTH)")->fetchColumn() ?? 0;
$revenueThisYear = $pdo->query("SELECT SUM(total_price) FROM orders WHERE YEAR(created_at) = YEAR(CURDATE())")->fetchColumn() ?? 0;
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

// Tính phần trăm thay đổi
$todayChange = $revenueYesterday > 0 ? (($revenueToday - $revenueYesterday) / $revenueYesterday * 100) : 0;
$monthChange = $revenueLastMonth > 0 ? (($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth * 100) : 0;

/* --- BIỂU ĐỒ DOANH THU THEO THÁNG --- */
$monthly = $pdo->query("SELECT DATE_FORMAT(created_at, '%m/%Y') as month, SUM(total_price) as revenue FROM orders GROUP BY month ORDER BY MIN(created_at) ASC")->fetchAll();
$months = array_column($monthly, 'month');
$revenues = array_map('intval', array_column($monthly, 'revenue'));

/* --- BIỂU ĐỒ TRẠNG THÁI ĐƠN HÀNG --- */
$statusData = $pdo->query("SELECT status, COUNT(*) as c FROM orders GROUP BY status")->fetchAll();
$statusMap = ['new'=>'Đơn mới','confirmed'=>'Đã xác nhận','shipping'=>'Đang giao','completed'=>'Hoàn tất'];
$statusLabels=[]; $statusCounts=[];
foreach ($statusData as $row) {
    if (isset($statusMap[$row['status']])) {
        $statusLabels[] = $statusMap[$row['status']];
        $statusCounts[] = (int)$row['c'];
    }
}

/* --- TOP SẢN PHẨM BÁN CHẠY --- */
$topProducts = $pdo->query("SELECT product_name, SUM(quantity) as total_qty, SUM(total_price) as total_revenue FROM orders GROUP BY product_name ORDER BY total_qty DESC LIMIT 8")->fetchAll();
$productNames = array_column($topProducts, 'product_name');
$productQtys = array_map('intval', array_column($topProducts, 'total_qty'));
$productRevenues = array_map('intval', array_column($topProducts, 'total_revenue'));

/* --- DOANH THU THEO TUẦN (7 NGÀY GẦN NHẤT) --- */
$weeklyData = $pdo->query("
    SELECT DATE(created_at) as date, SUM(total_price) as revenue, COUNT(*) as orders
    FROM orders 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
")->fetchAll();
$weekDates = array_map(function($d) { return date('d/m', strtotime($d['date'])); }, $weeklyData);
$weekRevenues = array_map('intval', array_column($weeklyData, 'revenue'));
$weekOrders = array_map('intval', array_column($weeklyData, 'orders'));

/* --- DOANH THU THEO GIỜ TRONG NGÀY --- */
$hourlyData = $pdo->query("
    SELECT HOUR(created_at) as hour, COUNT(*) as orders, SUM(total_price) as revenue
    FROM orders 
    WHERE DATE(created_at) = CURDATE()
    GROUP BY hour
    ORDER BY hour ASC
")->fetchAll();
$hours = array_map(function($h) { return str_pad($h['hour'], 2, '0', STR_PAD_LEFT) . ':00'; }, $hourlyData);
$hourlyOrders = array_map('intval', array_column($hourlyData, 'orders'));
$hourlyRevenue = array_map('intval', array_column($hourlyData, 'revenue'));

/* --- PHƯƠNG THỨC THANH TOÁN --- */
$paymentStats = $pdo->query("SELECT payment_status, COUNT(*) as c, SUM(total_price) as total FROM orders GROUP BY payment_status")->fetchAll();
$paidCount = 0; $unpaidCount = 0; $paidAmount = 0; $unpaidAmount = 0;
foreach ($paymentStats as $p) {
    if ($p['payment_status'] === 'paid') {
        $paidCount = $p['c'];
        $paidAmount = $p['total'];
    } else {
        $unpaidCount = $p['c'];
        $unpaidAmount = $p['total'];
    }
}

/* --- GIÁ TRỊ ĐƠN HÀNG TRUNG BÌNH --- */
$avgOrderValue = $totalOrders > 0 ? ($revenueThisYear / $totalOrders) : 0;

/* --- TỶ LỆ HOÀN THÀNH ĐƠN HÀNG --- */
$completedOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn();
$completionRate = $totalOrders > 0 ? ($completedOrders / $totalOrders * 100) : 0;
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Báo cáo & Thống kê - CONCEPT</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
:root {
    --primary: #6366f1;
    --primary-dark: #4f46e5;
    --primary-light: #818cf8;
    --secondary: #8b5cf6;
    --success: #10b981;
    --success-dark: #059669;
    --warning: #f59e0b;
    --danger: #ef4444;
    --danger-dark: #dc2626;
    --info: #3b82f6;
    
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
    
    --white: #ffffff;
    --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    --radius: 12px;
    --radius-sm: 8px;
    --radius-lg: 16px;
}

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    background-attachment: fixed;
    color: var(--gray-700);
    display: flex;
    -webkit-font-smoothing: antialiased;
    min-height: 100vh;
}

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

.main {
    margin-left: 260px;
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    background: var(--gray-50);
}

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

.header-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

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
    gap: 8px;
    box-shadow: var(--shadow-sm);
    white-space: nowrap;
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

.content {
    padding: 32px;
    flex: 1;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 32px;
}

.stat-card {
    background: var(--white);
    border-radius: var(--radius-lg);
    padding: 24px;
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.stat-card::before {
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

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
}

.stat-card h3 {
    margin: 0 0 12px 0;
    font-size: 13px;
    font-weight: 700;
    color: var(--gray-500);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.stat-card .stat-value {
    font-size: 28px;
    font-weight: 800;
    background: linear-gradient(135deg, var(--gray-800), var(--gray-600));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    line-height: 1.2;
    margin-bottom: 8px;
}

.stat-card .stat-change {
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    border-radius: 999px;
}

.stat-change.positive {
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: #065f46;
}

.stat-change.negative {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #991b1b;
}

.chart-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 24px;
    margin-bottom: 24px;
}

.chart-card {
    background: var(--white);
    border-radius: var(--radius-lg);
    padding: 28px;
    box-shadow: var(--shadow);
    transition: all 0.3s ease;
}

.chart-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
}

.chart-card h3 {
    margin: 0 0 24px;
    font-size: 18px;
    font-weight: 700;
    color: var(--gray-800);
    padding-bottom: 16px;
    border-bottom: 2px solid var(--gray-200);
}

.chart-container {
    position: relative;
    height: 300px;
}

.chart-card.full-width {
    grid-column: 1 / -1;
}

.chart-card.full-width .chart-container {
    height: 340px;
}

.payment-stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
    margin-top: 16px;
}

.payment-item {
    padding: 16px;
    border-radius: var(--radius-sm);
    border: 2px solid var(--gray-200);
    transition: all 0.3s ease;
}

.payment-item:hover {
    border-color: var(--primary);
    transform: translateY(-2px);
}

.payment-item h4 {
    font-size: 13px;
    color: var(--gray-500);
    margin-bottom: 8px;
    font-weight: 700;
    text-transform: uppercase;
}

.payment-item .value {
    font-size: 24px;
    font-weight: 800;
    color: var(--gray-800);
    margin-bottom: 4px;
}

.payment-item .amount {
    font-size: 14px;
    color: var(--gray-600);
    font-weight: 500;
}

*:focus-visible {
    outline: 2px solid var(--primary);
    outline-offset: 2px;
}

/* BOTTOM NAVIGATION MENU - 6 BUTTONS */
.bottom-nav-menu {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    margin: 0;
    padding: 0 15px;
    width: 100%;
    height: 65px;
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
    padding: 12px 0;
    transition: transform 0.7s cubic-bezier(0.4, 0, 0.2, 1);
    max-width: 60px;
}

.bottom-nav-item::before {
    content: "";
    z-index: -1;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    position: absolute;
    transform: scale(0);
    transition: background-color 0.7s ease, transform 0.7s ease;
}

.bottom-nav-item.active {
    transform: translate3d(0, -15px, 0);
}

.bottom-nav-item.active::before {
    transform: scale(1);
    background-color: var(--bgColorItem);
}

.nav-icon {
    width: 24px;
    height: 24px;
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
    width: 85px;
    height: 38px;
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

/* Responsive */
@media (max-width: 1400px) {
    .stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    }
}

@media (max-width: 1200px) {
    .chart-grid {
        grid-template-columns: 1fr;
    }
    
    .chart-card.full-width {
        grid-column: 1;
    }
}

@media (max-width: 1024px) {
    .sidebar {
        width: 220px;
    }

    .main {
        margin-left: 220px;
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

    .mobile-menu-toggle {
        display: none !important;
    }

    .main {
        margin-left: 0;
        width: 100%;
    }

    .content {
        padding: 8px;
        padding-bottom: 85px !important;
        overflow-y: auto;
        height: calc(100vh - 60px);
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
        margin-bottom: 12px;
    }

    .stat-card {
        padding: 12px;
    }

    .stat-card h3 {
        font-size: 9px;
        margin-bottom: 6px;
    }

    .stat-card .stat-value {
        font-size: 18px;
        margin-bottom: 4px;
    }

    .stat-card .stat-change {
        font-size: 10px;
        padding: 3px 8px;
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

    .header-actions .btn-logout {
        display: none !important;
    }

    .header-actions .btn {
        padding: 6px 10px;
        font-size: 11px;
    }

    .chart-grid {
        gap: 12px;
        margin-bottom: 12px;
    }

    .chart-card {
        padding: 12px;
    }

    .chart-card h3 {
        font-size: 14px;
        margin-bottom: 12px;
        padding-bottom: 8px;
    }

    .chart-container {
        height: 220px !important;
    }

    .chart-card.full-width .chart-container {
        height: 240px !important;
    }

    .payment-stats {
        grid-template-columns: 1fr;
        gap: 8px;
        margin-top: 8px;
    }

    .payment-item {
        padding: 10px;
    }

    .payment-item h4 {
        font-size: 10px;
        margin-bottom: 6px;
    }

    .payment-item .value {
        font-size: 18px;
        margin-bottom: 2px;
    }

    .payment-item .amount {
        font-size: 11px;
    }

    .bottom-nav-menu {
        display: flex !important;
    }

    .toast-notification {
        top: 10px;
        right: 10px;
        left: 10px;
        padding: 12px 16px;
        font-size: 13px;
    }
}

@media (max-width: 480px) {
    .content {
        height: calc(100vh - 56px);
        padding: 6px;
        padding-bottom: 75px !important;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 6px;
        margin-bottom: 8px;
    }

    .stat-card {
        padding: 10px;
    }

    .stat-card h3 {
        font-size: 8px;
    }

    .stat-card .stat-value {
        font-size: 16px;
    }

    .stat-card .stat-change {
        font-size: 9px;
        padding: 2px 6px;
    }

    .chart-card {
        padding: 10px;
    }

    .chart-card h3 {
        font-size: 13px;
        margin-bottom: 10px;
        padding-bottom: 6px;
    }

    .chart-container {
        height: 200px !important;
    }

    .chart-card.full-width .chart-container {
        height: 220px !important;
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
        <li><a href="dashboard.php"><span>📊 Dashboard</span></a></li>
        <li class="active"><a href="reports.php"><span>📈 Báo cáo</span></a></li>
        <li><a href="admin/users.php"><span>👥 Người dùng</span></a></li>
        <li><a href="admin/video_record.php"><span>🎥 Quay Video</span></a></li>
        <li><a href="admin/ai_assistant.php"><span>🤖 AI Trợ lý</span></a></li>
    </ul>
</div>

<div class="sidebar-overlay"></div>

<div class="main">
  <header>
    <div class="page-title">
      📈 Báo cáo & Thống kê
    </div>
    <div class="header-actions">
      <a href="logout.php" class="btn btn-logout">Đăng xuất</a>
    </div>
  </header>

  <div class="content">
    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <h3>Doanh thu hôm nay</h3>
        <div class="stat-value"><?php echo number_format($revenueToday, 0, ',', '.'); ?>đ</div>
        <?php if ($todayChange != 0): ?>
        <span class="stat-change <?php echo $todayChange >= 0 ? 'positive' : 'negative'; ?>">
          <?php echo $todayChange >= 0 ? '↑' : '↓'; ?> <?php echo abs(round($todayChange, 1)); ?>%
        </span>
        <?php endif; ?>
      </div>
      
      <div class="stat-card">
        <h3>Doanh thu tháng này</h3>
        <div class="stat-value"><?php echo number_format($revenueThisMonth, 0, ',', '.'); ?>đ</div>
        <?php if ($monthChange != 0): ?>
        <span class="stat-change <?php echo $monthChange >= 0 ? 'positive' : 'negative'; ?>">
          <?php echo $monthChange >= 0 ? '↑' : '↓'; ?> <?php echo abs(round($monthChange, 1)); ?>%
        </span>
        <?php endif; ?>
      </div>
      
      <div class="stat-card">
        <h3>Doanh thu năm nay</h3>
        <div class="stat-value"><?php echo number_format($revenueThisYear, 0, ',', '.'); ?>đ</div>
      </div>
    </div>

    <!-- Charts -->
    <div class="chart-grid">
      <!-- Revenue Chart -->
      <div class="chart-card full-width">
        <h3>Doanh thu các tháng</h3>
        <div class="chart-container">
          <canvas id="revenueChart"></canvas>
        </div>
      </div>
      
      <!-- Weekly Revenue -->
      <div class="chart-card">
        <h3>Doanh thu 7 ngày gần nhất</h3>
        <div class="chart-container">
          <canvas id="weeklyChart"></canvas>
        </div>
      </div>
      
      <!-- Order Status -->
      <div class="chart-card">
        <h3>Tỷ lệ trạng thái đơn hàng</h3>
        <div class="chart-container">
          <canvas id="statusChart"></canvas>
        </div>
      </div>
      
      <!-- Top Products -->
      <div class="chart-card">
        <h3>Top 8 sản phẩm bán chạy</h3>
        <div class="chart-container">
          <canvas id="productChart"></canvas>
        </div>
      </div>
      
      <!-- Hourly Orders -->
      <div class="chart-card">
        <h3>Đơn hàng theo giờ (Hôm nay)</h3>
        <div class="chart-container">
          <canvas id="hourlyChart"></canvas>
        </div>
      </div>
      
      <!-- Payment Methods -->
      <div class="chart-card">
        <h3>Phương thức thanh toán</h3>
        <div class="chart-container" style="height: 220px;">
          <canvas id="paymentChart"></canvas>
        </div>
        <div class="payment-stats">
          <div class="payment-item">
            <h4>Đã thanh toán</h4>
            <div class="value"><?php echo number_format($paidCount); ?></div>
            <div class="amount"><?php echo number_format($paidAmount, 0, ',', '.'); ?>đ</div>
          </div>
          <div class="payment-item">
            <h4>Chưa thanh toán</h4>
            <div class="value"><?php echo number_format($unpaidCount); ?></div>
            <div class="amount"><?php echo number_format($unpaidAmount, 0, ',', '.'); ?>đ</div>
          </div>
        </div>
      </div>
      
      <!-- Product Revenue -->
      <div class="chart-card">
        <h3>Doanh thu theo sản phẩm</h3>
        <div class="chart-container">
          <canvas id="productRevenueChart"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ANIMATED BOTTOM NAVIGATION - 6 BUTTONS -->
<menu class="bottom-nav-menu">
    <button class="bottom-nav-item" data-page="dashboard" style="--bgColorItem: #6366f1;">
        <svg class="nav-icon" viewBox="0 0 24 24">
            <rect x="3" y="3" width="7" height="7"></rect>
            <rect x="14" y="3" width="7" height="7"></rect>
            <rect x="14" y="14" width="7" height="7"></rect>
            <rect x="3" y="14" width="7" height="7"></rect>
        </svg>
    </button>

    <button class="bottom-nav-item active" data-page="reports" style="--bgColorItem: #8b5cf6;">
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

<!-- Toast notification -->
<div id="toast" class="toast-notification">
    <span id="toast-message"></span>
</div>

<script>
// Toast Function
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

// BOTTOM NAVIGATION MENU LOGIC
document.addEventListener("DOMContentLoaded", function() {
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
                window.location.href = 'dashboard.php';
                break;
            case 'reports':
                // Đang ở reports rồi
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
});

// Number Formatter
const formatter = new Intl.NumberFormat('vi-VN');

// Chart Colors
const colors = {
    primary: '#6366f1',
    primaryLight: '#818cf8',
    primaryDark: '#4f46e5',
    secondary: '#8b5cf6',
    success: '#10b981',
    successDark: '#059669',
    warning: '#f59e0b',
    warningDark: '#d97706',
    info: '#3b82f6',
    infoDark: '#2563eb',
    danger: '#ef4444',
    gray: '#64748b'
};

// Chart Default Options
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.font.size = 13;
Chart.defaults.color = '#64748b';
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.padding = 20;

// 1. Revenue Chart (Monthly)
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($months); ?>,
        datasets: [{
            label: 'Doanh thu',
            data: <?php echo json_encode($revenues); ?>,
            borderColor: colors.primary,
            backgroundColor: function(context) {
                const ctx = context.chart.ctx;
                const gradient = ctx.createLinearGradient(0, 0, 0, 300);
                gradient.addColorStop(0, 'rgba(99, 102, 241, 0.3)');
                gradient.addColorStop(1, 'rgba(99, 102, 241, 0)');
                return gradient;
            },
            fill: true,
            tension: 0.4,
            pointBackgroundColor: colors.primary,
            pointBorderColor: '#fff',
            pointBorderWidth: 3,
            pointRadius: 6,
            pointHoverRadius: 8,
            borderWidth: 3
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            intersect: false,
            mode: 'index'
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: (value) => formatter.format(value) + 'đ',
                    font: { size: 12, weight: '600' }
                },
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)',
                    drawBorder: false
                }
            },
            x: {
                grid: { display: false },
                ticks: { 
                    font: { size: 12, weight: '600' }
                }
            }
        },
        plugins: {
            legend: {
                display: true,
                position: 'top',
                align: 'end',
                labels: {
                    boxWidth: 12,
                    boxHeight: 12,
                    font: { size: 14, weight: '700' }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                padding: 16,
                titleFont: { size: 15, weight: '700' },
                bodyFont: { size: 14, weight: '600' },
                cornerRadius: 12,
                displayColors: true,
                callbacks: {
                    label: (context) => ' Doanh thu: ' + formatter.format(context.raw) + 'đ'
                }
            }
        }
    }
});

// 2. Weekly Revenue Chart
const weeklyCtx = document.getElementById('weeklyChart').getContext('2d');
new Chart(weeklyCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($weekDates); ?>,
        datasets: [{
            label: 'Doanh thu',
            data: <?php echo json_encode($weekRevenues); ?>,
            backgroundColor: function(context) {
                const ctx = context.chart.ctx;
                const gradient = ctx.createLinearGradient(0, 0, 0, 300);
                gradient.addColorStop(0, colors.primary);
                gradient.addColorStop(1, colors.primaryDark);
                return gradient;
            },
            borderColor: colors.primaryDark,
            borderWidth: 0,
            borderRadius: 10,
            borderSkipped: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: (value) => formatter.format(value) + 'đ',
                    font: { size: 11, weight: '600' }
                },
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)',
                    drawBorder: false
                }
            },
            x: {
                grid: { display: false },
                ticks: { font: { size: 11, weight: '600' } }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                padding: 14,
                titleFont: { size: 14, weight: '700' },
                bodyFont: { size: 13, weight: '600' },
                cornerRadius: 10,
                callbacks: {
                    label: (context) => ' Doanh thu: ' + formatter.format(context.raw) + 'đ'
                }
            }
        }
    }
});

// 3. Order Status Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($statusLabels); ?>,
        datasets: [{
            data: <?php echo json_encode($statusCounts); ?>,
            backgroundColor: [
                colors.primary,
                colors.warning,
                colors.info,
                colors.success
            ],
            borderColor: '#fff',
            borderWidth: 4,
            hoverOffset: 15,
            hoverBorderWidth: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    boxWidth: 15,
                    boxHeight: 15,
                    font: { size: 13, weight: '700' }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                padding: 14,
                titleFont: { size: 14, weight: '700' },
                bodyFont: { size: 13, weight: '600' },
                cornerRadius: 10
            }
        }
    }
});

// 4. Top Products Chart
const productCtx = document.getElementById('productChart').getContext('2d');
new Chart(productCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($productNames); ?>,
        datasets: [{
            label: 'Số lượng bán',
            data: <?php echo json_encode($productQtys); ?>,
            backgroundColor: function(context) {
                const ctx = context.chart.ctx;
                const gradient = ctx.createLinearGradient(0, 0, 400, 0);
                gradient.addColorStop(0, colors.info);
                gradient.addColorStop(1, colors.infoDark);
                return gradient;
            },
            borderColor: colors.infoDark,
            borderWidth: 0,
            borderRadius: 8,
            borderSkipped: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    callback: (value) => formatter.format(value),
                    font: { size: 11, weight: '600' }
                },
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)',
                    drawBorder: false
                }
            },
            y: {
                grid: { display: false },
                ticks: { 
                    font: { size: 11, weight: '600' },
                    callback: function(value) {
                        const label = this.getLabelForValue(value);
                        return label.length > 25 ? label.substr(0, 25) + '...' : label;
                    }
                }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                padding: 14,
                titleFont: { size: 14, weight: '700' },
                bodyFont: { size: 13, weight: '600' },
                cornerRadius: 10,
                callbacks: {
                    label: (context) => ' Đã bán: ' + formatter.format(context.raw) + ' sản phẩm'
                }
            }
        }
    }
});

// 5. Hourly Orders Chart
const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
new Chart(hourlyCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($hours); ?>,
        datasets: [{
            label: 'Số đơn hàng',
            data: <?php echo json_encode($hourlyOrders); ?>,
            borderColor: colors.success,
            backgroundColor: function(context) {
                const ctx = context.chart.ctx;
                const gradient = ctx.createLinearGradient(0, 0, 0, 300);
                gradient.addColorStop(0, 'rgba(16, 185, 129, 0.3)');
                gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');
                return gradient;
            },
            fill: true,
            tension: 0.4,
            pointBackgroundColor: colors.success,
            pointBorderColor: '#fff',
            pointBorderWidth: 3,
            pointRadius: 5,
            pointHoverRadius: 7,
            borderWidth: 3
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1,
                    font: { size: 11, weight: '600' }
                },
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)',
                    drawBorder: false
                }
            },
            x: {
                grid: { display: false },
                ticks: { font: { size: 10, weight: '600' } }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                padding: 14,
                titleFont: { size: 14, weight: '700' },
                bodyFont: { size: 13, weight: '600' },
                cornerRadius: 10,
                callbacks: {
                    label: (context) => ' Đơn hàng: ' + context.raw
                }
            }
        }
    }
});

// 6. Payment Chart
const paymentCtx = document.getElementById('paymentChart').getContext('2d');
new Chart(paymentCtx, {
    type: 'doughnut',
    data: {
        labels: ['Đã thanh toán', 'Chưa thanh toán'],
        datasets: [{
            data: [<?php echo $paidCount; ?>, <?php echo $unpaidCount; ?>],
            backgroundColor: [colors.success, colors.warning],
            borderColor: '#fff',
            borderWidth: 4,
            hoverOffset: 12
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 16,
                    boxWidth: 15,
                    boxHeight: 15,
                    font: { size: 13, weight: '700' }
                }
            },
            tooltip: {
                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                padding: 14,
                titleFont: { size: 14, weight: '700' },
                bodyFont: { size: 13, weight: '600' },
                cornerRadius: 10,
                callbacks: {
                    label: (context) => {
                        const label = context.label || '';
                        const value = context.raw || 0;
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = ((value / total) * 100).toFixed(1);
                        return ` ${label}: ${value} đơn (${percentage}%)`;
                    }
                }
            }
        }
    }
});

// 7. Product Revenue Chart
const prodRevenueCtx = document.getElementById('productRevenueChart').getContext('2d');
new Chart(prodRevenueCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($productNames); ?>,
        datasets: [{
            label: 'Doanh thu',
            data: <?php echo json_encode($productRevenues); ?>,
            backgroundColor: function(context) {
                const ctx = context.chart.ctx;
                const gradient = ctx.createLinearGradient(0, 0, 400, 0);
                gradient.addColorStop(0, colors.secondary);
                gradient.addColorStop(1, '#7c3aed');
                return gradient;
            },
            borderColor: '#7c3aed',
            borderWidth: 0,
            borderRadius: 8,
            borderSkipped: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    callback: (value) => formatter.format(value) + 'đ',
                    font: { size: 11, weight: '600' }
                },
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)',
                    drawBorder: false
                }
            },
            y: {
                grid: { display: false },
                ticks: { 
                    font: { size: 11, weight: '600' },
                    callback: function(value) {
                        const label = this.getLabelForValue(value);
                        return label.length > 25 ? label.substr(0, 25) + '...' : label;
                    }
                }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                padding: 14,
                titleFont: { size: 14, weight: '700' },
                bodyFont: { size: 13, weight: '600' },
                cornerRadius: 10,
                callbacks: {
                    label: (context) => ' Doanh thu: ' + formatter.format(context.raw) + 'đ'
                }
            }
        }
    }
});
</script>
</body>
</html>
