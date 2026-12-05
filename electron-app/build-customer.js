/**
 * نسخة العميل (exe): node build-customer.js  [--license لو عايز قفل الترخيص بسيرفر المالك] [--server=URL بدل LICENSE_SERVER_URL]
 *   لحد الاستضافة: --server=http://اسم-جهاز-المالك:8078 (سيرفر المالك على شبكة المحل)
 * - .env نضيف: من غير مفاتيح المالك ولا HQ ولا DEBUG، وبنفس APP_KEY (عشان النسخ الاحتياطية تفضل تتفتح)
 * - قاعدة بيانات فاضية: كل الجداول جديدة ومستخدم واحد بس (admin)
 * - مفيش أي داتا من الجهاز ده: ترخيص/بصمة/لوجو/كاش/جلسات/واتساب/نسخ احتياطية
 */
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const OUT = path.join(__dirname, 'customer');
const license = process.argv.includes('--license');
const php = (args, env = {}) => execFileSync('php', ['artisan', ...args], { cwd: ROOT, env: { ...process.env, ...env }, stdio: 'inherit' });

const dev = Object.fromEntries(fs.readFileSync(path.join(ROOT, '.env'), 'utf8').split(/\r?\n/).map(l => l.match(/^([A-Z_]+)=(.*)$/)).filter(Boolean).map(m => [m[1], m[2]]));
if (!dev.APP_KEY) throw new Error('APP_KEY مش موجود في .env');
const server = (process.argv.find(a => a.startsWith('--server=')) || '').slice(9) || dev.LICENSE_SERVER_URL || '';
// https للاستضافة، أو http لسيرفر المالك على شبكة المحل (لحد الاستضافة؛ النبضة بتنقل الأجهزة للسيرفر الجديد لوحدها)
if (license && !/^https?:\/\/[^/]+/.test(server)) throw new Error('--license محتاج عنوان سيرفر المالك: --server=http://DESKTOP:8078 أو LICENSE_SERVER_URL في .env');

// رقم الإصدار واحد في كل حتة: version.json (اللي بيظهر في شاشة الدخول والتحديث) = version في package.json
const ver = JSON.parse(fs.readFileSync(path.join(__dirname, 'package.json'), 'utf8')).version;
const vFile = path.join(ROOT, 'version.json');
const vData = JSON.parse(fs.readFileSync(vFile, 'utf8'));
if (vData.version !== ver) fs.writeFileSync(vFile, JSON.stringify({ ...vData, version: ver, released_at: new Date().toISOString().slice(0, 10) }, null, 4) + '\n');

fs.rmSync(OUT, { recursive: true, force: true });
fs.mkdirSync(OUT);

// 1) .env العميل
fs.writeFileSync(path.join(OUT, '.env'), Object.entries({
    APP_NAME: 'NextStore', APP_ENV: 'production', APP_KEY: dev.APP_KEY, APP_DEBUG: 'false', APP_URL: 'http://127.0.0.1',
    LOG_CHANNEL: 'single', LOG_LEVEL: 'error', DB_CONNECTION: 'sqlite', CACHE_DRIVER: 'file', QUEUE_CONNECTION: 'sync',
    SESSION_DRIVER: 'file', SESSION_LIFETIME: '120', FILESYSTEM_DISK: 'local', HQ_ENABLED: 'false',
    LICENSE_ENFORCE: String(license), LICENSE_SERVER_URL: license ? server.replace(/\/+$/, '') : '',
}).map(([k, v]) => `${k}=${v}`).join('\n') + '\n');

// 2) قاعدة بيانات فاضية بمستخدم واحد
const db = path.join(OUT, 'database.sqlite');
fs.writeFileSync(db, '');
const dbEnv = { DB_CONNECTION: 'sqlite', DB_DATABASE: db, CACHE_DRIVER: 'array', HQ_ENABLED: 'false', LICENSE_ENFORCE: 'false' };
php(['migrate', '--force'], dbEnv);
php(['tinker', '--execute', "app(App\\Http\\Controllers\\Admin\\AdminAuthController::class)->ensureSeeded(); DB::table('pos_users')->where('username', '!=', 'admin')->delete(); echo 'users: ' . DB::table('pos_users')->pluck('username')->implode(',') . PHP_EOL;"], dbEnv);
php(['config:clear']);

// 3) إعداد electron-builder: نفس package.json + استبعاد كل حاجة خاصة بالجهاز ده + ملفات العميل
const pkg = JSON.parse(fs.readFileSync(path.join(__dirname, 'package.json'), 'utf8'));
const build = JSON.parse(JSON.stringify(pkg.build));
const laravel = build.extraResources.find(r => r.to === 'laravel');
laravel.filter.push('!.env', '!.env.*', '!database/*.sqlite', '!storage/app/**', '!storage/framework/cache/**', '!storage/framework/testing/**',
    '!storage/logs/**', '!bootstrap/cache/*.php', '!bootstrap/cache/*.tmp', '!*.bat', '!CLAUDE.md', '!**/CLAUDE.md', '!.claude/**', '!.claudeignore',
    '!.phpunit.result.cache', '!phpunit.xml', '!docs/**', '!package*.json', '!vite.config.js', '!public/vendor/tesseract/**', '!deploy/**', '!marketing/**'); // OCR الجرد لموقع التاجر بس
build.extraResources.push({ from: 'customer/.env', to: 'laravel/.env' }, { from: 'customer/database.sqlite', to: 'laravel/database/database.sqlite' });
build.extraMetadata = { nextstoreLicense: license };
fs.writeFileSync(path.join(OUT, 'builder.json'), JSON.stringify(build, null, 2));

execFileSync(process.platform === 'win32' ? 'npx.cmd' : 'npx', ['electron-builder', '--win', '--x64', '--config', path.join(OUT, 'builder.json')], { cwd: __dirname, stdio: 'inherit', shell: true });
console.log(`\nخلصت: dist\\${pkg.build.productName} Setup ${pkg.version}.exe  (ترخيص: ${license ? 'مقفول على ' + server : 'من غير قفل'})`);
