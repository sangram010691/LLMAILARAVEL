<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gemini Chat</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Chat with Google Gemini AI — a beautiful, modern chat interface.">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Marked.js for Markdown rendering (pinned version) -->
    <script src="https://cdn.jsdelivr.net/npm/marked@9.1.6/marked.min.js"></script>

    <!-- Highlight.js for code syntax highlighting -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/highlightjs/cdn-release@11.9.0/build/styles/github-dark.min.css">
    <script src="https://cdn.jsdelivr.net/gh/highlightjs/cdn-release@11.9.0/build/highlight.min.js"></script>

    <style>
        *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --bg-primary: #0f0f17;
            --bg-secondary: #16161f;
            --bg-card: #1c1c2b;
            --bg-user-msg: #2a2a4a;
            --bg-ai-msg: #1a1a2e;
            --accent: #7c5cfc;
            --accent-glow: rgba(124, 92, 252, 0.25);
            --accent-hover: #9179ff;
            --text-primary: #e8e6f0;
            --text-secondary: #9a97ad;
            --text-muted: #5e5c6e;
            --border: rgba(255, 255, 255, 0.06);
            --border-accent: rgba(124, 92, 252, 0.3);
            --success: #4ade80;
            --error: #f87171;
            --radius: 16px;
            --radius-sm: 10px;
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
        }

        body {
            height: 100%;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            overflow: hidden;
            display: flex; /* Horizontal Layout */
        }

        /* Sidebar Styling */
        .sidebar {
            width: 280px;
            background: var(--bg-secondary);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            z-index: 10;
            transition: transform 0.3s ease;
        }

        .sidebar-header {
            padding: 24px 20px;
            border-bottom: 1px solid var(--border);
        }

        .new-chat-btn {
            width: 100%;
            padding: 12px;
            border-radius: var(--radius-sm);
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            color: var(--text-primary);
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.2s;
        }

        .new-chat-btn:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: var(--border-accent);
        }

        .sidebar-content {
            flex: 1;
            overflow-y: auto;
            padding: 16px 12px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .sidebar-content::-webkit-scrollbar { width: 4px; }
        .sidebar-content::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }

        .history-item {
            padding: 12px 14px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s;
            display: flex;
            flex-direction: column;
            gap: 4px;
            border: 1px solid transparent;
        }

        .history-item:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        .history-item.active {
            background: rgba(124, 92, 252, 0.08);
            border-color: rgba(124, 92, 252, 0.2);
        }

        .history-item .title {
            font-size: 0.88rem;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: var(--text-primary);
        }

        .history-item .date {
            font-size: 0.72rem;
            color: var(--text-muted);
        }

        .app-container {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            height: 100vh;
            flex: 1;
            max-width: none; /* Occupy remaining space */
            margin: 0;
            padding: 0;
            background: transparent;
        }
        
        .chat-content-container {
            max-width: 860px;
            margin: 0 auto;
            width: 100%;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .chat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 28px;
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(20px);
            background: rgba(15, 15, 23, 0.7);
            flex-shrink: 0;
        }

        .header-left { display: flex; align-items: center; gap: 14px; }
        .header-right { display: flex; align-items: center; gap: 16px; font-size: 0.9rem; }
        .header-right a, .header-right button { color: var(--text-secondary); text-decoration: none; transition: color 0.2s; background: none; border: none; cursor: pointer; font-family: inherit; font-size: 0.9rem; display: flex; align-items: center; gap: 6px; }
        .header-right a:hover, .header-right button:hover { color: var(--text-primary); }

        .chat-header .logo {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--accent), #a855f7);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
            color: #fff;
            box-shadow: 0 0 20px var(--accent-glow);
        }

        .chat-header .header-info h1 {
            font-size: 1.15rem;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: var(--text-primary);
        }

        .chat-header .header-info p {
            font-size: 0.78rem;
            color: var(--text-secondary);
            margin-top: 2px;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--success);
            box-shadow: 0 0 8px rgba(74, 222, 128, 0.5);
            display: inline-block;
            margin-right: 5px;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* Chat Messages Area */
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 24px 28px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            scroll-behavior: smooth;
        }

        .chat-messages::-webkit-scrollbar {
            width: 5px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: var(--text-muted);
            border-radius: 10px;
        }

        /* Welcome message */
        .welcome-msg {
            text-align: center;
            padding: 60px 20px;
            animation: fadeInUp 0.6s ease;
        }

        .welcome-msg .emoji {
            font-size: 48px;
            margin-bottom: 16px;
        }

        .welcome-msg h2 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
            letter-spacing: -0.02em;
        }

        .welcome-msg p {
            color: var(--text-secondary);
            font-size: 0.92rem;
            max-width: 400px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Message Bubbles */
        .message-wrapper {
            display: flex;
            gap: 12px;
            animation: fadeInUp 0.35s ease;
            max-width: 100%;
        }

        .message-wrapper.user {
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 600;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .message-wrapper.ai .message-avatar {
            background: linear-gradient(135deg, var(--accent), #a855f7);
            color: #fff;
            box-shadow: 0 0 12px var(--accent-glow);
        }

        .message-wrapper.user .message-avatar {
            background: rgba(255, 255, 255, 0.08);
            color: var(--text-secondary);
        }

        .message-bubble {
            max-width: 75%;
            padding: 14px 18px;
            border-radius: var(--radius);
            line-height: 1.7;
            font-size: 0.92rem;
            position: relative;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .message-wrapper.user .message-bubble {
            background: var(--bg-user-msg);
            border: 1px solid rgba(124, 92, 252, 0.15);
            border-bottom-right-radius: 4px;
            color: var(--text-primary);
        }

        .message-wrapper.ai .message-bubble {
            background: var(--bg-ai-msg);
            border: 1px solid var(--border);
            border-bottom-left-radius: 4px;
            color: var(--text-primary);
        }

        /* Markdown Content Styles inside AI messages */
        .message-bubble h1, .message-bubble h2, .message-bubble h3,
        .message-bubble h4, .message-bubble h5, .message-bubble h6 {
            color: var(--text-primary);
            margin-top: 20px;
            margin-bottom: 10px;
            font-weight: 600;
            letter-spacing: -0.02em;
            line-height: 1.3;
        }

        .message-bubble h1 { font-size: 1.35rem; }
        .message-bubble h2 {
            font-size: 1.15rem;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--border);
        }
        .message-bubble h3 { font-size: 1.05rem; color: var(--accent-hover); }
        .message-bubble h4 { font-size: 0.95rem; }

        .message-bubble h1:first-child,
        .message-bubble h2:first-child,
        .message-bubble h3:first-child {
            margin-top: 0;
        }

        .message-bubble p {
            margin-bottom: 12px;
            line-height: 1.75;
        }

        .message-bubble p:last-child {
            margin-bottom: 0;
        }

        .message-bubble ul, .message-bubble ol {
            padding-left: 22px;
            margin-bottom: 12px;
        }

        .message-bubble li {
            margin-bottom: 6px;
            line-height: 1.65;
        }

        .message-bubble li::marker {
            color: var(--accent);
        }

        .message-bubble strong {
            color: #d4d0e8;
            font-weight: 600;
        }

        .message-bubble em {
            color: var(--text-secondary);
            font-style: italic;
        }

        .message-bubble a {
            color: var(--accent-hover);
            text-decoration: none;
            border-bottom: 1px solid rgba(124, 92, 252, 0.3);
            transition: border-color 0.2s;
        }

        .message-bubble a:hover {
            border-color: var(--accent-hover);
        }

        .message-bubble hr {
            border: none;
            height: 1px;
            background: var(--border);
            margin: 18px 0;
        }

        /* Inline code */
        .message-bubble code:not(pre code) {
            background: rgba(124, 92, 252, 0.12);
            color: var(--accent-hover);
            padding: 2px 7px;
            border-radius: 5px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.84em;
            border: 1px solid rgba(124, 92, 252, 0.15);
        }

        /* Code blocks */
        .message-bubble pre {
            background: #0d0d14 !important;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 16px;
            margin: 12px 0;
            overflow-x: auto;
            position: relative;
        }

        .message-bubble pre code {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.84em;
            line-height: 1.65;
            background: transparent !important;
            padding: 0 !important;
            border: none !important;
            color: var(--text-primary);
        }

        .message-bubble pre::-webkit-scrollbar {
            height: 4px;
        }

        .message-bubble pre::-webkit-scrollbar-thumb {
            background: var(--text-muted);
            border-radius: 4px;
        }

        /* Copy button on code blocks */
        .code-block-wrapper {
            position: relative;
        }

        .copy-btn {
            position: absolute;
            top: 8px;
            right: 8px;
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid var(--border);
            color: var(--text-secondary);
            font-size: 0.72rem;
            padding: 4px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s;
            z-index: 2;
        }

        .copy-btn:hover {
            background: rgba(255, 255, 255, 0.12);
            color: var(--text-primary);
        }

        /* Blockquote */
        .message-bubble blockquote {
            border-left: 3px solid var(--accent);
            padding: 8px 16px;
            margin: 12px 0;
            background: rgba(124, 92, 252, 0.06);
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
            color: var(--text-secondary);
        }

        /* Table */
        .message-bubble table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0;
            font-size: 0.88em;
        }

        .message-bubble th {
            background: rgba(124, 92, 252, 0.1);
            padding: 10px 14px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid var(--border-accent);
            color: var(--accent-hover);
        }

        .message-bubble td {
            padding: 9px 14px;
            border-bottom: 1px solid var(--border);
        }

        .message-bubble tr:hover td {
            background: rgba(255, 255, 255, 0.02);
        }

        /* Typing indicator */
        .typing-indicator {
            display: flex;
            gap: 5px;
            padding: 10px 18px;
        }

        .typing-indicator span {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--accent);
            opacity: 0.4;
            animation: typing 1.4s ease-in-out infinite;
        }

        .typing-indicator span:nth-child(2) { animation-delay: 0.15s; }
        .typing-indicator span:nth-child(3) { animation-delay: 0.3s; }

        @keyframes typing {
            0%, 100% { opacity: 0.3; transform: translateY(0); }
            50% { opacity: 1; transform: translateY(-4px); }
        }

        /* Input Area */
        .chat-input-area {
            padding: 16px 28px 24px;
            border-top: 1px solid var(--border);
            backdrop-filter: blur(20px);
            background: rgba(15, 15, 23, 0.8);
            flex-shrink: 0;
        }

        .input-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 6px 6px 6px 18px;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .input-wrapper:focus-within {
            border-color: var(--border-accent);
            box-shadow: 0 0 0 3px var(--accent-glow);
        }

        .input-wrapper input {
            flex: 1;
            background: transparent;
            border: none;
            outline: none;
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            padding: 10px 0;
        }

        .input-wrapper input::placeholder {
            color: var(--text-muted);
        }

        .send-btn {
            width: 44px;
            height: 44px;
            border-radius: 11px;
            border: none;
            background: linear-gradient(135deg, var(--accent), #a855f7);
            color: #fff;
            font-size: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.25s;
            flex-shrink: 0;
        }

        .send-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 0 20px var(--accent-glow);
        }

        .send-btn:active {
            transform: scale(0.95);
        }

        .send-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .send-btn svg {
            width: 20px;
            height: 20px;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(12px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 640px) {
            .chat-header { padding: 14px 16px; }
            .chat-messages { padding: 16px; }
            .chat-input-area { padding: 12px 16px 18px; }
            .message-bubble { max-width: 88%; padding: 12px 14px; font-size: 0.88rem; }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <button class="new-chat-btn" onclick="startNewChat()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                New Chat
            </button>
        </div>
        <div class="sidebar-content" id="history-list">
            @foreach($conversations as $conv)
                <div class="history-item" data-id="{{ $conv->id }}" onclick="loadConversation({{ $conv->id }})">
                    <span class="title">{{ $conv->title }}</span>
                    <span class="date">{{ $conv->created_at->diffForHumans() }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="app-container">
        <div class="chat-content-container">
            <!-- Header -->
            <div class="chat-header">
                <div class="header-left">
                    <div class="logo">G</div>
                    <div class="header-info">
                        <h1>Gemini Chat</h1>
                        <p><span class="status-dot"></span>Online &middot; gemini-2.5-flash-lite</p>
                    </div>
                </div>
                
                @auth
                <div class="header-right">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <div style="width: 28px; height: 28px; border-radius: 50%; background: var(--bg-user-msg); border: 1px solid var(--border); display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 600; color: #fff;">
                        {{ substr(auth()->user()->name, 0, 1) }}
                        </div>
                        {{ explode(' ', auth()->user()->name)[0] }}
                    </div>
                    
                    @if(auth()->user()->is_admin)
                        <span style="color: var(--border);">|</span>
                        <a href="{{ route('admin') }}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>
                            Admin
                        </a>
                    @endif
                    
                    <span style="color: var(--border);">|</span>
                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            Log Out
                        </button>
                    </form>
                </div>
                @endauth
            </div>

            <!-- Messages -->
            <div class="chat-messages" id="chat-box">
                <div class="welcome-msg" id="welcome">
                    <div class="emoji">✨</div>
                    <h2>Hello! I'm Gemini</h2>
                    <p>Ask me anything — I'll respond with beautifully formatted answers. Try asking about code, roadmaps, explanations, or creative writing.</p>
                </div>
            </div>

            <!-- Input -->
            <div class="chat-input-area">
                <div class="input-wrapper">
                    <input type="text" id="message" placeholder="Ask Gemini anything..." autocomplete="off">
                    <button class="send-btn" id="send-btn" onclick="sendMessage()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Configure marked for beautiful markdown rendering
        marked.setOptions({
            breaks: true,
            gfm: true
        });

        // Custom renderer for code blocks with copy button
        const renderer = new marked.Renderer();
        renderer.code = function(code, language) {
            let codeText, lang;
            if (typeof code === 'object') {
                lang = code.lang || '';
                codeText = code.text || '';
            } else {
                codeText = code || '';
                lang = language || '';
            }

            // Escape HTML in code
            const escaped = codeText.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const langLabel = lang
                ? `<div style="color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 8px;">${lang}</div>`
                : '';
            return `<div class="code-block-wrapper"><pre>${langLabel}<code class="language-${lang}">${escaped}</code></pre><button class="copy-btn" onclick="copyCode(this)">Copy</button></div>`;
        };

        marked.setOptions({ renderer });

        function renderMarkdown(text) {
            try {
                const html = marked.parse(text);
                return html;
            } catch (e) {
                console.error('Markdown parse error:', e);
                // Fallback: basic formatting
                return text
                    .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                    .replace(/\*(.*?)\*/g, '<em>$1</em>')
                    .replace(/^### (.*$)/gm, '<h3>$1</h3>')
                    .replace(/^## (.*$)/gm, '<h2>$1</h2>')
                    .replace(/^# (.*$)/gm, '<h1>$1</h1>')
                    .replace(/^\* (.*$)/gm, '<li>$1</li>')
                    .replace(/^- (.*$)/gm, '<li>$1</li>')
                    .replace(/^---$/gm, '<hr>')
                    .replace(/\n/g, '<br>');
            }
        }

        function copyCode(btn) {
            const pre = btn.closest('.code-block-wrapper').querySelector('code');
            navigator.clipboard.writeText(pre.textContent).then(() => {
                btn.textContent = 'Copied!';
                setTimeout(() => btn.textContent = 'Copy', 2000);
            });
        }

        function removeWelcome() {
            const welcome = document.getElementById('welcome');
            if (welcome) welcome.remove();
        }

        function addMessage(text, sender = 'user') {
            removeWelcome();
            const chatBox = document.getElementById('chat-box');
            const wrapper = document.createElement('div');
            wrapper.className = `message-wrapper ${sender === 'user' ? 'user' : 'ai'}`;

            const avatar = document.createElement('div');
            avatar.className = 'message-avatar';
            avatar.textContent = sender === 'user' ? 'U' : 'G';

            const bubble = document.createElement('div');
            bubble.className = 'message-bubble';

            if (sender === 'user') {
                bubble.textContent = text;
            } else {
                // Render markdown for AI responses
                bubble.innerHTML = renderMarkdown(text);
                // Apply syntax highlighting to all code blocks
                bubble.querySelectorAll('pre code').forEach((block) => {
                    hljs.highlightElement(block);
                });
            }

            wrapper.appendChild(avatar);
            wrapper.appendChild(bubble);
            chatBox.appendChild(wrapper);
            chatBox.scrollTop = chatBox.scrollHeight;

            return wrapper;
        }

        function showTyping() {
            removeWelcome();
            const chatBox = document.getElementById('chat-box');
            const wrapper = document.createElement('div');
            wrapper.className = 'message-wrapper ai';
            wrapper.id = 'typing-wrapper';

            const avatar = document.createElement('div');
            avatar.className = 'message-avatar';
            avatar.textContent = 'G';

            const bubble = document.createElement('div');
            bubble.className = 'message-bubble';
            bubble.innerHTML = '<div class="typing-indicator"><span></span><span></span><span></span></div>';

            wrapper.appendChild(avatar);
            wrapper.appendChild(bubble);
            chatBox.appendChild(wrapper);
            chatBox.scrollTop = chatBox.scrollHeight;
        }

        function hideTyping() {
            const typing = document.getElementById('typing-wrapper');
            if (typing) typing.remove();
        }

        let currentConversationId = null;

        function startNewChat() {
            currentConversationId = null;
            document.getElementById('chat-box').innerHTML = `
                <div class="welcome-msg" id="welcome">
                    <div class="emoji">✨</div>
                    <h2>Hello! I'm Gemini</h2>
                    <p>Ask me anything — I'll respond with beautifully formatted answers. Try asking about code, roadmaps, explanations, or creative writing.</p>
                </div>
            `;
            document.querySelectorAll('.history-item').forEach(el => el.classList.remove('active'));
            document.getElementById('message').focus();
        }

        async function loadConversation(id) {
            currentConversationId = id;
            
            // UI indicator
            document.querySelectorAll('.history-item').forEach(el => {
                el.classList.toggle('active', el.dataset.id == id);
            });

            document.getElementById('chat-box').innerHTML = '<div style="display:flex; justify-content:center; padding:40px; color:var(--text-muted);">Loading history...</div>';

            try {
                const res = await fetch(`/chat/${id}`);
                const data = await res.json();
                
                document.getElementById('chat-box').innerHTML = '';
                if (data.messages.length === 0) {
                    startNewChat();
                    return;
                }

                data.messages.forEach(msg => {
                    addMessage(msg.content, msg.role);
                });
            } catch (err) {
                console.error(err);
                document.getElementById('chat-box').innerHTML = '<div style="padding:20px; color:var(--error);">Failed to load history.</div>';
            }
        }

        async function sendMessage() {
            const input = document.getElementById('message');
            const sendBtn = document.getElementById('send-btn');
            const text = input.value.trim();
            if (!text) return;

            addMessage(text, 'user');
            input.value = '';
            sendBtn.disabled = true;
            showTyping();

            try {
                const res = await fetch('/chat/gemini', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ 
                        message: text,
                        conversation_id: currentConversationId
                    })
                });

                const data = await res.json();
                hideTyping();
                
                if (data.reply) {
                    addMessage(data.reply, 'model');
                    
                    // If it was a new conversation, update UI
                    if (!currentConversationId && data.conversation_id) {
                        currentConversationId = data.conversation_id;
                        updateSidebar(data.conversation_id, data.conversation_title);
                    }
                }
            } catch (err) {
                hideTyping();
                addMessage('Something went wrong. Please try again.', 'model');
            } finally {
                sendBtn.disabled = false;
                input.focus();
            }
        }

        function updateSidebar(id, title) {
            const list = document.getElementById('history-list');
            const item = document.createElement('div');
            item.className = 'history-item active';
            item.dataset.id = id;
            item.onclick = () => loadConversation(id);
            item.innerHTML = `
                <span class="title">${title}</span>
                <span class="date">Just now</span>
            `;
            list.prepend(item);
        }

        // Send on Enter key
        document.getElementById('message').addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        // Focus input on load
        document.getElementById('message').focus();
    </script>
</body>
</html>