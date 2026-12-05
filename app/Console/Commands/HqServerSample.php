<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/** عينة موارد سيرفر المالك (كل 5 دقايق من المجدول): CPU/RAM/ديسك/MySQL/PHP-FPM/الشبكة. --prune يمسح الأقدم من 90 يوم. */
class HqServerSample extends Command
{
    protected $signature = 'hq:server-sample {--prune}';
    protected $description = 'Owner server resource sample';

    public function handle(): int
    {
        if ($this->option('prune')) {
            $old = now()->subDays(90);
            DB::table('hq_traffic')->where('hour', '<', $old)->delete();
            DB::table('hq_server_samples')->where('at', '<', $old)->delete();
            return 0;
        }
        DB::table('hq_server_samples')->insert(self::sample());
        return 0;
    }

    public static function sample(): array
    {
        $raw = self::counters();
        $prev = json_decode((string) DB::table('hq_server_samples')->orderByDesc('id')->value('raw'), true) ?: null;
        if (!$prev || empty($prev['t']) || $raw['t'] - $prev['t'] > 1800) { // مفيش عينة قريبة ← فرق ثانية واحدة
            $prev = $raw;
            sleep(1);
            $raw = self::counters();
        }
        $dt = max(1, $raw['t'] - $prev['t']);
        $d = fn ($k) => isset($raw[$k], $prev[$k]) ? max(0, $raw[$k] - $prev[$k]) : null;
        $cpu = ($ct = $d('ct')) ? round(100 * (1 - $d('ci') / $ct), 1) : null;
        $mem = self::kv('/proc/meminfo');
        $kb = fn ($k) => isset($mem[$k]) ? (int) $mem[$k] * 1024 : null;
        $root = PHP_OS_FAMILY === 'Windows' ? base_path() : '/';
        $fpm = self::fpm();
        return ['at' => now(), 'cpu' => $cpu, 'load1' => is_readable('/proc/loadavg') ? (float) file_get_contents('/proc/loadavg') : null,
            'mem_total' => $kb('MemTotal'), 'mem_used' => isset($mem['MemTotal'], $mem['MemAvailable']) ? $kb('MemTotal') - $kb('MemAvailable') : null,
            'mem_cache' => isset($mem['Cached']) ? $kb('Cached') + ($kb('Buffers') ?? 0) : null, 'swap_used' => isset($mem['SwapTotal']) ? $kb('SwapTotal') - $kb('SwapFree') : null,
            'disk_total' => @disk_total_space($root) ?: null, 'disk_used' => ($t = @disk_total_space($root)) ? $t - disk_free_space($root) : null,
            'db_bytes' => self::dbBytes(), 'backup_bytes' => self::dirBytes(config('license.backup_dir')), 'log_bytes' => self::dirBytes(storage_path('logs')),
            'net_rx' => ($x = $d('rx')) !== null ? intdiv($x, $dt) : null, 'net_tx' => ($x = $d('tx')) !== null ? intdiv($x, $dt) : null,
            'mysql_conn' => self::mysqlVar('SHOW STATUS LIKE "Threads_connected"'), 'mysql_max' => self::mysqlVar('SHOW VARIABLES LIKE "max_connections"'),
            'fpm_active' => $fpm['active processes'] ?? null, 'fpm_total' => $fpm['total processes'] ?? null, 'fpm_queue' => $fpm['listen queue'] ?? null,
            'fpm_reached' => $fpm['max children reached'] ?? null, 'fpm_max' => self::fpmMax(), 'procs' => json_encode(self::procs()), 'raw' => json_encode($raw)];
    }

    /** عدّادات تراكمية: وقت CPU الكلي/الخامل والبايتات على كروت الشبكة (من غير lo) */
    private static function counters(): array
    {
        $r = ['t' => time()];
        if (is_readable('/proc/stat') && preg_match('/^cpu\s+(.+)$/m', file_get_contents('/proc/stat'), $m)) {
            $v = array_map('intval', preg_split('/\s+/', trim($m[1])));
            $r['ct'] = array_sum(array_slice($v, 0, 8));
            $r['ci'] = $v[3] + ($v[4] ?? 0);
        }
        if (is_readable('/proc/net/dev')) {
            $r['rx'] = $r['tx'] = 0;
            foreach (array_slice(file('/proc/net/dev'), 2) as $l) {
                [$if, $v] = array_map('trim', explode(':', $l, 2));
                if ($if === 'lo') continue;
                $v = preg_split('/\s+/', $v);
                $r['rx'] += (int) $v[0];
                $r['tx'] += (int) $v[8];
            }
        }
        return $r;
    }

    private static function kv(string $f): array
    {
        if (!is_readable($f)) return [];
        preg_match_all('/^(\w+):\s+(\d+)/m', file_get_contents($f), $m);
        return array_combine($m[1], $m[2]);
    }

    /** الذاكرة الفعلية (RSS) لكل برنامج: MySQL / PHP / Nginx / الباقي — بالميجا */
    private static function procs(): array
    {
        $g = ['mysql' => 0, 'php' => 0, 'nginx' => 0, 'other' => 0];
        foreach (glob('/proc/[0-9]*/status') ?: [] as $f) {
            $s = @file_get_contents($f);
            if (!$s || !preg_match('/^Name:\s+(\S+)/m', $s, $n) || !preg_match('/^VmRSS:\s+(\d+)/m', $s, $m)) continue;
            $k = str_starts_with($n[1], 'mysql') ? 'mysql' : (str_starts_with($n[1], 'php') ? 'php' : ($n[1] === 'nginx' ? 'nginx' : 'other'));
            $g[$k] += (int) $m[1];
        }
        return array_map(fn ($v) => (int) round($v / 1024), $g);
    }

    public static function dbBytes(): ?int
    {
        try {
            return DB::getDriverName() === 'mysql'
                ? (int) DB::selectOne('SELECT SUM(data_length + index_length) b FROM information_schema.tables WHERE table_schema = DATABASE()')->b
                : (int) @filesize(DB::connection()->getDatabaseName());
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function dirBytes(string $dir): ?int
    {
        if (!is_dir($dir)) return null;
        $n = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $f) $n += $f->getSize();
        return $n;
    }

    private static function mysqlVar(string $sql): ?int
    {
        try {
            return DB::getDriverName() === 'mysql' ? (int) (DB::selectOne($sql)->Value ?? 0) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** صفحة حالة PHP-FPM (pm.status_path = /fpm-status، مفتوحة لـ 127.0.0.1 بس في Nginx) */
    private static function fpm(): array
    {
        try {
            $r = Http::timeout(3)->withHeaders(['Host' => 'localhost'])->get(config('license.fpm_status'));
            return $r->ok() ? (array) $r->json() : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private static function fpmMax(): ?int
    {
        foreach (glob('/etc/php/*/fpm/pool.d/www.conf') ?: [] as $f) {
            if (preg_match('/^pm\.max_children\s*=\s*(\d+)/m', (string) @file_get_contents($f), $m)) return (int) $m[1];
        }
        return null;
    }
}
