// node-service/src/index.js
// Full WhatsApp bridge - Baileys connects to real WA, forwards everything to PHP frontend
require('dotenv').config();
const express    = require('express');
const http       = require('http');
const { Server } = require('socket.io');
const cors       = require('cors');
const path       = require('path');
const fs         = require('fs');
const axios      = require('axios');
const pino       = require('pino');

const {
  default: makeWASocket,
  DisconnectReason,
  fetchLatestBaileysVersion,
  useMultiFileAuthState,
  downloadMediaMessage,
  makeInMemoryStore,
  getContentType,
  jidDecode,
  isJidGroup,
  isJidBroadcast,
} = require('@whiskeysockets/baileys');
const { Boom } = require('@hapi/boom');

const app    = express();
const server = http.createServer(app);
const io     = new Server(server, {
  cors: { origin: '*', methods: ['GET','POST'] },
  maxHttpBufferSize: 50e6,
});

app.use(cors());
app.use(express.json({ limit: '100mb' }));
app.use(express.urlencoded({ extended: true }));
app.use('/uploads', express.static(path.join(__dirname, '../../uploads')));

const logger   = pino({ level: 'silent' });
const sessions = new Map(); // sessionId -> { sock, store, isConnected, user }

// ─── AUTH MIDDLEWARE ──────────────────────────────────────────────────────────
const auth = (req, res, next) => {
  const key = req.headers['x-api-key'];
  if (process.env.API_KEY && key !== process.env.API_KEY) return res.status(401).json({ error: 'Unauthorized' });
  next();
};

// ─── SOCKET.IO ───────────────────────────────────────────────────────────────
io.on('connection', socket => {
  console.log('🔌 Socket connected:', socket.id);

  socket.on('subscribe', sessionId => {
    socket.join(sessionId);
    const s = sessions.get(sessionId);
    socket.emit('session:status', { sessionId, connected: s?.isConnected || false, user: s?.user || null });
  });

  // Client sends message via socket (for real-time UX)
  socket.on('msg:send', async ({ sessionId, to, content }) => {
    const s = sessions.get(sessionId);
    if (!s?.isConnected) return socket.emit('error', 'Not connected');
    try {
      const result = await s.sock.sendMessage(to, content);
      socket.emit('msg:sent', { key: result.key });
    } catch (e) { socket.emit('error', e.message); }
  });

  socket.on('typing:start', ({ sessionId, jid }) => {
    const s = sessions.get(sessionId);
    s?.sock?.sendPresenceUpdate('composing', jid).catch(() => {});
  });

  socket.on('typing:stop', ({ sessionId, jid }) => {
    const s = sessions.get(sessionId);
    s?.sock?.sendPresenceUpdate('paused', jid).catch(() => {});
  });

  socket.on('read', async ({ sessionId, jid, keys }) => {
    const s = sessions.get(sessionId);
    if (s?.isConnected) await s.sock.readMessages(keys).catch(() => {});
  });

  socket.on('disconnect', () => console.log('🔌 Socket disconnected:', socket.id));
});

// ─── EMIT TO FRONTEND ─────────────────────────────────────────────────────────
function emit(sessionId, event, data) {
  io.to(sessionId).emit(event, { sessionId, ...data });
}

// ─── START SESSION ────────────────────────────────────────────────────────────
async function startSession(sessionId, phone) {
  const sessDir = path.join(__dirname, '../sessions', sessionId);
  fs.mkdirSync(sessDir, { recursive: true });

  const { state, saveCreds } = await useMultiFileAuthState(sessDir);
  const { version }          = await fetchLatestBaileysVersion();
  const store                = makeInMemoryStore({ logger });
  store.readFromFile(path.join(sessDir, 'store.json'));

  const sock = makeWASocket({
    version,
    auth: state,
    logger,
    browser: ['WhatsApp Skin', 'Safari', '17.0'],
    generateHighQualityLinkPreview: true,
    syncFullHistory: false,
    markOnlineOnConnect: false,
  });

  store.bind(sock.ev);
  setInterval(() => store.writeToFile(path.join(sessDir, 'store.json')), 10_000);

  sessions.set(sessionId, { sock, store, isConnected: false, user: null, phone });

  sock.ev.on('creds.update', saveCreds);

  // ── CONNECTION UPDATE ───────────────────────────────────────────────────────
  sock.ev.on('connection.update', async update => {
    const { connection, lastDisconnect, qr } = update;
    const s = sessions.get(sessionId);

    if (connection === 'open') {
      s.isConnected = true;
      s.user = sock.user;
      emit(sessionId, 'session:connected', { user: sock.user });
      console.log('✅ Session connected:', sessionId, sock.user?.id);
    }

    if (connection === 'close') {
      s.isConnected = false;
      const code   = new Boom(lastDisconnect?.error)?.output?.statusCode;
      const logout = code === DisconnectReason.loggedOut;
      emit(sessionId, 'session:disconnected', { reason: code, logout });
      if (!logout) {
        console.log('🔄 Reconnecting session:', sessionId);
        setTimeout(() => startSession(sessionId, phone), 5000);
      } else {
        sessions.delete(sessionId);
        fs.rmSync(sessDir, { recursive: true, force: true });
      }
    }
  });

  // ── ALL MESSAGES (real WA messages forwarded as-is) ────────────────────────
  sock.ev.on('messages.upsert', async ({ messages, type }) => {
    for (const msg of messages) {
      try {
        const processed = await processMsg(msg, sessionId);
        if (processed) emit(sessionId, 'msg:new', processed);
      } catch (e) { console.error('msg process err:', e.message); }
    }
  });

  // ── MESSAGE UPDATE (edit/delete/reaction/read) ─────────────────────────────
  sock.ev.on('messages.update', updates => {
    emit(sessionId, 'msg:update', { updates });
  });

  sock.ev.on('message-receipt.update', updates => {
    emit(sessionId, 'msg:receipt', { updates });
  });

  // ── PRESENCE (online/typing/offline) ──────────────────────────────────────
  sock.ev.on('presence.update', data => {
    emit(sessionId, 'presence', data);
  });

  // ── CHATS UPDATE ───────────────────────────────────────────────────────────
  sock.ev.on('chats.upsert', chats => {
    emit(sessionId, 'chats:upsert', { chats });
  });

  sock.ev.on('chats.update', updates => {
    emit(sessionId, 'chats:update', { updates });
  });

  // ── CONTACTS ───────────────────────────────────────────────────────────────
  sock.ev.on('contacts.upsert', contacts => {
    emit(sessionId, 'contacts:upsert', { contacts });
  });

  // ── GROUPS ─────────────────────────────────────────────────────────────────
  sock.ev.on('groups.upsert', groups => {
    emit(sessionId, 'groups:upsert', { groups });
  });

  sock.ev.on('group-participants.update', data => {
    emit(sessionId, 'group:participants', data);
  });

  // ── CALLS ──────────────────────────────────────────────────────────────────
  sock.ev.on('call', calls => {
    emit(sessionId, 'call:incoming', { calls });
  });

  // ── PAIRING CODE ───────────────────────────────────────────────────────────
  if (phone && !state.creds.registered) {
    await new Promise(r => setTimeout(r, 2000));
    try {
      const code = await sock.requestPairingCode(phone.replace(/[^0-9]/g, ''));
      emit(sessionId, 'session:pairing_code', { code });
      return code;
    } catch (e) {
      console.error('Pairing code error:', e.message);
    }
  }

  return null;
}

// ─── PROCESS MESSAGE (extract all fields from real WA msg) ───────────────────
async function processMsg(msg, sessionId) {
  if (!msg.message && !msg.messageStubType) return null;

  const s       = sessions.get(sessionId);
  const type    = getContentType(msg.message);
  const content = msg.message?.[type];
  const from    = msg.key.remoteJid;
  const isGroup = isJidGroup(from);

  let body = '', mediaUrl = null, mediaData = null;

  if (type === 'conversation')           body = msg.message.conversation;
  else if (type === 'extendedTextMessage') body = content.text;
  else if (type === 'imageMessage')      { body = content.caption || ''; mediaData = await downloadMsg(msg, sessionId); }
  else if (type === 'videoMessage')      { body = content.caption || ''; mediaData = await downloadMsg(msg, sessionId); }
  else if (type === 'audioMessage')      { mediaData = await downloadMsg(msg, sessionId); }
  else if (type === 'documentMessage')   { body = content.fileName || content.title || ''; mediaData = await downloadMsg(msg, sessionId); }
  else if (type === 'stickerMessage')    { mediaData = await downloadMsg(msg, sessionId); }
  else if (type === 'locationMessage')   { body = `${content.degreesLatitude},${content.degreesLongitude}`; }
  else if (type === 'contactMessage')    { body = content.displayName; }
  else if (type === 'pollCreationMessage') { body = content.name; }
  else if (type === 'reactionMessage')   { body = content.text; }
  else if (type === 'buttonsResponseMessage') { body = content.selectedDisplayText; }

  return {
    id:        msg.key.id,
    from,
    sender:    isGroup ? msg.key.participant : from,
    fromMe:    msg.key.fromMe,
    type:      type || 'unknown',
    body,
    mediaUrl:  mediaData?.url || null,
    mediaMime: mediaData?.mime || null,
    mediaSize: mediaData?.size || null,
    ts:        msg.messageTimestamp,
    pushName:  msg.pushName || null,
    isGroup,
    quoted:    content?.contextInfo?.quotedMessage ? {
      id:   content.contextInfo.stanzaId,
      body: extractQuotedBody(content.contextInfo.quotedMessage),
    } : null,
    reactions: msg.message?.reactionMessage || null,
    pollData:  type === 'pollCreationMessage' ? content : null,
    edited:    !!msg.message?.editedMessage,
    starred:   msg.starred || false,
    forwarded: content?.contextInfo?.isForwarded || false,
  };
}

function extractQuotedBody(quotedMsg) {
  if (!quotedMsg) return '';
  const t = getContentType(quotedMsg);
  const c = quotedMsg?.[t];
  return c?.text || c?.caption || c?.name || c?.conversation || '';
}

async function downloadMsg(msg, sessionId) {
  const s = sessions.get(sessionId);
  try {
    const buffer = await downloadMediaMessage(msg, 'buffer', {}, { reuploadRequest: s.sock.updateMediaMessage });
    const type   = getContentType(msg.message);
    const mime   = msg.message?.[type]?.mimetype || 'application/octet-stream';
    const ext    = mime.split('/')[1]?.split(';')[0] || 'bin';
    const fname  = `${Date.now()}_${Math.random().toString(36).slice(2)}.${ext}`;
    const dir    = path.join(__dirname, '../../uploads/media');
    fs.mkdirSync(dir, { recursive: true });
    fs.writeFileSync(path.join(dir, fname), buffer);
    return { url: `/uploads/media/${fname}`, mime, size: buffer.length };
  } catch (e) { return null; }
}

// ─── REST API ─────────────────────────────────────────────────────────────────

// Init / connect session
app.post('/session/start', auth, async (req, res) => {
  const { sessionId, phone } = req.body;
  if (!sessionId) return res.status(400).json({ error: 'sessionId required' });
  if (sessions.has(sessionId) && sessions.get(sessionId).isConnected)
    return res.json({ success: true, already: true });
  try {
    const code = await startSession(sessionId, phone);
    res.json({ success: true, pairingCode: code });
  } catch (e) { res.status(500).json({ error: e.message }); }
});

// Session status
app.get('/session/:id/status', (req, res) => {
  const s = sessions.get(req.params.id);
  res.json({ connected: s?.isConnected || false, user: s?.user || null });
});

// Get all chats from store
app.get('/session/:id/chats', auth, (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s) return res.status(404).json({ error: 'Session not found' });
  const chats = s.store.chats.all() || [];
  res.json({ success: true, chats });
});

// Get messages from store for a chat
app.get('/session/:id/messages/:jid', auth, (req, res) => {
  const s   = sessions.get(req.params.id);
  if (!s) return res.status(404).json({ error: 'Session not found' });
  const jid = decodeURIComponent(req.params.jid);
  const msgs = s.store.messages[jid]?.array || [];
  res.json({ success: true, messages: msgs.slice(-50) });
});

// Get contacts
app.get('/session/:id/contacts', auth, (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s) return res.status(404).json({ error: 'Session not found' });
  const contacts = Object.values(s.store.contacts || {});
  res.json({ success: true, contacts });
});

// Send text
app.post('/session/:id/send/text', auth, async (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s?.isConnected) return res.status(400).json({ error: 'Not connected' });
  const { jid, text, quoted } = req.body;
  try {
    const opts = quoted ? { quoted: { key: quoted.key, message: quoted.message } } : {};
    const r = await s.sock.sendMessage(jid, { text }, opts);
    res.json({ success: true, key: r.key });
  } catch (e) { res.status(500).json({ error: e.message }); }
});

// Send media (image/video/audio/doc/sticker)
app.post('/session/:id/send/media', auth, async (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s?.isConnected) return res.status(400).json({ error: 'Not connected' });
  const { jid, type, url, caption, fileName, mimetype, ptt } = req.body;
  try {
    const content = { [type]: { url }, caption, fileName, mimetype, ptt };
    const r = await s.sock.sendMessage(jid, content);
    res.json({ success: true, key: r.key });
  } catch (e) { res.status(500).json({ error: e.message }); }
});

// Send poll
app.post('/session/:id/send/poll', auth, async (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s?.isConnected) return res.status(400).json({ error: 'Not connected' });
  const { jid, name, options, selectableCount } = req.body;
  try {
    const r = await s.sock.sendMessage(jid, { poll: { name, values: options, selectableCount: selectableCount || 1 } });
    res.json({ success: true, key: r.key });
  } catch (e) { res.status(500).json({ error: e.message }); }
});

// Send reaction
app.post('/session/:id/send/reaction', auth, async (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s?.isConnected) return res.status(400).json({ error: 'Not connected' });
  const { jid, msgKey, emoji } = req.body;
  try {
    await s.sock.sendMessage(jid, { react: { text: emoji, key: msgKey } });
    res.json({ success: true });
  } catch (e) { res.status(500).json({ error: e.message }); }
});

// Edit message
app.post('/session/:id/edit', auth, async (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s?.isConnected) return res.status(400).json({ error: 'Not connected' });
  const { jid, msgKey, text } = req.body;
  try {
    await s.sock.sendMessage(jid, { edit: msgKey, text });
    res.json({ success: true });
  } catch (e) { res.status(500).json({ error: e.message }); }
});

// Delete message
app.post('/session/:id/delete', auth, async (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s?.isConnected) return res.status(400).json({ error: 'Not connected' });
  const { jid, msgKey, everyone } = req.body;
  try {
    if (everyone) await s.sock.sendMessage(jid, { delete: msgKey });
    res.json({ success: true });
  } catch (e) { res.status(500).json({ error: e.message }); }
});

// Mark read
app.post('/session/:id/read', auth, async (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s?.isConnected) return res.status(400).json({ error: 'Not connected' });
  const { keys } = req.body;
  try { await s.sock.readMessages(keys); res.json({ success: true }); }
  catch (e) { res.status(500).json({ error: e.message }); }
});

// Group info
app.get('/session/:id/group/:jid', auth, async (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s?.isConnected) return res.status(400).json({ error: 'Not connected' });
  try {
    const meta = await s.sock.groupMetadata(decodeURIComponent(req.params.jid));
    res.json({ success: true, meta });
  } catch (e) { res.status(500).json({ error: e.message }); }
});

// Profile picture
app.get('/session/:id/pp/:jid', auth, async (req, res) => {
  const s = sessions.get(req.params.id);
  if (!s?.isConnected) return res.status(400).json({ error: 'Not connected' });
  try {
    const url = await s.sock.profilePictureUrl(decodeURIComponent(req.params.jid), 'image');
    res.json({ success: true, url });
  } catch { res.json({ success: true, url: null }); }
});

// Logout
app.post('/session/:id/logout', auth, async (req, res) => {
  const s = sessions.get(req.params.id);
  if (s?.sock) { try { await s.sock.logout(); } catch {} }
  sessions.delete(req.params.id);
  res.json({ success: true });
});

// Health
app.get('/health', (_, res) => res.json({ ok: true, sessions: sessions.size }));

// ─── RESTORE SESSIONS ON BOOT ─────────────────────────────────────────────────
async function restoreSessions() {
  const dir = path.join(__dirname, '../sessions');
  if (!fs.existsSync(dir)) return;
  const ids = fs.readdirSync(dir).filter(f => fs.statSync(path.join(dir, f)).isDirectory());
  for (const id of ids) {
    console.log('🔄 Restoring session:', id);
    startSession(id, null).catch(e => console.error('Restore failed:', id, e.message));
  }
}

const PORT = process.env.PORT || 3000;
server.listen(PORT, async () => {
  console.log(`\n🚀 WA Skin Bridge running on :${PORT}\n`);
  await restoreSessions();
});
