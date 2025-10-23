<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die("<h1>403 Forbidden</h1><p>Bạn không có quyền truy cập trang này!</p><a href='../dashboard.php'>Về Dashboard</a>");
}

$pdo = get_pdo();
$roles = $pdo->query("SELECT * FROM roles")->fetchAll();
$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? '';
    $role_id = (int)($_POST['role_id'] ?? 0);

    if (empty($email) || empty($pw) || empty($role_id)) {
        $msg = "Vui lòng điền đầy đủ thông tin bắt buộc.";
        $msg_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "Địa chỉ email không hợp lệ.";
        $msg_type = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $msg = "Lỗi: Email '" . htmlspecialchars($email) . "' đã tồn tại trong hệ thống.";
                $msg_type = 'error';
            } else {
                $hash = hash_password($pw);
                $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role_id) VALUES (?, ?, ?)");
                $stmt->execute([$email, $hash, $role_id]);
                $msg = "Đã tạo người dùng mới thành công: " . htmlspecialchars($email);
                $msg_type = 'success';
            }
        } catch (Throwable $e) {
            $msg = "Lỗi hệ thống: " . $e->getMessage();
            $msg_type = 'error';
        }
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tạo người dùng mới - CONCEPT</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
    --pink: #ec4899;
    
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
    --radius: 12px;
    --radius-sm: 8px;
    --radius-lg: 16px;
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
    min-height: 100vh;
    display: flex;
    -webkit-font-smoothing: antialiased;
}

/* ============================================
   SIDEBAR STYLING
   ============================================ */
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

/* ============================================
   MAIN CONTENT AREA
   ============================================ */
.main {
    margin-left: 260px;
    flex: 1;
    background: var(--gray-50);
    min-height: 100vh;
}

header {
    background: var(--white);
    padding: 16px 24px;
    border-bottom: 1px solid var(--gray-200);
    box-shadow: var(--shadow-sm);
    position: sticky;
    top: 0;
    z-index: 50;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.page-title {
    font-size: 20px;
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
    gap: 12px;
}

/* ============================================
   BUTTONS
   ============================================ */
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
    gap: 8px;
    box-shadow: var(--shadow-sm);
    white-space: nowrap;
}

.btn-primary {
    background: linear-gradient(135deg, var(--success), var(--success-dark));
    color: var(--white);
}

.btn-primary:hover {
    background: var(--success-dark);
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.btn-secondary {
    background: var(--white);
    color: var(--gray-700);
    border: 2px solid var(--gray-200);
}

.btn-secondary:hover {
    background: var(--gray-50);
    border-color: var(--gray-300);
    transform: translateY(-2px);
}

/* ============================================
   CONTENT & FORM
   ============================================ */
.content {
    padding: 32px;
    flex: 1;
}

.form-wrapper {
    max-width: 700px;
    margin: 0 auto;
    background: var(--white);
    padding: 40px;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    animation: slideUp 0.5s ease-out;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-message {
    padding: 16px 20px;
    border-radius: var(--radius);
    margin-bottom: 28px;
    font-weight: 600;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: shake 0.5s ease-in-out;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-8px); }
    75% { transform: translateX(8px); }
}

.msg-success {
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: #065f46;
    border: 2px solid #6ee7b7;
}

.msg-success::before {
    content: '✓';
    font-size: 20px;
    font-weight: bold;
}

.msg-error {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #991b1b;
    border: 2px solid #fca5a5;
}

.msg-error::before {
    content: '✕';
    font-size: 20px;
    font-weight: bold;
}

.form-group {
    margin-bottom: 24px;
}

.form-group:last-of-type {
    margin-bottom: 0;
}

.form-group label {
    display: block;
    font-weight: 600;
    font-size: 14px;
    color: var(--gray-700);
    margin-bottom: 8px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid var(--gray-200);
    border-radius: var(--radius-sm);
    font-size: 15px;
    font-family: 'Inter', sans-serif;
    background: var(--gray-50);
    transition: all 0.3s ease;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--primary);
    background: var(--white);
    box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
}

.form-group input::placeholder {
    color: var(--gray-400);
}

/* ============================================
   TOAST NOTIFICATION
   ============================================ */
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

/* ============================================
   BOTTOM NAVIGATION MENU - 6 BUTTONS
   ============================================ */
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

/* ============================================
   RESPONSIVE DESIGN - MOBILE OPTIMIZED
   ============================================ */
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
        overflow-x: hidden;
    }
    
    .sidebar {
        display: none !important;
    }
    
    .main {
        margin-left: 0;
        width: 100%;
    }
    
    header {
        padding: 12px 16px;
        flex-wrap: wrap;
        gap: 8px;
    }
    
    .page-title {
        font-size: 16px;
        flex: 1;
    }
    
    .header-actions {
        width: 100%;
        gap: 8px;
    }
    
    .header-actions .btn {
        flex: 1;
        padding: 8px 12px;
        font-size: 12px;
    }
    
    .content {
        padding: 16px;
        padding-bottom: 85px;
    }
    
    .form-wrapper {
        padding: 20px;
        border-radius: var(--radius-sm);
    }
    
    .form-message {
        padding: 12px 16px;
        font-size: 12px;
        margin-bottom: 20px;
    }
    
    .form-group {
        margin-bottom: 18px;
    }
    
    .form-group label {
        font-size: 13px;
        margin-bottom: 6px;
    }
    
    .form-group input,
    .form-group select {
        padding: 10px 14px;
        font-size: 14px;
    }
    
    .toast-notification {
        top: 12px;
        right: 12px;
        left: 12px;
        padding: 14px 18px;
        font-size: 13px;
    }
    
    /* SHOW BOTTOM NAV ON MOBILE */
    .bottom-nav-menu {
        display: flex !important;
    }
}

@media (max-width: 480px) {
    .content {
        padding: 12px;
        padding-bottom: 80px;
    }
    
    .form-wrapper {
        padding: 16px;
    }
    
    .form-group input,
    .form-group select {
        padding: 8px 12px;
        font-size: 13px;
    }
    
    .bottom-nav-menu {
        height: 60px;
        padding: 0 8px;
    }
    
    .bottom-nav-item {
        max-width: 55px;
        padding: 10px 0;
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

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="sidebar-header">CONCEPT</div>
    <ul>
        <li><a href="../dashboard.php"><span>📊 Dashboard</span></a></li>
        <li><a href="../reports.php"><span>📈 Báo cáo</span></a></li>
        <li class="active"><a href="users.php"><span>👥 Người dùng</span></a></li>
        <li><a href="video_record.php"><span>🎥 Quay Video</span></a></li>
        <li><a href="ai_assistant.php"><span>🤖 AI Trợ lý</span></a></li>
    </ul>
</div>

<!-- MAIN CONTENT -->
<div class="main">
    <header>
        <div class="page-title">➕ Tạo người dùng mới</div>
        <div class="header-actions">
            <a href="users.php" class="btn btn-secondary">Hủy</a>
            <button type="submit" class="btn btn-primary" form="createUserForm">Tạo người dùng</button>
        </div>
    </header>

    <div class="content">
        <div class="form-wrapper">
            <?php if(!empty($msg)): ?>
                <div class="form-message <?= $msg_type === 'success' ? 'msg-success' : 'msg-error' ?>">
                    <?= htmlspecialchars($msg) ?>
                </div>
            <?php endif; ?>

            <form method="post" id="createUserForm">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required placeholder="vidu@email.com">
                </div>
                <div class="form-group">
                    <label for="password">Mật khẩu</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                </div>
                <div class="form-group">
                    <label for="role_id">Phân quyền (Role)</label>
                    <select id="role_id" name="role_id" required>
                        <option value="" disabled selected>-- Chọn quyền cho người dùng --</option>
                        <?php foreach($roles as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= htmlspecialchars(ucfirst($r['name'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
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

    <button class="bottom-nav-item" data-page="reports" style="--bgColorItem: #8b5cf6;">
        <svg class="nav-icon" viewBox="0 0 24 24">
            <line x1="12" y1="20" x2="12" y2="10"></line>
            <line x1="18" y1="20" x2="18" y2="4"></line>
            <line x1="6" y1="20" x2="6" y2="16"></line>
        </svg>
    </button>

    <button class="bottom-nav-item active" data-page="users" style="--bgColorItem: #10b981;">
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

<!-- TOAST NOTIFICATION -->
<div id="toast" class="toast-notification">
    <span id="toast-message"></span>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // ============================================
    // TOAST NOTIFICATION FUNCTION
    // ============================================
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

    // ============================================
    // BOTTOM NAVIGATION MENU LOGIC
    // ============================================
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
                window.location.href = '../dashboard.php';
                break;
            case 'reports':
                window.location.href = '../reports.php';
                break;
            case 'users':
                window.location.href = 'users.php';
                break;
            case 'video':
                window.location.href = 'video_record.php';
                break;
            case 'ai':
                window.location.href = 'ai_assistant.php';
                break;
            case 'logout':
                if (confirm('Bạn có chắc muốn đăng xuất?')) {
                    window.location.href = '../logout.php';
                }
                break;
        }
    }

    // Initialize border position
    if (activeBottomItem && bottomNavBorder) {
        setTimeout(() => {
            offsetBottomNavBorder(activeBottomItem, bottomNavBorder);
        }, 100);
    }

    // Attach click events
    bottomNavItems.forEach((item, index) => {
        item.addEventListener("click", () => clickBottomNavItem(item, index));
    });

    // Handle window resize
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
</script>

</body>
</html>
