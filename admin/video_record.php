<?php
require_once __DIR__ . '/../db.php';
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

// Tạo bảng nếu chưa có
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS recorded_videos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        filename VARCHAR(255) NOT NULL,
        filepath VARCHAR(500) NOT NULL,
        filesize INT NOT NULL,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {
    // Bỏ qua lỗi nếu bảng đã tồn tại
}

// Lấy danh sách video đã quay
try {
    $videos = $pdo->query("SELECT * FROM recorded_videos ORDER BY created_at DESC")->fetchAll();
} catch (Exception $e) {
    $videos = [];
}
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Quay Video - CONCEPT</title>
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
}

.page-title {
    font-size: 20px;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

/* ============================================
   CONTENT AREA
   ============================================ */
.content {
    padding: 32px;
    flex: 1;
}

/* ============================================
   VIDEO RECORDER SECTION
   ============================================ */
.recorder-container {
    background: var(--white);
    border-radius: var(--radius-lg);
    padding: 28px;
    box-shadow: var(--shadow);
    margin-bottom: 24px;
}

.video-preview {
    width: 100%;
    max-width: 800px;
    height: auto;
    min-height: 400px;
    background: var(--dark-900);
    border-radius: var(--radius);
    margin: 0 auto 20px;
    display: block;
}

.recorder-controls {
    display: flex;
    gap: 12px;
    justify-content: center;
    flex-wrap: wrap;
    margin-top: 20px;
}

/* ============================================
   BUTTONS
   ============================================ */
.btn {
    padding: 12px 24px;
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

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.btn-success {
    background: linear-gradient(135deg, var(--success), var(--success-dark));
    color: var(--white);
}

.btn-success:hover:not(:disabled) {
    background: var(--success-dark);
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.btn-danger {
    background: linear-gradient(135deg, var(--danger), var(--danger-dark));
    color: var(--white);
}

.btn-danger:hover:not(:disabled) {
    background: var(--danger-dark);
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-light));
    color: var(--white);
}

.btn-primary:hover:not(:disabled) {
    background: linear-gradient(135deg, var(--primary-dark), var(--primary));
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

.btn-secondary {
    background: var(--gray-200);
    color: var(--gray-700);
}

.btn-secondary:hover:not(:disabled) {
    background: var(--gray-300);
}

.btn-sm {
    padding: 6px 12px;
    font-size: 12px;
}

.btn-info {
    background: var(--info);
    color: var(--white);
}

.btn-info:hover {
    background: #2563eb;
    transform: scale(1.05);
}

.btn-delete {
    background: #fee2e2;
    color: var(--danger);
    border: 2px solid transparent;
}

.btn-delete:hover {
    background: #fecaca;
    border-color: var(--danger);
    transform: scale(1.05);
}

/* ============================================
   RECORDING STATUS
   ============================================ */
.recording-status {
    text-align: center;
    padding: 12px;
    border-radius: var(--radius-sm);
    font-weight: 600;
    margin-bottom: 16px;
}

.status-idle {
    background: var(--gray-100);
    color: var(--gray-600);
}

.status-recording {
    background: linear-gradient(135deg, #fee2e2, #fecaca);
    color: #991b1b;
    animation: pulse 1.5s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}

.status-stopped {
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    color: #065f46;
}

/* ============================================
   VIDEO GALLERY
   ============================================ */
.video-gallery {
    background: var(--white);
    border-radius: var(--radius-lg);
    padding: 28px;
    box-shadow: var(--shadow);
}

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.video-card {
    background: var(--gray-50);
    border-radius: var(--radius);
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    transition: all 0.3s ease;
}

.video-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-md);
}

.video-card video {
    width: 100%;
    height: 180px;
    object-fit: cover;
    background: var(--dark-900);
}

.video-card-info {
    padding: 16px;
}

.video-card-title {
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 8px;
    color: var(--gray-800);
}

.video-card-date {
    font-size: 12px;
    color: var(--gray-500);
    margin-bottom: 12px;
}

.video-card-actions {
    display: flex;
    gap: 8px;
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
    }
    
    .page-title {
        font-size: 16px;
    }
    
    .content {
        padding: 16px;
        padding-bottom: 85px;
    }
    
    .recorder-container,
    .video-gallery {
        padding: 12px;
        border-radius: var(--radius-sm);
    }
    
    .video-preview {
        min-height: 250px;
        border-radius: var(--radius-sm);
    }
    
    .recorder-controls {
        flex-direction: column;
        gap: 8px;
    }
    
    .btn {
        width: 100%;
        padding: 10px 16px;
        font-size: 13px;
    }
    
    .gallery-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    
    .video-card-actions {
        flex-direction: column;
        gap: 6px;
    }
    
    .video-card-actions .btn {
        width: 100%;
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
    
    .recorder-container,
    .video-gallery {
        padding: 10px;
    }
    
    .video-preview {
        min-height: 200px;
    }
    
    .video-card video {
        height: 160px;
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
        <li><a href="users.php"><span>👥 Người dùng</span></a></li>
        <li class="active"><a href="video_record.php"><span>🎥 Quay Video</span></a></li>
        <li><a href="ai_assistant.php"><span>🤖 AI Trợ lý</span></a></li>
    </ul>
</div>

<!-- MAIN CONTENT -->
<div class="main">
    <header>
        <div class="page-title">🎥 Quay Video</div>
    </header>

    <div class="content">
        <!-- Video Recorder -->
        <div class="recorder-container">
            <h2 style="margin-bottom: 20px; color: var(--gray-800);">📹 Ghi hình</h2>
            
            <div id="recording-status" class="recording-status status-idle">
                Sẵn sàng ghi hình
            </div>

            <video id="video-preview" class="video-preview" autoplay muted playsinline></video>
            
            <div class="recorder-controls">
                <button id="btn-start-camera" class="btn btn-primary">
                    📷 Bật camera
                </button>
                <button id="btn-start-record" class="btn btn-success" disabled>
                    ⏺ Bắt đầu quay
                </button>
                <button id="btn-stop-record" class="btn btn-danger" disabled>
                    ⏹ Dừng quay
                </button>
                <button id="btn-save-video" class="btn btn-primary" disabled>
                    💾 Lưu video
                </button>
                <button id="btn-reset" class="btn btn-secondary" disabled>
                    🔄 Quay lại
                </button>
            </div>
        </div>

        <!-- Video Gallery -->
        <div class="video-gallery">
            <h2 style="margin-bottom: 20px; color: var(--gray-800);">📼 Video đã lưu (<?= count($videos) ?>)</h2>
            <div class="gallery-grid" id="video-gallery">
                <?php if (empty($videos)): ?>
                    <p style="text-align: center; color: var(--gray-500); padding: 40px 0; grid-column: 1/-1;">
                        Chưa có video nào được lưu. Hãy quay video đầu tiên!
                    </p>
                <?php else: ?>
                    <?php foreach($videos as $video): ?>
                        <div class="video-card">
                            <video controls>
                                <source src="../<?= htmlspecialchars($video['filepath']) ?>" type="video/webm">
                                Trình duyệt không hỗ trợ video.
                            </video>
                            <div class="video-card-info">
                                <div class="video-card-title"><?= htmlspecialchars($video['filename']) ?></div>
                                <div class="video-card-date">
                                    📅 <?= date('d/m/Y H:i', strtotime($video['created_at'])) ?> 
                                    | 📦 <?= number_format($video['filesize'] / 1024 / 1024, 2) ?> MB
                                </div>
                                <div class="video-card-actions">
                                    <a href="../<?= htmlspecialchars($video['filepath']) ?>" download class="btn btn-sm btn-info">
                                        ⬇ Tải xuống
                                    </a>
                                    <button class="btn btn-sm btn-delete" onclick="deleteVideo(<?= $video['id'] ?>)">
                                        🗑 Xóa
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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

    <button class="bottom-nav-item active" data-page="video" style="--bgColorItem: #f59e0b;">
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
                // Đang ở trang Video Record rồi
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

    // ============================================
    // VIDEO RECORDING LOGIC
    // ============================================
    let mediaRecorder;
    let recordedChunks = [];
    let stream;
    const videoPreview = document.getElementById('video-preview');
    const recordingStatus = document.getElementById('recording-status');
    const btnStartCamera = document.getElementById('btn-start-camera');
    const btnStartRecord = document.getElementById('btn-start-record');
    const btnStopRecord = document.getElementById('btn-stop-record');
    const btnSaveVideo = document.getElementById('btn-save-video');
    const btnReset = document.getElementById('btn-reset');

    // Bật camera
    btnStartCamera.addEventListener('click', async function() {
        try {
            const constraints = {
                video: {
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                },
                audio: true
            };
            
            stream = await navigator.mediaDevices.getUserMedia(constraints);
            videoPreview.srcObject = stream;
            
            btnStartCamera.disabled = true;
            btnStartRecord.disabled = false;
            btnReset.disabled = false;
            
            recordingStatus.textContent = 'Camera đã sẵn sàng - Nhấn "Bắt đầu quay" để ghi hình';
            recordingStatus.className = 'recording-status status-idle';
            
            showToast('Camera đã được bật thành công!');
        } catch (error) {
            console.error('Lỗi truy cập camera:', error);
            showToast('Không thể truy cập camera. Vui lòng kiểm tra quyền truy cập!', false);
        }
    });

    // Bắt đầu quay
    btnStartRecord.addEventListener('click', function() {
        recordedChunks = [];
        
        const options = {
            mimeType: 'video/webm;codecs=vp9,opus',
            videoBitsPerSecond: 2500000
        };
        
        try {
            mediaRecorder = new MediaRecorder(stream, options);
        } catch (e) {
            mediaRecorder = new MediaRecorder(stream);
        }
        
        mediaRecorder.ondataavailable = function(event) {
            if (event.data && event.data.size > 0) {
                recordedChunks.push(event.data);
            }
        };
        
        mediaRecorder.onstop = function() {
            const blob = new Blob(recordedChunks, { type: 'video/webm' });
            const videoURL = URL.createObjectURL(blob);
            videoPreview.srcObject = null;
            videoPreview.src = videoURL;
            videoPreview.controls = true;
            videoPreview.muted = false;
            
            recordingStatus.textContent = 'Đã dừng quay - Xem lại video và nhấn "Lưu video" nếu hài lòng';
            recordingStatus.className = 'recording-status status-stopped';
            
            btnSaveVideo.disabled = false;
        };
        
        mediaRecorder.start();
        
        btnStartRecord.disabled = true;
        btnStopRecord.disabled = false;
        btnReset.disabled = true;
        
        recordingStatus.textContent = '🔴 ĐANG GHI HÌNH...';
        recordingStatus.className = 'recording-status status-recording';
        
        showToast('Đã bắt đầu ghi hình!');
    });

    // Dừng quay
    btnStopRecord.addEventListener('click', function() {
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stop();
            
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
            }
            
            btnStopRecord.disabled = true;
            btnReset.disabled = false;
            
            showToast('Đã dừng ghi hình!');
        }
    });

    // Lưu video
    btnSaveVideo.addEventListener('click', async function() {
        if (recordedChunks.length === 0) {
            showToast('Không có video để lưu!', false);
            return;
        }
        
        const blob = new Blob(recordedChunks, { type: 'video/webm' });
        const formData = new FormData();
        const filename = `video_${Date.now()}.webm`;
        formData.append('video', blob, filename);
        
        try {
            btnSaveVideo.disabled = true;
            btnSaveVideo.textContent = '⏳ Đang lưu...';
            
            const response = await fetch('save_video.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                showToast('Video đã được lưu thành công!');
                setTimeout(() => location.reload(), 1500);
            } else {
                showToast(result.message || 'Lỗi khi lưu video!', false);
                btnSaveVideo.disabled = false;
                btnSaveVideo.textContent = '💾 Lưu video';
            }
        } catch (error) {
            console.error('Lỗi:', error);
            showToast('Có lỗi xảy ra khi lưu video!', false);
            btnSaveVideo.disabled = false;
            btnSaveVideo.textContent = '💾 Lưu video';
        }
    });

    // Reset
    btnReset.addEventListener('click', function() {
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
        }
        
        videoPreview.srcObject = null;
        videoPreview.src = '';
        videoPreview.controls = false;
        videoPreview.muted = true;
        
        recordedChunks = [];
        
        btnStartCamera.disabled = false;
        btnStartRecord.disabled = true;
        btnStopRecord.disabled = true;
        btnSaveVideo.disabled = true;
        btnReset.disabled = true;
        
        recordingStatus.textContent = 'Sẵn sàng ghi hình';
        recordingStatus.className = 'recording-status status-idle';
        
        showToast('Đã reset về trạng thái ban đầu');
    });

    // Delete video function
    window.deleteVideo = async function(videoId) {
        if (!confirm('Bạn có chắc chắn muốn XÓA video này?')) return;
        
        try {
            const formData = new FormData();
            formData.append('id', videoId);
            
            const response = await fetch('delete_video.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                showToast('Video đã được xóa!');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(result.message || 'Lỗi khi xóa video!', false);
            }
        } catch (error) {
            console.error('Lỗi:', error);
            showToast('Có lỗi xảy ra khi xóa video!', false);
        }
    };
});
</script>

</body>
</html>
