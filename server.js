// تشغيل خدمة واتساب في التطوير (php artisan serve): npm start
// في برنامج سطح المكتب Electron هو اللي بيشغلها تلقائياً، فالملف ده مش محتاجه العميل.
const fs = require('fs');
const path = require('path');
const env = fs.readFileSync(path.join(__dirname, '.env'), 'utf8');
process.env.WA_BRIDGE_TOKEN ||= (env.match(/^WA_BRIDGE_TOKEN=(.+)$/m) || [])[1]?.trim();
process.env.WA_DATA ||= path.join(__dirname, 'storage', 'app', 'whatsapp');
require('./electron-app/whatsapp-bridge.js');
