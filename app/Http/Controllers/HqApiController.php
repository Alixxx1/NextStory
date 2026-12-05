<?php

namespace App\Http\Controllers;

use App\Support\Hq;
use App\Support\License;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** API سيرفر التراخيص: كل الطلبات والردود مشفرة (AES-256 + HMAC) بسر الترخيص المشترك. */
class HqApiController extends Controller
{
    private function in(Request $r): array
    {
        return License::open((string) $r->input('d')) ?? abort(422, 'payload غير صالح');
    }

    private function out(array $d)
    {
        return response()->json(['d' => License::seal($d)]);
    }

    public function request(Request $r)
    {
        $d = $this->in($r);
        validator($d, ['store_name' => 'required|string|max:150', 'owner' => 'required|string|max:120', 'phone' => 'required|string|max:40',
            'address' => 'nullable|string|max:500', 'fingerprint' => ['required', 'regex:/^[a-f0-9]{64}$/'], 'role' => 'nullable|in:main,client', 'parent_fp' => ['nullable', 'regex:/^[a-f0-9]{64}$/']])->validate();
        $row = ['store_name' => $d['store_name'], 'owner' => $d['owner'], 'phone' => $d['phone'], 'address' => $d['address'] ?? null,
            'role' => $d['role'] ?? 'main', 'parent_fp' => ($d['role'] ?? '') === 'client' ? ($d['parent_fp'] ?? null) : null, 'updated_at' => now()];
        $id = DB::table('hq_requests')->where('fingerprint', $d['fingerprint'])->where('status', 'pending')->value('id'); // ضغط مكرر أو إعادة فتح البرنامج
        $id ? DB::table('hq_requests')->where('id', $id)->update($row)
            : $id = DB::table('hq_requests')->insertGetId($row + ['plan_key' => 'monthly', 'fingerprint' => $d['fingerprint'], 'status' => 'pending', 'created_at' => now()]);
        return $this->out(['id' => $id]);
    }

    public function status(Request $r)
    {
        $in = $this->in($r);
        $fp = (string) ($in['fp'] ?? '');
        $req = DB::table('hq_requests')->where('fingerprint', $fp)->orderByDesc('id')->first();
        if ($req && $req->status === 'pending') {
            return $this->out(['state' => 'pending', 'code' => null]);
        }
        if ($fp !== '' && ($code = Hq::codeFor($fp, ($in['as'] ?? 'main') === 'client' ? 'client' : 'main', !empty($in['swap'])))) {
            return $this->out(['state' => 'approved', 'code' => $code]);
        }
        return $this->out(['state' => $req ? $req->status : 'none', 'code' => null]);
    }

    public function heartbeat(Request $r)
    {
        $d = $this->in($r);
        $s = DB::table('hq_stores')->where('fingerprint', $d['fp'] ?? '')->first();
        if (!$s) { // الجهاز ده بقى تابع (جهاز تاني اتشغّل رئيسي مكانه) ← ترخيص تابع فيقفل كرئيسي
            $code = Hq::codeFor((string) ($d['fp'] ?? ''), 'client');
            // الجهاز اتحذف من اللوحة (مفيش متجر ولا جهاز ولا طلب ليه) ← رد موقّع "revoked" فيشيل ترخيصه ويطلب تفعيل من جديد
            if (!$code && !DB::table('hq_requests')->where('fingerprint', (string) ($d['fp'] ?? ''))->whereIn('status', ['pending', 'approved'])->exists()) return $this->out(['revoked' => true]);
            abort_unless($code, 404);
            return $this->out(['code' => $code]);
        }
        $r->attributes->set('hq_store', $s); // عدّاد الطلبات بتاع الفرع (TrafficMeter)
        Hq::touchDevices($s, isset($d['v']) ? (string) $d['v'] : null, (array) ($d['clients'] ?? []), $r->ip());
        foreach (array_slice((array) ($d['errors'] ?? []), 0, 30) as $e) { // أخطاء الفرع ← لوحة المالك
            if (!is_array($e) || !is_string($e['h'] ?? null) || !is_string($e['m'] ?? null)) continue;
            $row = ['kind' => mb_substr((string) ($e['k'] ?? ''), 0, 20), 'message' => mb_substr($e['m'], 0, 600), 'location' => mb_substr((string) ($e['w'] ?? ''), 0, 200),
                'version' => isset($d['v']) ? mb_substr((string) $d['v'], 0, 20) : null, 'hits' => max(1, min(1000000, (int) ($e['n'] ?? 1))),
                'last_at' => date('Y-m-d H:i:s', strtotime((string) ($e['last'] ?? '')) ?: time()), 'updated_at' => now()];
            $old = DB::table('hq_errors')->where('store_id', $s->id)->where('hash', mb_substr($e['h'], 0, 20))->first();
            $old ? DB::table('hq_errors')->where('id', $old->id)->update($row + ($old->status === 'fixed' && $row['hits'] > $old->hits ? ['status' => 'new'] : []))
                : DB::table('hq_errors')->insert($row + ['store_id' => $s->id, 'hash' => mb_substr($e['h'], 0, 20), 'first_at' => date('Y-m-d H:i:s', strtotime((string) ($e['first'] ?? '')) ?: time()), 'created_at' => now()]);
        }
        $fbOk = 0; // اقتراحات ومشاكل الفرع (نافذة "حول") ← لوحة المالك، مرة واحدة لكل رسالة
        foreach (\Illuminate\Support\Facades\Schema::hasTable('hq_feedback') ? array_slice((array) ($d['feedback'] ?? []), 0, 10) : [] as $f) {
            if (!is_array($f) || !is_string($f['id'] ?? null) || !is_string($f['m'] ?? null) || trim($f['m']) === '') continue;
            $txt = fn ($v, $n) => mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', is_scalar($v) ? (string) $v : '')), 0, $n);
            $uid = $txt($f['id'], 40); // اتبعتت قبل كده (الرد ما وصلش) ← ما تتكررش
            DB::table('hq_feedback')->where(['store_id' => $s->id, 'uid' => $uid])->exists() || DB::table('hq_feedback')->insert(['store_id' => $s->id, 'uid' => $uid, 'type' => ($f['t'] ?? '') === 'bug' ? 'bug' : 'idea',
                'message' => $txt($f['m'], 2000), 'by_name' => $txt($f['by'] ?? '', 80) ?: null, 'phone' => preg_replace('/[^0-9+]/', '', $txt($f['ph'] ?? '', 20)) ?: null,
                'version' => isset($d['v']) ? $txt($d['v'], 20) : null, 'sent_at' => date('Y-m-d H:i:s', strtotime((string) ($f['at'] ?? '')) ?: time()), 'created_at' => now(), 'updated_at' => now()]);
            $fbOk++;
        }
        foreach (array_slice((array) ($d['dup'] ?? []), 0, 20, true) as $fp => $x) { // ترخيص تابع واحد على أكتر من جهاز
            DB::table('hq_devices')->where('store_id', $s->id)->where('fingerprint', (string) $fp)
                ->update(['dup_ips' => mb_substr((string) ($x['ips'] ?? ''), 0, 200), 'dup_at' => date('Y-m-d H:i:s', (int) ($x['at'] ?? time()))]);
        }
        // تراخيص الأجهزة التابعة اللي بتكلم الرئيسي ده (تجديد/إيقاف بيوصلها مع النبضة)
        $devices = [];
        $revoked = []; // أجهزة تابعة اتحذفت من اللوحة ← الرئيسي يشيل ترخيصها
        foreach (array_slice((array) ($d['devices'] ?? []), 0, 50) as $fp) {
            if (!is_string($fp)) continue;
            ($c = Hq::codeFor($fp, 'client')) ? $devices[$fp] = $c : (DB::table('hq_requests')->where('fingerprint', $fp)->where('status', 'pending')->exists() || $revoked[] = $fp);
        }
        return $this->out(['code' => Hq::code(Hq::store($s->id)), 'devices' => $devices, 'revoked_devices' => $revoked, 'server' => config('license.move_to') ?: null, 'feedback_ok' => $fbOk]);
    }
}
