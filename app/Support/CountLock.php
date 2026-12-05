<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * قفل البيع وأي عمليات على الفرع أثناء جرد الموبايل (لو المدير اختار كده):
 * الفرع بيسأل الموقع كل ~15 ثانية، أول ما فيه جرد بقفل بيكتب storage/app/count.lock ويبلّغ إنه قفل،
 * وأول ما الجرد يتعتمد/يتلغي أو المدير يفتح الكل من الموقع بيمسحه. الطوارئ: فتح من الجهاز بباسورد المدير.
 */
class CountLock
{
    private static function file(string $n = 'count.lock'): string
    {
        return storage_path("app/$n");
    }

    public static function current(): ?array
    {
        $f = self::file();
        return is_file($f) ? (json_decode((string) @file_get_contents($f), true) ?: ['id' => 0, 'name' => 'جرد']) : null;
    }

    public static function due(): bool
    {
        $f = self::file('count.check');
        return !is_file($f) || time() - (int) @file_get_contents($f) >= 300; // الحدث بييجي من الإشارة (Beacon)، ده أمان بس
    }

    private static function ask(array $l, array $body): ?array
    {
        try {
            return Http::withToken($l['sync_token'])->connectTimeout(6)->timeout(15)->post(rtrim(config('license.server'), '/') . '/api/cloud/lock', $body)->throw()->json();
        } catch (\Throwable $e) {
            return null; // من غير نت: الحالة تفضل زي ما هي (والطوارئ من الجهاز)
        }
    }

    public static function check(): void
    {
        @file_put_contents(self::file('count.check'), time());
        if (!($l = CloudSync::enabled())) {
            @unlink(self::file());
            return;
        }
        $cur = self::current();
        $skip = (int) @file_get_contents(self::file('count.skip'));
        $r = self::ask($l, ['locked' => $cur['id'] ?? null, 'override' => $skip ?: null]);
        if ($r === null) return;
        $lock = $r['lock'] ?? null;
        if ($lock && (int) $lock['id'] !== $skip) {
            file_put_contents(self::file(), json_encode(['id' => (int) $lock['id'], 'name' => (string) $lock['name'], 'at' => time()], JSON_UNESCAPED_UNICODE));
            $cur || self::ask($l, ['locked' => (int) $lock['id']]); // تأكيد فوري: الجرد يبدأ بعد ما الفرع قفل فعلاً
            return;
        }
        @unlink(self::file());
        $lock || @unlink(self::file('count.skip'));
    }

    /** فتح للطوارئ من الجهاز نفسه (باسورد المدير): ما يرجعش يقفل لنفس الجرد، والموقع بيعرف مع أول اتصال */
    public static function override(): ?array
    {
        $cur = self::current();
        if ($cur) {
            file_put_contents(self::file('count.skip'), (string) $cur['id']);
            @unlink(self::file());
        }
        return $cur;
    }

    /** العمليات المسموحة وهو مقفول: الدخول والخروج والترخيص والمزامنة والتنبيهات والفتح للطوارئ */
    public const OPEN = ['login', 'logout', 'api/auth/*', 'license/*', 'api/cloud/*', 'api/hq/*', 'cloud/*', 'api/security/*', 'api/count-lock/*',
        'api/whatsapp/*', 'api/pos/drafts/*'];
}
