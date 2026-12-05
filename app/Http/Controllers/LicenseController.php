<?php

namespace App\Http\Controllers;

use App\Support\DeviceLicense;
use App\Support\License;
use App\Support\SystemSettings;
use Illuminate\Http\Request;

/** شاشات الطلب/الانتظار/الانتهاء/الجهاز غير المرخّص (مفتوحة دائماً). الترخيص لا يصدر إلا بموافقة المالك. */
class LicenseController extends Controller
{
    public function activate()
    {
        $s = License::state();
        if ($s['ok']) {
            return redirect('/license/status');
        }
        $pending = License::pending();
        // جهاز كان متفعّل تابع واتشغّل رئيسي (أو اتنقل) ← بياخد ترخيصه لوحده من غير طلب جديد
        if (!$pending && $s['reason'] === 'none' && config('license.server') && License::checkApproval()[0]) {
            return redirect('/login');
        }
        return !$pending && in_array($s['reason'], ['fingerprint', 'role'], true) ? redirect('/license/device') : view('license.activate', ['pending' => $pending]);
    }

    public function expired()
    {
        $s = License::state();
        return $s['ok'] ? redirect('/') : view('license.expired', ['s' => $s, 'server' => (bool) config('license.server')]);
    }

    /** ترخيص منقول لجهاز بصمته مختلفة */
    public function device()
    {
        $s = License::state();
        return in_array($s['reason'], ['fingerprint', 'role'], true) && !License::pending() ? view('license.device', ['l' => $s['license'], 'role' => $s['reason'] === 'role']) : redirect('/license/activate');
    }

    /** جهاز متسجل تابع: "خلّي الجهاز ده هو الرئيسي" بباسورد مدير الجهاز ده */
    public function becomeMain(Request $r)
    {
        abort_unless(License::state()['reason'] === 'role', 404);
        $pass = (string) $r->validate(['password' => 'required|string|max:255'])['password'];
        app(\App\Http\Controllers\Admin\AdminAuthController::class)->ensureSeeded();
        $ok = \Illuminate\Support\Facades\DB::table('pos_users')->whereNull('deleted_at')->where('is_active', 1)->whereIn('role', ['system_admin', 'branch_admin'])->get()
            ->contains(fn ($m) => \Illuminate\Support\Facades\Hash::check($pass, $m->password));
        if (!$ok) return back()->with('err', 'باسورد المدير غلط');
        return License::becomeMain() ? redirect('/login') : back()->with('err', 'تعذر الاتصال بسيرفر التراخيص، تأكد من الإنترنت.');
    }

    // ================= الجهاز التابع على الشبكة (الطلبات بتمر من الجهاز الرئيسي) =================
    private function clientFp(Request $r): string
    {
        return DeviceLicense::fp($r) ?? abort(response()->view('license.client', ['state' => 'nofp', 'pending' => null]));
    }

    public function client(Request $r)
    {
        $fp = $this->clientFp($r);
        $state = DeviceLicense::state($fp);
        if ($state === 'ok') return redirect('/login');
        if (!DeviceLicense::pending($fp) && in_array($state, ['none', 'other'], true) && DeviceLicense::claim($fp) === 'approved') return redirect('/login');
        $l = License::payload() ?? [];
        return view('license.client', ['state' => DeviceLicense::state($fp), 'pending' => DeviceLicense::pending($fp),
            'main' => ['parent' => License::fingerprint(), 'store' => $l['store_name'] ?? '', 'phone' => $l['phone'] ?? '', 'address' => $l['address'] ?? '']]);
    }

    /** التابع جاب ترخيصه من السيرفر بنفسه (الرئيسي من غير نت): الرئيسي بيتحقق من توقيع السيرفر وبصمة التابع وإنه تابع للجهاز ده */
    public function clientInstall(Request $r)
    {
        $fp = $this->clientFp($r);
        $code = (string) $r->validate(['code' => 'required|string|max:8000'])['code'];
        if (!DeviceLicense::save($fp, $code)) return response()->json(['ok' => false, 'message' => 'الترخيص ده مش للجهاز ده.'], 422);
        $state = DeviceLicense::state($fp);
        return $state === 'ok' ? response()->json(['ok' => true])
            : response()->json(['ok' => false, 'message' => $state === 'other' ? 'الجهاز ده متفعّل تابع لجهاز رئيسي تاني. وافق على طلبه كتابع للفرع ده.' : 'الترخيص منتهي أو متوقف.'], 422);
    }

    public function clientRequest(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120']);
        [$ok, $msg] = DeviceLicense::request($this->clientFp($r), $d['name']);
        return redirect('/license/client')->with($ok ? 'ok' : 'err', $msg);
    }

    public function clientCheck(Request $r)
    {
        $state = DeviceLicense::claim($this->clientFp($r));
        return response()->json(['state' => $state]);
    }

    public function clientReset(Request $r)
    {
        DeviceLicense::reset($this->clientFp($r));
        return redirect('/license/client');
    }

    public function status()
    {
        return view('license.status', ['s' => License::state(), 'l' => License::payload()]);
    }

    public function request(Request $r)
    {
        $d = $r->validate(['store_name' => 'required|string|max:150', 'owner' => 'required|string|max:120', 'phone' => 'required|string|max:40', 'address' => 'nullable|string|max:500']);
        [$ok, $msg] = License::requestActivation($d);
        return redirect('/license/activate')->with($ok ? 'ok' : 'err', $msg);
    }

    /** طلب جديد من الجهاز الجديد بنفس بيانات المتجر المسجلة في الترخيص */
    public function reapply()
    {
        $l = License::payload() ?? [];
        [$ok, $msg] = License::requestActivation(['store_name' => $l['store_name'] ?? 'متجر', 'owner' => $l['owner'] ?? '-', 'phone' => $l['phone'] ?? '-', 'address' => $l['address'] ?? null]);
        return redirect('/license/activate')->with($ok ? 'ok' : 'err', $msg);
    }

    /** استعلام تلقائي من الشاشة: JSON بحالة الطلب، ولو اتوافق عليه يتفعل الترخيص */
    public function check()
    {
        [$ok, $msg, $state] = License::checkApproval();
        return response()->json(['ok' => $ok, 'state' => $state, 'message' => $msg]);
    }

    public function reset()
    {
        License::setPending(null);
        return redirect('/license/activate');
    }

    public function heartbeat()
    {
        License::heartbeat();
        return redirect(License::state()['ok'] ? '/' : '/license/expired')->with(License::state()['ok'] ? 'ok' : 'err', License::state()['ok'] ? 'تم تحديث الاشتراك.' : 'الاشتراك لم يتجدد بعد، تواصل معنا.');
    }
}
