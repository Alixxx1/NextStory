<?php

namespace App\Http\Controllers;

use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** صفحة ربط واتساب في الإعدادات + إدارة طابور الرسايل (للي معاه settings.manage بس) */
class WhatsAppController extends Controller
{
    private const STATES = ['pending', 'sending', 'failed', 'sent'];

    public function status()
    {
        $b = WhatsApp::bridge('get', '/status', [], 2);
        if (($b['status'] ?? null) === 'connected') WhatsApp::dispatch();
        $counts = DB::table('whatsapp_messages')->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        return response()->json([
            'service' => (bool) $b, 'configured' => WhatsApp::enabled(),
            'status' => $b['status'] ?? 'offline', 'qr' => $b['qr'] ?? null, 'phone' => $b['phone'] ?? null, 'name' => $b['name'] ?? null, 'error' => $b['error'] ?? null,
            'counts' => collect(self::STATES)->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)]),
        ]);
    }

    public function queue(Request $r)
    {
        $q = DB::table('whatsapp_messages')->orderByDesc('id')->limit(300);
        in_array($r->query('status'), self::STATES, true) ? $q->where('status', $r->query('status')) : $q->where('status', '!=', 'sent')->orWhere('sent_at', '>=', now()->subDay());
        return response()->json(['rows' => $q->get(['id', 'kind', 'order_no', 'to', 'customer_name', 'message', 'status', 'attempts', 'error', 'sent_to', 'routed_owner', 'created_by', 'created_at', 'sent_at', 'reply'])
            ->map(fn ($m) => ['id' => (int) $m->id, 'routed_owner' => (bool) $m->routed_owner, 'attempts' => (int) $m->attempts] + (array) $m)]);
    }

    /** وضع برنامج واتساب: عدد الرسايل المستنية + أقدم واحدة (للكاشير) */
    public function appPending()
    {
        if (!WhatsApp::appMode()) return response()->json(['mode' => 'auto', 'count' => 0, 'next' => null]);
        $q = DB::table('whatsapp_messages')->where('status', 'pending')->where('created_at', '>=', now()->subDays(2));
        $m = (clone $q)->orderBy('id')->first(['id', 'to', 'message', 'customer_name', 'order_no']);
        return response()->json(['mode' => 'app', 'count' => $q->count(), 'next' => $m ? ['id' => (int) $m->id, 'to' => $m->to === 'SELF' ? '' : $m->to, 'text' => $m->message, 'name' => $m->customer_name, 'order' => $m->order_no] : null]);
    }

    /** الكاشير فتح الرسالة في واتساب ← تتعلّم مبعوتة (أو "skip" تتشال من غير إرسال) */
    public function appOpened(Request $r, $id)
    {
        $skip = $r->boolean('skip');
        $n = DB::table('whatsapp_messages')->where('id', (int) $id)->where('status', 'pending')->update(['status' => $skip ? 'failed' : 'sent', 'attempts' => DB::raw('attempts + 1'),
            'error' => $skip ? 'اتساب من غير إرسال (' . \App\Support\PosAuth::name() . ')' : null, 'sent_to' => $skip ? null : 'برنامج واتساب', 'sent_at' => $skip ? null : now(), 'updated_at' => now()]);
        return response()->json(['ok' => (bool) $n]);
    }

    public function restart() { return response()->json(['ok' => (bool) WhatsApp::bridge('post', '/restart')]); }

    /** تسجيل خروج = يمسح الجلسة ويطلع QR جديد (لتغيير الرقم) */
    public function logout() { return response()->json(['ok' => (bool) WhatsApp::bridge('post', '/logout', [], 8)]); }

    public function test()
    {
        WhatsApp::push(['kind' => 'test', 'to' => 'SELF', 'message' => "✅ *رسالة تجربة من NextStore*\nربط واتساب شغال تمام."]);
        return response()->json(['ok' => true]);
    }

    /** إعادة المحاولة: ids معينة أو كل الفاشل */
    public function retry(Request $r)
    {
        $ids = array_map('intval', (array) $r->input('ids', []));
        $q = DB::table('whatsapp_messages')->whereIn('status', ['failed', 'pending']);
        $ids && $q->whereIn('id', $ids);
        $n = $q->update(['status' => 'pending', 'attempts' => 0, 'error' => null, 'updated_at' => now()]);
        WhatsApp::dispatch();
        return response()->json(['ok' => true, 'n' => $n]);
    }

    /** حذف من الطابور: ids معينة، أو كل اللي لسه ما اتبعتش (pending/sending/failed)، أو سجل المبعوت */
    public function destroy(Request $r)
    {
        $d = $r->validate(['ids' => 'array', 'ids.*' => 'integer', 'scope' => 'nullable|in:queue,sent']);
        $q = DB::table('whatsapp_messages');
        if (!empty($d['ids'])) $q->whereIn('id', $d['ids']);
        elseif (($d['scope'] ?? '') === 'sent') $q->where('status', 'sent');
        elseif (($d['scope'] ?? '') === 'queue') $q->whereIn('status', ['pending', 'sending', 'failed']);
        else return response()->json(['ok' => false, 'message' => 'حدد الرسايل.'], 422);
        $drop = (clone $q)->where('status', 'sending')->pluck('id');
        $drop->isNotEmpty() && WhatsApp::bridge('post', '/drop', ['ids' => $drop->all()]); // اللي عند الخدمة ولسه ما اتبعتش يتشال من عندها كمان
        return response()->json(['ok' => true, 'n' => $q->delete()]);
    }

    public const REPLIES = ['1' => 'البيانات مظبوطة', '2' => 'مشكلة في العنوان', '3' => 'مشكلة في الأصناف'];

    /** رد العميل (1/2/3) على آخر رسالة طلب اتبعتتله خلال يومين؛ المشكلة بتطلع تنبيه للمدير */
    private function reply(Request $r)
    {
        $d = $r->validate(['from' => 'required|string|max:30', 'choice' => 'required|in:1,2,3']);
        $from = preg_replace('/\D/', '', $d['from']);
        $m = DB::table('whatsapp_messages')->where('kind', 'invoice')->where('status', 'sent')->where('sent_at', '>=', now()->subDays(2))
            ->where(fn ($q) => $q->where('sent_to', $from)->orWhere('to', $from))->orderByDesc('id')->first();
        if (!$m) return response()->json(['ok' => false]);
        DB::table('whatsapp_messages')->where('id', $m->id)->update(['reply' => $d['choice'], 'replied_at' => now(), 'updated_at' => now()]);
        if ($d['choice'] !== '1') {
            \App\Support\SecurityAlert::raise('whatsapp_reply', 'رد عميل على واتساب: ' . self::REPLIES[$d['choice']], ['الطلب' => '#' . $m->order_no, 'العميل' => $m->customer_name, 'الرقم' => $from], null, (string) $m->order_no);
        }
        return response()->json(['ok' => true, 'order' => $m->order_no]);
    }

    /** نتيجة الإرسال من الخدمة (مش من المتصفح): التوكن إجباري */
    public function report(Request $r)
    {
        $t = (string) config('whatsapp.token');
        abort_unless(WhatsApp::enabled() && hash_equals($t, (string) $r->header('X-NS-Token')), 401);
        if ($r->input('type') === 'reply') return $this->reply($r);
        $d = $r->validate(['id' => 'required|integer', 'ok' => 'required|boolean', 'error' => 'nullable|string|max:300', 'sentTo' => 'nullable|string|max:30', 'routedOwner' => 'nullable|boolean']);
        $row = DB::table('whatsapp_messages')->find($d['id']);
        if (!$row) return response()->json(['ok' => true]);
        DB::table('whatsapp_messages')->where('id', $row->id)->update($d['ok']
            ? ['status' => 'sent', 'sent_to' => $d['sentTo'] ?? null, 'routed_owner' => (bool) ($d['routedOwner'] ?? false), 'error' => null, 'sent_at' => now(), 'updated_at' => now()]
            : ['status' => 'failed', 'error' => $d['error'] ?? 'فشل الإرسال', 'updated_at' => now()]);
        return response()->json(['ok' => true]);
    }
}
