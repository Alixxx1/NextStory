<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** تحليل سيرفر المالك: الزيارات من hq_traffic والموارد من hq_server_samples + مقارنة بالباقة وتوقع الترقية وتوصيات بقواعد ثابتة. */
class ServerReport
{
    const MB = 1048576;
    const RAM_PER_BRANCH = 20 * self::MB; // تقدير ذاكرة كل فرع زيادة (PHP + كاش MySQL)

    const LABELS = ['/api/cloud/sync' => 'مزامنة الفروع', '/api/cloud/lock' => 'قفل البيع أثناء الجرد', '/api/hq/heartbeat' => 'نبضة الترخيص', '/api/hq/request' => 'طلبات التفعيل',
        '/api/hq/status' => 'حالة التفعيل', '/cloud' => 'موقع التاجر (الصفحة)', '/cloud/api/summary' => 'موقع التاجر: الرئيسية', '/cloud/api/stock' => 'موقع التاجر: المخزون',
        '/cloud/api/parties' => 'موقع التاجر: الأرصدة', '/cloud/api/voucher' => 'موقع التاجر: سند تحصيل', '/cloud/count/{id}' => 'الجرد بالموبايل (الصفحة)',
        '/cloud/api/counts/{id}/save' => 'الجرد: حفظ عدّ', '/cloud/api/counts/{id}/changes' => 'الجرد: متابعة التغييرات', '/cloud/api/counts/{id}/items' => 'الجرد: تحميل الأصناف'];

    public static function label(string $p): string
    {
        return self::LABELS[$p] ?? (str_starts_with($p, '/cloud/api/counts') ? 'الجرد: ' . substr($p, 18) : $p);
    }

    public static function build(int $days): array
    {
        $vps = config('license.vps');
        $from = now()->subDays($days);
        $smp = DB::table('hq_server_samples')->where('at', '>=', $from)->orderBy('at')->get();
        $last = DB::table('hq_server_samples')->orderByDesc('at')->first();
        $tr = DB::table('hq_traffic')->where('hour', '>=', $from->copy()->startOfHour())->get();

        // ===== الموارد: متوسط كل خانة زمنية (5 دقايق ليوم، ساعة لأسبوع، 4 ساعات لشهر)
        $step = [1 => 300, 7 => 3600][$days] ?? 14400;
        $res = ['t' => [], 'cpu' => [], 'ram' => [], 'disk' => [], 'load' => [], 'fpm' => [], 'net' => []];
        foreach ($smp->groupBy(fn ($s) => intdiv(strtotime($s->at), $step)) as $k => $g) {
            $avg = fn ($f) => ($v = $g->map($f)->filter(fn ($x) => $x !== null)) ->count() ? round($v->avg(), 1) : null;
            $res['t'][] = $k * $step * 1000;
            $res['cpu'][] = $avg(fn ($s) => $s->cpu);
            $res['ram'][] = $avg(fn ($s) => $s->mem_total ? 100 * $s->mem_used / $s->mem_total : null);
            $res['disk'][] = $avg(fn ($s) => $s->disk_total ? 100 * $s->disk_used / $s->disk_total : null);
            $res['load'][] = $avg(fn ($s) => $s->load1);
            $res['fpm'][] = $avg(fn ($s) => $s->fpm_active);
            $res['net'][] = $avg(fn ($s) => $s->net_rx !== null ? ($s->net_rx + $s->net_tx) * 8 / 1e6 : null);
        }

        // ===== الزيارات: بالساعة ليوم، وباليوم لأسبوع/شهر (الخانات الفاضية صفر)
        $bucket = $days === 1 ? 'Y-m-d H:00' : 'Y-m-d';
        $byT = $tr->groupBy(fn ($r) => date($bucket, strtotime($r->hour)));
        $req = ['t' => [], 'hits' => [], 'err' => []];
        for ($t = $days === 1 ? now()->subHours(23)->startOfHour() : now()->subDays($days - 1)->startOfDay(); $t <= now(); $days === 1 ? $t->addHour() : $t->addDay()) {
            $g = $byT[$t->format($bucket)] ?? collect();
            $req['t'][] = $t->timestamp * 1000;
            $req['hits'][] = (int) $g->sum('hits');
            $req['err'][] = (int) ($g->sum('e4') + $g->sum('e5'));
        }
        $hits = (int) $tr->sum('hits');
        $tot = ['hits' => $hits, 'e4' => (int) $tr->sum('e4'), 'e5' => (int) $tr->sum('e5'), 'slow' => (int) $tr->sum('slow'), 'ms' => $hits ? (int) round($tr->sum('ms') / $hits) : 0,
            'per_day' => round($hits / ($tr->count() ? max(1, min($days, (time() - strtotime($tr->min('hour'))) / 86400)) : 1))];
        $hourly = $tr->groupBy('hour')->map(fn ($g) => $g->sum('hits'));
        $tot['peak_hour'] = (int) $hourly->max();
        $tot['peak_at'] = $hourly->count() ? $hourly->sort()->keys()->last() : null;

        $paths = $tr->groupBy('path')->map(fn ($g, $p) => (object) ['path' => $p, 'label' => self::label($p), 'hits' => $h = (int) $g->sum('hits'), 'share' => $hits ? round(100 * $h / $hits, 1) : 0,
            'err' => (int) ($g->sum('e4') + $g->sum('e5')), 'e5' => (int) $g->sum('e5'), 'ms' => $h ? (int) round($g->sum('ms') / $h) : 0, 'slow' => (int) $g->sum('slow')])->sortByDesc('hits')->values();
        $names = self::names();
        $who = $tr->where('who', '!=', '')->groupBy('who')->map(fn ($g, $w) => (object) ['who' => $w, 'name' => $names[$w] ?? ($w[0] === 's' ? 'فرع محذوف #' : 'تاجر محذوف #') . substr($w, 1), 'kind' => $w[0] === 's' ? 'فرع' : 'تاجر (الموقع)',
            'hits' => $h = (int) $g->sum('hits'), 'share' => $hits ? round(100 * $h / $hits, 1) : 0, 'err' => (int) ($g->sum('e4') + $g->sum('e5'))])->sortByDesc('hits')->values();

        // ===== الحالي مقابل الباقة
        $total = $last->mem_total ?? $vps['ram_gb'] * 1024 * self::MB;
        $avg3 = DB::table('hq_server_samples')->where('at', '>=', now()->subDays(3))
            ->selectRaw('AVG(cpu) cpu, AVG(mem_used) mem, MAX(cpu) cpu_max, MAX(mem_used) mem_max, AVG(load1) load1, COUNT(*) n, MIN(fpm_reached) r0, MAX(fpm_reached) r1, MAX(fpm_queue) q, MAX(mysql_conn) conn')->first();
        $peakNet = $smp->max(fn ($s) => $s->net_rx !== null ? ($s->net_rx + $s->net_tx) * 8 / 1e6 : 0) ?: 0;
        $use = [
            'ram' => ['RAM', $last ? $last->mem_used / $total * 100 : null, $last ? self::size($last->mem_used) . ' من ' . self::size($total) : '—', 'متوسط 3 أيام ' . ($avg3->n ? round($avg3->mem / $total * 100) . '%' : '—')],
            'cpu' => ['المعالج (' . $vps['cpu'] . ' vCPU)', $avg3->n ? (float) $avg3->cpu : null, $last && $last->cpu !== null ? 'دلوقتي ' . round($last->cpu) . '%' : '—', 'أعلى قراءة ' . ($avg3->n ? round($avg3->cpu_max) . '%' : '—') . ' · Load ' . ($last->load1 ?? '—')],
            'disk' => ['الديسك NVMe', $last && $last->disk_total ? $last->disk_used / $last->disk_total * 100 : null, $last ? self::size($last->disk_used) . ' من ' . self::size($last->disk_total) : '—', 'الداتابيز ' . self::size($last->db_bytes ?? null)],
            'net' => ['الشبكة (' . $vps['net_mbps'] . 'Mbps)', $peakNet / $vps['net_mbps'] * 100, 'أعلى ' . round($peakNet, 2) . ' Mbps', 'دلوقتي ' . ($last && $last->net_rx !== null ? round(($last->net_rx + $last->net_tx) * 8 / 1e6, 2) : '—') . ' Mbps'],
            'fpm' => ['عمّال PHP', $last && $last->fpm_max ? $last->fpm_active / $last->fpm_max * 100 : null, $last && $last->fpm_max ? ($last->fpm_active ?? 0) . ' شغال من ' . $last->fpm_max : 'صفحة الحالة مش متاحة', 'طابور الانتظار ' . ($avg3->q ?? 0)],
            'mysql' => ['اتصالات MySQL', $last && $last->mysql_max ? $last->mysql_conn / $last->mysql_max * 100 : null, $last && $last->mysql_max ? $last->mysql_conn . ' من ' . $last->mysql_max : '—', 'أعلى في 3 أيام ' . ($avg3->conn ?? '—')],
        ];

        // ===== الريسورسز بتروح فين
        $procs = json_decode((string) ($last->procs ?? ''), true) ?: [];
        $ram = array_filter(['MySQL' => ($procs['mysql'] ?? 0) * self::MB, 'PHP' => ($procs['php'] ?? 0) * self::MB, 'Nginx' => ($procs['nginx'] ?? 0) * self::MB, 'النظام والباقي' => ($procs['other'] ?? 0) * self::MB,
            'كاش الملفات (بيتساب لو احتاجنا)' => $last->mem_cache ?? 0]);
        $disk = $last ? ['الداتابيز' => $db = (int) $last->db_bytes, 'النسخ الاحتياطي' => $bk = (int) $last->backup_bytes, 'لوجات لارافيل' => $lg = (int) $last->log_bytes,
            'النظام والبرامج' => max(0, (int) $last->disk_used - $db - $bk - $lg)] : [];
        $tables = [];
        try {
            if (DB::getDriverName() === 'mysql') $tables = DB::select('SELECT table_name n, data_length + index_length b, table_rows r FROM information_schema.tables WHERE table_schema = DATABASE() ORDER BY b DESC LIMIT 8');
        } catch (\Throwable $e) {
        }

        $fc = self::forecast($vps, $total, $tot);
        $out = compact('days', 'res', 'req', 'tot', 'paths', 'who', 'use', 'ram', 'disk', 'tables', 'fc', 'last', 'vps') + ['samples' => $smp->count()];
        $out['recs'] = self::recs($out, $avg3, $total);
        return $out;
    }

    /** السيرفر يستحمل كام فرع، وبالنمو الحالي الترقية امتى */
    private static function forecast(array $vps, float $total, array $tot): array
    {
        $n = DB::table('hq_stores')->where('status', 'active')->count();
        $grow = round(DB::table('hq_stores')->where('created_at', '>=', now()->subDays(60))->count() / 2, 1); // فروع جديدة في الشهر
        $wk = DB::table('hq_server_samples')->where('at', '>=', now()->subDays(7))->selectRaw('AVG(mem_used) m, MAX(fpm_max) f')->first();
        $caps = [];
        if ($n && $wk->m) {
            $caps['RAM'] = (int) floor($n + max(0, 0.8 * $total - $wk->m) / self::RAM_PER_BRANCH);
            // المعالج والعمّال: كام طلب في الثانية نقدر نخدمه (بمتوسط زمن الرد) ÷ طلبات الفرع في ساعة الذروة × 2 (دفعات)
            $perBranch = $tot['peak_hour'] / 3600 * 2 / $n;
            if ($tot['ms'] && $perBranch > 0) {
                $caps['المعالج'] = (int) floor($vps['cpu'] * 1000 / $tot['ms'] * 0.7 / $perBranch);
                if ($wk->f) $caps['عمّال PHP'] = (int) floor($wk->f * 1000 / $tot['ms'] * 0.6 / $perBranch);
            }
        }
        $cap = $caps ? min($caps) : null;
        $by = $cap ? array_search($cap, $caps, true) : null;
        $months = $cap !== null && $grow > 0 ? max(0, round(($cap - $n) / $grow, 1)) : null;
        // الديسك: ميل الاستخدام اليومي (آخر 30 يوم) ← كام يوم لحد 80%
        $daily = DB::table('hq_server_samples')->where('at', '>=', now()->subDays(30))->whereNotNull('disk_used')->get(['at', 'disk_used', 'disk_total'])
            ->groupBy(fn ($s) => substr($s->at, 0, 10))->map(fn ($g) => [$g->avg('disk_used'), $g->first()->disk_total])->values();
        $diskDays = null;
        if ($daily->count() >= 3) {
            $slope = ($daily->last()[0] - $daily->first()[0]) / ($daily->count() - 1);
            $diskDays = $slope > 0 ? (int) round((0.8 * $daily->last()[1] - $daily->last()[0]) / $slope) : null;
        }
        return compact('n', 'grow', 'caps', 'cap', 'by', 'months', 'diskDays');
    }

    /** توصيات من الأرقام: [مستوى r/y/g, أيقونة, عنوان, شرح] */
    private static function recs(array $d, object $a, float $total): array
    {
        $r = [];
        $vps = $d['vps'];
        $up = "الترقية لـ {$vps['next']} ({$vps['next_price']} ج/شهر بدل {$vps['price']})";
        if (!$d['samples']) $r[] = ['y', 'hourglass-half', 'السيرفر لسه بيجمع بيانات', 'أول عينة موارد بتتسجل كل 5 دقايق؛ التوقعات بتبقى أدق بعد أسبوع من التشغيل.'];
        if ($a->n) {
            $ram = $a->mem / $total * 100;
            if ($ram > 80) $r[] = ['r', 'memory', 'الرامات فوق 80% بقالها 3 أيام', "متوسط الاستخدام " . round($ram) . "%. لازم $up قبل ما MySQL يبدأ يتقفل من نقص الذاكرة."];
            elseif ($ram > 65) $r[] = ['y', 'memory', 'الرامات قربت من الحد', 'متوسط 3 أيام ' . round($ram) . '%. خطط للترقية لو استمر فوق 80%.'];
            if ($a->cpu > 70) $r[] = ['r', 'microchip', 'المعالج مضغوط', 'متوسط 3 أيام ' . round($a->cpu) . "%. قلل المزامنة أو $up."];
            if ($a->load1 > $vps['cpu'] * 0.8) $r[] = ['y', 'gauge-high', 'الحمل (Load) عالي', 'متوسط Load ' . round($a->load1, 2) . ' على ' . $vps['cpu'] . ' معالج؛ الطلبات بتستنى دورها.'];
            if ($a->r1 > $a->r0) $r[] = ['r', 'people-line', 'عمّال PHP خلصوا أكتر من مرة', 'الطلبات وقفت في الطابور لأن كل العمّال (pm.max_children = ' . ($d['last']->fpm_max ?? '?') . ') كانوا مشغولين. زوّد pm.max_children في www.conf (كل عامل ~40MB، والرام الفاضية تستحمل ~'
                . (int) floor(max(0, $total - $a->mem_max) / (45 * self::MB)) . ' عامل زيادة).'];
            if (($d['last']->swap_used ?? null) === 0 && $ram > 60) $r[] = ['y', 'life-ring', 'مفيش Swap', 'اعمل swap file 2GB كاحتياطي عشان السيرفر ما يوقعش لو الرام اتملت فجأة.'];
        }
        if ($d['last'] && $d['last']->mysql_max && $d['last']->mysql_conn / $d['last']->mysql_max > 0.7) $r[] = ['r', 'database', 'اتصالات MySQL قربت تخلص', $d['last']->mysql_conn . ' من ' . $d['last']->mysql_max . '. زوّد max_connections أو راجع الطلبات المعلقة.'];
        if (($u = $d['use']['disk'][1]) !== null && $u > 80) $r[] = ['r', 'hard-drive', 'الديسك فوق 80%', 'امسح النسخ القديمة واللوجات أو كبّر الديسك.'];
        $disk = $d['disk'];
        if ($disk && $disk['النسخ الاحتياطي'] > 0.3 * array_sum($disk)) $r[] = ['y', 'box-archive', 'النسخ الاحتياطي واكلة الديسك', 'النسخ ' . self::size($disk['النسخ الاحتياطي']) . ' (أكتر من 30% من المستخدم). قلل الاحتفاظ من 14 يوم لـ 7 في cron، أو انقل النسخ لمكان تاني.'];
        if ($disk && $disk['لوجات لارافيل'] > 500 * self::MB) $r[] = ['y', 'file-lines', 'لوجات لارافيل كبرت', self::size($disk['لوجات لارافيل']) . '. امسح storage/logs القديمة وشوف الأخطاء المتكررة.'];
        if ($d['fc']['diskDays'] !== null && $d['fc']['diskDays'] < 60) $r[] = ['y', 'hard-drive', 'الديسك هيوصل 80% قريب', 'بالمعدل الحالي خلال حوالي ' . $d['fc']['diskDays'] . ' يوم.'];
        $t = $d['tot'];
        if ($t['hits'] >= 200) {
            $sync = $d['paths']->firstWhere('path', '/api/cloud/sync');
            if ($sync && $sync->share > 70) $r[] = ['y', 'rotate', 'المزامنة ' . round($sync->share) . '% من الطلبات', 'زوّد فترة المزامنة في الفروع (مثلاً من دقيقتين لـ 5) أو خليها بالأحداث، وده هيقلل الحمل بنفس النسبة تقريباً.'];
            if (($e = 100 * $t['e5'] / $t['hits']) > 1) $r[] = ['r', 'bug', 'أخطاء سيرفر ' . round($e, 1) . '%', 'فيه ' . $t['e5'] . ' رد 5xx. افتح storage/logs/laravel.log على السيرفر وشوف السبب.'];
            if (($e = 100 * $t['e4'] / $t['hits']) > 10) $r[] = ['y', 'ban', 'رفض كتير (4xx) ' . round($e) . '%', 'غالباً فروع بتوكن مزامنة قديم أو اشتراك خلصان بتحاول كل شوية، أو محاولات دخول غلط. شوف الجدول تحت مين.'];
            foreach ($d['paths']->where('hits', '>=', 50)->where('ms', '>', 800)->take(2) as $p) $r[] = ['y', 'stopwatch', 'بطء في: ' . $p->label, 'متوسط ' . $p->ms . 'ms لكل طلب. محتاج فهرس أو تقليل الداتا اللي بترجع.'];
            $br = $d['who']->where('kind', 'فرع');
            if ($br->count() >= 3 && ($top = $br->first())->hits > 3 * max(1, $br->median('hits'))) $r[] = ['y', 'triangle-exclamation', 'فرع طلباته مش طبيعية: ' . $top->name,
                number_format($top->hits) . ' طلب (' . round($top->hits / max(1, $br->median('hits')), 1) . '× المتوسط). ممكن نسخة قديمة بتعيد المحاولة أو جهازين بنفس المفتاح — راجعه.'];
        }
        $fc = $d['fc'];
        if ($fc['months'] !== null && $fc['months'] < 2) $r[] = ['r', 'arrow-trend-up', 'الترقية خلال شهرين', "بمعدل {$fc['grow']} فرع/شهر هنوصل لحد السيرفر (~{$fc['cap']} فرع) قريب. جهّز $up."];
        if (!array_filter($r, fn ($x) => $x[0] !== 'g')) $r[] = ['g', 'circle-check', 'السيرفر مرتاح', 'كل المؤشرات تحت الحدود. مفيش حاجة مطلوبة دلوقتي.'];
        usort($r, fn ($x, $y) => strpos('ryg', $x[0]) <=> strpos('ryg', $y[0]));
        return $r;
    }

    private static function names(): array
    {
        $m = DB::table('hq_merchants')->pluck('name', 'id');
        $n = [];
        foreach (DB::table('hq_stores')->get(['id', 'name', 'branch_name', 'merchant_id']) as $s) $n['s' . $s->id] = ($s->branch_name ?: $s->name) . (isset($m[$s->merchant_id]) ? ' — ' . $m[$s->merchant_id] : '');
        foreach ($m as $id => $name) $n['m' . $id] = $name;
        return $n;
    }

    public static function size($b): string
    {
        if ($b === null) return '—';
        foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $i => $u) if ($b < 1024 ** ($i + 1) || $u === 'TB') return round($b / 1024 ** $i, $i > 2 ? 2 : 0) . ' ' . $u;
    }
}
