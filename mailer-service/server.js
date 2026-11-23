// Nodemailer microservice. PHP app POSTs (to, subject, html, and text) to /send.
// Only listens on localhost. 
const http = require('http');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const nodemailer = require('nodemailer');
const { dlopen } = require('process');

// Reuses the shop's .env to have one place to configure everything
const envFile = path.join(__dirname, '..', '.env');
if (fs.existsSync(envFile)) {
    for (const line of fs.readFileSync(envFile, 'utf8').split(/\r?\n/)) {
        const t = line.trim();
        if (!t || t.startsWith('#') || !t.includes('=')) continue;
        const i = t.indexOf('=');
        const k = t.slice(0, i).trim();
        const v = t.slice(i + 1).trim().replace(/^["']|["']$/g, '');
        if (!(k in process.env)) process.env[k] = v;
    }
}

const env = (k, d = '') => process.env[k] || d;
const PORT = parseInt(env('MAILER_PORT', '3001'), 10);
const SECRET = env('MAILER_SECRET');
const FROM = env('MAIL_FROM', 'orders@garagemarket.com');
const FROM_NAME = env('STORE_NAME', 'Garage Market');

if (!env('SMTP_HOST')) {
    console.error('SMTP_HOST is not set in .env');
    process.exit(1);
}

if (!SECRET) {
    console.error('MAILER_SECRET is not set in .env');
    process.exit(1);
}

const port = partseInt(env('SMTP_PORT', '587'), 10);
const transporter = nodemailer.createTransport({
    host: env('SMTP_HOST'),
    port,
    secure: env('STMP_SECURE', port === 465 ? 'true' : 'false') === 'true', // true for 465, STARTTLS otherwise
    auth: env('SMTP_USER') ? { user: env('SMTP_USER'), pass: env('SMTP_PASS')} : undefined,
});

const send = (res, code, obj) => {
    res.writeHead(code, {'Content-Type': 'application/json'});
    res.end(JSON.stringify(obj));
};

const safeEqual = (a, b) => {
    const x = Buffer.from(String(a)), y = Buffer.from(String(b));
    return x.length === y.length && crypto.timingSafeEqual(x, y);
};

http.createServer((req, res) => {
    if (req.method !== 'POST' || req.url !== '/send') return send(res, 404, { error: 'Not found' });
  if (!safeEqual(req.headers['x-mailer-secret'] || '', SECRET)) return send(res, 401, { error: 'Unauthorized' });

  let body = '';
  req.on('data', (c) => { body += c; if (body.length > 1e6) req.destroy(); });
  req.on('end', async () => {
    try {
      const { to, subject, html, text } = JSON.parse(body);
      if (!to || !subject || (!html && !text)) return send(res, 400, { error: 'Missing fields' });
      const info = await transporter.sendMail({ from: `"${FROM_NAME}" <${FROM}>`, to, subject, html, text });
      send(res, 200, { ok: true, messageId: info.messageId });
    } catch (err) {
      console.error('Send failed:', err.message);
      send(res, 500, { error: err.message });
    }
  });
}).listen(PORT, '127.0.0.1', () => {
  console.log(`Mailer listening on http://127.0.0.1:${PORT}/send`);
  transporter.verify().then(
    () => console.log('SMTP connection OK'),
    (e) => console.error('SMTP check failed:', e.message)
  );
});