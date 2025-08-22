/* chatbot.js - FAQ + Live Agent handover (polling) */
document.addEventListener("DOMContentLoaded", () => {
  const cfg = window.CHATBOT_CONFIG || {};
  const FAQ_API = cfg.FAQ_API || "/api/faqs_json.php";
  const CHAT_API = cfg.CHAT_API || "/api/chat.php";
  const POLL_INTERVAL = cfg.POLL_INTERVAL || 2000;
  const SUPPORT_LABEL = cfg.SUPPORT_LABEL || "Support";

  const openBtn = document.getElementById("chatbot-button");
  const box = document.getElementById("chatbot-container");
  const messagesEl = document.getElementById("chatbot-messages");
  const input = document.getElementById("chatbot-text");
  const sendBtn = document.getElementById("chatbot-send");
  const closeBtn = document.getElementById("chatbot-close");
  const modeSpan = document.getElementById("chat-mode");
  const connectedIndicator = document.getElementById("connected-indicator");

  let faqs = [];
  let sessionId = localStorage.getItem("chat_session_id") || null;
  let liveMode = false;
  let pollTimer = null;
  let lastMsgCount = 0;

  // --- UI helpers
  function addMessage(type, text) {
    const el = document.createElement("div");
    el.className = "chat-msg " + (type === "user" ? "user" : (type === "staff" ? "staff" : "bot"));
    el.textContent = text;
    messagesEl.appendChild(el);
    messagesEl.scrollTop = messagesEl.scrollHeight;
  }

  function setMode(m) {
    liveMode = (m === "live");
    modeSpan.textContent = liveMode ? "Live — " + SUPPORT_LABEL : "Bot";
    connectedIndicator.textContent = liveMode ? "Connected" : "";
  }

  // --- Load FAQs
  async function loadFaqs() {
    try {
      const r = await fetch(FAQ_API + "?t=" + Date.now(), {cache: "no-store"});
      const j = await r.json();
      if (j && j.ok && Array.isArray(j.faqs)) faqs = j.faqs;
    } catch (e) { console.warn("Failed to load faqs", e); }
  }

  // --- Chat API interactions (JSON file per session)
  async function postMessage(session, sender, message) {
    try {
      await fetch(CHAT_API, {
        method: "POST",
        headers: {"Content-Type":"application/json"},
        body: JSON.stringify({ action: "post", session, sender, message })
      });
    } catch (e) { console.error("postMessage error", e); }
  }

  async function fetchMessages(session) {
    try {
      const res = await fetch(CHAT_API + "?session=" + encodeURIComponent(session) + "&t=" + Date.now());
      const j = await res.json();
      if (j && j.ok && Array.isArray(j.messages)) return j.messages;
    } catch (e) { console.error("fetchMessages", e); }
    return [];
  }

  async function listSessions() {
    try {
      const res = await fetch(CHAT_API + "?list=1&t=" + Date.now());
      const j = await res.json();
      return j.sessions || [];
    } catch (e) { return []; }
  }

  // --- Create session id if not exists
  function genSessionId() {
    return "s_" + Math.random().toString(36).slice(2,10) + "_" + Date.now().toString(36);
  }
  if (!sessionId) {
    sessionId = genSessionId();
    localStorage.setItem("chat_session_id", sessionId);
  }

  // --- Polling for live messages
  async function startPolling() {
    if (pollTimer) clearInterval(pollTimer);
    pollTimer = setInterval(async () => {
      if (!sessionId) return;
      const msgs = await fetchMessages(sessionId);
      if (!Array.isArray(msgs)) return;
      // If new messages, render only the ones we don't have yet
      if (msgs.length !== lastMsgCount) {
        // clear all bot/user/staff messages and rebuild to keep order
        messagesEl.innerHTML = "";
        for (const m of msgs) {
          addMessage(m.sender, m.message);
        }
        lastMsgCount = msgs.length;
      }
    }, POLL_INTERVAL);
  }

  function stopPolling() { if (pollTimer) clearInterval(pollTimer); pollTimer = null; }

  // --- When FAQ cannot answer -> switch to live
  async function handoverToAgent(userText) {
    setMode("live");
    addMessage("bot", "Connecting you to a staff member — please wait...");
    // post the user's message to chat store
    await postMessage(sessionId, "user", userText);
    // start polling for staff responses
    startPolling();
  }

  // --- Text matching using FAQ keywords
  function findFaqAnswer(text) {
    const t = text.toLowerCase();
    for (const f of faqs) {
      if (!f.q) continue;
      const k = String(f.q).toLowerCase().trim();
      if (k === "") continue;
      const regex = new RegExp("\\b" + k.replace(/[.*+?^${}()|[\]\\]/g, "\\$&") + "\\b", "i");
      if (regex.test(t) || t.includes(k)) return f.a;
    }
    return null;
  }

  // --- Send handler
  async function handleSend() {
    const text = input.value.trim();
    if (!text) return;
    addMessage("user", text);
    input.value = "";

    // If in live mode, just post message to chat API
    if (liveMode) {
      await postMessage(sessionId, "user", text);
      return;
    }

    // First check built-in simple rules
    const tl = text.toLowerCase();
    if (tl.includes("support") && !tl.startsWith("escalate:")) {
      // simple call-to-action: user requested support -> handover
      await handoverToAgent(text);
      return;
    }

    // Try FAQ match
    const ans = findFaqAnswer(text);
    if (ans) {
      setTimeout(() => addMessage("bot", ans), 200);
      return;
    }

    // No faq matched -> handover to staff
    await handoverToAgent(text);
  }

  // --- Open/close events
  openBtn.addEventListener("click", () => {
    box.style.display = box.style.display === "flex" ? "none" : "flex";
    if (box.style.display === "flex") input.focus();
  });
  if (closeBtn) closeBtn.addEventListener("click", () => { box.style.display = "none"; });

  sendBtn.addEventListener("click", handleSend);
  input.addEventListener("keydown", (e) => { if (e.key === "Enter") handleSend(); });

  // --- Initial load
  (async function init() {
    await loadFaqs();
    setMode("bot");
    addMessage("bot", "Hi! I'm here to help. Ask me about shipping, returns or type 'support' to connect to staff.");
    // If there are existing messages in the session (maybe previous chat) and staff replied, show them
    const existing = await fetchMessages(sessionId);
    if (existing && existing.length) {
      messagesEl.innerHTML = "";
      for (const m of existing) addMessage(m.sender, m.message);
      lastMsgCount = existing.length;
      // If staff messages already present, go to live mode
      if (existing.some(m=>m.sender === "staff")) {
        setMode("live");
        startPolling();
      }
    }
  })();
});
