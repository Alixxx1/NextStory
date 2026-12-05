<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/** صور مرشحة لأصناف الموقع: مكتبتنا بالباركود ← Open Food Facts ← بحث صور Serper، والمالك بيختار */
class WebAi
{
    private const MAX = 6, UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124 Safari/537.36';

    public static function key(?string $b): string
    {
        return ltrim(preg_replace('/\s+/', '', (string) $b), '0');
    }

    /**
     * ربط تلقائي بالمكتبة: كل صنف مختار من غير صورة ولا وصف ← لو موجود في أي متجر تاني بصورته (نفس الباركود من غير أصفار، أو نفس الاسم بعد توحيد الحروف والمسافات)
     * بتتنسخ صورته ووصفه وشارته. بيرجّع عدد اللي اتربط.
     */
    public static function link(object $shop, array $ids): int
    {
        $uuid = $shop->store_uuid;
        $need = DB::table('cloud_items as i')->leftJoin('web_items as w', fn ($j) => $j->on('w.store_uuid', '=', 'i.store_uuid')->on('w.local_id', '=', 'i.local_id'))
            ->where('i.store_uuid', $uuid)->whereIn('i.local_id', $ids)->whereNull('w.image')->where(fn ($q) => $q->whereNull('w.description')->orWhere('w.description', ''))
            ->get(['i.local_id', 'i.name', 'i.barcode']);
        if ($need->isEmpty()) return 0;
        $byBc = $byName = [];
        DB::table('web_items as w')->join('cloud_items as c', fn ($j) => $j->on('c.store_uuid', '=', 'w.store_uuid')->on('c.local_id', '=', 'w.local_id'))
            ->where('w.store_uuid', '!=', $uuid)->whereNotNull('w.image')->orderByDesc('w.updated_at')
            ->get(['w.image', 'w.description', 'w.badge', 'c.barcode', 'c.name'])->each(function ($r) use (&$byBc, &$byName) {
                ($k = self::key($r->barcode)) !== '' && $byBc[$k] ??= $r; // أكواد المحل القصيرة (000149) هي هي في الفرع
                $byName[str_replace(' ', '', WebShop::norm($r->name))] ??= $r;
            });
        $disk = Storage::disk('public'); $n = 0;
        foreach ($need as $i) {
            $src = (($k = self::key($i->barcode)) !== '' ? $byBc[$k] ?? null : null) ?? $byName[str_replace(' ', '', WebShop::norm($i->name))] ?? null;
            if (!$src || !$disk->exists($src->image)) continue;
            $img = "web/$uuid/p/{$i->local_id}." . (pathinfo($src->image, PATHINFO_EXTENSION) ?: 'jpg');
            $disk->delete($img); $disk->copy($src->image, $img);
            DB::table('web_items')->updateOrInsert(['store_uuid' => $uuid, 'local_id' => $i->local_id],
                ['image' => $img, 'description' => $src->description, 'badge' => $src->badge, 'picked' => true, 'updated_at' => now(), 'created_at' => now()]);
            $n++;
        }
        return $n;
    }

    /** أقسام الموقع من متجر تاني (المكتبة): كل صنف على الموقع مالوش قسم موقع بياخد قسم نفس الصنف هناك (باركود ثم اسم). قسم الفرع ما بيتلمسش */
    public static function categorize(object $shop, object $src): int
    {
        $byBc = $byName = [];
        DB::table('cloud_items as i')->leftJoin('web_items as w', fn ($j) => $j->on('w.store_uuid', '=', 'i.store_uuid')->on('w.local_id', '=', 'i.local_id'))
            ->where('i.store_uuid', $src->store_uuid)->get(['i.name', 'i.barcode', DB::raw(WebShop::CAT . ' as cat')])->each(function ($r) use (&$byBc, &$byName) {
                if (!$r->cat) return;
                ($k = self::key($r->barcode)) !== '' && $byBc[$k] ??= $r->cat;
                $byName[str_replace(' ', '', WebShop::norm($r->name))] ??= $r->cat;
            });
        $n = 0;
        foreach (DB::table('web_items as w')->join('cloud_items as i', fn ($j) => $j->on('i.store_uuid', '=', 'w.store_uuid')->on('i.local_id', '=', 'w.local_id'))
            ->where('w.store_uuid', $shop->store_uuid)->where(fn ($q) => $q->whereNull('w.category')->orWhere('w.category', ''))->get(['w.id', 'i.name', 'i.barcode']) as $i) {
            $cat = (($k = self::key($i->barcode)) !== '' ? $byBc[$k] ?? null : null) ?? $byName[str_replace(' ', '', WebShop::norm($i->name))] ?? null;
            if ($cat) { DB::table('web_items')->where('id', $i->id)->update(['category' => mb_substr($cat, 0, 120)]); $n++; }
        }
        return $n;
    }

    /** المرشحين: [src, title, path|url] */
    private static function sources(object $i, string $uuid, int &$searches): array
    {
        $out = [];
        if (strlen($k = self::key($i->barcode)) >= 6) {
            DB::table('web_items as w')->join('cloud_items as c', fn ($j) => $j->on('c.store_uuid', '=', 'w.store_uuid')->on('c.local_id', '=', 'w.local_id'))
                ->whereNotNull('w.image')->where('c.barcode', 'like', '%' . $k)->where(fn ($q) => $q->where('w.store_uuid', '!=', $uuid)->orWhere('w.local_id', '!=', $i->local_id))
                ->limit(20)->get(['w.image', 'c.barcode', 'c.name'])->filter(fn ($r) => self::key($r->barcode) === $k)->unique('image')->take(2)
                ->each(function ($r) use (&$out) { $out[] = ['src' => 'مكتبتنا', 'title' => $r->name, 'path' => $r->image]; });
            if (strlen($k) >= 8) {
                $p = rescue(fn () => Http::timeout(6)->withHeaders(['User-Agent' => 'NextStore/1.0'])->get("https://world.openfoodfacts.org/api/v2/product/" . preg_replace('/\D/', '', $i->barcode) . '.json', ['fields' => 'image_front_url,product_name'])->json('product'), null, false);
                if (!empty($p['image_front_url'])) $out[] = ['src' => 'Open Food Facts', 'title' => $p['product_name'] ?? '', 'url' => $p['image_front_url']];
            }
        }
        if (($key = config('license.serper_key')) && count($out) < self::MAX) {
            $searches++;
            $r = rescue(fn () => Http::timeout(12)->withHeaders(['X-API-KEY' => $key])->post('https://google.serper.dev/images', ['q' => $i->name, 'gl' => 'eg', 'hl' => 'ar', 'num' => 10])->json('images'), [], false);
            foreach ((array) $r as $x) if (!empty($x['imageUrl'])) $out[] = ['src' => $x['source'] ?? $x['domain'] ?? 'بحث', 'title' => $x['title'] ?? '', 'url' => $x['imageUrl'], 'alt' => $x['thumbnailUrl'] ?? null];
        }
        return $out;
    }

    /** بينزّل كل الصور مرة واحدة بالتوازي (ولو الأصلية فشلت الصورة المصغّرة) ← [index => bytes] */
    private static function download(array $list): array
    {
        $raw = [];
        foreach ($list as $k => $c) if (isset($c['path'])) $raw[$k] = rescue(fn () => Storage::disk('public')->get($c['path']), null, false);
        foreach (['url', 'alt'] as $f) {
            $want = array_filter($list, fn ($c, $k) => empty($raw[$k]) && !empty($c[$f]), ARRAY_FILTER_USE_BOTH);
            if (!$want) continue;
            $res = Http::pool(fn ($p) => array_map(fn ($k) => $p->as((string) $k)->timeout(7)->withHeaders(['User-Agent' => self::UA])->get($list[$k][$f]), array_keys($want)));
            foreach ($res as $k => $r) if ($r instanceof \Illuminate\Http\Client\Response && $r->ok() && strlen($r->body()) < 6_000_000) $raw[$k] = $r->body();
        }
        return array_filter($raw);
    }

    /** بيحفظ الصورة نسختين: c (لحد 1000px للموقع) وt (384px للعرض) */
    private static function store(string $raw, string $dir, int $n): bool
    {
        $img = @imagecreatefromstring($raw);
        if (!$img || min(imagesx($img), imagesy($img)) < 120) return false;
        foreach (['c' => 1000, 't' => 384] as $p => $max) {
            $s = min(1, $max / max(imagesx($img), imagesy($img)));
            $o = imagecreatetruecolor($w = (int) round(imagesx($img) * $s), $h = (int) round(imagesy($img) * $s));
            imagefill($o, 0, 0, imagecolorallocate($o, 255, 255, 255));
            imagecopyresampled($o, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));
            ob_start(); imagejpeg($o, null, 86); Storage::disk('public')->put("$dir/$p$n.jpg", ob_get_clean());
        }
        return true;
    }

    public static function suggest(object $shop, int $id, bool $auto): array
    {
        $i = DB::table('cloud_items')->where('store_uuid', $shop->store_uuid)->where('local_id', $id)->first() ?? abort(404);
        $dir = "web-ai/{$shop->store_uuid}/$id";
        Storage::disk('public')->deleteDirectory($dir);
        $searches = 0; $cands = [];
        $list = array_slice(self::sources($i, $shop->store_uuid, $searches), 0, 12);
        $raw = self::download($list);
        foreach (array_keys($list) as $k) { // بنفس الترتيب: مكتبتنا الأول
            if (count($cands) < self::MAX && !empty($raw[$k]) && self::store($raw[$k], $dir, count($cands))) $cands[] = ['src' => $list[$k]['src'], 'title' => mb_substr((string) $list[$k]['title'], 0, 120)];
        }
        $best = ($cands[0]['src'] ?? null) === 'مكتبتنا' ? 0 : -1; // نفس الباركود = نفس الصنف
        $row = ['candidates' => json_encode($cands, JSON_UNESCAPED_UNICODE), 'best' => $best, 'ok' => $best === 0, 'updated_at' => now()];
        $old = DB::table('web_ai')->where('store_uuid', $shop->store_uuid)->where('local_id', $id)->first();
        $old ? DB::table('web_ai')->where('id', $old->id)->update($row + ['searches' => $old->searches + $searches])
            : DB::table('web_ai')->insert($row + ['store_uuid' => $shop->store_uuid, 'local_id' => $id, 'searches' => $searches, 'created_at' => now()]);
        $applied = $auto && $best === 0 ? self::choose($shop, $id, 0) : null;
        return self::view($shop->store_uuid, $id) + ['applied' => $applied];
    }

    /** الصورة المرشحة رقم n تبقى صورة الصنف */
    public static function choose(object $shop, int $id, int $n): ?string
    {
        $src = "web-ai/{$shop->store_uuid}/$id/c$n.jpg";
        if (!Storage::disk('public')->exists($src)) return null;
        $w = DB::table('web_items')->where('store_uuid', $shop->store_uuid)->where('local_id', $id)->first();
        $path = "web/{$shop->store_uuid}/p/$id-" . substr(md5_file(Storage::disk('public')->path($src)), 0, 8) . '.jpg';
        Storage::disk('public')->copy($src, $path);
        if ($w?->image && $w->image !== $path) Storage::disk('public')->delete($w->image);
        $set = ['image' => $path, 'updated_at' => now()];
        $w ? DB::table('web_items')->where('id', $w->id)->update($set) : DB::table('web_items')->insert($set + ['store_uuid' => $shop->store_uuid, 'local_id' => $id, 'created_at' => now()]);
        return '/storage/' . $path;
    }

    public static function view(string $uuid, int $id): array
    {
        $a = DB::table('web_ai')->where('store_uuid', $uuid)->where('local_id', $id)->first();
        if (!$a) return [];
        $v = substr(md5((string) $a->updated_at), 0, 6);
        return ['ai' => ['cands' => array_map(fn ($c, $n) => $c + ['url' => "/storage/web-ai/$uuid/$id/t$n.jpg?v=$v"], $c = json_decode($a->candidates ?: '[]', true), array_keys($c)),
            'best' => (int) $a->best]];
    }

    /** بحث الصور: أول 2500 مجاناً وبعدها حوالي 1$ لكل 1000 */
    public static function usage(string $uuid): array
    {
        $u = DB::table('web_ai')->where('store_uuid', $uuid)->selectRaw('count(*) n, coalesce(sum(searches),0) s')->first();
        return ['items' => (int) $u->n, 'searches' => (int) $u->s, 'search' => (bool) config('license.serper_key')];
    }
}
