<?php
require_once __DIR__ . '/config/config.php';
if (!sid()) { header('Location: login.php'); exit; }
$user = $_SESSION['user'] ?? [];
$sid  = sid();
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0,viewport-fit=cover">
<title>WhatsApp</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=SF+Pro+Text:wght@300;400;500;600&family=SF+Pro+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ──────────────────────────────────────────────────────
   RESET & ROOT
────────────────────────────────────────────────────── */
*{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
:root{
  --g:#25D366;--gd:#128C7E;--gdd:#075E54;--blue:#34B7F1;
  --bg:#111B21;--sidebar:#111B21;--chat-bg:#0B1014;--panel:#202C33;
  --hover:#2A3942;--border:rgba(255,255,255,.06);
  --txt:#E9EDF0;--muted:#8696A0;--dim:#54656F;
  --out:#005C4B;--in:#202C33;--input:#2A3942;
  --radius:12px;--tr:.18s cubic-bezier(.4,0,.2,1);
  /* Glassmorphism */
  --glass:rgba(255,255,255,.07);--glass-bd:rgba(255,255,255,.13);--blur:28px;
}
html,body{height:100%;overflow:hidden;font-family:'SF Pro Text',-apple-system,sans-serif;background:var(--bg);color:var(--txt);font-size:15px}

/* ──────────────────────────────────────────────────────
   GLASS UTILITY
────────────────────────────────────────────────────── */
.glass{background:var(--glass);backdrop-filter:blur(var(--blur));-webkit-backdrop-filter:blur(var(--blur));border:1px solid var(--glass-bd)}

/* ──────────────────────────────────────────────────────
   LAYOUT
────────────────────────────────────────────────────── */
#app{display:flex;height:100vh;overflow:hidden}

/* ─── SIDEBAR ─────────────────────────────────────── */
#sidebar{
  width:380px;min-width:280px;max-width:420px;
  display:flex;flex-direction:column;
  background:var(--sidebar);border-right:1px solid var(--border);
  flex-shrink:0;overflow:hidden;
}
.sb-head{
  display:flex;align-items:center;justify-content:space-between;
  padding:10px 14px;background:var(--panel);min-height:58px;
  position:relative;
}
.user-av{
  width:40px;height:40px;border-radius:50%;overflow:hidden;
  background:var(--gd);display:flex;align-items:center;justify-content:center;
  font-weight:600;font-size:15px;cursor:pointer;flex-shrink:0;
  transition:var(--tr);
}
.user-av:hover{opacity:.85;transform:scale(1.05)}
.user-av img{width:100%;height:100%;object-fit:cover}
.head-actions{display:flex;gap:2px}

.icon-btn{
  width:40px;height:40px;border:none;background:none;
  color:var(--muted);font-size:19px;border-radius:50%;
  cursor:pointer;display:flex;align-items:center;justify-content:center;
  transition:var(--tr);
}
.icon-btn:hover{background:var(--hover);color:var(--txt)}
.icon-btn.active{color:var(--g)}

/* AI button rainbow shimmer */
.ai-btn{position:relative;overflow:hidden}
.ai-btn::before{
  content:'';position:absolute;inset:0;border-radius:50%;
  background:conic-gradient(from 0deg,#a78bfa,#34d399,#60a5fa,#f472b6,#a78bfa);
  opacity:0;transition:.2s;
}
.ai-btn:hover::before{opacity:.15}

/* Search */
.sb-search{padding:8px 12px;background:var(--sidebar)}
.search-inner{
  display:flex;align-items:center;gap:8px;
  background:var(--input);border-radius:10px;padding:8px 12px;
}
.search-inner i{color:var(--muted);font-size:14px;flex-shrink:0}
.search-inner input{
  flex:1;background:none;border:none;color:var(--txt);font-size:15px;
  outline:none;font-family:inherit;
}
.search-inner input::placeholder{color:var(--muted)}

/* Tabs */
.sb-tabs{
  display:flex;overflow-x:auto;padding:0 12px;
  border-bottom:1px solid var(--border);
  scrollbar-width:none;
}
.sb-tabs::-webkit-scrollbar{display:none}
.tab-btn{
  padding:10px 14px;white-space:nowrap;border:none;background:none;
  border-bottom:2.5px solid transparent;color:var(--muted);
  font-size:13px;font-weight:500;cursor:pointer;transition:var(--tr);
  font-family:inherit;
}
.tab-btn:hover{color:var(--txt)}
.tab-btn.on{color:var(--g);border-bottom-color:var(--g)}

/* Chat list */
#chatList{flex:1;overflow-y:auto;scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.08) transparent}
#chatList::-webkit-scrollbar{width:3px}
#chatList::-webkit-scrollbar-thumb{background:rgba(255,255,255,.08);border-radius:2px}

.chat-row{
  display:flex;align-items:center;gap:12px;
  padding:11px 14px;cursor:pointer;
  border-bottom:1px solid rgba(255,255,255,.025);
  transition:background .12s;position:relative;
}
.chat-row:hover{background:var(--hover)}
.chat-row.active{background:var(--hover)}
.chat-row.pinned{background:rgba(37,211,102,.03)}

.c-av{
  width:49px;height:49px;border-radius:50%;overflow:hidden;flex-shrink:0;
  background:var(--gd);display:flex;align-items:center;justify-content:center;
  font-size:18px;font-weight:600;color:#fff;position:relative;
}
.c-av img{width:100%;height:100%;object-fit:cover}
.c-av .online-dot{
  position:absolute;bottom:1px;right:1px;
  width:12px;height:12px;background:var(--g);border-radius:50%;
  border:2px solid var(--sidebar);
}

.c-info{flex:1;min-width:0}
.c-top{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px}
.c-name{font-size:15px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:calc(100% - 50px)}
.c-time{font-size:11.5px;color:var(--muted);flex-shrink:0;margin-left:6px}
.c-bot{display:flex;align-items:center;gap:4px}
.c-prev{font-size:13px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;flex:1}
.unread{
  background:var(--g);color:#fff;border-radius:10px;
  font-size:11.5px;font-weight:600;padding:1px 6px;
  min-width:19px;text-align:center;flex-shrink:0;
}
.unread.muted{background:var(--dim)}
.pin-icon{color:var(--dim);font-size:11px;transform:rotate(45deg)}

/* Empty */
.empty-chat{
  flex:1;display:flex;flex-direction:column;align-items:center;
  justify-content:center;padding:30px;text-align:center;color:var(--muted);gap:10px;
}
.empty-chat .big{font-size:72px}
.empty-chat h3{color:var(--txt);font-size:17px}
.empty-chat p{font-size:14px;line-height:1.6}

/* ─── MAIN CHAT AREA ──────────────────────────────── */
#chatArea{
  flex:1;display:flex;flex-direction:column;overflow:hidden;
  background:var(--chat-bg);
  background-image:
    radial-gradient(ellipse at 10% 90%,rgba(37,211,102,.04) 0%,transparent 50%),
    radial-gradient(ellipse at 90% 10%,rgba(18,140,126,.03) 0%,transparent 50%);
  position:relative;
}

/* Welcome screen */
#welcome{
  flex:1;display:flex;align-items:center;justify-content:center;
  flex-direction:column;gap:16px;text-align:center;padding:40px;
}
#welcome .w-icon{font-size:90px;filter:drop-shadow(0 8px 24px rgba(37,211,102,.2))}
#welcome h2{color:var(--txt);font-size:26px;font-weight:300;letter-spacing:-.3px}
#welcome p{color:var(--muted);font-size:14px;line-height:1.7;max-width:400px}
.w-chips{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:8px}
.w-chip{
  background:var(--panel);border:1px solid var(--border);
  border-radius:20px;padding:6px 14px;font-size:13px;color:var(--muted);
}

/* Chat view */
#chatView{flex:1;display:none;flex-direction:column;overflow:hidden}

/* Chat header */
#chatHead{
  display:flex;align-items:center;gap:10px;
  padding:8px 14px;background:var(--panel);
  border-bottom:1px solid var(--border);min-height:58px;
  position:relative;z-index:10;
}
.ch-av{
  width:40px;height:40px;border-radius:50%;overflow:hidden;
  background:var(--gd);display:flex;align-items:center;justify-content:center;
  font-size:15px;font-weight:600;color:#fff;cursor:pointer;flex-shrink:0;
}
.ch-av img{width:100%;height:100%;object-fit:cover}
.ch-info{flex:1;cursor:pointer}
.ch-name{font-size:15px;font-weight:600;color:var(--txt)}
.ch-status{font-size:12px;color:var(--g);margin-top:1px}
.ch-actions{display:flex;gap:2px}

/* AI suggestion bar */
#aiBar{
  display:none;padding:8px 14px;
  background:linear-gradient(90deg,rgba(139,92,246,.08),rgba(37,211,102,.05));
  border-bottom:1px solid rgba(139,92,246,.15);
}
.ai-bar-inner{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ai-lbl{color:var(--muted);font-size:12px;white-space:nowrap}
.sug-chips{display:flex;gap:6px;flex-wrap:wrap;flex:1}
.sug{
  background:var(--panel);border:1px solid var(--border);border-radius:16px;
  padding:4px 12px;font-size:13px;color:var(--txt);cursor:pointer;
  transition:var(--tr);
}
.sug:hover{background:var(--g);border-color:var(--g);color:#fff}
.ai-close{background:none;border:none;color:var(--muted);cursor:pointer;font-size:14px;flex-shrink:0}

/* Reply bar */
#replyBar{
  display:none;padding:8px 14px;
  background:var(--hover);border-left:3px solid var(--g);
  align-items:center;gap:10px;
}
.reply-txt{flex:1;font-size:13px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.reply-close{background:none;border:none;color:var(--muted);cursor:pointer;font-size:16px}

/* Messages */
#msgsArea{
  flex:1;overflow-y:auto;padding:16px 12px;
  display:flex;flex-direction:column;gap:1px;
  scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.06) transparent;
}
#msgsArea::-webkit-scrollbar{width:3px}
#msgsArea::-webkit-scrollbar-thumb{background:rgba(255,255,255,.06);border-radius:2px}

/* Date divider */
.date-div{
  display:flex;align-items:center;justify-content:center;
  padding:6px 0;margin:10px 0;
}
.date-div span{
  background:rgba(17,27,33,.88);color:var(--muted);
  font-size:12px;border-radius:8px;padding:4px 12px;
}

/* Bubbles */
.msg{
  display:flex;max-width:72%;margin-bottom:1px;
  animation:msgIn .18s ease;
}
@keyframes msgIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
.msg.out{align-self:flex-end;flex-direction:row-reverse}
.msg.in{align-self:flex-start}

.bubble{
  padding:7px 11px 5px;border-radius:8px;
  word-break:break-word;position:relative;max-width:100%;
}
.msg.out .bubble{background:var(--out);border-radius:8px 2px 8px 8px}
.msg.in  .bubble{background:var(--in); border-radius:2px 8px 8px 8px}

/* Tails */
.msg.out .bubble::after{
  content:'';position:absolute;top:0;right:-7px;
  border:7px solid transparent;border-top-color:var(--out);border-right:0;
}
.msg.in .bubble::before{
  content:'';position:absolute;top:0;left:-7px;
  border:7px solid transparent;border-top-color:var(--in);border-left:0;
}

.msg-txt{font-size:14.5px;color:var(--txt);line-height:1.5;white-space:pre-wrap}
.msg-meta{
  display:flex;align-items:center;justify-content:flex-end;gap:3px;
  margin-top:3px;font-size:11px;color:var(--dim);
}
.tick{font-size:13px}
.tick.blue{color:var(--blue)}
.edited-tag{font-size:10px;color:var(--dim);font-style:italic}

/* Sender name (groups) */
.sender-nm{font-size:12px;font-weight:600;color:var(--g);margin-bottom:2px;padding:0 1px}

/* Reply preview inside bubble */
.reply-prev{
  background:rgba(0,0,0,.18);border-left:3px solid var(--g);
  border-radius:4px;padding:5px 8px;margin-bottom:5px;
  font-size:12px;color:var(--muted);cursor:pointer;
}

/* Reactions */
.reactions{display:flex;gap:3px;margin-top:4px;flex-wrap:wrap}
.react{
  background:var(--panel);border-radius:12px;padding:2px 8px;
  font-size:14px;cursor:pointer;border:1px solid var(--border);
  transition:var(--tr);
}
.react:hover{border-color:var(--g)}

/* Media */
.msg-img{width:100%;max-width:300px;border-radius:7px;cursor:pointer;display:block}
.msg-vid{width:100%;max-width:300px;border-radius:7px}
.msg-doc{
  display:flex;align-items:center;gap:10px;
  background:rgba(255,255,255,.04);border-radius:8px;padding:10px;min-width:200px;
}
.doc-icon{font-size:28px;flex-shrink:0}
.doc-info{flex:1;min-width:0}
.doc-name{font-size:13px;color:var(--txt);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.doc-size{font-size:11px;color:var(--muted)}
.msg-audio{width:100%;max-width:280px}
.msg-sticker{width:140px;height:140px;object-fit:contain}

/* Poll */
.poll-wrap{min-width:220px}
.poll-q{font-size:14px;font-weight:600;color:var(--txt);margin-bottom:10px}
.poll-opt{
  background:rgba(255,255,255,.05);border-radius:8px;padding:9px 11px;
  margin-bottom:5px;cursor:pointer;position:relative;overflow:hidden;
  transition:var(--tr);
}
.poll-opt:hover{background:rgba(37,211,102,.08)}
.poll-fill{
  position:absolute;left:0;top:0;bottom:0;
  background:rgba(37,211,102,.12);border-radius:8px;transition:width .5s ease;
}
.poll-opt-txt{position:relative;z-index:1;font-size:13px;color:var(--txt)}
.poll-pct{position:absolute;right:10px;top:50%;transform:translateY(-50%);font-size:11px;color:var(--muted);z-index:1}
.poll-footer{font-size:11px;color:var(--dim);margin-top:5px}

/* Voice note */
.voice-wrap{display:flex;align-items:center;gap:10px;min-width:200px;padding:2px 0}
.voice-play{background:none;border:none;color:var(--g);font-size:22px;cursor:pointer;flex-shrink:0}
.voice-wave{
  flex:1;height:28px;position:relative;cursor:pointer;
  background:linear-gradient(90deg,var(--g) 0%,rgba(255,255,255,.1) 0%);
  border-radius:3px;overflow:hidden;
}
.voice-dur{font-size:11px;color:var(--dim);flex-shrink:0}
.transcript{font-size:12px;color:var(--muted);margin-top:4px;font-style:italic}

/* Typing indicator */
.typing-bubble{
  align-self:flex-start;padding:10px 14px;
  background:var(--in);border-radius:2px 8px 8px 8px;
  display:flex;gap:5px;align-items:center;margin-bottom:4px;
}
.typing-dot{
  width:7px;height:7px;border-radius:50%;background:var(--muted);
  animation:td 1.2s ease infinite;
}
.typing-dot:nth-child(2){animation-delay:.2s}
.typing-dot:nth-child(3){animation-delay:.4s}
@keyframes td{0%,100%{opacity:.3;transform:translateY(0)}50%{opacity:1;transform:translateY(-4px)}}

/* ─── INPUT BAR ───────────────────────────────────── */
#inputBar{
  display:flex;align-items:flex-end;gap:8px;
  padding:10px 10px;background:var(--panel);
  border-top:1px solid var(--border);position:relative;
}
.inp-btn{
  width:42px;height:42px;flex-shrink:0;border:none;background:none;
  color:var(--muted);font-size:21px;cursor:pointer;
  display:flex;align-items:center;justify-content:center;
  border-radius:50%;transition:var(--tr);
}
.inp-btn:hover{background:var(--hover);color:var(--txt)}

.msg-input-wrap{flex:1}
.msg-input{
  width:100%;background:var(--input);border-radius:12px;
  padding:10px 14px;color:var(--txt);font-size:15px;
  outline:none;max-height:180px;overflow-y:auto;
  word-break:break-word;min-height:42px;font-family:inherit;
  scrollbar-width:thin;
}
.msg-input:empty::before{content:attr(placeholder);color:var(--muted);pointer-events:none}

.send-btn{
  width:44px;height:44px;flex-shrink:0;
  background:var(--g);border:none;border-radius:50%;
  color:#fff;font-size:18px;cursor:pointer;
  display:none;align-items:center;justify-content:center;
  transition:var(--tr);
}
.send-btn.show{display:flex}
.send-btn:hover{background:var(--gd);transform:scale(1.05)}

.mic-btn{
  width:44px;height:44px;flex-shrink:0;
  background:var(--g);border:none;border-radius:50%;
  color:#fff;font-size:18px;cursor:pointer;
  display:flex;align-items:center;justify-content:center;
  transition:var(--tr);
}
.mic-btn:hover{background:var(--gd)}
.mic-btn.rec{background:#ef4444;animation:recPulse 1s infinite}
@keyframes recPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.1)}}

/* Attach popup */
#attachPop{
  position:absolute;bottom:70px;left:10px;
  background:var(--panel);border-radius:18px;
  padding:14px;display:none;
  grid-template-columns:repeat(4,1fr);gap:8px;
  box-shadow:0 8px 40px rgba(0,0,0,.5);z-index:100;
  border:1px solid var(--border);
}
#attachPop.show{display:grid;animation:scaleIn .2s cubic-bezier(.34,1.56,.64,1)}
@keyframes scaleIn{from{opacity:0;transform:scale(.85)}to{opacity:1;transform:scale(1)}}
.att-btn{
  display:flex;flex-direction:column;align-items:center;gap:6px;
  background:var(--hover);border:none;border-radius:13px;
  padding:12px 8px;color:var(--txt);font-size:12px;cursor:pointer;
  transition:var(--tr);
}
.att-btn:hover{background:var(--g);color:#fff}
.att-btn i{font-size:20px}

/* Emoji picker */
#emojiPop{
  position:absolute;bottom:70px;left:10px;
  background:var(--panel);border:1px solid var(--border);
  border-radius:16px;padding:12px;display:none;
  width:320px;max-height:240px;overflow-y:auto;z-index:100;
  box-shadow:0 8px 32px rgba(0,0,0,.5);
}
#emojiPop.show{display:flex;flex-wrap:wrap;gap:3px}
#emojiPop button{
  background:none;border:none;font-size:22px;
  padding:5px;cursor:pointer;border-radius:6px;
  transition:background .1s;
}
#emojiPop button:hover{background:var(--hover)}

/* Context menu */
#ctxMenu{
  position:fixed;z-index:9000;
  background:var(--panel);border:1px solid var(--border);
  border-radius:12px;overflow:hidden;min-width:170px;
  box-shadow:0 8px 32px rgba(0,0,0,.5);display:none;
}
.ctx-item{
  display:flex;align-items:center;gap:10px;
  padding:11px 16px;font-size:14px;color:var(--txt);
  cursor:pointer;transition:background .12s;
  background:none;border:none;width:100%;text-align:left;font-family:inherit;
}
.ctx-item:hover{background:var(--hover)}
.ctx-item.danger{color:#f87171}
.ctx-item i{width:16px;text-align:center;color:var(--muted)}
.ctx-item.danger i{color:#f87171}

/* Media lightbox */
#lightbox{
  position:fixed;inset:0;background:rgba(0,0,0,.92);
  z-index:9900;display:none;align-items:center;justify-content:center;
  cursor:pointer;
}
#lightbox.show{display:flex}
#lightbox img,#lightbox video{max-width:92vw;max-height:92vh;border-radius:8px;cursor:default}
#lightbox .lb-close{position:fixed;top:16px;right:20px;font-size:28px;color:#fff;cursor:pointer}

/* Toast */
#toast{
  position:fixed;bottom:30px;left:50%;transform:translateX(-50%);
  background:var(--panel);border:1px solid var(--border);
  border-radius:12px;padding:12px 20px;font-size:14px;color:var(--txt);
  display:none;z-index:9999;box-shadow:0 8px 24px rgba(0,0,0,.4);
  animation:toastIn .25s ease;white-space:nowrap;
}
@keyframes toastIn{from{opacity:0;transform:translateX(-50%) translateY(10px)}to{opacity:1;transform:translateX(-50%) translateY(0)}}

/* AI panel (right) */
#aiPanel{
  width:360px;flex-shrink:0;
  background:var(--sidebar);border-left:1px solid var(--border);
  display:none;flex-direction:column;overflow:hidden;
}
#aiPanel.show{display:flex}
.ai-panel-head{
  background:linear-gradient(135deg,#7C3AED,#5B21B6);
  padding:16px;display:flex;align-items:center;gap:12px;
}
.ai-panel-head .icon{font-size:30px}
.ai-panel-head .info h3{color:#fff;font-size:16px;font-weight:600}
.ai-panel-head .info p{color:rgba(255,255,255,.7);font-size:12px;margin-top:1px}
.ai-panel-head button{background:none;border:none;color:rgba(255,255,255,.7);font-size:18px;cursor:pointer;margin-left:auto}
.ai-msgs{flex:1;overflow-y:auto;padding:16px;display:flex;flex-direction:column;gap:10px}
.ai-bbl{
  padding:10px 13px;border-radius:14px;max-width:85%;font-size:14px;line-height:1.5;
}
.ai-bbl.user{background:#5B21B6;color:#fff;align-self:flex-end;border-radius:14px 3px 14px 14px}
.ai-bbl.ai{background:var(--panel);color:var(--txt);align-self:flex-start;border-radius:3px 14px 14px 14px}
.ai-input-row{
  padding:12px;border-top:1px solid var(--border);
  display:flex;gap:8px;background:var(--panel);
}
.ai-inp{
  flex:1;background:var(--input);border:1px solid var(--border);
  border-radius:11px;padding:10px 13px;color:var(--txt);font-size:14px;
  outline:none;font-family:inherit;resize:none;min-height:40px;max-height:100px;
}
.ai-inp:focus{border-color:#7C3AED}
.ai-send{
  width:40px;height:40px;flex-shrink:0;
  background:linear-gradient(135deg,#7C3AED,#5B21B6);
  border:none;border-radius:50%;color:#fff;font-size:16px;
  cursor:pointer;display:flex;align-items:center;justify-content:center;
  transition:var(--tr);
}
.ai-send:hover{opacity:.9;transform:scale(1.05)}

/* Scrollbar global */
*{scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.07) transparent}

/* Mobile */
@media(max-width:768px){
  #sidebar{width:100%;position:absolute;z-index:50;height:100%}
  #chatArea{display:none;position:absolute;inset:0;z-index:60}
  #chatArea.mob-open{display:flex}
  #aiPanel{display:none!important}
}
</style>
</head>
<body>

<div id="app">

<!-- ═══════════════════════════════ SIDEBAR ═══════════════════════════════ -->
<aside id="sidebar">

  <!-- Header -->
  <div class="sb-head">
    <!-- User avatar -->
    <div class="user-av" id="myAv" onclick="toggleAI()" title="Meta AI">
      <?php
      $n = $user['name'] ?? 'Me';
      $init = strtoupper(substr($n,0,1));
      ?>
      <?= $init ?>
    </div>
    <div class="head-actions">
      <button class="icon-btn ai-btn" onclick="toggleAI()" title="Meta AI"><span style="font-size:17px">✨</span></button>
      <button class="icon-btn" onclick="location.href='status.php'" title="Status"><i class="fa fa-circle-half-stroke"></i></button>
      <button class="icon-btn" id="newChatBtn" title="Chat baru"><i class="fa fa-pen-to-square"></i></button>
      <button class="icon-btn" id="menuBtn" onclick="toggleMenu()" title="Menu" style="position:relative">
        <i class="fa fa-ellipsis-vertical"></i>
        <!-- Dropdown -->
        <div id="sbMenu" class="glass" style="position:absolute;top:44px;right:0;min-width:190px;border-radius:12px;overflow:hidden;display:none;z-index:200;box-shadow:0 8px 32px rgba(0,0,0,.5)">
          <a href="#" onclick="newGroup()" style="display:flex;align-items:center;gap:10px;padding:12px 16px;color:var(--txt);text-decoration:none;font-size:14px;transition:.1s" onmouseover="this.style.background='var(--hover)'" onmouseout="this.style.background=''"><i class="fa fa-users" style="width:16px;color:var(--muted)"></i> Grup baru</a>
          <a href="#" style="display:flex;align-items:center;gap:10px;padding:12px 16px;color:var(--txt);text-decoration:none;font-size:14px" onmouseover="this.style.background='var(--hover)'" onmouseout="this.style.background=''"><i class="fa fa-satellite-dish" style="width:16px;color:var(--muted)"></i> Channel</a>
          <a href="#" onclick="toggleAI()" style="display:flex;align-items:center;gap:10px;padding:12px 16px;color:var(--txt);text-decoration:none;font-size:14px" onmouseover="this.style.background='var(--hover)'" onmouseout="this.style.background=''"><span style="width:16px;text-align:center">✨</span> Meta AI</a>
          <hr style="border:none;border-top:1px solid var(--border);margin:3px 0">
          <a href="api/session.php?action=logout" onclick="return confirm('Keluar?')" style="display:flex;align-items:center;gap:10px;padding:12px 16px;color:#f87171;text-decoration:none;font-size:14px" onmouseover="this.style.background='var(--hover)'" onmouseout="this.style.background=''"><i class="fa fa-right-from-bracket" style="width:16px"></i> Keluar</a>
        </div>
      </button>
    </div>
  </div>

  <!-- Search -->
  <div class="sb-search">
    <div class="search-inner">
      <i class="fa fa-magnifying-glass"></i>
      <input type="text" id="searchInput" placeholder="Cari atau mulai chat baru" oninput="filterChats(this.value)">
    </div>
  </div>

  <!-- Tabs -->
  <div class="sb-tabs">
    <button class="tab-btn on" onclick="setTab('all',this)">Semua</button>
    <button class="tab-btn" onclick="setTab('unread',this)">Belum dibaca</button>
    <button class="tab-btn" onclick="setTab('groups',this)">Grup</button>
    <button class="tab-btn" onclick="setTab('contacts',this)">Kontak</button>
  </div>

  <!-- Chat list -->
  <div id="chatList">
    <div class="empty-chat">
      <div class="big">⏳</div>
      <h3>Memuat chat...</h3>
    </div>
  </div>

</aside>

<!-- ═══════════════════════════════ CHAT AREA ═══════════════════════════════ -->
<main id="chatArea">

  <!-- Welcome -->
  <div id="welcome">
    <div class="w-icon">💬</div>
    <h2>WhatsApp Web · Glassmorphism</h2>
    <p>Semua pesan dari WhatsApp asli Anda tampil di sini.<br>End-to-end encrypted · Multi-device.</p>
    <div class="w-chips">
      <span class="w-chip">🔒 E2E Encrypted</span>
      <span class="w-chip">✨ AI Powered</span>
      <span class="w-chip">📱 Real WA Data</span>
    </div>
  </div>

  <!-- Chat View -->
  <div id="chatView">

    <!-- Header -->
    <div id="chatHead">
      <button class="icon-btn mob-back" onclick="closeMob()" style="display:none"><i class="fa fa-arrow-left"></i></button>
      <div class="ch-av" id="chAv" onclick="openInfo()"></div>
      <div class="ch-info" onclick="openInfo()">
        <div class="ch-name" id="chName">—</div>
        <div class="ch-status" id="chStatus">online</div>
      </div>
      <div class="ch-actions">
        <button class="icon-btn" onclick="startVideoCall()" title="Video call"><i class="fa fa-video"></i></button>
        <button class="icon-btn" onclick="startVoiceCall()" title="Panggilan"><i class="fa fa-phone"></i></button>
        <button class="icon-btn" onclick="getAISuggestions()" title="AI Saran ✨"><span>✨</span></button>
        <button class="icon-btn" id="chatMenuBtn" onclick="toggleChatMenu()" style="position:relative" title="Menu">
          <i class="fa fa-ellipsis-vertical"></i>
          <div id="chatMenu" class="glass" style="position:absolute;top:44px;right:0;min-width:190px;border-radius:12px;overflow:hidden;display:none;z-index:200;box-shadow:0 8px 32px rgba(0,0,0,.5)">
            <button class="ctx-item" onclick="openInfo()"><i class="fa fa-circle-info"></i> Info kontak</button>
            <button class="ctx-item" onclick="promptTranslate()"><i class="fa fa-language"></i> Terjemahkan</button>
            <button class="ctx-item" onclick="summarizeChat()"><i class="fa fa-align-left"></i> Ringkasan AI</button>
            <button class="ctx-item" onclick="toggleDisappearing()"><i class="fa fa-clock"></i> Pesan menghilang</button>
            <hr style="border:none;border-top:1px solid var(--border);margin:3px 0">
            <button class="ctx-item" onclick="clearUI()"><i class="fa fa-broom"></i> Bersihkan layar</button>
          </div>
        </button>
      </div>
    </div>

    <!-- AI Suggestion bar -->
    <div id="aiBar">
      <div class="ai-bar-inner">
        <span class="ai-lbl">✨ AI:</span>
        <div class="sug-chips" id="sugChips"></div>
        <button class="ai-close" onclick="closeAiBar()">✕</button>
      </div>
    </div>

    <!-- Reply preview -->
    <div id="replyBar">
      <div class="reply-txt" id="replyTxt"></div>
      <button class="reply-close" onclick="cancelReply()">✕</button>
    </div>

    <!-- Messages -->
    <div id="msgsArea" id="msgsArea"></div>

    <!-- Input bar -->
    <div id="inputBar">
      <button class="inp-btn" onclick="toggleEmoji()" title="Emoji"><i class="fa fa-face-smile"></i></button>
      <button class="inp-btn" id="attBtn" onclick="toggleAttach()" title="Lampiran"><i class="fa fa-paperclip"></i></button>

      <!-- Attach popup -->
      <div id="attachPop">
        <button class="att-btn" onclick="pickFile('image/*','image')"><i class="fa fa-images" style="color:#a78bfa"></i><span>Foto</span></button>
        <button class="att-btn" onclick="pickFile('video/*','video')"><i class="fa fa-video" style="color:#34d399"></i><span>Video</span></button>
        <button class="att-btn" onclick="pickFile('audio/*','audio')"><i class="fa fa-music" style="color:#60a5fa"></i><span>Audio</span></button>
        <button class="att-btn" onclick="pickFile('*/*','document')"><i class="fa fa-file" style="color:#f472b6"></i><span>Dokumen</span></button>
        <button class="att-btn" onclick="sendPollUI()"><i class="fa fa-chart-bar" style="color:#fbbf24"></i><span>Polling</span></button>
        <button class="att-btn" onclick="shareLocation()"><i class="fa fa-location-dot" style="color:#f87171"></i><span>Lokasi</span></button>
        <button class="att-btn" onclick="openAIImageGen()"><i class="fa fa-wand-magic-sparkles" style="color:#c084fc"></i><span>AI Gambar</span></button>
        <button class="att-btn" onclick="pickFile('image/*','sticker')"><i class="fa fa-face-laugh" style="color:#fb923c"></i><span>Stiker</span></button>
      </div>

      <!-- Emoji popup -->
      <div id="emojiPop"></div>

      <div class="msg-input-wrap">
        <div contenteditable="true" id="msgInput" class="msg-input"
             placeholder="Ketik pesan"
             onkeydown="onKey(event)"
             oninput="onInput()"></div>
      </div>

      <button class="send-btn" id="sendBtn" onclick="sendText()"><i class="fa fa-paper-plane"></i></button>
      <button class="mic-btn"  id="micBtn"  onmousedown="startRec()" onmouseup="stopRec()"><i class="fa fa-microphone"></i></button>
    </div>

  </div><!-- /chatView -->
</main>

<!-- ═══════════════════════════════ AI PANEL ═══════════════════════════════ -->
<aside id="aiPanel">
  <div class="ai-panel-head">
    <div class="icon">✨</div>
    <div class="info"><h3>Meta AI</h3><p>Didukung Gemini • WhatsApp AI</p></div>
    <button onclick="toggleAI()"><i class="fa fa-xmark"></i></button>
  </div>
  <div class="ai-msgs" id="aiMsgs">
    <div class="ai-bbl ai" style="align-self:flex-start">
      Halo! Saya Meta AI. Tanya apa saja — saya bisa bantu ringkas chat, terjemahkan pesan, atau sekadar mengobrol 😊
    </div>
  </div>
  <div class="ai-input-row">
    <textarea class="ai-inp" id="aiInp" placeholder="Tanya sesuatu..." rows="1" onkeydown="aiKey(event)"></textarea>
    <button class="ai-send" onclick="sendAI()"><i class="fa fa-paper-plane"></i></button>
  </div>
</aside>

</div><!-- /app -->

<!-- Context menu -->
<div id="ctxMenu"></div>

<!-- Lightbox -->
<div id="lightbox" onclick="closeLB(this,event)">
  <span class="lb-close" onclick="document.getElementById('lightbox').classList.remove('show')">✕</span>
  <div id="lbContent"></div>
</div>

<!-- Toast -->
<div id="toast"></div>

<!-- Hidden file input -->
<input type="file" id="fileInput" style="display:none" onchange="handleFile(event)">

<script src="https://cdnjs.cloudflare.com/ajax/libs/socket.io/4.7.2/socket.io.min.js"></script>
<script>
// ─── CONFIG ──────────────────────────────────────────────────────────────────
const C = {
  sid:     '<?= e($sid) ?>',
  node:    '<?= NODE_URL ?>',
  apiKey:  '<?= API_KEY ?>',
  me:      '<?= e($user['id'] ?? '') ?>',
};

// ─── STATE ───────────────────────────────────────────────────────────────────
let activeJid = null, activeChat = null;
let allChats  = [], allContacts = {};
let replyTo   = null, pendingFileType = null;
let aiHistory = [], isRec = false, mediaRec = null, audioChunks = [];
let tabFilter = 'all';

// ─── SOCKET ──────────────────────────────────────────────────────────────────
const socket = io(C.node, { transports: ['websocket','polling'] });
socket.emit('subscribe', C.sid);

socket.on('session:connected',   d => toast('✅ WhatsApp terhubung'));
socket.on('session:disconnected',d => toast('⚠️ Koneksi terputus', 3000, '#f59e0b'));

socket.on('msg:new', d => {
  if (d.from === activeJid || (d.fromMe && d.from === activeJid)) {
    renderMsg(d, true);
    scrollBottom();
    if (!d.fromMe) waAPI('read', { keys: [{ id: d.id, remoteJid: d.from }] });
  }
  // Update chat list preview
  const ci = allChats.find(c => c.id === d.from || c.id === (d.fromMe ? d.from : d.from));
  if (ci) {
    ci.lastMessage = { message: d, messageTimestamp: d.ts };
    ci.unreadCount = (ci.unreadCount||0) + (d.fromMe ? 0 : 1);
    renderChatList(allChats);
  }
  if (!d.fromMe && document.hidden) {
    new Notification(d.pushName || 'WhatsApp', { body: d.body?.substring(0,80)||'Media', icon:'/favicon.ico' });
  }
});

socket.on('presence', d => {
  if (!activeJid) return;
  const jid = d.id || Object.keys(d.presences||{})[0];
  if (!jid || !jid.includes(activeJid.split('@')[0])) return;
  const pres = d.presences?.[jid]?.lastKnownPresence || d.presences?.[Object.keys(d.presences)[0]]?.lastKnownPresence;
  const el = document.getElementById('chStatus');
  if (!el) return;
  if (pres === 'composing') { el.textContent = 'sedang mengetik...'; el.style.color='var(--g)'; }
  else if (pres === 'available') { el.textContent = 'online'; el.style.color='var(--g)'; }
  else { el.textContent = 'terakhir dilihat baru-baru ini'; el.style.color='var(--muted)'; }
});

socket.on('msg:receipt', d => {
  (d.updates||[]).forEach(u => {
    const el = document.querySelector(`[data-mid="${u.id}"] .tick`);
    if (el) el.classList.add('blue');
  });
});

socket.on('msg:update', d => {
  // handle edits/deletes in UI
});

// ─── LOAD CHATS ───────────────────────────────────────────────────────────────
async function loadChats() {
  const r = await waAPI('chats');
  if (!r.success) { toast('Gagal memuat chat: ' + (r.error||''), 4000, '#ef4444'); return; }
  allChats = (r.chats||[]).sort((a,b) => {
    const ta = a.conversationTimestamp || a.lastMessage?.messageTimestamp || 0;
    const tb = b.conversationTimestamp || b.lastMessage?.messageTimestamp || 0;
    return tb - ta;
  });
  renderChatList(allChats);
  // Also load contacts for names
  loadContacts();
}

async function loadContacts() {
  const r = await waAPI('contacts');
  if (r.success) {
    (r.contacts||[]).forEach(c => { allContacts[c.id] = c; });
  }
}

function renderChatList(chats) {
  const list = document.getElementById('chatList');
  let filtered = chats;

  // Filter by tab
  if (tabFilter === 'unread') filtered = chats.filter(c => (c.unreadCount||0) > 0);
  else if (tabFilter === 'groups') filtered = chats.filter(c => c.id?.endsWith('@g.us'));
  else if (tabFilter === 'contacts') filtered = chats.filter(c => c.id?.endsWith('@s.whatsapp.net'));

  // Filter by search
  const q = document.getElementById('searchInput').value.toLowerCase();
  if (q) filtered = filtered.filter(c => (getName(c.id)||'').toLowerCase().includes(q) || (c.lastMessage?.message?.conversation||'').toLowerCase().includes(q));

  if (!filtered.length) {
    list.innerHTML = `<div class="empty-chat"><div class="big">💬</div><h3>${q ? 'Tidak ditemukan' : 'Belum ada chat'}</h3><p>Pesan dari WhatsApp Anda akan muncul di sini</p></div>`;
    return;
  }

  list.innerHTML = filtered.map(c => {
    const jid    = c.id;
    const isGrp  = jid?.endsWith('@g.us');
    const name   = getName(jid, c.name);
    const init   = initials(name);
    const color  = avatarColor(name);
    const unread = c.unreadCount || 0;
    const muted  = c.muted;
    const pinned = c.pinned;
    const msg    = c.lastMessage?.message;
    const ts     = c.conversationTimestamp || c.lastMessage?.messageTimestamp || 0;
    const timeStr = ts ? relTime(ts) : '';
    const preview = msgPreview(msg);
    return `<div class="chat-row${activeJid===jid?' active':''}${pinned?' pinned':''}" data-jid="${esc(jid)}" onclick="openChat('${esc(jid)}','${esc(name)}')">
      <div class="c-av" style="background:${color}"><span>${init}</span></div>
      <div class="c-info">
        <div class="c-top">
          <span class="c-name">${isGrp?'<i class="fa fa-users" style="font-size:11px;color:var(--muted);margin-right:3px"></i>':''} ${esc(name)}</span>
          <span class="c-time">${esc(timeStr)}</span>
        </div>
        <div class="c-bot">
          ${pinned?'<span class="pin-icon">📌</span>':''}
          <span class="c-prev">${esc(preview)}</span>
          ${unread>0?`<span class="unread${muted?' muted':''}">${unread>99?'99+':unread}</span>`:''}
          ${muted?'<i class="fa fa-bell-slash" style="font-size:11px;color:var(--dim)"></i>':''}
        </div>
      </div>
    </div>`;
  }).join('');

  // Context menu on right click
  list.querySelectorAll('.chat-row').forEach(el => {
    el.addEventListener('contextmenu', e => { e.preventDefault(); chatCtxMenu(e, el.dataset.jid); });
  });
}

function msgPreview(msg) {
  if (!msg) return '';
  if (msg.conversation) return msg.conversation.substring(0,45);
  if (msg.extendedTextMessage?.text) return msg.extendedTextMessage.text.substring(0,45);
  if (msg.imageMessage) return '📷 Foto';
  if (msg.videoMessage) return '🎥 Video';
  if (msg.audioMessage) return '🎙️ Pesan suara';
  if (msg.documentMessage) return '📄 ' + (msg.documentMessage.fileName||'Dokumen');
  if (msg.stickerMessage) return '😄 Stiker';
  if (msg.pollCreationMessage) return '📊 ' + msg.pollCreationMessage.name;
  if (msg.locationMessage) return '📍 Lokasi';
  if (msg.contactMessage) return '👤 Kontak';
  return '📎 Lampiran';
}

// ─── OPEN CHAT ───────────────────────────────────────────────────────────────
async function openChat(jid, name) {
  activeJid = jid;
  // Unread reset
  const ci = allChats.find(c => c.id === jid);
  if (ci) ci.unreadCount = 0;

  // Update active in sidebar
  document.querySelectorAll('.chat-row').forEach(r => r.classList.toggle('active', r.dataset.jid===jid));

  // Show chat view
  document.getElementById('welcome').style.display   = 'none';
  document.getElementById('chatView').style.display  = 'flex';
  document.getElementById('chatArea').classList.add('mob-open');

  // Header
  const n = name || getName(jid);
  document.getElementById('chName').textContent = n;
  document.getElementById('chStatus').textContent = 'online';
  const av = document.getElementById('chAv');
  av.style.background = avatarColor(n);
  av.textContent = initials(n);

  // Subscribe to presence
  socket.emit('subscribe', C.sid);

  // Load messages from store
  const msgsArea = document.getElementById('msgsArea');
  msgsArea.innerHTML = '<div style="display:flex;justify-content:center;align-items:center;height:80px"><div class="typing-bubble"><div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div></div></div>';

  const r = await waAPI('messages', { jid });
  msgsArea.innerHTML = '';

  if (r.success && r.messages?.length) {
    let lastDate = '';
    r.messages.forEach(raw => {
      const msg = processRawMsg(raw);
      if (!msg) return;
      const d = new Date(msg.ts * 1000).toDateString();
      if (d !== lastDate) {
        msgsArea.innerHTML += `<div class="date-div"><span>${dateLabel(msg.ts)}</span></div>`;
        lastDate = d;
      }
      renderMsg(msg);
    });
    scrollBottom();
  } else {
    msgsArea.innerHTML = '<div class="empty-chat" style="flex:1"><div class="big">💬</div><p>Mulai percakapan dengan mengirim pesan</p></div>';
  }
  // Mark read
  waAPI('read', { keys: [] }); // notify WA
}

function processRawMsg(raw) {
  if (!raw?.key) return null;
  const type = Object.keys(raw.message||{})[0] || 'unknown';
  const cont = raw.message?.[type];
  let body = '', mediaUrl = null, mediaMime = null;
  if (type==='conversation') body = raw.message.conversation;
  else if (type==='extendedTextMessage') body = cont?.text||'';
  else if (type==='imageMessage') { body=cont?.caption||''; mediaUrl=cont?.url||null; mediaMime='image'; }
  else if (type==='videoMessage') { body=cont?.caption||''; mediaUrl=cont?.url||null; mediaMime='video'; }
  else if (type==='audioMessage') { mediaUrl=cont?.url||null; mediaMime='audio'; }
  else if (type==='documentMessage') { body=cont?.fileName||''; mediaUrl=cont?.url||null; mediaMime='doc'; }
  else if (type==='stickerMessage') { mediaUrl=cont?.url||null; mediaMime='sticker'; }
  else if (type==='pollCreationMessage') { body=cont?.name||''; }
  else if (type==='locationMessage') { body=`${cont?.degreesLatitude},${cont?.degreesLongitude}`; }
  return {
    id: raw.key.id, from: raw.key.remoteJid, fromMe: raw.key.fromMe,
    type, body, mediaUrl, mediaMime, ts: raw.messageTimestamp||0,
    pushName: raw.pushName, pollData: type==='pollCreationMessage'?cont:null,
    quoted: cont?.contextInfo?.quotedMessage ? {
      id: cont.contextInfo.stanzaId,
      body: quoteBody(cont.contextInfo.quotedMessage),
    } : null,
  };
}

function quoteBody(q) {
  if (!q) return '';
  const t = Object.keys(q)[0];
  const c = q[t];
  return c?.text||c?.caption||c?.name||c?.conversation||'💬 Pesan';
}

// ─── RENDER MESSAGE ──────────────────────────────────────────────────────────
function renderMsg(msg, append = false) {
  if (!msg) return;
  const area = document.getElementById('msgsArea');
  const wrap = document.createElement('div');
  wrap.className = 'msg ' + (msg.fromMe ? 'out' : 'in');
  wrap.dataset.mid = msg.id;

  let inner = '';
  // Sender name for groups
  if (!msg.fromMe && activeJid?.endsWith('@g.us') && msg.pushName)
    inner += `<div class="sender-nm">${esc(msg.pushName)}</div>`;
  // Reply
  if (msg.quoted)
    inner += `<div class="reply-prev" onclick="scrollToMsg('${esc(msg.quoted.id||'')}')">💬 ${esc((msg.quoted.body||'').substring(0,50))}</div>`;

  // Body by type
  inner += '<div class="bubble">';
  if (msg.mediaMime === 'image' || msg.type === 'imageMessage') {
    inner += `<img class="msg-img" src="${esc(msg.mediaUrl||'')}" loading="lazy" onclick="openLB(this.src,'img')">`;
    if (msg.body) inner += `<div class="msg-txt">${fmt(msg.body)}</div>`;
  } else if (msg.mediaMime === 'video' || msg.type === 'videoMessage') {
    inner += `<video class="msg-vid" controls src="${esc(msg.mediaUrl||'')}" preload="metadata"></video>`;
    if (msg.body) inner += `<div class="msg-txt">${fmt(msg.body)}</div>`;
  } else if (msg.mediaMime === 'audio' || msg.type === 'audioMessage') {
    inner += `<audio class="msg-audio" controls src="${esc(msg.mediaUrl||'')}"></audio>`;
  } else if (msg.mediaMime === 'sticker' || msg.type === 'stickerMessage') {
    inner += `<img class="msg-sticker" src="${esc(msg.mediaUrl||'')}" loading="lazy">`;
  } else if (msg.mediaMime === 'doc' || msg.type === 'documentMessage') {
    inner += `<div class="msg-doc"><span class="doc-icon">📄</span><div class="doc-info"><div class="doc-name">${esc(msg.body||'Dokumen')}</div></div><a href="${esc(msg.mediaUrl||'#')}" download style="color:var(--g);font-size:18px">⬇</a></div>`;
  } else if (msg.type === 'pollCreationMessage' && msg.pollData) {
    inner += renderPoll(msg.pollData, msg.id);
  } else if (msg.type === 'locationMessage') {
    const [lat,lng] = (msg.body||'').split(',');
    inner += `<a href="https://maps.google.com/?q=${lat},${lng}" target="_blank" style="display:block;color:var(--g);font-size:14px">📍 Lihat Lokasi</a>`;
  } else {
    inner += `<div class="msg-txt">${fmt(msg.body||'')}</div>`;
  }

  // Meta
  const t = msg.ts ? new Date(msg.ts*1000).toLocaleTimeString('id',{hour:'2-digit',minute:'2-digit'}) : '';
  inner += `<div class="msg-meta"><span>${t}</span>`;
  if (msg.fromMe) inner += `<i class="fa fa-check-double tick${msg.read?' blue':''}"></i>`;
  inner += '</div></div>';

  wrap.innerHTML = inner;

  // Context menu
  wrap.addEventListener('contextmenu', e => { e.preventDefault(); msgCtxMenu(e, msg); });

  if (append) area.appendChild(wrap);
  else area.insertAdjacentHTML('beforeend', wrap.outerHTML);
}

function renderPoll(pd, msgId) {
  const opts = (pd.options||pd.values||[]).map((o,i) => {
    const name = typeof o === 'string' ? o : o.optionName||o.name||o;
    const votes = o.votes||0;
    return `<div class="poll-opt" onclick="votePoll('${esc(msgId)}','${esc(name)}',${i})">
      <div class="poll-fill" style="width:0%"></div>
      <span class="poll-opt-txt">${esc(name)}</span>
    </div>`;
  }).join('');
  return `<div class="poll-wrap"><div class="poll-q">📊 ${esc(pd.name||pd.question||'')}</div>${opts}<div class="poll-footer">Ketuk untuk pilih</div></div>`;
}

// ─── SEND TEXT ────────────────────────────────────────────────────────────────
async function sendText() {
  const el = document.getElementById('msgInput');
  const text = el.innerText.trim();
  if (!text || !activeJid) return;
  el.innerText = '';
  toggleSendMic(false);

  const tempId = 'tmp_' + Date.now();
  const fakeMsg = { id: tempId, from: activeJid, fromMe: true, type: 'conversation', body: text, ts: Date.now()/1000, quoted: replyTo };
  renderMsg(fakeMsg, true);
  scrollBottom();

  const payload = { jid: activeJid, text, quoted: replyTo ? { key: { id: replyTo.id, remoteJid: activeJid } } : undefined };
  cancelReply();
  await waAPI('send_text', payload);
}

function onKey(e) {
  if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendText(); }
}
function onInput() {
  const txt = document.getElementById('msgInput').innerText.trim();
  toggleSendMic(!!txt);
  socket.emit('typing:start', { sessionId: C.sid, jid: activeJid });
}
function toggleSendMic(hasText) {
  document.getElementById('sendBtn').classList.toggle('show', hasText);
  document.getElementById('micBtn').style.display = hasText ? 'none' : 'flex';
}

// ─── SEND MEDIA ──────────────────────────────────────────────────────────────
function pickFile(accept, type) {
  pendingFileType = type;
  const fi = document.getElementById('fileInput');
  fi.accept = accept; fi.click();
  toggleAttach();
}

async function handleFile(e) {
  const file = e.target.files[0];
  if (!file || !activeJid) return;
  e.target.value = '';

  const fd = new FormData();
  fd.append('file', file);
  fd.append('jid', activeJid);
  fd.append('type', pendingFileType || 'document');
  fd.append('caption', '');
  fd.append('fileName', file.name);
  fd.append('mimetype', file.type);

  toast('📤 Mengunggah...', 3000);
  const r = await fetch('api/wa.php?action=send_media', { method:'POST', body: fd });
  const d = await r.json();
  if (!d.success) toast('❌ ' + d.error, 3000, '#ef4444');
}

// ─── VOICE RECORDING ─────────────────────────────────────────────────────────
async function startRec() {
  if (!activeJid) return;
  try {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
    mediaRec = new MediaRecorder(stream);
    audioChunks = [];
    mediaRec.ondataavailable = e => audioChunks.push(e.data);
    mediaRec.start();
    isRec = true;
    document.getElementById('micBtn').classList.add('rec');
  } catch { toast('❌ Akses mikrofon ditolak', 2000, '#ef4444'); }
}

async function stopRec() {
  if (!mediaRec || !isRec) return;
  mediaRec.stop();
  isRec = false;
  document.getElementById('micBtn').classList.remove('rec');
  mediaRec.onstop = async () => {
    const blob = new Blob(audioChunks, { type: 'audio/ogg; codecs=opus' });
    const fd   = new FormData();
    fd.append('file', blob, 'voice.ogg');
    fd.append('jid', activeJid);
    fd.append('type', 'audio');
    fd.append('ptt', 'true');
    fd.append('mimetype', 'audio/ogg; codecs=opus');
    toast('🎙️ Mengirim pesan suara...', 2000);
    await fetch('api/wa.php?action=send_media', { method:'POST', body:fd });
  };
}

// ─── POLL ─────────────────────────────────────────────────────────────────────
async function votePoll(msgId, option) {
  toast('✅ Memilih: ' + option);
  // TODO: WA poll voting API
}

async function sendPollUI() {
  toggleAttach();
  const q    = prompt('Pertanyaan polling:');
  if (!q || !activeJid) return;
  const raw  = prompt('Pilihan (pisah dengan koma):');
  if (!raw) return;
  const opts = raw.split(',').map(s=>s.trim()).filter(Boolean);
  if (opts.length < 2) { toast('❌ Minimal 2 pilihan', 2000, '#ef4444'); return; }
  await waAPI('send_poll', { jid: activeJid, name: q, options: opts, selectableCount: 1 });
}

// ─── REACT ────────────────────────────────────────────────────────────────────
function showReactPicker(msgId, jid) {
  const emojis = ['❤️','😂','😮','😢','🙏','👍','🎉','🔥'];
  const picker  = document.createElement('div');
  picker.style.cssText = 'position:fixed;z-index:9500;background:var(--panel);border:1px solid var(--border);border-radius:40px;padding:8px;display:flex;gap:4px;box-shadow:0 8px 24px rgba(0,0,0,.5)';
  picker.innerHTML = emojis.map(em => `<button onclick="sendReact('${msgId}','${jid}','${em}');this.parentElement.remove()" style="background:none;border:none;font-size:24px;cursor:pointer;padding:4px;border-radius:50%;transition:.1s" onmouseover="this.style.transform='scale(1.3)'" onmouseout="this.style.transform=''">${em}</button>`).join('');
  document.body.appendChild(picker);
  // Position near cursor — simplified
  picker.style.bottom = '80px';
  picker.style.left   = '40%';
  setTimeout(() => document.addEventListener('click', () => picker.remove(), { once: true }), 100);
}

async function sendReact(msgId, jid, emoji) {
  await waAPI('react', { jid, msgKey: { id: msgId, remoteJid: jid, fromMe: false }, emoji });
}

// ─── CONTEXT MENUS ────────────────────────────────────────────────────────────
function msgCtxMenu(e, msg) {
  const m = document.getElementById('ctxMenu');
  m.style.display = 'block';
  m.style.left    = Math.min(e.clientX, window.innerWidth-200) + 'px';
  m.style.top     = Math.min(e.clientY, window.innerHeight-300) + 'px';
  m.innerHTML = `
    <button class="ctx-item" onclick="setReply('${esc(msg.id)}','${esc((msg.body||'').substring(0,60))}')"><i class="fa fa-reply"></i> Balas</button>
    <button class="ctx-item" onclick="showReactPicker('${esc(msg.id)}','${esc(activeJid)}');closeCtx()"><i class="fa fa-face-smile"></i> Reaksi</button>
    <button class="ctx-item" onclick="fwdMsg('${esc(msg.id)}');closeCtx()"><i class="fa fa-share"></i> Teruskan</button>
    ${msg.fromMe?`<button class="ctx-item" onclick="editMsg('${esc(msg.id)}','${esc(msg.body||'')}');closeCtx()"><i class="fa fa-pen"></i> Edit</button>`:''}
    <button class="ctx-item" onclick="navigator.clipboard.writeText('${esc(msg.body||'')}');closeCtx();toast('📋 Disalin')"><i class="fa fa-copy"></i> Salin</button>
    <button class="ctx-item" onclick="starMsg('${esc(msg.id)}');closeCtx()"><i class="fa fa-star"></i> Tandai</button>
    ${msg.fromMe?`<button class="ctx-item danger" onclick="delMsg('${esc(msg.id)}');closeCtx()"><i class="fa fa-trash"></i> Hapus</button>`:''}
    <button class="ctx-item" onclick="aiTranslate('${esc(msg.body||'')}');closeCtx()"><i class="fa fa-language"></i> Terjemahkan AI</button>
  `;
  setTimeout(() => document.addEventListener('click', closeCtx, { once: true }), 50);
}

function chatCtxMenu(e, jid) {
  const m = document.getElementById('ctxMenu');
  m.style.display = 'block';
  m.style.left    = Math.min(e.clientX, window.innerWidth-200) + 'px';
  m.style.top     = Math.min(e.clientY, window.innerHeight-200) + 'px';
  m.innerHTML = `
    <button class="ctx-item" onclick="toast('Arsip segera hadir')"><i class="fa fa-box-archive"></i> Arsipkan</button>
    <button class="ctx-item" onclick="toast('Bisukan chat')"><i class="fa fa-bell-slash"></i> Bisukan</button>
    <button class="ctx-item" onclick="toast('Sematkan chat')"><i class="fa fa-thumbtack"></i> Sematkan</button>
    <button class="ctx-item danger" onclick="toast('Hapus chat')"><i class="fa fa-trash"></i> Hapus Chat</button>
  `;
  setTimeout(() => document.addEventListener('click', closeCtx, { once: true }), 50);
}

function closeCtx() { document.getElementById('ctxMenu').style.display = 'none'; }

// ─── REPLY ────────────────────────────────────────────────────────────────────
function setReply(id, body) {
  closeCtx();
  replyTo = { id, body };
  const bar = document.getElementById('replyBar');
  bar.style.display = 'flex';
  document.getElementById('replyTxt').textContent = 'Membalas: ' + body;
  document.getElementById('msgInput').focus();
}
function cancelReply() {
  replyTo = null;
  document.getElementById('replyBar').style.display = 'none';
}

// ─── EDIT / DELETE ────────────────────────────────────────────────────────────
async function editMsg(id, currentText) {
  const newText = prompt('Edit pesan:', currentText);
  if (newText && newText !== currentText) {
    await waAPI('edit', { jid: activeJid, msgKey: { id, remoteJid: activeJid, fromMe: true }, text: newText });
    const el = document.querySelector(`[data-mid="${id}"] .msg-txt`);
    if (el) el.textContent = newText;
  }
}

async function delMsg(id) {
  if (!confirm('Hapus pesan untuk semua?')) return;
  await waAPI('delete', { jid: activeJid, msgKey: { id, remoteJid: activeJid, fromMe: true }, everyone: true });
  const el = document.querySelector(`[data-mid="${id}"] .bubble`);
  if (el) el.innerHTML = '<div class="msg-txt" style="color:var(--dim);font-style:italic">Pesan dihapus</div>';
}

function fwdMsg(id) { toast('↗️ Teruskan pesan segera hadir'); }
function starMsg(id) { toast('⭐ Pesan ditandai'); }

// ─── AI FEATURES ─────────────────────────────────────────────────────────────
async function getAISuggestions() {
  if (!activeJid) return;
  const msgs = document.querySelectorAll('.msg.in .msg-txt');
  const last = msgs[msgs.length-1]?.textContent?.trim();
  if (!last) { toast('Tidak ada pesan masuk untuk dianalisis'); return; }

  const bar = document.getElementById('aiBar');
  const chips = document.getElementById('sugChips');
  bar.style.display = 'block';
  chips.innerHTML   = '<span style="color:var(--muted);font-size:13px">✨ Menganalisis...</span>';

  const r = await waAPI('ai_chat', { messages: [{ role:'user', content:`Berikan 3 saran balasan singkat dan natural dalam bahasa Indonesia untuk pesan ini: "${last}"\n\nFormat: hanya 3 balasan, masing-masing di baris baru, tanpa nomor.` }] });
  const sugs = (r.text||'').split('\n').map(s=>s.trim()).filter(s=>s.length>2 && s.length<100).slice(0,3);
  chips.innerHTML = sugs.map(s => `<button class="sug" onclick="useSug(this.textContent)">${esc(s)}</button>`).join('');
}

function useSug(text) {
  document.getElementById('msgInput').innerText = text;
  toggleSendMic(true);
  closeAiBar();
  document.getElementById('msgInput').focus();
}
function closeAiBar() { document.getElementById('aiBar').style.display='none'; }

async function aiTranslate(text) {
  toast('🌐 Menerjemahkan...', 2000);
  const r = await waAPI('ai_translate', { text, lang: 'Indonesia' });
  if (r.ok) {
    const modal = document.createElement('div');
    modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:9800;display:flex;align-items:center;justify-content:center;padding:20px';
    modal.innerHTML = `<div style="background:var(--panel);border:1px solid var(--border);border-radius:20px;padding:24px;max-width:420px;width:100%">
      <h3 style="color:var(--txt);margin-bottom:16px">🌐 Terjemahan</h3>
      <div style="background:var(--hover);border-radius:12px;padding:12px;margin-bottom:10px;color:var(--muted);font-size:14px">${esc(text)}</div>
      <div style="background:rgba(37,211,102,.08);border:1px solid rgba(37,211,102,.2);border-radius:12px;padding:12px;color:var(--txt);font-size:14px">${esc(r.text||'')}</div>
      <button onclick="this.parentElement.parentElement.remove()" style="width:100%;margin-top:16px;padding:12px;background:var(--g);border:none;border-radius:12px;color:#fff;font-size:15px;font-weight:600;cursor:pointer">Tutup</button>
    </div>`;
    document.body.appendChild(modal);
    modal.onclick = e => { if (e.target===modal) modal.remove(); };
  } else toast('❌ Gagal terjemahkan', 2000, '#ef4444');
}

async function promptTranslate() {
  const msgs = [...document.querySelectorAll('.msg.in .msg-txt')].map(e=>e.textContent).join('\n').slice(-1000);
  if (!msgs) { toast('Tidak ada pesan untuk diterjemahkan'); return; }
  aiTranslate(msgs);
  document.getElementById('chatMenu').style.display='none';
}

async function summarizeChat() {
  document.getElementById('chatMenu').style.display='none';
  const msgs = [...document.querySelectorAll('.msg')].map(e=>{
    const out = e.classList.contains('out');
    return (out?'Saya':'Kontak')+': '+((e.querySelector('.msg-txt')||{}).textContent||'');
  }).join('\n').slice(-3000);
  if (!msgs) { toast('Tidak ada pesan'); return; }
  toast('📋 Membuat ringkasan...', 3000);
  const r = await waAPI('ai_chat', { messages:[{role:'user',content:`Buat ringkasan singkat percakapan WhatsApp ini:\n\n${msgs}`}] });
  if (r.ok) {
    toggleAI();
    const aiMsgs = document.getElementById('aiMsgs');
    aiMsgs.innerHTML += `<div class="ai-bbl ai">📋 <strong>Ringkasan Chat:</strong><br>${esc(r.text||'')}`.replace(/\n/g,'<br>') + '</div>';
    aiMsgs.scrollTop = aiMsgs.scrollHeight;
  }
}

// ─── META AI PANEL ────────────────────────────────────────────────────────────
function toggleAI() {
  const p = document.getElementById('aiPanel');
  p.classList.toggle('show');
  if (p.classList.contains('show')) {
    document.getElementById('aiInp').focus();
  }
}

function aiKey(e) { if (e.key==='Enter' && !e.shiftKey) { e.preventDefault(); sendAI(); } }

async function sendAI() {
  const inp = document.getElementById('aiInp');
  const msg = inp.value.trim();
  if (!msg) return;
  inp.value = '';

  const aiMsgs = document.getElementById('aiMsgs');
  aiHistory.push({ role:'user', content: msg });
  aiMsgs.innerHTML += `<div class="ai-bbl user">${esc(msg)}</div>`;
  aiMsgs.innerHTML += `<div class="ai-bbl ai" id="aiTyping"><div class="typing-bubble"><div class="typing-dot"></div><div class="typing-dot"></div><div class="typing-dot"></div></div></div>`;
  aiMsgs.scrollTop = aiMsgs.scrollHeight;

  const r = await waAPI('ai_chat', { messages: aiHistory });
  document.getElementById('aiTyping')?.remove();

  const text = r.text || 'Maaf, tidak bisa merespons saat ini.';
  aiHistory.push({ role:'assistant', content: text });
  aiMsgs.innerHTML += `<div class="ai-bbl ai">${text.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/\n/g,'<br>')}</div>`;
  aiMsgs.scrollTop = aiMsgs.scrollHeight;
}

// ─── CALLS ────────────────────────────────────────────────────────────────────
function startVideoCall() {
  if (!activeJid) return;
  toast('📹 Panggilan video melalui WA asli tidak didukung via web API. Gunakan WA di HP.');
}
function startVoiceCall() {
  if (!activeJid) return;
  toast('📞 Panggilan suara melalui WA asli tidak didukung via web API. Gunakan WA di HP.');
}

// ─── MISC ─────────────────────────────────────────────────────────────────────
function openAIImageGen() {
  toggleAttach();
  toast('🎨 Buka tab AI Image untuk generate gambar', 3000);
}

function shareLocation() {
  toggleAttach();
  if (!navigator.geolocation) { toast('GPS tidak tersedia'); return; }
  navigator.geolocation.getCurrentPosition(async pos => {
    const { latitude:lat, longitude:lng } = pos.coords;
    await waAPI('send_text', { jid: activeJid, text: `📍 Lokasi saya: https://maps.google.com/?q=${lat},${lng}` });
    toast('📍 Lokasi dikirim');
  }, () => toast('❌ Gagal dapat lokasi'));
}

function openInfo() { toast('ℹ️ Info kontak dari WA asli'); }
function toggleDisappearing() { toast('⏱️ Fitur ini dari WA asli'); document.getElementById('chatMenu').style.display='none'; }
function clearUI() { document.getElementById('msgsArea').innerHTML=''; document.getElementById('chatMenu').style.display='none'; }
function newGroup() { toast('👥 Buat grup dari WA asli'); document.getElementById('sbMenu').style.display='none'; }
function closeMob() { document.getElementById('chatArea').classList.remove('mob-open'); }

function scrollToMsg(id) {
  const el = document.querySelector(`[data-mid="${id}"]`);
  if (el) el.scrollIntoView({ behavior:'smooth', block:'center' });
}
function scrollBottom() {
  const a = document.getElementById('msgsArea');
  if (a) a.scrollTop = a.scrollHeight;
}

// ─── EMOJI ────────────────────────────────────────────────────────────────────
const EMOJIS = ['😀','😂','🥰','😍','🤩','😎','🥳','🤗','😊','😉','👍','❤️','🎉','🔥','✨','💪','🙏','👏','🎊','💯','🚀','💡','✅','⭐','🌟','💫','🎯','💎','🏆','🌈','😮','😢','😡','🤔','🤣','😘','🥺','😭','🫂','💔','🍕','🎵','📱','💻','🌍','📸','🎮','🏠','🚗','✈️'];
function toggleEmoji() {
  const p = document.getElementById('emojiPop');
  if (p.classList.contains('show')) { p.classList.remove('show'); return; }
  if (!p.children.length) {
    EMOJIS.forEach(em => {
      const b = document.createElement('button');
      b.textContent = em;
      b.onclick = () => { document.execCommand('insertText',false,em); toggleSendMic(true); p.classList.remove('show'); };
      p.appendChild(b);
    });
  }
  p.classList.add('show');
}
function toggleAttach() {
  document.getElementById('attachPop').classList.toggle('show');
  document.getElementById('emojiPop').classList.remove('show');
}
function toggleMenu() {
  const m = document.getElementById('sbMenu');
  m.style.display = m.style.display==='none'?'block':'none';
}
function toggleChatMenu() {
  const m = document.getElementById('chatMenu');
  m.style.display = m.style.display==='none'?'block':'none';
}

// ─── LIGHTBOX ─────────────────────────────────────────────────────────────────
function openLB(src, type) {
  const lb = document.getElementById('lightbox');
  document.getElementById('lbContent').innerHTML = type==='img'
    ? `<img src="${esc(src)}" onclick="event.stopPropagation()">`
    : `<video src="${esc(src)}" controls autoplay onclick="event.stopPropagation()"></video>`;
  lb.classList.add('show');
}
function closeLB(el, e) { if (e.target===el) el.classList.remove('show'); }

// ─── TABS ─────────────────────────────────────────────────────────────────────
function setTab(filter, btn) {
  tabFilter = filter;
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('on'));
  btn.classList.add('on');
  renderChatList(allChats);
}
function filterChats(q) { renderChatList(allChats); }

// ─── API ──────────────────────────────────────────────────────────────────────
async function waAPI(action, data={}) {
  const r = await fetch('api/wa.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action, ...data }),
  });
  return r.json();
}

// ─── UTILS ────────────────────────────────────────────────────────────────────
function esc(s){ return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;') }
function fmt(s){ return esc(s).replace(/\*(.*?)\*/g,'<strong>$1</strong>').replace(/_(.*?)_/g,'<em>$1</em>').replace(/~(.*?)~/g,'<del>$1</del>').replace(/\n/g,'<br>') }
function initials(n){ const w=(n||'?').split(' '); return (w[0][0]+(w[1]?.[0]||'')).toUpperCase() }
function avatarColor(n){ const c=['#25D366','#128C7E','#075E54','#34B7F1','#7C3AED','#F59E0B','#EF4444','#8B5CF6']; let h=0; for(const ch of n||'')h=ch.charCodeAt(0)+((h<<5)-h); return c[Math.abs(h)%c.length] }
function getName(jid, fallback='') {
  const c = allContacts[jid];
  return c?.name||c?.notify||fallback||jid?.replace(/@.*/,'')||'?';
}
function relTime(ts) {
  const d=new Date(ts*1000),now=new Date(),diff=(now-d)/1000;
  if(diff<60) return 'Baru saja';
  if(diff<3600) return Math.floor(diff/60)+' mnt';
  if(d.toDateString()===now.toDateString()) return d.toLocaleTimeString('id',{hour:'2-digit',minute:'2-digit'});
  const yest=new Date(now); yest.setDate(now.getDate()-1);
  if(d.toDateString()===yest.toDateString()) return 'Kemarin';
  if(diff<604800) return ['Min','Sen','Sel','Rab','Kam','Jum','Sab'][d.getDay()];
  return d.toLocaleDateString('id',{day:'numeric',month:'short'});
}
function dateLabel(ts) {
  const d=new Date(ts*1000),now=new Date();
  if(d.toDateString()===now.toDateString()) return 'Hari ini';
  const y=new Date(now);y.setDate(now.getDate()-1);
  if(d.toDateString()===y.toDateString()) return 'Kemarin';
  return d.toLocaleDateString('id',{day:'numeric',month:'long',year:'numeric'});
}

function toast(msg, dur=2500, color='') {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.style.display = 'block';
  if (color) t.style.borderColor = color;
  clearTimeout(t._t);
  t._t = setTimeout(() => { t.style.display='none'; t.style.borderColor=''; }, dur);
}

// Close dropdowns on outside click
document.addEventListener('click', e => {
  if (!e.target.closest('#menuBtn'))      document.getElementById('sbMenu').style.display='none';
  if (!e.target.closest('#chatMenuBtn'))  document.getElementById('chatMenu').style.display='none';
  if (!e.target.closest('.inp-btn') && !e.target.closest('#attachPop')) document.getElementById('attachPop').classList.remove('show');
  if (!e.target.closest('.inp-btn') && !e.target.closest('#emojiPop'))  document.getElementById('emojiPop').classList.remove('show');
});

// ─── INIT ─────────────────────────────────────────────────────────────────────
if ('Notification' in window && Notification.permission==='default') Notification.requestPermission();
loadChats();
setInterval(loadChats, 30000); // refresh every 30s as fallback
</script>
</body>
</html>
