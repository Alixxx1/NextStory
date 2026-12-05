<?php

namespace App\Http\Middleware;

use App\Support\CloudSync;
use App\Support\CountLock;
use App\Support\DeviceLicense;
use App\Support\License;
use Closure;
use Illuminate\Http\Request;

/** يقفل النظام كله لو مفيش ترخيص فعال (غير مفعّل/منتهي/موقوف/ساعة مرجّعة) ويحوّل لشاشة التفعيل أو التجديد. */
class EnsureLicense
{
    private const OPEN = ['license', 'license/*', 'api/hq/*', 'api/cloud/*', 'cloud', 'cloud/*', 'cloud-mobile'];

    public function handle(Request $request, Closure $next)
    {
        if (!config('license.enforce') || $request->is(...self::OPEN) || $request->is(config('license.portal'), config('license.portal') . '/*')) {
            return $next($request);
        }
        License::startupSync();
        $s = License::state();
        if ($s['ok'] && ($dev = $this->clientState($request)) !== 'ok') { // جهاز تابع على الشبكة: ليه ترخيص لوحده
            return $request->expectsJson() || $request->is('api/*')
                ? response()->json(['ok' => false, 'license' => 'client', 'message' => 'الجهاز ده محتاج تفعيل.'], 403) : redirect('/license/client');
        }
        if ($s['ok']) {
            return $next($request);
        }
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['ok' => false, 'license' => $s['reason'], 'message' => 'الترخيص غير فعال، افتح شاشة التفعيل.'], 403);
        }
        return redirect(['none' => '/license/activate', 'fingerprint' => '/license/device', 'role' => '/license/device'][$s['reason']] ?? '/license/expired');
    }

    /** الطلبات من الجهاز نفسه (127.0.0.1) هي الرئيسي؛ أي IP تاني = جهاز تابع لازم ترخيصه يكون ok */
    private function clientState(Request $request): string
    {
        if (in_array((string) $request->ip(), ['127.0.0.1', '::1'], true)) return 'ok';
        $fp = DeviceLicense::fp($request);
        return $fp ? DeviceLicense::state($fp) : 'nofp';
    }

    /** Heartbeat والمزامنة في عملية PHP منفصلة: السيرفر المدمج بيخدم طلب واحد في المرة، فأي انتظار للنت هنا كان بيوقف الكاشير */
    public function terminate(Request $request, $response): void
    {
        if (!config('license.enforce') || !License::payload()) {
            return;
        }
        $cloud = CloudSync::enabled();
        if ($cloud && !app()->runningUnitTests() && !\App\Support\Beacon::watching()) { // المراقب اللحظي (كل ثانيتين) بيغني عن الباقي
            $w = storage_path('app/watch.spawn');
            if (!is_file($w) || time() - (int) file_get_contents($w) >= 10) { file_put_contents($w, time()); self::spawnWatch(); }
        }
        if ($cloud && \App\Support\Beacon::watching()) return;
        $beacon = $cloud && \App\Support\Beacon::due(); // كل 20 ثانية: إشارة صغيرة من السيرفر + رفع لو فيه تغيير هنا
        $countLock = $cloud && CountLock::due();          // أمان كل 5 دقايق
        if (!$beacon && !$countLock && !License::heartbeatDue()) {
            return;
        }
        if (app()->runningUnitTests()) { // الاختبارات: نفس الشغل بدون عملية خلفية
            \Illuminate\Support\Facades\Artisan::call('ns:tick', array_filter(['--beacon' => $beacon, '--lock' => $countLock]));
            return;
        }
        $lock = storage_path('app/tick.at'); // عملية خلفية واحدة كل 15 ثانية كحد أقصى
        if (is_file($lock) && time() - (int) file_get_contents($lock) < 15) {
            return;
        }
        file_put_contents($lock, time());
        self::spawnTick(false, $countLock, $beacon);
    }

    public static function spawnWatch(): void
    {
        $cmd = '"' . PHP_BINARY . '" -d opcache.enable_cli=0 "' . base_path('artisan') . '" ns:tick --watch';
        PHP_OS_FAMILY === 'Windows' ? pclose(popen('start "" /B ' . $cmd . ' > NUL 2>&1', 'r')) : exec($cmd . ' > /dev/null 2>&1 &');
    }

    /** سؤال سيرفر المالك عن نسخة جديدة في الخلفية (SystemUpdateController::check بيرد على طول من آخر نتيجة) */
    public static function spawnUpdateCheck(): void
    {
        $cmd = '"' . PHP_BINARY . '" -d opcache.enable_cli=0 "' . base_path('artisan') . '" ns:tick --update';
        PHP_OS_FAMILY === 'Windows' ? pclose(popen('start "" /B ' . $cmd . ' > NUL 2>&1', 'r')) : exec($cmd . ' > /dev/null 2>&1 &');
    }

    public static function spawnTick(bool $sync, bool $lock = false, bool $beacon = false): void
    {
        $cmd = self::tickCommand($sync, $lock, $beacon);
        PHP_OS_FAMILY === 'Windows' ? pclose(popen('start "" /B ' . $cmd . ' > NUL 2>&1', 'r')) : exec($cmd . ' > /dev/null 2>&1 &');
    }

    /** أمر شغل الخلفية (متجرّب في LicenseTest: الأعلام لازم توصل فعلاً، الغلطة دي وقفت قفل الجرد في 1.0.10) */
    public static function tickCommand(bool $sync, bool $lock, bool $beacon = false): string
    {
        return '"' . PHP_BINARY . '" -d opcache.enable_cli=0 "' . base_path('artisan') . '" ns:tick' . ($sync ? ' --sync' : '') . ($lock ? ' --lock' : '') . ($beacon ? ' --beacon' : '');
    }
}
