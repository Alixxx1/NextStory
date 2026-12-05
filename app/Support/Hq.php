<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** منطق لوحة المالك: الخطط والمتاجر وتوليد أكواد التفعيل. */
class Hq
{
    private const DEFAULT_PLANS = [
        ['trial', 'تجريبي 10 أيام', 10, 0, 'local_pos'], ['monthly', 'شهري', 30, 300, 'local_pos'],
        ['yearly', 'سنوي', 365, 3000, 'local_pos'], ['lifetime', 'مدى الحياة', null, 8000, 'local_pos'], ['cloud_pro', 'Cloud Pro (شهري)', 30, 1000, 'cloud_pro'],
    ];

    public static function seed(): void
    {
        if (!DB::table('hq_plans')->exists()) {
            foreach (self::DEFAULT_PLANS as [$k, $n, $d, $p, $t]) {
                DB::table('hq_plans')->insert(['key' => $k, 'name' => $n, 'days' => $d, 'price' => $p, 'tier' => $t, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        if (!DB::table('hq_admins')->exists()) {
            DB::table('hq_admins')->insert(['email' => config('license.admin_email'), 'username' => config('license.admin_username'),
                'password' => Hash::make(config('license.admin_password')), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /** مدة الخطة بالأيام (من الجدول، مع الأساس الثابت للخطط القياسية) */
    private static function days(string $plan): ?int
    {
        return array_key_exists($plan, License::DAYS) ? License::DAYS[$plan] : DB::table('hq_plans')->where('key', $plan)->value('days');
    }

    /** تمديد من تاريخ الانتهاء الحالي لو لسه ساري، وإلا من الآن. null = بلا انتهاء */
    public static function expiry(string $plan, $current = null)
    {
        $d = self::days($plan);
        if ($d === null) {
            return null;
        }
        $from = $current && strtotime($current) > time() ? strtotime($current) : time();
        return date('Y-m-d H:i:s', $from + $d * 86400);
    }

    /** اشتراك إضافي (cloud / website) ساري: مفعّل ولسه ما خلصش. خلصانه بيوقفه هو بس، مش البرنامج */
    public static function addon(object $s, string $k): bool
    {
        $on = $k === 'cloud' ? ($s->tier ?? '') === 'cloud_pro' : (bool) ($s->website ?? false);
        $until = $s->{$k . '_until'} ?? null;
        return $on && ($s->status ?? '') !== 'suspended' && (!$until || strtotime($until) > time());
    }

    public static function payload(object $s): array
    {
        $cloud = self::addon($s, 'cloud');
        return ['v' => 1, 'role' => 'main', 'fp' => $s->fingerprint, 'plan' => $s->plan, 'tier' => $cloud ? 'cloud_pro' : 'local_pos', 'website' => self::addon($s, 'website'),
            'status' => $s->status === 'suspended' ? 'suspended' : 'active',
            'expires_at' => $s->expires_at ? strtotime($s->expires_at) : null, 'store_name' => $s->name, 'owner' => $s->owner, 'phone' => $s->phone, 'address' => $s->address, 'store_uuid' => $s->store_uuid,
            'sync_token' => $cloud ? $s->sync_api_token : null, 'api_token' => $s->api_token, 'issued_at' => time()];
    }

    public static function code(object $s): string
    {
        return License::sign(self::payload($s));
    }

    /** ترخيص جهاز تابع: مربوط ببصمته وبالجهاز الرئيسي للفرع (parent_fp)، وله مدته لوحده */
    public static function deviceCode(object $d, object $s): string
    {
        return License::sign(['v' => 1, 'role' => 'client', 'fp' => $d->fingerprint, 'plan' => $d->plan, 'tier' => $s->tier,
            'status' => $d->status === 'active' && $s->status !== 'suspended' ? 'active' : 'suspended', 'expires_at' => $d->expires_at ? strtotime($d->expires_at) : null,
            'store_name' => $s->name, 'store_uuid' => $s->store_uuid, 'parent_fp' => $s->fingerprint, 'issued_at' => time()]);
    }

    /**
     * كود الترخيص لبصمة متسجلة. جهاز متسجل تابع وشغال رئيسي بياخد ترخيص تابع (فيطلب يتربط بالرئيسي)،
     * إلا لو صاحب المحل طلب صراحة يبقى هو الرئيسي ($swap بباسورد المدير): ياخد مكان الرئيسي والقديم يبقى تابع بمدته.
     */
    public static function codeFor(string $fp, string $as = 'main', bool $swap = false): ?string
    {
        $s = DB::table('hq_stores')->where('fingerprint', $fp)->first();
        if ($s) {
            return $as === 'main' && $s->status === 'active' ? self::code($s) : null;
        }
        $d = DB::table('hq_devices')->where('fingerprint', $fp)->whereNotNull('plan')->first();
        $s = $d ? self::store($d->store_id) : null;
        if (!$s) {
            return null;
        }
        if ($as === 'client' || !$swap) {
            return self::deviceCode($d, $s);
        }
        if ($d->status !== 'active') {
            return null;
        }
        DB::transaction(function () use ($d, $s, $fp) {
            DB::table('hq_devices')->where('id', $d->id)->delete();
            DB::table('hq_devices')->updateOrInsert(['store_id' => $s->id, 'device_key' => 'fp:' . $s->fingerprint], ['role' => 'client', 'name' => 'الرئيسي السابق', 'fingerprint' => $s->fingerprint,
                'plan' => $s->plan, 'expires_at' => $s->expires_at, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('hq_stores')->where('id', $s->id)->update(['fingerprint' => $fp, 'plan' => $d->plan, 'expires_at' => $d->expires_at, 'updated_at' => now()]);
        });
        return self::code(self::store($s->id));
    }

    /** التاجر اللي غالباً صاحب الطلب (نفس رقم التليفون) */
    public static function guessMerchant(?string $phone): ?int
    {
        $p = preg_replace('/\D/', '', (string) $phone);
        $id = $p === '' ? null : DB::table('hq_merchants')->get(['id', 'phone'])->first(fn ($m) => preg_replace('/\D/', '', (string) $m->phone) === $p)?->id;
        return $id ? (int) $id : null;
    }

    /** نبضة الجهاز الرئيسي: الإصدار + الأجهزة التابعة المتوصلة بيه على الشبكة */
    public static function touchDevices(object $s, ?string $version, array $clients, ?string $ip): void
    {
        $now = now();
        DB::table('hq_stores')->where('id', $s->id)->update(['last_seen_at' => $now, 'app_version' => $version ? substr($version, 0, 20) : $s->app_version]);
        $rows = [['store_id' => $s->id, 'device_key' => 'master', 'role' => 'master', 'name' => 'الجهاز الرئيسي', 'ip' => $ip, 'version' => $version, 'last_seen_at' => $now]];
        foreach (array_slice($clients, 0, 30) as $c) {
            if (!empty($c['ip'])) {
                $rows[] = ['store_id' => $s->id, 'device_key' => !empty($c['fp']) ? 'fp:' . substr((string) $c['fp'], 0, 64) : substr('lan:' . $c['ip'], 0, 80), 'role' => 'client', 'name' => substr((string) ($c['user'] ?? ''), 0, 150) ?: 'كاشير تابع',
                    'ip' => substr((string) $c['ip'], 0, 45), 'version' => $version, 'last_seen_at' => date('Y-m-d H:i:s', (int) ($c['at'] ?? time()))];
            }
        }
        DB::table('hq_devices')->upsert(array_map(fn ($x) => $x + ['created_at' => $now, 'updated_at' => $now], $rows), ['store_id', 'device_key'], ['role', 'name', 'ip', 'version', 'last_seen_at', 'updated_at']);
    }

    public static function store(int $id): ?object
    {
        return DB::table('hq_stores')->find($id);
    }

    /** إنشاء/تحديث متجر وفق الطلب أو يدوياً، ويولّد التوكنات حسب الباقة */
    public static function upsertStore(array $d, string $plan, string $tier): object
    {
        $row = DB::table('hq_stores')->where('fingerprint', $d['fingerprint'])->first();
        $exp = self::expiry($plan, $row?->expires_at);
        $vals = ['name' => $d['store_name'], 'owner' => $d['owner'] ?? null, 'phone' => $d['phone'] ?? null, 'address' => $d['address'] ?? null,
            'plan' => $plan, 'tier' => $tier, 'expires_at' => $exp, 'status' => 'active', 'updated_at' => now()]
            + array_filter(['merchant_id' => $d['merchant_id'] ?? null, 'branch_name' => $d['branch_name'] ?? null]);
        if ($tier === 'cloud_pro' && ($row?->tier ?? '') !== 'cloud_pro') {
            $vals['cloud_until'] = self::expiry('monthly');
        }
        $row ? DB::table('hq_stores')->where('id', $row->id)->update($vals)
            : DB::table('hq_stores')->insert($vals + ['fingerprint' => $d['fingerprint'], 'api_token' => Str::random(48), 'created_at' => now()]);
        return self::ensureCloud(DB::table('hq_stores')->where('fingerprint', $d['fingerprint'])->first());
    }

    public static function ensureCloud(object $s): object
    {
        if ($s->tier === 'cloud_pro' && !$s->store_uuid) {
            DB::table('hq_stores')->where('id', $s->id)->update(['store_uuid' => (string) Str::uuid(), 'sync_api_token' => Str::random(60)]);
        }
        if (!$s->api_token) {
            DB::table('hq_stores')->where('id', $s->id)->update(['api_token' => Str::random(48)]);
        }
        return DB::table('hq_stores')->find($s->id);
    }

    /** الموافقة على طلب: الفرع بيتسجل تحت تاجر موجود ($merchantId) أو تاجر جديد باسم صاحب الطلب */
    public static function approve(int $requestId, string $plan, string $tier, ?int $merchantId = null, ?string $branch = null, ?int $attachTo = null): ?object
    {
        $r = DB::table('hq_requests')->find($requestId);
        if (!$r || $r->status !== 'pending') {
            return null;
        }
        if (($r->role ?? 'main') === 'client' || $attachTo) { // جهاز كاشير تابع لفرع موجود (طلب من الرئيسي، أو جهاز جديد المالك اختار يربطه)
            $s = $attachTo ? self::store($attachTo) : DB::table('hq_stores')->where('fingerprint', $r->parent_fp)->first();
            if (!$s) {
                return null;
            }
            DB::table('hq_devices')->updateOrInsert(['store_id' => $s->id, 'device_key' => 'fp:' . $r->fingerprint], ['role' => 'client', 'name' => $r->owner ?: 'كاشير تابع',
                'fingerprint' => $r->fingerprint, 'plan' => $plan, 'expires_at' => self::expiry($plan), 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('hq_requests')->where('id', $requestId)->update(['status' => 'approved', 'updated_at' => now()]);
            return $s;
        }
        $merchantId = $merchantId && DB::table('hq_merchants')->where('id', $merchantId)->exists() ? $merchantId
            : DB::table('hq_merchants')->insertGetId(['name' => $r->owner ?: $r->store_name, 'phone' => $r->phone, 'created_at' => now(), 'updated_at' => now()]);
        $s = self::upsertStore(['store_name' => $r->store_name, 'owner' => $r->owner, 'phone' => $r->phone, 'address' => $r->address, 'fingerprint' => $r->fingerprint,
            'merchant_id' => $merchantId, 'branch_name' => trim((string) $branch) ?: $r->store_name], $plan, $tier);
        DB::table('hq_requests')->where('id', $requestId)->update(['status' => 'approved', 'updated_at' => now()]);
        return $s;
    }
}
