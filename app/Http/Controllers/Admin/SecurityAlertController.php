<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PosAuth;
use App\Support\SecurityAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SecurityAlertController extends Controller
{
    private const CLIENT_TYPES = [
        'cart_item_removed' => ['حذف صنف من الفاتورة المفتوحة', 'warning'],
        'cart_qty_edit' => ['تعديل كمية صنف بعد ما اتضرب في الفاتورة', 'warning'],
        'cart_price_edit' => ['تعديل سعر صنف بعد ما اتضرب في الفاتورة', 'warning'],
        'cart_cleared' => ['مسح الفاتورة المفتوحة بالكامل', 'danger'],
        'cart_abandoned' => ['خروج من شاشة البيع وفي الفاتورة أصناف لم تُحفظ', 'danger'],
        'drawer_opened' => ['فتح الدرج من غير بيع (F11)', 'warning'],
    ];

    public function page()
    {
        abort_unless(PosAuth::isManager(), 403);
        return view('admin.security_alerts');
    }

    /** حدث من الواجهة (مثلاً حذف صنف من السلة قبل الحفظ) */
    public function event(Request $request)
    {
        $d = $request->validate([
            'type' => 'required|in:' . implode(',', array_keys(self::CLIENT_TYPES)),
            'details' => 'nullable|array', 'amount' => 'nullable|numeric', 'ref' => 'nullable|string|max:60',
        ]);
        [$title, $sev] = self::CLIENT_TYPES[$d['type']];
        SecurityAlert::raise($d['type'], $title, array_slice($d['details'] ?? [], 0, 30), isset($d['amount']) ? (float) $d['amount'] : null, $d['ref'] ?? null, $sev);
        return response()->json(['ok' => true]);
    }

    /** التنبيهات اللي لسه المدير ما شافهاش */
    public function pending()
    {
        $lock = \App\Support\CountLock::current(); // جرد بقفل: بيظهر لكل المستخدمين
        $print = \App\Http\Controllers\POS\RemotePrintController::pendingCount(request()); // فواتير موبايل مستنية الطباعة (الجهاز الرئيسي بس)
        $site = PosAuth::can('pos.sales') || PosAuth::isManager() ? \App\Support\SiteOrders::fresh() : []; // طلبات جديدة من المتجر الإلكتروني
        if (!PosAuth::isManager()) return response()->json(['manager' => false, 'alerts' => [], 'count_lock' => $lock, 'print' => $print, 'site' => $site]);
        return response()->json(['manager' => true, 'count_lock' => $lock, 'print' => $print, 'site' => $site, 'license' => \App\Support\License::expiryNotice(), 'alerts' => $this->format(DB::table('security_alerts')->whereNull('seen_at')->orderBy('id')->limit(20)->get())]);
    }

    public function ack(Request $request)
    {
        abort_unless(PosAuth::isManager(), 403);
        $q = DB::table('security_alerts')->whereNull('seen_at');
        if ($ids = $request->input('ids')) $q->whereIn('id', (array) $ids);
        $q->update(['seen_at' => now(), 'seen_by' => PosAuth::name()]);
        return response()->json(['ok' => true]);
    }

    public function list(Request $request)
    {
        abort_unless(PosAuth::isManager(), 403);
        $q = DB::table('security_alerts')->orderByDesc('id')->limit(500);
        if ($from = $request->query('from')) $q->where('created_at', '>=', $from . ' 00:00:00');
        if ($to = $request->query('to')) $q->where('created_at', '<=', $to . ' 23:59:59');
        return response()->json(['alerts' => $this->format($q->get())]);
    }

    /** أخطاء الصفحات (JS) ومشاكل واتساب من المتصفح ← أخطاء الفروع في لوحة المالك */
    public function clientError(Request $r)
    {
        $d = $r->validate(['kind' => 'nullable|string|max:20', 'm' => 'required|string|max:600', 'w' => 'nullable|string|max:200']);
        \App\Support\ErrorReport::record(in_array($d['kind'] ?? '', ['page', 'whatsapp'], true) ? $d['kind'] : 'page', $d['m'], (string) ($d['w'] ?? ''));
        return response()->json(['ok' => true]);
    }

    /** F11 من أي صفحة غير البيع: للمدير بس، وبيرجع طابعة الجهاز ده (اللي متوصل بيها الدرج) + بيتسجل */
    public function drawerOpen(Request $r)
    {
        if (!\App\Support\PosAuth::isManager()) return response()->json(['ok' => false, 'message' => 'فتح الدرج من الصفحة دي للمدير بس (الكاشير من شاشة البيع)'], 403);
        \App\Support\SecurityAlert::raise('drawer_opened', 'فتح الدرج من غير بيع (F11)', ['الصفحة' => mb_substr((string) $r->input('page'), 0, 80)], null, null, 'warning');
        return response()->json(['ok' => true, 'printer' => (string) (\App\Support\SystemSettings::all()['printer_primary'] ?? '')]);
    }

    /** اقتراح/مشكلة من نافذة "حول" ← طابور على الجهاز ← سيرفر المالك مع النبضة */
    public function feedback(Request $r)
    {
        $d = $r->validate(['type' => 'required|in:' . implode(',', array_keys(\App\Support\Feedback::TYPES)), 'message' => 'required|string|min:5|max:2000',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s٠-٩-]*$/u']], ['message.min' => 'اكتب التفاصيل (5 حروف على الأقل)', 'phone.regex' => 'رقم التليفون أرقام بس']);
        $err = \App\Support\Feedback::add($d['type'], $d['message'], $d['phone'] ?? null);
        return $err ? response()->json(['ok' => false, 'message' => $err], 429) : response()->json(['ok' => true]);
    }

    private function format($rows): array
    {
        return $rows->map(fn ($r) => [
            'id' => $r->id, 'type' => $r->type, 'severity' => $r->severity, 'user' => $r->user_name, 'title' => $r->title,
            'details' => $r->details ? json_decode($r->details, true) : [], 'amount' => $r->amount !== null ? (float) $r->amount : null,
            'ref' => $r->ref, 'device' => $r->device, 'at' => $r->created_at, 'seenBy' => $r->seen_by, 'seenAt' => $r->seen_at,
        ])->values()->all();
    }
}
