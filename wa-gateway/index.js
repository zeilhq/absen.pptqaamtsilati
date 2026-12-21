const express = require('express');
const cors = require('cors');
const QRCode = require('qrcode');
const { Client, LocalAuth } = require('whatsapp-web.js');

const PORT = Number(process.env.WA_GATEWAY_PORT || 3001);
const app = express();

app.use(cors());
app.use(express.json());

let state = 'starting'; // starting | qr | ready | disconnected | auth_failure
let latestQrDataUrl = null;
let connectedUser = null;

const client = new Client({
    authStrategy: new LocalAuth({ dataPath: './.wwebjs_auth' }),
    puppeteer: {
        headless: true,
        args: [
            '--no-sandbox',
            '--disable-setuid-sandbox',
            '--disable-dev-shm-usage',
            '--disable-gpu',
        ],
    },
});

client.on('qr', async (qr) => {
    state = 'qr';
    connectedUser = null;
    try {
        latestQrDataUrl = await QRCode.toDataURL(qr, { width: 280, margin: 2 });
        console.log('[WA] QR baru siap di-scan dari halaman Notifikasi Telegram -> WA API.');
    } catch (err) {
        console.error('[WA] Gagal membuat gambar QR:', err);
    }
});

client.on('ready', () => {
    state = 'ready';
    latestQrDataUrl = null;
    connectedUser = {
        id: client.info?.wid?._serialized || null,
        number: client.info?.wid?.user || null,
        pushname: client.info?.pushname || null,
    };
    console.log(`[WA] Terhubung sebagai ${connectedUser.pushname || connectedUser.number}`);
});

client.on('authenticated', () => {
    console.log('[WA] Autentikasi berhasil.');
});

client.on('auth_failure', (msg) => {
    state = 'auth_failure';
    latestQrDataUrl = null;
    connectedUser = null;
    console.error('[WA] Autentikasi gagal:', msg);
});

client.on('disconnected', (reason) => {
    state = 'disconnected';
    latestQrDataUrl = null;
    connectedUser = null;
    console.warn('[WA] Koneksi terputus:', reason);
    setTimeout(() => {
        state = 'starting';
        client.initialize().catch((err) => console.error('[WA] Re-init gagal:', err));
    }, 3000);
});

function formatChatId(rawPhone) {
    const digits = String(rawPhone || '').replace(/\D/g, '');
    if (!digits) {
        return null;
    }
    if (digits.startsWith('0')) {
        return `62${digits.slice(1)}@c.us`;
    }
    if (digits.startsWith('62')) {
        return `${digits}@c.us`;
    }
    return `62${digits}@c.us`;
}

app.get('/status', (_req, res) => {
    res.json({
        connected: state === 'ready',
        status: state,
        user: connectedUser,
        hasQr: Boolean(latestQrDataUrl),
    });
});

app.get('/qr', (_req, res) => {
    res.json({
        connected: state === 'ready',
        status: state,
        qr: latestQrDataUrl,
        user: connectedUser,
    });
});

app.post('/send', async (req, res) => {
    if (state !== 'ready') {
        return res.status(503).json({
            ok: false,
            error: 'WhatsApp belum terhubung. Silakan scan QR terlebih dahulu.',
        });
    }

    const chatId = formatChatId(req.body?.phone);
    const message = String(req.body?.message || '').trim();

    if (!chatId || !message) {
        return res.status(422).json({
            ok: false,
            error: 'Nomor tujuan dan isi pesan wajib diisi.',
        });
    }

    try {
        const result = await client.sendMessage(chatId, message);
        return res.json({
            ok: true,
            id: result?.id?._serialized || null,
            to: chatId,
        });
    } catch (err) {
        console.error('[WA] Gagal mengirim pesan:', err);
        return res.status(500).json({
            ok: false,
            error: err?.message || 'Gagal mengirim pesan WhatsApp.',
        });
    }
});

app.post('/logout', async (_req, res) => {
    try {
        await client.logout();
        state = 'disconnected';
        latestQrDataUrl = null;
        connectedUser = null;
        return res.json({ ok: true });
    } catch (err) {
        console.error('[WA] Gagal logout:', err);
        return res.status(500).json({
            ok: false,
            error: err?.message || 'Gagal memutuskan koneksi.',
        });
    }
});

app.listen(PORT, '127.0.0.1', () => {
    console.log(`[WA] Gateway berjalan di http://127.0.0.1:${PORT}`);
    client.initialize().catch((err) => console.error('[WA] Inisialisasi gagal:', err));
});
