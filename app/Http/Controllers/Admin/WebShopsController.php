<?php

namespace App\Http\Controllers\Admin;

use App\Support\Hq;
use App\Support\WebAi;
use App\Support\WebShop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** لوحة المالك ← المتاجر الإلكترونية: كل فرع مفعّل له الموقع بعنوانه ورابطه وأرقامه (أصناف/طلبات/زيارات/مساحة) وحالته، ونسخ شكل متجر لمتجر */
class WebShopsController extends HqPortalController
{
    public function index()
    {
        DB::table('hq_stores')->where('website', true)->whereNotIn('store_uuid', DB::table('web_shops')->select('store_uuid'))->orWhere(fn ($q) => $q->where('website', true)->whereNull('store_uuid'))
            ->get()->each(fn ($s) => WebShop::provision($s));
        $hq = DB::table('hq_stores')->whereNotNull('store_uuid')->get()->keyBy('store_uuid');
        $merchants = DB::table('hq_merchants')->pluck('name', 'id');
        $since = fn ($d) => now()->subDays($d)->format('Y-m-d H:i:s');
        $orders = DB::table('web_orders')->where('created_at', '>=', $since(30))->where('status', '!=', 'cancelled')->groupBy('store_uuid')
            ->selectRaw('store_uuid, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as today, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as week, COUNT(*) as month, SUM(total) as sales',
                [now()->startOfDay()->format('Y-m-d H:i:s'), $since(7)])->get()->keyBy('store_uuid');
        $last = DB::table('web_orders')->groupBy('store_uuid')->selectRaw('store_uuid, MAX(created_at) as at')->pluck('at', 'store_uuid');
        $visits = DB::table('hq_traffic')->where('who', 'like', 'w%')->where('hour', '>=', $since(7))->where('path', 'not like', '%storage%')->groupBy('who')
            ->selectRaw('who, SUM(CASE WHEN hour >= ? THEN hits ELSE 0 END) as day, SUM(hits) as week, MAX(hour) as last', [$since(1)])->get()->keyBy('who');
        $items = DB::table('cloud_items')->groupBy('store_uuid')->selectRaw('store_uuid, COUNT(*) as n')->pluck('n', 'store_uuid');
        $web = DB::table('web_items')->groupBy('store_uuid')->selectRaw('store_uuid, SUM(CASE WHEN image IS NOT NULL THEN 1 ELSE 0 END) as pics, SUM(CASE WHEN published = 1 THEN 1 ELSE 0 END) as pub')->get()->keyBy('store_uuid');
        $rows = DB::table('web_shops')->orderByDesc('id')->get()->map(function ($s) use ($hq, $merchants, $orders, $last, $visits, $items, $web) {
            $h = $hq[$s->store_uuid] ?? null;
            $o = $orders[$s->store_uuid] ?? null; $v = $visits['w' . $s->id] ?? null;
            $live = config('license.store_enabled') && $s->active && $h && Hq::addon($h, 'website');
            $state = !$h ? 'lib' : (!Hq::addon($h, 'website') ? 'off' : (!$s->active ? 'closed' : (!$live ? 'soon' : (($o->week ?? 0) || ($v->week ?? 0) > 20 ? 'on' : 'idle'))));
            return (object) ['s' => $s, 'hq' => $h, 'merchant' => $h ? ($merchants[$h->merchant_id] ?? null) : null, 'state' => $state, 'url' => WebShop::url($s),
                'preview' => WebShop::url($s, '/?preview=' . WebShop::previewKey($s->slug)), 'today' => (int) ($o->today ?? 0), 'week' => (int) ($o->week ?? 0), 'month' => (int) ($o->month ?? 0),
                'sales' => (float) ($o->sales ?? 0), 'last_order' => $last[$s->store_uuid] ?? null, 'v_day' => (int) ($v->day ?? 0), 'v_week' => (int) ($v->week ?? 0),
                'items' => (int) ($items[$s->store_uuid] ?? 0), 'on_site' => WebShop::items($s)->count(), 'pics' => (int) ($web[$s->store_uuid]->pics ?? 0), 'mb' => self::size($s->store_uuid),
                'cloud' => $h && Hq::addon($h, 'cloud')];
        });
        return $this->page('shops', ['shops' => $rows, 'domain' => config('license.store_domain'), 'storeOn' => (bool) config('license.store_enabled')]);
    }

    public function action(Request $r, int $id)
    {
        $s = DB::table('web_shops')->find($id) ?? abort(404);
        $do = $r->validate(['do' => 'required|in:slug,active,copy'])['do'];
        if ($do === 'slug') {
            $slug = strtolower(trim((string) $r->input('slug')));
            if ($e = WebShop::slugError($slug, $s->id)) return back()->with('err', $e);
            DB::table('web_shops')->where('id', $id)->update(['slug' => $slug, 'updated_at' => now()]);
            return back()->with('ok', "عنوان المتجر بقى $slug." . config('license.store_domain') . ' (الرابط القديم بطّل يفتح).');
        }
        if ($do === 'active') {
            DB::table('web_shops')->where('id', $id)->update(['active' => !$s->active, 'updated_at' => now()]);
            return back()->with('ok', $s->active ? 'المتجر اتقفل (بيظهر "قريباً").' : 'المتجر اتفتح.');
        }
        if (!DB::table('hq_stores')->where('store_uuid', $s->store_uuid)->exists()) return back()->with('err', 'ده متجر مكتبة صور: بيتنسخ منه بس، مش ليه.');
        $src = DB::table('web_shops')->find((int) $r->input('from'));
        if (!$src || $src->id === $s->id) return back()->with('err', 'اختار المتجر اللي هتنسخ منه.');
        return back()->with('ok', self::copyLook($src, $s));
    }

    /** نسخ الشكل: اللوجو والإعدادات (من غير المناطق وأرقام الدفع والإيميل) والبانرات وصور الأقسام، وربط أصناف الفرع بصور ووصف المكتبة (باركود/اسم) ونشر اللي اتربط */
    public static function copyLook(object $src, object $dst): string
    {
        $disk = Storage::disk('public'); $to = 'web/' . $dst->store_uuid;
        $cp = function (?string $p, string $name) use ($disk, $to) {
            if (!$p || !$disk->exists($p)) return null;
            $disk->delete($n = "$to/$name." . (pathinfo($p, PATHINFO_EXTENSION) ?: 'jpg'));
            $disk->copy($p, $n);
            return $n;
        };
        $set = WebShop::settings($src); $old = WebShop::settings($dst);
        $set['zones'] = $old['zones']; $set['pay'] = $old['pay']; $set['email'] = $old['email']; // المناطق وأرقام الدفع والإيميل بتاعة المتجر نفسه، مش المصدر
        $set['banners'] = collect($set['banners'])->values()->map(fn ($b, $i) => ['image' => $cp($b['image'] ?? null, 'b/c' . $i)] + $b)->filter(fn ($b) => $b['image'])->values()->all();
        DB::table('web_shops')->where('id', $dst->id)->update(['logo' => $cp($src->logo, 'logo') ?? $dst->logo, 'settings' => json_encode($set, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]
            + array_filter(['phone' => $dst->phone ?: $src->phone, 'whatsapp' => $dst->whatsapp ?: $src->whatsapp, 'address' => $dst->address ?: $src->address]));
        $cats = 0;
        foreach (DB::table('web_categories')->where('store_uuid', $src->store_uuid)->get() as $c) {
            DB::table('web_categories')->updateOrInsert(['store_uuid' => $dst->store_uuid, 'name' => $c->name],
                ['image' => $cp($c->image, 'c/' . substr(md5($c->name), 0, 10)), 'sort' => $c->sort, 'hidden' => $c->hidden, 'updated_at' => now(), 'created_at' => now()]);
            $cats++;
        }
        $ids = DB::table('cloud_items')->where('store_uuid', $dst->store_uuid)->pluck('local_id')->all();
        $linked = 0;
        foreach (array_chunk($ids, 500) as $chunk) $linked += WebAi::link($dst, $chunk);
        DB::table('web_items')->where('store_uuid', $dst->store_uuid)->whereNotNull('image')->whereNull('published')->update(['published' => true]);
        $sorted = WebAi::categorize($dst, $src);
        Cache::forget('ws.size.' . $dst->store_uuid);
        return "اتنسخ الشكل من «{$src->name}»: اللوجو و" . count($set['banners']) . " بانر و$cats قسم، واتربط $linked صنف بصورته ووصفه واتنشر، و$sorted صنف اتحط في قسمه زي المكتبة.";
    }

    /** مساحة صور المتجر بالميجا (كاش ساعة) */
    private static function size(string $uuid): float
    {
        return Cache::remember('ws.size.' . $uuid, 3600, function () use ($uuid) {
            $b = 0;
            foreach (['web', 'web-ai', 'receipts'] as $d) {
                $dir = $d === 'receipts' ? storage_path("app/receipts/$uuid") : storage_path("app/public/$d/$uuid");
                if (is_dir($dir)) foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $f) $b += $f->getSize();
            }
            return round($b / 1048576, 1);
        });
    }
}
