<?php

namespace App\Console\Commands;

use App\Support\CloudSync;
use App\Support\License;
use Illuminate\Console\Command;

/** شغل الخلفية: نبض الترخيص لو مستحق + رفع المزامنة السحابية (بيتشغل من EnsureLicense::terminate في عملية منفصلة) */
class TickCommand extends Command
{
    protected $signature = 'ns:tick {--sync} {--lock} {--beacon} {--watch} {--update}';
    protected $description = 'License heartbeat and cloud sync in the background';

    public function handle(): int
    {
        if ($this->option('watch')) return $this->watch();
        if ($this->option('update')) { \App\Http\Controllers\SystemUpdateController::fetchLatest(); return self::SUCCESS; } // سؤال النسخة الجديدة بس
        License::heartbeatDue() && License::heartbeat();
        $push = $this->option('sync');
        // الإشارة اتغيرت = فيه حاجة للفرع (سند/فاتورة موبايل/طباعة/جرد) ← قفل الجرد + سحب فوري؛ وإلا رفع بس لو فيه تغيير هنا
        if ($this->option('beacon') && ($l = CloudSync::enabled())) {
            if (\App\Support\Beacon::changed($l)) { \App\Support\CountLock::check(); $push = true; } else { $push = $push || CloudSync::due(); }
        }
        $this->option('lock') && \App\Support\CountLock::check(); // أمان كل 5 دقايق
        $push && CloudSync::enabled() && CloudSync::push();
        return self::SUCCESS;
    }

    /**
     * مراقب لحظي للفرع: بيقرا إشارة السيرفر كل ثانيتين (ملف بايتات، نفس الاتصال)، فأي فاتورة/سند/جرد من الموبايل بيتسجل هنا في ثانية أو اتنين
     * بدل 20 ثانية. بيقفل نفسه بعد 10 دقايق والطلبات الجاية بتشغّل واحد جديد (كود محدّث ومفيش عملية معلقة للأبد).
     */
    private function watch(): int
    {
        $lock = fopen(storage_path('app/watch.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return self::SUCCESS; // واحد بس
        $end = time() + 600;
        while (time() < $end) {
            \App\Support\Beacon::watchTouch();
            try {
                License::heartbeatDue() && License::heartbeat();
                if ($l = CloudSync::enabled()) {
                    $hit = \App\Support\Beacon::changed($l);
                    ($hit || \App\Support\CountLock::due()) && \App\Support\CountLock::check();
                    $hit && CloudSync::quick(); // فاتورة/سند الموبايل يتسجل ويرد في ثانية، والرفع الكامل بعدها بالحدث
                    CloudSync::due() && CloudSync::push();
                }
            } catch (\Throwable $e) {
                report($e);
            }
            sleep(2);
        }
        return self::SUCCESS;
    }
}