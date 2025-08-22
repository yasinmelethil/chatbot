<?php
// index.php - public chatbot page
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Chat Support</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="stylesheet" href="chatbot.css">
</head>
<body>
  <div style="max-width:980px;margin:18px auto;font-family:Arial,Helvetica,sans-serif">
    <h2>Demo Chatbot (FAQ + Live Support)</h2>
    <p>Chat widget is bottom-right. Admin panel: <a href="admin_chat.php">Staff / Admin</a></p>
  </div>

  <!-- Chat widget -->
  <div id="chatbot-container" style="display:none; flex-direction:column;">
    <div id="chatbot-header">
      <div id="chatbot-title">Chat Support</div>
      <div><button id="chatbot-close" class="close-btn" aria-label="Close chat">✕</button></div>
    </div>

    <div id="chatbot-messages" aria-live="polite"></div>

    <div id="chatbot-status" style="padding:8px 12px;font-size:13px;color:#666;background:#fafafa;border-top:1px solid #f0f0f0">
      <span id="chat-mode">Bot</span>
      <span style="float:right" id="connected-indicator"></span>
    </div>

    <div id="chatbot-input">
      <input id="chatbot-text" type="text" placeholder="Type a message..." autocomplete="off" />
      <button id="chatbot-send">Send</button>
    </div>
  </div>

  <button id="chatbot-button" aria-label="Open chat">💬</button>

  <script>
    // configuration — adjust if you placed folder somewhere else
    window.CHATBOT_CONFIG = {
      FAQ_API: "/chatbot/api/faqs_json.php",
      CHAT_API: "/chatbot/api/chat.php",
      POLL_INTERVAL: 2000, // ms
      SUPPORT_LABEL: "Support Team"
    };
  </script>
  <script src="chatbot.js"></script>
</body>
</html>
