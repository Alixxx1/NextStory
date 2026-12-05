<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * تراخيص الأجهزة التابعة (على الجهاز الرئيسي): كل كاشير تابع ليه ترخيص موقّع ببصمته ومربوط ببصمة الرئيسي.
 * Electron التابع بيبعت بصمته في هيدر X-NS-Device، والرئيسي بيتحقق منها هنا قبل أي صفحة.
 */
class DeviceLicense
{
    public static function fp($request): ?string
    {
        $fp = strtolower((string) $request->header('X-NS-Device'));
        return preg_match('/^[a-f0-9]{64}$/', $fp) ? $fp : null;
    }

    private static function path(string $fp, string $ext = 'lic'): string
    {
        $d = storage_path('app/devices');
        is_dir($d) || @mkdir($d, 0777, true);
        return "$d/$fp.$ext";
    }

    public static function payload(string $fp): ?array
    {
        $f = self::path($fp);
        $p = is_file($f) ? License::verify((string) file_get_contents($f)) : null;
        return $p && ($p['fp'] ?? '') === $fp && ($p['role'] ?? '') === 'client' ? $p : null;
    }

    /** ok | none | other (ترخيص لفرع تاني) | suspended | expired */
    public static function state(string $fp): string
    {
        $p = self::payload($fp);
        if (!$p) return 'none';
        if (($p['parent_fp'] ?? '') !== License::fingerprint()) return 'other';
        if (($p['status'] ?? 'active') !== 'active') return 'suspended';
        return isset($p['expires_at']) && $p['expires_at'] <= time() ? 'expired' : 'ok';
    }

    public static function save(string $fp, string $code): bool
    {
        $p = License::verify($code);
        if (!$p || ($p['fp'] ?? '') !== $fp || ($p['role'] ?? '') !== 'client') return false;
        file_put_contents(self::path($fp), $code);
        @unlink(self::path($fp, 'pending'));
        return true;
    }

    /** بصمات الأجهزة التابعة المعروفة (عشان النبضة تجيب تجديدها/إيقافها) */
    public static function known(): array
    {
        $fps = array_map(fn ($f) => basename($f, '.lic'), glob(storage_path('app/devices/*.lic')) ?: []);
        foreach (Cache::get('ns.lan', []) as $d) {
            empty($d['fp']) || $fps[] = $d['fp'];
        }
        return array_values(array_unique($fps));
    }

    public static function pending(string $fp): ?array
    {
        $f = self::path($fp, 'pending');
        return is_file($f) ? License::open((string) file_get_contents($f)) : null;
    }

    private static function server(): string
    {
        return rtrim((string) config('license.server'), '/');
    }

    /** طلب تفعيل للجهاز التابع عن طريق الرئيسي (بيانات الفرع من ترخيص الرئيسي + اسم الجهاز) */
    public static function request(string $fp, string $name): array
    {
        $l = License::payload() ?? [];
        if (!self::server()) return [false, 'سيرفر التراخيص مش مضبوط على الجهاز الرئيسي.'];
        $body = ['d' => License::seal(['store_name' => $l['store_name'] ?? 'متجر', 'owner' => $name, 'phone' => $l['phone'] ?? '-', 'address' => $l['address'] ?? null,
            'fingerprint' => $fp, 'role' => 'client', 'parent_fp' => License::fingerprint()])];
        $r = null; $err = null;
        for ($i = 0; $i < 3 && !$r; $i++) { // السيرفر ورا Cloudflare ساعات بياخد وقت: 3 محاولات
            try {
                $r = Http::connectTimeout(10)->timeout(30)->post(self::server() . '/api/hq/request', $body);
            } catch (\Throwable $e) {
                $err = $e; usleep(800000);
            }
        }
        if (!$r) { // السبب الحقيقي بيوصل لوحة المالك ← أخطاء الفروع
            ErrorReport::record('server', 'طلب تفعيل جهاز تابع: ' . class_basename($err) . ': ' . $err->getMessage(), 'DeviceLicense::request');
            return [false, 'تعذر الوصول لسيرفر التراخيص من الجهاز الرئيسي (' . mb_substr($err->getMessage(), 0, 120) . '). جرّب تاني بعد شوية.'];
        }
        $d = License::open($r->json('d'));
        if (!$d) {
            ErrorReport::record('server', 'طلب تفعيل جهاز تابع رجع ' . $r->status() . ': ' . mb_substr($r->body(), 0, 300), 'DeviceLicense::request');
            return [false, 'سيرفر التراخيص رفض الطلب (' . $r->status() . ')' . ($r->json('message') ? ': ' . $r->json('message') : '') . '.'];
        }
        file_put_contents(self::path($fp, 'pending'), License::seal(['id' => $d['id'], 'name' => $name, 'at' => time()]));
        return [true, 'تم إرسال الطلب.'];
    }

    /** يسأل سيرفر التراخيص: لو الجهاز متفعّل (أو اتوافق على طلبه) بيحفظ ترخيصه. يرجع الحالة */
    public static function claim(string $fp): string
    {
        if (!self::server()) return 'offline';
        try {
            $d = License::open(Http::connectTimeout(6)->timeout(15)->post(self::server() . '/api/hq/status', ['d' => License::seal(['fp' => $fp, 'as' => 'client'])])->json('d'));
        } catch (\Throwable $e) {
            return 'offline';
        }
        if (!empty($d['code']) && self::save($fp, $d['code'])) return self::state($fp) === 'ok' ? 'approved' : 'blocked';
        if (($d['state'] ?? '') === 'rejected' && ($p = self::pending($fp))) {
            file_put_contents(self::path($fp, 'pending'), License::seal($p + ['rejected' => true]));
        }
        return (string) ($d['state'] ?? 'none');
    }

    public static function reset(string $fp): void
    {
        @unlink(self::path($fp, 'pending'));
    }
}
