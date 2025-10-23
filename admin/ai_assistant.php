<?php
require_once __DIR__ . '/../db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die("<h1>403 Forbidden</h1>");
}
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AI Trợ lý - CONCEPT</title>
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

/* Main */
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

/* Chat Container */
.chat-container {
    max-width: 1200px;
    margin: 24px auto;
    background: var(--white);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    display: flex;
    flex-direction: column;
    height: calc(100vh - 120px);
}

.chat-header {
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    color: var(--white);
    padding: 20px 24px;
    border-radius: var(--radius-lg) var(--radius-lg) 0 0;
    display: flex;
    align-items: center;
    gap: 12px;
}

.chat-header-icon {
    width: 48px;
    height: 48px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
}

.chat-header h2 {
    font-size: 18px;
    margin-bottom: 2px;
}

.chat-header p {
    font-size: 13px;
    opacity: 0.9;
}

/* Messages */
.chat-messages {
    flex: 1;
    padding: 24px;
    overflow-y: auto;
    background: #fafbfc;
}

.message {
    display: flex;
    gap: 12px;
    margin-bottom: 24px;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.message-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.message.user .message-avatar {
    background: var(--primary);
    color: var(--white);
}

.message.ai .message-avatar {
    background: var(--success);
    color: var(--white);
}

.message-content {
    flex: 1;
    max-width: 75%;
}

.message.user {
    flex-direction: row-reverse;
}

.message-bubble {
    padding: 16px 20px;
    border-radius: var(--radius);
    font-size: 15px;
    line-height: 1.8;
}

.message.user .message-bubble {
    background: var(--primary);
    color: var(--white);
}

.message.ai .message-bubble {
    background: var(--white);
    color: var(--gray-800);
    border: 1px solid var(--gray-200);
    box-shadow: var(--shadow-sm);
}

.message-time {
    font-size: 11px;
    color: var(--gray-400);
    margin-top: 6px;
}

.message.user .message-time {
    text-align: right;
}

/* Typing */
.typing-indicator {
    display: none;
    gap: 12px;
    margin-bottom: 16px;
}

.typing-indicator.active {
    display: flex;
}

.typing-indicator .message-avatar {
    background: var(--success);
    color: var(--white);
}

.typing-dots {
    display: flex;
    gap: 6px;
    padding: 14px 18px;
    background: var(--white);
    border-radius: var(--radius);
    border: 1px solid var(--gray-200);
}

.typing-dots span {
    width: 8px;
    height: 8px;
    background: var(--gray-400);
    border-radius: 50%;
    animation: typing 1.4s infinite;
}

.typing-dots span:nth-child(2) { animation-delay: 0.2s; }
.typing-dots span:nth-child(3) { animation-delay: 0.4s; }

@keyframes typing {
    0%, 60%, 100% { transform: translateY(0); opacity: 0.5; }
    30% { transform: translateY(-8px); opacity: 1; }
}

/* Chat Footer */
.chat-footer {
    background: var(--white);
    border-top: 1px solid var(--gray-200);
    border-radius: 0 0 var(--radius-lg) var(--radius-lg);
}

/* Suggestions */
.suggestions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    padding: 16px 24px 12px 24px;
    border-bottom: 1px solid var(--gray-100);
}

.suggestion-chip {
    padding: 10px 16px;
    background: var(--gray-50);
    border: 1px solid var(--gray-200);
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
    color: var(--gray-600);
    cursor: pointer;
    transition: all 0.2s;
}

.suggestion-chip:hover {
    background: var(--primary);
    color: var(--white);
    border-color: var(--primary);
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(99, 102, 241, 0.3);
}

/* Input */
.chat-input-container {
    padding: 16px 24px 20px 24px;
}

.chat-input-wrapper {
    display: flex;
    gap: 12px;
    align-items: flex-end;
}

.chat-input {
    flex: 1;
    padding: 12px 16px;
    border: 2px solid var(--gray-200);
    border-radius: 10px;
    font-size: 15px;
    font-family: inherit;
    resize: none;
    max-height: 120px;
    transition: border-color 0.2s;
}

.chat-input:focus {
    outline: none;
    border-color: var(--primary);
}

.send-btn {
    padding: 12px 24px;
    background: linear-gradient(135deg, var(--primary), var(--secondary));
    color: var(--white);
    border: none;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
}

.send-btn:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4);
}

.send-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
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

/* Responsive */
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
    
    .chat-container {
        margin: 0;
        height: calc(100vh - 56px);
        border-radius: 0;
    }
    
    .chat-header {
        border-radius: 0;
        padding: 16px;
    }
    
    .chat-messages {
        padding: 16px;
    }
    
    .message-content {
        max-width: 80%;
    }
    
    .chat-footer {
        border-radius: 0;
    }
    
    .suggestions {
        padding: 12px 16px 10px 16px;
    }
    
    .chat-input-container {
        padding: 12px 16px 80px 16px;
    }
    
    .bottom-nav-menu {
        display: flex !important;
    }
}

@media (max-width: 480px) {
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

    .suggestion-chip {
        font-size: 12px;
        padding: 8px 12px;
    }

    .chat-input {
        font-size: 14px;
    }

    .send-btn {
        padding: 10px 16px;
        font-size: 14px;
    }
}
</style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">CONCEPT</div>
    <ul>
        <li><a href="../dashboard.php"><span>📊 Dashboard</span></a></li>
        <li><a href="../reports.php"><span>📈 Báo cáo</span></a></li>
        <li><a href="users.php"><span>👥 Người dùng</span></a></li>
        <li><a href="video_record.php"><span>🎥 Quay Video</span></a></li>
        <li class="active"><a href="ai_assistant.php"><span>🤖 AI Trợ lý</span></a></li>
    </ul>
</div>

<div class="main">
    <header>
        <div class="page-title">🤖 AI Trợ lý đơn hàng</div>
    </header>

    <div class="chat-container">
        <div class="chat-header">
            <div class="chat-header-icon">🤖</div>
            <div>
                <h2>AI Assistant</h2>
                <p>Hỏi tôi về đơn hàng, doanh thu, thống kê...</p>
            </div>
        </div>

        <div class="chat-messages" id="chatMessages">
            <div class="message ai">
                <div class="message-avatar">🤖</div>
                <div class="message-content">
                    <div class="message-bubble">
                        Xin chào! 👋 Tôi là AI trợ lý của bạn.<br><br>
                        📦 Tra cứu đơn hàng<br>
                        💰 Thống kê doanh thu<br>
                        👤 Tìm kiếm khách hàng<br>
                        📊 Phân tích kinh doanh<br><br>
                        Hãy hỏi tôi về tình hình shop! 😊
                    </div>
                    <div class="message-time"><?= date('H:i') ?></div>
                </div>
            </div>
            
            <div class="typing-indicator" id="typingIndicator">
                <div class="message-avatar">🤖</div>
                <div class="typing-dots">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>
        </div>

        <div class="chat-footer">
            <div class="suggestions">
                <div class="suggestion-chip" onclick="sendSuggestion('Tình hình đơn hàng hôm nay?')">
                    📦 Đơn hôm nay
                </div>
                <div class="suggestion-chip" onclick="sendSuggestion('Doanh thu tháng này?')">
                    💰 Doanh thu tháng
                </div>
                <div class="suggestion-chip" onclick="sendSuggestion('Sản phẩm nào bán chạy?')">
                    🔥 Top sản phẩm
                </div>
                <div class="suggestion-chip" onclick="sendSuggestion('Phân tích tình hình shop')">
                    📊 Phân tích
                </div>
            </div>

            <div class="chat-input-container">
                <div class="chat-input-wrapper">
                    <textarea 
                        id="chatInput" 
                        class="chat-input" 
                        placeholder="Hỏi về tình hình shop..." 
                        rows="1"
                        onkeypress="handleKeyPress(event)"
                    ></textarea>
                    <button class="send-btn" id="sendBtn" onclick="sendMessage()">
                        Gửi 📤
                    </button>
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

    <button class="bottom-nav-item active" data-page="ai" style="--bgColorItem: #ec4899;">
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

<script>
const chatMessages = document.getElementById('chatMessages');
const chatInput = document.getElementById('chatInput');
const sendBtn = document.getElementById('sendBtn');
const typingIndicator = document.getElementById('typingIndicator');

// Auto-resize textarea
chatInput.addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = (this.scrollHeight) + 'px';
});

// Handle Enter key
function handleKeyPress(event) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage();
    }
}

// Send suggestion
function sendSuggestion(text) {
    chatInput.value = text;
    sendMessage();
}

// Send message
async function sendMessage() {
    const message = chatInput.value.trim();
    if (!message) return;
    
    addMessage('user', message, false);
    chatInput.value = '';
    chatInput.style.height = 'auto';
    
    typingIndicator.classList.add('active');
    scrollToBottom();
    
    sendBtn.disabled = true;
    
    try {
        const response = await fetch('ai_backend.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: message })
        });
        
        const data = await response.json();
        
        typingIndicator.classList.remove('active');
        
        if (data.success) {
            addMessage('ai', data.response, true);
        } else {
            addMessage('ai', '❌ Lỗi: ' + data.error, false);
        }
        
    } catch (error) {
        typingIndicator.classList.remove('active');
        addMessage('ai', '❌ Không thể kết nối. Vui lòng thử lại!', false);
        console.error('Error:', error);
    }
    
    sendBtn.disabled = false;
    chatInput.focus();
}

// Add message to chat
function addMessage(type, text, isHTML) {
    const time = new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${type}`;
    
    const contentHTML = isHTML ? text : escapeHtml(text);
    
    messageDiv.innerHTML = `
        <div class="message-avatar">${type === 'user' ? '👤' : '🤖'}</div>
        <div class="message-content">
            <div class="message-bubble">${contentHTML}</div>
            <div class="message-time">${time}</div>
        </div>
    `;
    
    chatMessages.insertBefore(messageDiv, typingIndicator);
    scrollToBottom();
}

// Escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML.replace(/\n/g, '<br>');
}

// Scroll to bottom
function scrollToBottom() {
    setTimeout(() => {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }, 100);
}

// BOTTOM NAVIGATION MENU LOGIC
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
            // Đang ở AI Assistant rồi
            break;
        case 'logout':
            if (confirm('Bạn có chắc muốn đăng xuất?')) {
                window.location.href = '../logout.php';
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

// Initial scroll to bottom
scrollToBottom();
</script>

</body>
</html>
