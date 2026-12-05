<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** نقل داتا سيرفر المالك من hq.sqlite لقاعدة السيرفر (MySQL) مرة واحدة، ومقارنة عدد الصفوف */
class HqImportSqliteCommand extends Command
{
    protected $signature = 'hq:import-sqlite {path : مسار hq.sqlite} {--force : امسح الجداول اللي فيها داتا قبل النقل}';
    protected $description = 'Copy HQ/Cloud data from an SQLite file into the current database';

    public function handle(): int
    {
        $src = new \PDO('sqlite:' . $this->argument('path'), null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        $tables = $src->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT IN ('migrations','sqlite_sequence') ORDER BY name")->fetchAll(\PDO::FETCH_COLUMN);
        $todo = array_filter($tables, fn ($t) => Schema::hasTable($t) && $src->query("SELECT COUNT(*) FROM \"$t\"")->fetchColumn() > 0);
        $busy = array_filter($todo, fn ($t) => DB::table($t)->exists());
        if ($busy && !$this->option('force')) {
            $this->error('جداول فيها داتا بالفعل: ' . implode(', ', $busy) . ' (استخدم --force لمسحها)');
            return 1;
        }
        Schema::disableForeignKeyConstraints();
        $ok = true;
        foreach ($todo as $t) {
            DB::table($t)->delete();
            $cols = Schema::getColumnListing($t);
            $stmt = $src->query("SELECT * FROM \"$t\"");
            $batch = [];
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $batch[] = array_intersect_key($row, array_flip($cols));
                if (count($batch) === 500) { DB::table($t)->insert($batch); $batch = []; }
            }
            $batch && DB::table($t)->insert($batch);
            $a = (int) $src->query("SELECT COUNT(*) FROM \"$t\"")->fetchColumn();
            $b = DB::table($t)->count();
            $ok = $ok && $a === $b;
            $this->line(sprintf('%-22s %6d → %6d %s', $t, $a, $b, $a === $b ? '✓' : '✗'));
        }
        Schema::enableForeignKeyConstraints();
        $ok ? $this->info('النقل تم والأعداد مطابقة.') : $this->error('فيه جداول الأعداد فيها مش مطابقة.');

        return $ok ? 0 : 1;
    }
}
