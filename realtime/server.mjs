import crypto from 'node:crypto';
import http from 'node:http';
import { Server } from 'socket.io';

const PORT = Number(process.env.SOCKET_PORT || 3001);
const INTERNAL_SECRET = process.env.SOCKET_INTERNAL_SECRET || 'laundryku-local-socket-secret-2026';

const extraOrigins = (process.env.SOCKET_ALLOWED_ORIGINS || '')
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean);

const allowedOrigins = [
    'http://127.0.0.1:8000',
    'http://localhost:8000',
    'http://laundryku.test',
    'https://laundryku.test',
    ...extraOrigins,
];

function verifyRoomToken(room, token) {
    if (typeof token !== 'string') return false;
    const dotIdx = token.indexOf('.');
    if (dotIdx <= 0) return false;

    const exp = Number(token.slice(0, dotIdx));
    const sig = token.slice(dotIdx + 1);
    if (!Number.isInteger(exp) || exp < Math.floor(Date.now() / 1000)) return false;
    if (!/^[a-f0-9]{64}$/i.test(sig)) return false;

    const expected = crypto.createHmac('sha256', INTERNAL_SECRET).update(`${room}:${exp}`).digest('hex');
    return crypto.timingSafeEqual(Buffer.from(sig, 'hex'), Buffer.from(expected, 'hex'));
}

const httpServer = http.createServer((req, res) => {
    res.setHeader('Content-Type', 'application/json');

    if (req.method === 'GET' && req.url === '/health') {
        res.writeHead(200);
        res.end(JSON.stringify({ status: 'ok', service: 'laundryku-socketio', port: PORT }));
        return;
    }

    if (req.method === 'POST' && req.url === '/internal/emit') {
        const providedSecret = req.headers['x-internal-secret'] || '';
        if (providedSecret !== INTERNAL_SECRET) {
            res.writeHead(403);
            res.end(JSON.stringify({ error: 'Unauthorized internal emit' }));
            return;
        }

        let body = '';
        req.on('data', (chunk) => {
            body += chunk;
            if (body.length > 100000) req.destroy();
        });
        req.on('end', () => {
            try {
                const payload = JSON.parse(body || '{}');
                const eventName = payload.event || 'order:updated';
                const rooms = Array.isArray(payload.rooms) ? payload.rooms : [];
                const data = payload.data || {};

                if (rooms.length > 0) {
                    rooms.forEach((room) => io.to(String(room)).emit(eventName, data));
                } else {
                    io.emit(eventName, data);
                }

                res.writeHead(200);
                res.end(JSON.stringify({ ok: true, event: eventName, rooms }));
            } catch {
                res.writeHead(400);
                res.end(JSON.stringify({ error: 'Invalid JSON payload' }));
            }
        });
        return;
    }

    res.writeHead(404);
    res.end(JSON.stringify({ error: 'Not found' }));
});

const io = new Server(httpServer, {
    cors: {
        origin: allowedOrigins,
        methods: ['GET', 'POST'],
        credentials: true,
    },
});

io.on('connection', (socket) => {
    socket.on('join:ticket', (ticketCode) => {
        if (typeof ticketCode === 'string' && /^LDR-[A-Z0-9-]+$/i.test(ticketCode)) {
            socket.join(`ticket:${ticketCode.toUpperCase()}`);
        }
    });

    socket.on('join:outlet', (payload) => {
        const outletId = payload && typeof payload === 'object' ? Number(payload.outletId) : NaN;
        const token = payload && typeof payload === 'object' ? payload.token : '';
        const room = `outlet:${outletId}`;
        if (Number.isInteger(outletId) && outletId > 0 && verifyRoomToken(room, token)) {
            socket.join(room);
        }
    });

    socket.on('join:user', (payload) => {
        const userId = payload && typeof payload === 'object' ? Number(payload.userId) : NaN;
        const token = payload && typeof payload === 'object' ? payload.token : '';
        const room = `user:${userId}`;
        if (Number.isInteger(userId) && userId > 0 && verifyRoomToken(room, token)) {
            socket.join(room);
        }
    });
});

httpServer.listen(PORT, '127.0.0.1', () => {
    console.log(`LaundryKu Socket.IO listening on http://127.0.0.1:${PORT}`);
});
