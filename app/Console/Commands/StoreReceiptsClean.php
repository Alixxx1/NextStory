<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** صور وصولات التحويل اللي محدش راجعها بعد 14 يوم بتتمسح (المساحة)، والطلب بيفضل "بيتراجع" بملاحظة */
class StoreReceiptsClean extends Command
{
    protected $signature = 'store:receipts-clean {--days=14}';
    protected $description = 'Delete unreviewed web-order receipt images older than N days';

    public function handle(): int
    {
        $n = 0;
        DB::table('web_orders')->whereNotNull('receipt')->where('created_at', '<', now()->subDays((int) $this->option('days')))->orderBy('id')
            ->chunkById(200, function ($rows) use (&$n) {
                foreach ($rows as $o) {
                    Storage::disk('local')->delete($o->receipt);
                    DB::table('web_orders')->where('id', $o->id)->update(['receipt' => null, 'pay_info' => json_encode(['auto' => 'الصورة اتمسحت تلقائياً بعد 14 يوم من غير مراجعة'], JSON_UNESCAPED_UNICODE)]);
                    $n++;
                }
            });
        $this->info("deleted $n");
        return 0;
    }
}
