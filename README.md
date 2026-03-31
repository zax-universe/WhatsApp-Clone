# WhatsApp-Web 

## Cara Kerja

Hampir sama sih kayak wa-web
```
WhatsApp Asli ←→ Baileys (Node.js) ←→ PHP Frontend (Glassmorphism UI)
                      ↕ Socket.IO (real-time)
```
---

## Install

### 1. Node.js Service
```bash
cd node-service
npm install
cp .env .env.bak   # sudah ada, tinggal edit API key jika mau
npm start
# atau: pm2 start src/index.js --name wa-skin
```

### 2. PHP
- Upload ke server Apache/Nginx dengan PHP 8.1+
- Pastikan `uploads/` bisa ditulis: `chmod -R 755 uploads/`
- Edit `config/config.php` jika URL berbeda dari localhost

### 3. Gemini AI (opsional, GRATIS)
- Buka https://aistudio.google.com/apikey
- Copy key → isi `GEMINI_KEY` di `config/config.php`

### 4. Buka browser
```
http://localhost/
```

---

## Pairing

1. Masukkan nomor WA (format: `6281234567890`)
2. Kode 8 digit muncul di layar
3. Buka WA di HP → **Perangkat Tertaut** → **Tautkan dengan nomor telepon**
4. Masukkan kode → selesai!

---

## Fitur UI

- **Glassmorphism** backdrop-blur iOS style
- **Real-time** via Socket.IO (pesan, typing, read receipt)
- **Meta AI** chat panel (Gemini)
- **AI Saran Balasan** otomatis
- **AI Terjemahan** pesan
- **AI Ringkasan** chat
- **Semua tipe pesan WA** (teks, foto, video, audio, dokumen, stiker, poll, lokasi)
- **Emoji picker** iOS style
- **Context menu** (balas, reaksi, edit, hapus, terjemahkan)
- **Dark mode** by default
- **Responsive** mobile

---

## Struktur

```
wa-skin-2026/
├── index.php          # Redirect
├── login.php          # Halaman pairing
├── app.php            # UI utama (glassmorphism)
├── config/config.php  # Konfigurasi
├── api/
│   ├── session.php    # Session management
│   └── wa.php         # Proxy ke Node.js + AI
├── uploads/           # Media dari WA
└── node-service/      # Baileys bridge
    ├── package.json
    └── src/index.js
```
