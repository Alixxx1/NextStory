<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * نقل متجر إلكتروني (صوره ووصفه وأقسامه) من جهاز لجهاز — للمالك بس من سطر الأوامر:
 *   php artisan web:transfer pack <dir> <uuid>... [--items]   (--items: أصناف cloud_items كمان، للمكتبة اللي مالهاش فرع)
 *   php artisan web:transfer unpack <dir> [--slug=uuid=slug] [--into=uuid=uuid-تاني]  (--into: لفرع تاني بنفس الأصناف، الربط بالباركود ثم الاسم)
 * الاستيراد ما بيلمسش أصناف فرع حقيقي، وصورة الصنف بتتحط بس لو نفس الرقم ونفس الاسم موجود في الفرع.
 */
class WebTransferCommand extends Command
{
    protected $signature = 'web:transfer {action : pack|unpack} {dir} {uuid?*} {--items} {--slug=*} {--into=*}';
    protected $description = 'نقل صور ووصف وأقسام متجر إلكتروني بين سيرفرين';

    public function handle(): int
    {
        $dir = rtrim($this->argument('dir'), '/\\');
        return $this->argument('action') === 'pack' ? $this->pack($dir) : $this->unpack($dir);
    }

    private function pack(string $dir): int
    {
        $out = [];
        foreach ($this->argument('uuid') as $u) {
            $out[$u] = ['shop' => DB::table('web_shops')->where('store_uuid', $u)->first(), 'cats' => DB::table('web_categories')->where('store_uuid', $u)->get(),
                'items' => DB::table('web_items')->where('store_uuid', $u)->get(), 'names' => DB::table('cloud_items')->where('store_uuid', $u)->pluck('name', 'local_id'), 'codes' => DB::table('cloud_items')->where('store_uuid', $u)->pluck('barcode', 'local_id'),
                'cloud' => $this->option('items') ? DB::table('cloud_items')->where('store_uuid', $u)->get() : []];
            if (is_dir($src = storage_path("app/public/web/$u"))) File::copyDirectory($src, "$dir/files/web/$u");
            $this->info("$u: " . count($out[$u]['items']) . ' صنف، ' . count($out[$u]['cats']) . ' قسم');
        }
        File::ensureDirectoryExists($dir);
        File::put("$dir/data.json", json_encode($out, JSON_UNESCAPED_UNICODE));
        return 0;
    }

    private function unpack(string $dir): int
    {
        $data = json_decode((string) File::get("$dir/data.json"), true) ?: [];
        $slugs = collect($this->option('slug'))->mapWithKeys(fn ($s) => [explode('=', $s, 2)[0] => explode('=', $s, 2)[1] ?? null]);
        $norm = fn ($s) => str_replace(' ', '', \App\Support\WebShop::norm((string) $s));
        $into = collect($this->option('into'))->mapWithKeys(fn ($s) => [explode('=', $s, 2)[0] => explode('=', $s, 2)[1] ?? null]);
        foreach ($data as $from => $d) {
            if ($u = $into[$from] ?? null) { $this->remap($from, $u, $d, $dir, $norm); continue; }
            $u = $from;
            $branch = DB::table('hq_stores')->where('store_uuid', $u)->exists();
            DB::transaction(function () use ($u, $d, $branch, $slugs, $norm) {
                if ($d['cloud'] && (!$branch || !DB::table('cloud_items')->where('store_uuid', $u)->exists())) foreach ($d['cloud'] as $c) {
                    unset($c['id']);
                    DB::table('cloud_items')->updateOrInsert(['store_uuid' => $u, 'local_id' => $c['local_id']], $c);
                }
                if ($d['shop'] && !DB::table('web_shops')->where('store_uuid', $u)->exists()) {
                    $s = $d['shop']; unset($s['id']);
                    $s['slug'] = $slugs[$u] ?? $s['slug'];
                    if (DB::table('web_shops')->where('slug', $s['slug'])->exists()) $s['slug'] .= '-' . random_int(100, 999);
                    $s['active'] = $branch ? $s['active'] : false; // المكتبة ما تتفتحش للناس
                    DB::table('web_shops')->insert($s);
                }
                foreach ($d['cats'] as $c) { unset($c['id']); DB::table('web_categories')->updateOrInsert(['store_uuid' => $u, 'name' => $c['name']], $c); }
                $here = DB::table('cloud_items')->where('store_uuid', $u)->pluck('name', 'local_id');
                $ok = $skip = 0;
                foreach ($d['items'] as $w) {
                    $name = $d['names'][$w['local_id']] ?? null;
                    if (!isset($here[$w['local_id']]) || $norm($here[$w['local_id']]) !== $norm($name)) { $skip++; continue; } // الرقم ده في الفرع صنف تاني
                    unset($w['id']);
                    DB::table('web_items')->updateOrInsert(['store_uuid' => $u, 'local_id' => $w['local_id']], $w);
                    $ok++;
                }
                $this->info("$u: $ok صنف اتنقل" . ($skip ? "، $skip اتساب (مش نفس الصنف في الفرع)" : '') . '، ' . count($d['cats']) . ' قسم');
            });
            if (is_dir($src = "$dir/files/web/$u")) File::copyDirectory($src, storage_path("app/public/web/$u"));
        }
        return 0;
    }

    /** صور ووصف أصناف فرع لفرع تاني بنفس الأصناف بأرقام مختلفة: الباركود (من غير أصفار) ثم الاسم، والموجود عنده صورة ما يتلمسش */
    private function remap(string $from, string $to, array $d, string $dir, \Closure $norm): void
    {
        $key = fn ($b) => ltrim(preg_replace('/\s+/', '', (string) $b), '0');
        $byBc = $byName = [];
        foreach (DB::table('cloud_items')->where('store_uuid', $to)->get(['local_id', 'name', 'barcode']) as $i) {
            if (($k = $key($i->barcode)) !== '') $byBc[$k] ??= $i->local_id;
            $byName[$norm($i->name)] ??= $i->local_id;
        }
        $has = DB::table('web_items')->where('store_uuid', $to)->whereNotNull('image')->pluck('local_id')->flip();
        $ok = $skip = 0;
        foreach ($d['items'] as $w) {
            $id = (($k = $key($d['codes'][$w['local_id']] ?? '')) !== '' ? $byBc[$k] ?? null : null) ?? $byName[$norm($d['names'][$w['local_id']] ?? '')] ?? null;
            if (!$id || isset($has[$id]) || !$w['image'] || !is_file($f = "$dir/files/" . $w['image'])) { $skip++; continue; }
            File::ensureDirectoryExists(storage_path("app/public/web/$to/p"));
            File::copy($f, storage_path('app/public/' . ($img = "web/$to/p/$id." . (pathinfo($f, PATHINFO_EXTENSION) ?: 'jpg'))));
            DB::table('web_items')->updateOrInsert(['store_uuid' => $to, 'local_id' => $id], ['image' => $img, 'description' => $w['description'], 'badge' => $w['badge'] ?? null,
                'featured' => $w['featured'] ?? false, 'picked' => true, 'published' => $w['published'] ?? null, 'updated_at' => now(), 'created_at' => now()]);
            $has[$id] = true; $ok++;
        }
        $this->info("$from ← $to: $ok صنف اتربط بصورته، $skip اتساب (مش لاقي نفس الصنف أو عنده صورة)");
    }
}
