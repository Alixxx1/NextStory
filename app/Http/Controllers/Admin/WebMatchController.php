<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\WebShop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** أداة المالك (محلية): صور ووصف أصناف متجر جاهز ← أصناف فرع حقيقي، بالباركود ثم الاسم، والمالك بيأكد سطر سطر */
class WebMatchController extends Controller
{
    private function src(): string
    {
        abort_unless(config('license.web_match'), 404);
        return (string) config('license.web_match_store');
    }

    public function page()
    {
        $src = $this->src();
        return view('hq.web-match', ['base' => url(config('license.portal')), 'stores' => DB::table('hq_stores')->whereNotNull('store_uuid')->where('store_uuid', '!=', $src)
            ->selectSub(fn ($q) => $q->from('cloud_items')->selectRaw('COUNT(*)')->whereColumn('cloud_items.store_uuid', 'hq_stores.store_uuid'), 'n')
            ->addSelect('store_uuid', 'name', 'branch_name')->get()->where('n', '>', 0)->sortByDesc('n')]);
    }

    private static function bc($b): string
    {
        return ltrim(preg_replace('/\s+/', '', (string) $b), '0');
    }

    private static function words(string $n): array
    {
        return array_values(array_unique(array_filter(preg_split('/[\s\-_\/\.,()]+/u', $n), fn ($w) => mb_strlen($w) > 1)));
    }

    public function data(Request $r)
    {
        $src = $this->src();
        $to = (string) $r->query('to');
        $dst = DB::table('cloud_items')->where('store_uuid', $to)->get(['local_id as id', 'name', 'barcode', 'unit', 'retail_price as price', 'qty']);
        $byBc = $byName = $byWord = [];
        foreach ($dst as $d) {
            $d->id = (int) $d->id;
            if ($k = self::bc($d->barcode)) $byBc[$k] ??= $d->id;
            $byName[str_replace(' ', '', $n = WebShop::norm($d->name))] ??= $d->id; // الاسم من غير مسافات
            foreach ($d->w = self::words($n) as $w) $byWord[$w][] = $d->id;
        }
        $words = $dst->pluck('w', 'id');
        $rows = DB::table('cloud_items as i')->join('web_items as w', fn ($j) => $j->on('w.store_uuid', '=', 'i.store_uuid')->on('w.local_id', '=', 'i.local_id'))
            ->where('i.store_uuid', $src)->orderBy('i.category')->orderBy('i.name')
            ->get(['i.local_id as id', 'i.name', 'i.barcode', 'i.category', 'w.image', 'w.description'])->map(function ($s) use ($byBc, $byName, $byWord, $words) {
                $s->id = (int) $s->id; $s->image = $s->image ? '/storage/' . ltrim($s->image, '/') : null;
                if (($k = self::bc($s->barcode)) && isset($byBc[$k])) { $s->to = $byBc[$k]; $s->how = 'bc'; return $s; }
                if (isset($byName[str_replace(' ', '', $n = WebShop::norm($s->name))])) { $s->to = $byName[str_replace(' ', '', $n)]; $s->how = 'name'; return $s; }
                $mine = self::words($n); $score = [];
                foreach ($mine as $w) foreach ($byWord[$w] ?? [] as $id) $score[$id] = ($score[$id] ?? 0) + 1;
                $best = null; $top = 0;
                foreach ($score as $id => $c) if (($j = $c / count(array_unique([...$mine, ...$words[$id]]))) > $top) { $top = $j; $best = $id; }
                [$s->to, $s->how, $s->score] = $top >= 0.5 ? [$best, 'guess', round($top * 100)] : [null, 'none', 0];
                return $s;
            });
        return response()->json(['rows' => $rows, 'dst' => $dst->map(fn ($d) => collect($d)->except('w')),
            'done' => DB::table('web_items')->where('store_uuid', $to)->whereNotNull('image')->pluck('local_id')->map(fn ($v) => (int) $v)]);
    }

    public function save(Request $r)
    {
        $src = $this->src();
        $d = $r->validate(['to' => 'required|string|exists:hq_stores,store_uuid', 'pairs' => 'required|array|max:5000', 'pairs.*.s' => 'required|integer', 'pairs.*.d' => 'required|integer']);
        $to = $d['to'];
        abort_if($to === $src, 422);
        $from = DB::table('web_items')->where('store_uuid', $src)->whereIn('local_id', array_column($d['pairs'], 's'))->get()->keyBy('local_id');
        $real = DB::table('cloud_items')->where('store_uuid', $to)->whereIn('local_id', array_column($d['pairs'], 'd'))->pluck('local_id')->flip();
        $disk = Storage::disk('public'); $n = 0;
        foreach ($d['pairs'] as $p) {
            if (!($w = $from[$p['s']] ?? null) || !isset($real[$p['d']])) continue;
            $img = null;
            if ($w->image && $disk->exists($w->image)) { $img = "web/$to/p/{$p['d']}." . pathinfo($w->image, PATHINFO_EXTENSION); $disk->delete($img); $disk->copy($w->image, $img); }
            DB::table('web_items')->updateOrInsert(['store_uuid' => $to, 'local_id' => $p['d']], ['image' => $img, 'description' => $w->description, 'badge' => $w->badge ?? null,
                'featured' => (bool) $w->featured, 'published' => true, 'updated_at' => now(), 'created_at' => now()]);
            $n++;
        }
        return response()->json(['ok' => true, 'saved' => $n]);
    }
}
