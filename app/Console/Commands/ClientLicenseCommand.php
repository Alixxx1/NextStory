<?php

namespace App\Console\Commands;

use App\Support\License;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * الجهاز التابع بيكلم سيرفر التراخيص بنفسه (الرئيسي ممكن يكون من غير نت): Electron على التابع بيشغّل الأمر ده بـ PHP بتاعه
 * ← طلب التفعيل أو استلام الترخيص الموقّع ← الصفحة بتسلّم الترخيص للرئيسي (/license/client/install) وهو بيتحقق من التوقيع والبصمة.
 */
class ClientLicenseCommand extends Command
{
    protected $signature = 'ns:client-license {action} {--fp=} {--parent=} {--name=} {--store=} {--phone=} {--address=}';
    protected $description = 'Client device license request/claim directly from the license server';

    public function handle(): int
    {
        $fp = (string) $this->option('fp');
        $url = rtrim((string) config('license.server'), '/');
        if (!preg_match('/^[a-f0-9]{64}$/', $fp) || !$url) return $this->out(['ok' => false, 'message' => 'سيرفر التراخيص مش مضبوط.']);
        try {
            if ($this->argument('action') === 'request') {
                $parent = (string) $this->option('parent');
                $r = Http::connectTimeout(10)->timeout(30)->retry(2, 800)->post("$url/api/hq/request", ['d' => License::seal(['store_name' => mb_substr((string) $this->option('store') ?: 'متجر', 0, 150),
                    'owner' => mb_substr((string) $this->option('name'), 0, 120), 'phone' => mb_substr((string) $this->option('phone') ?: '-', 0, 40), 'address' => $this->option('address') ?: null,
                    'fingerprint' => $fp, 'role' => 'client', 'parent_fp' => preg_match('/^[a-f0-9]{64}$/', $parent) ? $parent : null])]);
                $d = License::open($r->json('d'));
                return $this->out($d ? ['ok' => true, 'id' => $d['id']] : ['ok' => false, 'message' => 'السيرفر رفض الطلب (' . $r->status() . ').']);
            }
            $r = Http::connectTimeout(10)->timeout(30)->post("$url/api/hq/status", ['d' => License::seal(['fp' => $fp, 'as' => 'client'])]);
            $d = License::open($r->json('d'));
            return $this->out($d ? ['ok' => true, 'state' => $d['state'] ?? 'none', 'code' => $d['code'] ?? null] : ['ok' => false, 'message' => 'رد غير مفهوم من السيرفر (' . $r->status() . ').']);
        } catch (\Throwable $e) {
            return $this->out(['ok' => false, 'offline' => true, 'message' => 'الجهاز ده مش واصل لسيرفر التراخيص: ' . mb_substr($e->getMessage(), 0, 150)]);
        }
    }

    private function out(array $d): int
    {
        $this->line(json_encode($d, JSON_UNESCAPED_UNICODE));
        return self::SUCCESS;
    }
}
