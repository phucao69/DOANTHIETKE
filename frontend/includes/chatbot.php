<?php
/**
 * File include để thêm chatbot vào các trang
 * Sử dụng: include_once 'frontend/includes/chatbot.php';
 */

// Kiểm tra xem đã có session chưa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lấy user_id từ session nếu đã đăng nhập
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
?>

<!-- Chatbot Container -->
<div class="chatbot-container">
    <!-- Chatbot Button -->
    <button id="chatbot-toggle" class="chatbot-toggle">
        <img src="../../frontend/assets/images/chatbot.png" alt="Chatbot" class="chatbot-avatar">
    </button>
    
    <!-- Chatbot Dialog -->
    <div id="chatbot-dialog" class="chatbot-dialog">
        <div class="chatbot-header">
            <div class="chatbot-title">
                <img src="../../frontend/assets/images/chatbot.png" alt="Chatbot" class="chatbot-header-avatar">
                Hỗ trợ Homseeker
            </div>
            <button id="chatbot-close" class="chatbot-close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="chatbot-messages" id="chatbot-messages">
            <div class="chat-message bot-message">
                <div class="message-content">
                    Xin chào! Tôi là trợ lý ảo của Homseeker. Tôi có thể giúp gì cho bạn?
                </div>
                <div class="message-time"><?php echo date('H:i'); ?></div>
            </div>
        </div>
        
        <div class="chatbot-input">
            <input type="text" id="chatbot-message-input" placeholder="Nhập tin nhắn...">
            <button id="chatbot-send">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>
</div>

<!-- Chatbot Styles -->
<style>
.chatbot-container {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 1000;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.chatbot-toggle {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background-color: #4a6cf7;
    color: white;
    border: none;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
    padding: 0;
    overflow: hidden;
}

.chatbot-avatar {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.chatbot-header-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    margin-right: 10px;
}

.chatbot-toggle:hover {
    transform: scale(1.05);
}

.chatbot-dialog {
    position: absolute;
    bottom: 80px;
    right: 0;
    width: 350px;
    height: 500px;
    background-color: white;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    display: none;
    flex-direction: column;
    overflow: hidden;
}

.chatbot-header {
    background-color: #4a6cf7;
    color: white;
    padding: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.chatbot-title {
    font-weight: bold;
    font-size: 16px;
    display: flex;
    align-items: center;
}

.chatbot-close {
    background: none;
    border: none;
    color: white;
    cursor: pointer;
    font-size: 16px;
}

.chatbot-messages {
    flex: 1;
    padding: 15px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.chat-message {
    max-width: 80%;
    padding: 12px 15px;
    border-radius: 15px;
    position: relative;
}

.user-message {
    background-color: #e9ecef;
    align-self: flex-end;
    border-bottom-right-radius: 5px;
}

.bot-message {
    background-color: #4a6cf7;
    color: white;
    align-self: flex-start;
    border-bottom-left-radius: 5px;
}

.message-image {
    max-width: 100%;
    border-radius: 8px;
    margin-top: 10px;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.message-image:hover {
    transform: scale(1.02);
}

.message-time {
    font-size: 10px;
    opacity: 0.7;
    text-align: right;
    margin-top: 5px;
}

.chatbot-input {
    padding: 15px;
    display: flex;
    border-top: 1px solid #e9ecef;
}

#chatbot-message-input {
    flex: 1;
    padding: 10px 15px;
    border: 1px solid #ced4da;
    border-radius: 20px;
    outline: none;
}

#chatbot-send {
    background-color: #4a6cf7;
    color: white;
    border: none;
    border-radius: 50%;
    width: 40px;
    height: 40px;
    margin-left: 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

#chatbot-send:hover {
    background-color: #3a5bd9;
}

/* Typing animation */
.typing-indicator {
    display: flex;
    padding: 10px 15px;
    background-color: #4a6cf7;
    border-radius: 15px;
    border-bottom-left-radius: 5px;
    color: white;
    align-self: flex-start;
    margin-bottom: 10px;
}

.typing-indicator span {
    height: 8px;
    width: 8px;
    background-color: white;
    border-radius: 50%;
    display: inline-block;
    margin-right: 5px;
    animation: typing 1s infinite;
}

.typing-indicator span:nth-child(2) {
    animation-delay: 0.2s;
}

.typing-indicator span:nth-child(3) {
    animation-delay: 0.4s;
    margin-right: 0;
}

@keyframes typing {
    0% { transform: translateY(0); }
    50% { transform: translateY(-5px); }
    100% { transform: translateY(0); }
}
</style>

<!-- Chatbot Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const chatbotToggle = document.getElementById('chatbot-toggle');
    const chatbotDialog = document.getElementById('chatbot-dialog');
    const chatbotClose = document.getElementById('chatbot-close');
    const chatbotMessages = document.getElementById('chatbot-messages');
    const chatbotInput = document.getElementById('chatbot-message-input');
    const chatbotSend = document.getElementById('chatbot-send');
    
    // User ID from PHP
    const userId = <?php echo $user_id; ?>;
    
    // Toggle chatbot visibility
    chatbotToggle.addEventListener('click', function() {
        chatbotDialog.style.display = 'flex';
        chatbotToggle.style.display = 'none';
        chatbotInput.focus();
        scrollToBottom();
    });
    
    // Close chatbot
    chatbotClose.addEventListener('click', function() {
        chatbotDialog.style.display = 'none';
        chatbotToggle.style.display = 'flex';
    });
    
    // Send message on button click
    chatbotSend.addEventListener('click', sendMessage);
    
    // Send message on Enter key press
    chatbotInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            sendMessage();
        }
    });
    
    // Function to send message
    function sendMessage() {
        const message = chatbotInput.value.trim();
        if (message === '') return;
        
        // Add user message to chat
        addMessage(message, 'user');
        
        // Clear input
        chatbotInput.value = '';
        
        // Show typing indicator
        showTypingIndicator();
        
        // Send message to server
        fetch('../../backend/api/chatbot.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                message: message,
                user_id: userId
            })
        })
        .then(response => response.json())
        .then(data => {
            // Hide typing indicator
            hideTypingIndicator();
            
            // Add bot response to chat
            if (data.response) {
                // Kiểm tra xem có URL hình ảnh không
                if (data.image_url) {
                    addMessage(data.response, 'bot', data.image_url);
                } else {
                    addMessage(data.response, 'bot');
                }
            } else if (data.error) {
                addMessage('Xin lỗi, có lỗi xảy ra: ' + data.error, 'bot');
            }
        })
        .catch(error => {
            // Hide typing indicator
            hideTypingIndicator();
            
            // Show error message
            addMessage('Xin lỗi, tôi không thể kết nối với máy chủ. Vui lòng thử lại sau.', 'bot');
            console.error('Error:', error);
        });
    }
    
    // Function to add message to chat
    function addMessage(message, sender, imageUrl = null) {
        const messageElement = document.createElement('div');
        messageElement.classList.add('chat-message');
        
        if (sender === 'user') {
            messageElement.classList.add('user-message');
        } else {
            messageElement.classList.add('bot-message');
        }
        
        const now = new Date();
        const hours = now.getHours().toString().padStart(2, '0');
        const minutes = now.getMinutes().toString().padStart(2, '0');
        const timeString = `${hours}:${minutes}`;
        
        let contentHtml = `<div class="message-content">${message}</div>`;
        
        // Nếu có hình ảnh, thêm vào tin nhắn
        if (imageUrl) {
            contentHtml += `<img src="${imageUrl}" alt="Chatbot Image" class="message-image" onclick="window.open(this.src)">`;
        }
        
        contentHtml += `<div class="message-time">${timeString}</div>`;
        
        messageElement.innerHTML = contentHtml;
        
        chatbotMessages.appendChild(messageElement);
        scrollToBottom();
    }
    
    // Function to show typing indicator
    function showTypingIndicator() {
        const typingElement = document.createElement('div');
        typingElement.classList.add('typing-indicator');
        typingElement.id = 'typing-indicator';
        typingElement.innerHTML = `
            <span></span>
            <span></span>
            <span></span>
        `;
        
        chatbotMessages.appendChild(typingElement);
        scrollToBottom();
    }
    
    // Function to hide typing indicator
    function hideTypingIndicator() {
        const typingElement = document.getElementById('typing-indicator');
        if (typingElement) {
            typingElement.remove();
        }
    }
    
    // Function to scroll to bottom of chat
    function scrollToBottom() {
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
    }
});
</script> 