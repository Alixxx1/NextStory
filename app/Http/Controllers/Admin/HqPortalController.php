<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Hq;
use App\Support\Releases;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** لوحة المالك السرية: طلبات التفعيل، الخطط والأسعار، المتاجر، حساب المالك. */
class HqPortalController extends Controller
{
    private function url(string $p = ''): string
    {
        return '/' . config('license.portal') . $p;
    }

    protected function page(string $tab, array $data = [])
    {
        $plans = DB::table('hq_plans')->get();
        $newCount = DB::table('hq_requests')->where('status', 'pending')->count();
        $admin = DB::table('hq_admins')->find(session('hq_admin'));
        return view('hq.portal', ['tab' => $tab, 'base' => $this->url(), 'newCount' => $newCount, 'plans' => $plans, 'stats' => $this->stats($plans, $newCount),
            'admin' => $admin, 'defaultPass' => $admin && Hash::check((string) config('license.admin_password'), $admin->password)] + $data);
    }

    /** حالة المتجر للعرض والفلترة: active | soon (ينتهي خلال 7 أيام) | expired | suspended */
    public static function state(object $s): string
    {
        if ($s->status === 'suspended') return 'suspended';
        if (!$s->expires_at) return 'active';
        $left = strtotime($s->expires_at) - time();
        return $left <= 0 ? 'expired' : ($left <= 7 * 86400 ? 'soon' : 'active');
    }

    /** أرقام اللوحة: المتاجر بحالاتها + Cloud Pro + الطلبات الجديدة + الدخل الشهري المتوقع من الاشتراكات السارية */
    private function stats($plans, int $newCount): array
    {
        $price = $plans->pluck('price', 'key');
        $st = ['total' => 0, 'active' => 0, 'soon' => 0, 'expired' => 0, 'suspended' => 0, 'cloud' => 0, 'pending' => $newCount, 'mrr' => 0.0];
        foreach (DB::table('hq_stores')->get(['plan', 'tier', 'status', 'expires_at', 'cloud_until', 'website', 'website_until']) as $s) {
            $k = self::state($s);
            $st['total']++;
            $st[$k]++;
            $cloud = Hq::addon($s, 'cloud');
            $st['cloud'] += $cloud ? 1 : 0;
            if (in_array($k, ['active', 'soon'], true)) {
                $st['mrr'] += (['monthly' => (float) ($price['monthly'] ?? 0), 'yearly' => (float) ($price['yearly'] ?? 0) / 12][$s->plan] ?? 0) + ($cloud ? (float) ($price['cloud_pro'] ?? 0) : 0);
            }
        }
        return $st;
    }

    public function login()
    {
        return session('hq_admin') ? redirect($this->url('/requests')) : view('hq.login', ['base' => $this->url()]);
    }

    public function loginSubmit(Request $r)
    {
        $login = trim((string) $r->input('login'));
        if ($blocked = \App\Support\LoginGuard::blocked('hq', $login)) {
            return back()->with('err', $blocked);
        }
        $a = DB::table('hq_admins')->where(fn ($q) => $q->where('email', $login)->orWhere('username', $login))->first();
        if (!$a || !Hash::check((string) $r->input('password'), $a->password)) {
            \App\Support\LoginGuard::failed('hq', $login);
            return back()->with('err', 'بيانات الدخول غير صحيحة.');
        }
        \App\Support\LoginGuard::passed('hq', $login);
        $r->session()->regenerate(); // جلسة جديدة بعد الدخول (ضد سرقة الجلسة)
        session(['hq_admin' => $a->id, 'hq_pw' => substr(sha1($a->password), 0, 16)]);
        return redirect($this->url('/requests'));
    }

    public function logout()
    {
        session()->forget(['hq_admin', 'hq_pw']);
        session()->regenerate();
        return redirect($this->url());
    }

    public function requests()
    {
        return $this->page('requests', ['rows' => DB::table('hq_requests')->orderByRaw("status = 'pending' desc")->orderByDesc('id')->limit(200)->get(),
            'merchants' => $this->merchantList(), 'branches' => DB::table('hq_stores as s')->leftJoin('hq_merchants as m', 'm.id', '=', 's.merchant_id')
                ->orderBy('m.name')->get(['s.id', 's.name', 's.branch_name', 's.merchant_id', 'm.name as merchant'])]);
    }

    private function merchantList()
    {
        return DB::table('hq_merchants')->orderBy('name')->get(['id', 'name', 'phone']);
    }

    public function approve(Request $r, int $id)
    {
        $d = $r->validate(['plan' => 'required|in:trial,monthly,yearly,lifetime', 'tier' => 'nullable|in:local_pos,cloud_pro', 'merchant_id' => 'nullable|integer', 'branch' => 'nullable|string|max:150',
            'attach' => 'nullable|integer|exists:hq_stores,id']);
        $s = Hq::approve($id, $d['plan'], $d['tier'] ?? 'local_pos', $d['merchant_id'] ?? null, $d['branch'] ?? null, $d['attach'] ?? null);
        return back()->with($s ? 'ok' : 'err', $s ? 'تمت الموافقة. كود التفعيل: ' . Hq::code($s) : 'الطلب غير موجود أو تمت معالجته.');
    }

    public function reject(int $id)
    {
        DB::table('hq_requests')->where('id', $id)->where('status', 'pending')->update(['status' => 'rejected', 'updated_at' => now()]);
        return back()->with('ok', 'تم رفض الطلب.');
    }

    public function plans()
    {
        return $this->page('plans');
    }

    public function savePlans(Request $r)
    {
        foreach ($r->validate(['p' => 'required|array', 'p.*.name' => 'required|string|max:80', 'p.*.price' => 'required|numeric|min:0'])['p'] as $k => $v) {
            DB::table('hq_plans')->where('key', $k)->update(['name' => $v['name'], 'price' => $v['price'], 'updated_at' => now()]);
        }
        return back()->with('ok', 'تم حفظ الخطط والأسعار.');
    }

    public function stores()
    {
        return $this->page('stores', ['rows' => DB::table('hq_stores')->orderByDesc('id')->get(), 'merchants' => $this->merchantList()]);
    }

    /** التجار: كل تاجر بفروعه وأجهزة كل فرع وآخر ظهور وآخر رفع */
    public function merchants()
    {
        $stores = DB::table('hq_stores')->orderBy('id')->get()->groupBy('merchant_id');
        $devices = DB::table('hq_devices')->orderByRaw("role = 'master' desc")->orderByDesc('last_seen_at')->get()->groupBy('store_id');
        $accounts = DB::table('cloud_users')->where('role', 'owner')->get(['merchant_id', 'username', 'last_login_at'])->keyBy('merchant_id');
        return $this->page('merchants', ['accounts' => $accounts, 'rows' => DB::table('hq_merchants')->orderBy('name')->get()->map(fn ($m) => (object) ((array) $m + ['branches' => ($stores[$m->id] ?? collect())
            ->map(fn ($s) => (object) ((array) $s + ['devices' => $devices[$s->id] ?? collect()]))]))]);
    }

    public function merchantSave(Request $r, int $id)
    {
        $d = $r->validate(['name' => 'required|string|max:150', 'phone' => 'nullable|string|max:40', 'note' => 'nullable|string|max:500']);
        DB::table('hq_merchants')->where('id', $id)->update($d + ['updated_at' => now()]);
        return back()->with('ok', 'تم حفظ بيانات التاجر.');
    }

    /**
     * حذف تاجر نهائي (لازم يكتب اسمه للتأكيد): فروعه وأجهزتها وطلبات التفعيل بتاعتها وداتا الموقع وحسابات الموقع وأخطاء فروعه.
     * الأجهزة نفسها بتطلب تفعيل تاني أول ما ترخيصها المحلي يتشال (السيرفر بقى مش عارفها).
     */
    public function merchantDelete(Request $r, int $id)
    {
        $m = DB::table('hq_merchants')->find($id) ?? abort(404);
        if (trim((string) $r->input('confirm')) !== trim($m->name)) return back()->with('err', 'اكتب اسم التاجر بالظبط عشان تأكد الحذف.');
        DB::transaction(function () use ($m) {
            $stores = DB::table('hq_stores')->where('merchant_id', $m->id)->get(['id', 'store_uuid', 'fingerprint']);
            $ids = $stores->pluck('id')->all(); $uuids = $stores->pluck('store_uuid')->filter()->all();
            $fps = $stores->pluck('fingerprint')->merge(DB::table('hq_devices')->whereIn('store_id', $ids)->pluck('fingerprint'))->filter()->unique()->all();
            DB::table('hq_requests')->whereIn('fingerprint', $fps)->orWhereIn('parent_fp', $fps)->delete();
            DB::table('hq_devices')->whereIn('store_id', $ids)->delete();
            foreach (['hq_errors', 'hq_feedback'] as $t) \Illuminate\Support\Facades\Schema::hasTable($t) && DB::table($t)->whereIn('store_id', $ids)->delete();
            if ($uuids) { // كل جداول الموقع اللي فيها store_uuid
                $counts = DB::table('cloud_counts')->whereIn('store_uuid', $uuids)->pluck('id');
                DB::table('cloud_count_lines')->whereIn('count_id', $counts)->delete();
                foreach (['cloud_invoices', 'cloud_invoice_items', 'cloud_items', 'cloud_parties', 'cloud_cash', 'cloud_vouchers', 'cloud_expenses', 'cloud_returns', 'cloud_adjustments',
                    'cloud_shifts', 'cloud_zones', 'cloud_orders', 'cloud_cashiers', 'cloud_counts', 'cloud_safes', 'web_shops', 'web_items', 'web_orders', 'web_categories', 'web_ai'] as $t) {
                    if (\Illuminate\Support\Facades\Schema::hasTable($t) && \Illuminate\Support\Facades\Schema::hasColumn($t, 'store_uuid')) DB::table($t)->whereIn('store_uuid', $uuids)->delete();
                }
            }
            DB::table('cloud_users')->where('merchant_id', $m->id)->delete();
            DB::table('hq_stores')->whereIn('id', $ids)->delete();
            DB::table('hq_merchants')->where('id', $m->id)->delete();
        });
        return back()->with('ok', "اتحذف التاجر {$m->name} وكل فروعه وأجهزته. الأجهزة هتطلب تفعيل من جديد.");
    }

    /** حساب التاجر على موقع Cloud Pro (/cloud): المالك بيدّيه اليوزر والباسورد، والتاجر يقدر يغيرهم بعد كده */
    public function merchantAccount(Request $r, int $id)
    {
        $m = DB::table('hq_merchants')->find($id) ?? abort(404);
        $cur = DB::table('cloud_users')->where('merchant_id', $id)->where('role', 'owner')->first();
        $d = $r->validate(['username' => 'required|string|min:3|max:60|unique:cloud_users,username' . ($cur ? ',' . $cur->id : ''), 'password' => ($cur ? 'nullable' : 'required') . '|string|min:6|max:100']);
        $row = ['username' => $d['username'], 'name' => $m->name, 'active' => true, 'updated_at' => now()] + (!empty($d['password']) ? ['password' => Hash::make($d['password'])] : []);
        $cur ? DB::table('cloud_users')->where('id', $cur->id)->update($row) : DB::table('cloud_users')->insert($row + ['merchant_id' => $id, 'role' => 'owner', 'created_at' => now()]);
        return back()->with('ok', 'تم حفظ حساب الموقع للتاجر ' . $m->name . (!empty($d['password']) ? ' (ادّيله اليوزر والباسورد).' : '.'));
    }

    /** جهاز تابع مرخّص: تجديد/إيقاف/تشغيل/حذف الترخيص (بيوصل للجهاز مع نبضة الرئيسي) */
    public function deviceAction(Request $r, int $id)
    {
        $d = DB::table('hq_devices')->where('id', $id)->whereNotNull('plan')->first() ?? abort(404);
        $a = $r->validate(['do' => 'required|in:renew,suspend,resume,remove', 'plan' => 'nullable|in:monthly,yearly,lifetime'])['do'];
        if ($a === 'remove') {
            DB::table('hq_devices')->where('id', $id)->update(['status' => 'removed', 'updated_at' => now()]);
        } else {
            DB::table('hq_devices')->where('id', $id)->update(['updated_at' => now()] + ($a === 'renew'
                ? ['plan' => $p = $r->input('plan', 'yearly'), 'expires_at' => Hq::expiry($p, $d->expires_at), 'status' => 'active'] : ['status' => $a === 'suspend' ? 'suspended' : 'active']));
        }
        return back()->with('ok', 'تم.');
    }

    public function storeAction(Request $r, int $id)
    {
        $s = Hq::store($id) ?? abort(404);
        $a = $r->validate(['do' => 'required|in:renew,upgrade,suspend,resume,expiry,branch,rotate,cloud,website', 'plan' => 'nullable|in:monthly,yearly,lifetime', 'expires_at' => 'nullable|date',
            'months' => 'nullable|integer|min:0|max:36',
            'merchant_id' => 'nullable|integer|exists:hq_merchants,id', 'branch_name' => 'nullable|string|max:150'])['do'];
        $u = ['updated_at' => now()];
        $msg = 'تم.';
        if ($a === 'cloud' || $a === 'website') { // اشتراك إضافي: 0 = إلغاء، وإلا تمديد كام شهر من آخر انتهاء أو من النهارده
            $m = (int) $r->input('months', 1);
            $until = $s->{$a . '_until'};
            $from = $until && strtotime($until) > time() ? strtotime($until) : time();
            $u += $m ? [$a . '_until' => date('Y-m-d H:i:s', strtotime("+$m month", $from))] + ($a === 'cloud' ? ['tier' => 'cloud_pro'] : ['website' => true])
                : ($a === 'cloud' ? ['tier' => 'local_pos', 'cloud_until' => null] : ['website' => false, 'website_until' => null]);
            $msg = $m ? ($a === 'cloud' ? 'Cloud Pro' : 'المتجر الإلكتروني') . ' اتفعّل لحد ' . date('Y-m-d', strtotime("+$m month", $from)) . '. الجهاز بياخده مع النبضة الجاية.' : 'اتلغى الاشتراك.';
        } elseif ($a === 'rotate') { // مفتاح جديد: الجهاز الحقيقي بياخده مع النبضة الجاية، والقديم (لو اتسرق) بيبطل فوراً
            $u += ['sync_api_token' => \Illuminate\Support\Str::random(60)];
            $msg = 'اتغير مفتاح المزامنة. الجهاز الرئيسي هياخد الجديد لوحده خلال دقايق.';
        } elseif ($a === 'branch') {
            $u += array_filter(['merchant_id' => $r->input('merchant_id'), 'branch_name' => trim((string) $r->input('branch_name'))]);
        } elseif ($a === 'renew') {
            $plan = $r->input('plan', 'monthly');
            $u += ['plan' => $plan, 'expires_at' => Hq::expiry($plan, $s->expires_at), 'status' => 'active'];
        } elseif ($a === 'expiry') {
            $u += ['expires_at' => $r->input('expires_at') ?: null];
        } elseif ($a === 'upgrade') {
            $u += ['tier' => 'cloud_pro'];
        } else {
            $u += ['status' => $a === 'suspend' ? 'suspended' : 'active'];
        }
        DB::table('hq_stores')->where('id', $id)->update($u);
        $s = Hq::ensureCloud(Hq::store($id));
        if ($a === 'website' && $s->website) { $shop = \App\Support\WebShop::provision($s); $msg .= ' عنوان المتجر: ' . $shop->slug . '.' . config('license.store_domain') . ' (تغيّره من المتاجر الإلكترونية).'; }
        return back()->with('ok', $a === 'upgrade' ? 'تمت الترقية لـ Cloud Pro. التاجر يدخل الموقع بحسابه من كارت التاجر.' : $msg);
    }

    /** تحليل السيرفر: الزيارات والموارد مقابل الباقة والتوصيات (?d=1|7|30) */
    public function server(Request $r)
    {
        return $this->page('server', ['sr' => \App\Support\ServerReport::build(in_array($d = (int) $r->query('d', 1), [1, 7, 30], true) ? $d : 1)]);
    }

    /** أخطاء الفروع (بتوصل مع النبضة): جديد / اتشاف / اتحل + فلتر بالفرع */
    public function errors(Request $r)
    {
        $st = in_array($r->query('s'), ['new', 'seen', 'fixed', 'all'], true) ? $r->query('s') : 'new';
        $rows = DB::table('hq_errors as e')->join('hq_stores as s', 's.id', '=', 'e.store_id')->leftJoin('hq_merchants as m', 'm.id', '=', 's.merchant_id')
            ->when($st !== 'all', fn ($q) => $q->where('e.status', $st))->when($r->query('store'), fn ($q, $v) => $q->where('e.store_id', (int) $v))
            ->orderByDesc('e.last_at')->limit(300)->get(['e.*', 's.name as store', 's.branch_name', 'm.name as merchant']);
        return $this->page('errors', ['errs' => $rows, 'errState' => $st, 'errCounts' => DB::table('hq_errors')->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status'),
            'errStores' => DB::table('hq_stores')->whereIn('id', DB::table('hq_errors')->select('store_id'))->orderBy('name')->get(['id', 'name', 'branch_name'])]);
    }

    /** اقتراحات ومشاكل الفروع (من نافذة "حول" في البرنامج) */
    public function feedback(Request $r)
    {
        $st = in_array($r->query('s'), ['new', 'seen', 'done', 'all'], true) ? $r->query('s') : 'new';
        $type = in_array($r->query('t'), ['idea', 'bug'], true) ? $r->query('t') : null;
        $rows = DB::table('hq_feedback as f')->join('hq_stores as s', 's.id', '=', 'f.store_id')->leftJoin('hq_merchants as m', 'm.id', '=', 's.merchant_id')
            ->when($st !== 'all', fn ($q) => $q->where('f.status', $st))->when($type, fn ($q, $v) => $q->where('f.type', $v))
            ->orderByDesc('f.id')->limit(300)->get(['f.*', 's.name as store', 's.branch_name', 'm.name as merchant', 'm.phone as merchant_phone']);
        return $this->page('feedback', ['fbs' => $rows, 'fbState' => $st, 'fbType' => $type, 'fbCounts' => DB::table('hq_feedback')->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status')]);
    }

    public function feedbackAction(Request $r, int $id)
    {
        $do = $r->validate(['do' => 'required|in:seen,done,new,delete'])['do'];
        $do === 'delete' ? DB::table('hq_feedback')->where('id', $id)->delete() : DB::table('hq_feedback')->where('id', $id)->update(['status' => $do, 'updated_at' => now()]);
        return back();
    }

    public function errorAction(Request $r, int $id)
    {
        $do = $r->validate(['do' => 'required|in:seen,fixed,new,delete'])['do'];
        $do === 'delete' ? DB::table('hq_errors')->where('id', $id)->delete() : DB::table('hq_errors')->where('id', $id)->update(['status' => $do, 'updated_at' => now()]);
        return back();
    }

    /** الإصدارات اللي بتظهر في الصفحة الرئيسية للتحميل + رقم الواتساب بتاع الموقع */
    public function releases()
    {
        // نسخ الفروع: كل فرع على أنهي نسخة ومين لسه ما حدّثش لآخر إصدار منشور
        $latest = Releases::latest();
        $fleet = DB::table('hq_stores as s')->leftJoin('hq_merchants as m', 'm.id', '=', 's.merchant_id')->orderBy('m.name')->get(['s.id', 's.name', 's.branch_name', 's.app_version', 's.last_seen_at', 's.status', 'm.name as merchant'])
            ->map(fn ($s) => (object) ((array) $s + ['behind' => !$s->app_version || ($latest && version_compare($s->app_version, $latest->version, '<'))]));
        return $this->page('releases', ['rels' => Releases::all(true), 'latest' => $latest, 'wa' => Releases::setting('whatsapp'), 'fleet' => $fleet]);
    }

    /** رفع الملف على أجزاء (Cloudflare بيقفل أي طلب أكبر من 100MB): كل جزء بيتضاف لو الـ offset مطابق، وإلا 409 بالحجم الحالي فيكمّل من عنده */
    public function releaseChunk(Request $r)
    {
        $id = (string) $r->input('upload');
        abort_unless(preg_match('/^[a-f0-9]{32}$/', $id) && $r->hasFile('chunk'), 422);
        File::ensureDirectoryExists(Releases::dir('tmp'));
        $part = Releases::dir("tmp/$id.part");
        $size = is_file($part) ? filesize($part) : 0;
        if ((int) $r->input('offset') !== $size) {
            return response()->json(['size' => $size], 409);
        }
        abort_if($size > 1024 ** 3, 413); // 1GB أقصى
        file_put_contents($part, file_get_contents($r->file('chunk')->getRealPath()), FILE_APPEND | LOCK_EX);
        clearstatcache();
        return ['size' => filesize($part)];
    }

    public function releaseSave(Request $r)
    {
        if ($r->has('whatsapp')) {
            Releases::setting('whatsapp', preg_replace('/[^\d+]/', '', (string) $r->input('whatsapp')));
            return back()->with('ok', 'تم حفظ رقم الواتساب.');
        }
        $d = $r->validate(['version' => 'required|regex:/^\d+(\.\d+){1,3}[A-Za-z0-9\-]*$/|max:30|unique:hq_releases,version', 'notes' => 'nullable|string|max:3000',
            'upload' => 'required|regex:/^[a-f0-9]{32}$/', 'hidden' => 'nullable|boolean'], ['version.unique' => 'الإصدار ده مرفوع قبل كده.', 'version.regex' => 'رقم الإصدار زي 1.0.12']);
        $part = Releases::dir("tmp/{$d['upload']}.part");
        if (!is_file($part) || filesize($part) < 1024 * 1024 || file_get_contents($part, false, null, 0, 2) !== 'MZ') {
            @unlink($part);
            return back()->withInput()->with('err', 'الملف مش برنامج تسطيب (.exe) أو الرفع ما كملش.');
        }
        $file = 'NextStore-POS-Setup-' . $d['version'] . '.exe';
        rename($part, Releases::dir($file));
        DB::table('hq_releases')->insert(['version' => $d['version'], 'notes' => trim((string) ($d['notes'] ?? '')), 'file' => $file, 'size' => filesize(Releases::dir($file)),
            'sha256' => hash_file('sha256', Releases::dir($file)), 'hidden' => (bool) ($d['hidden'] ?? false), 'created_at' => now(), 'updated_at' => now()]);
        foreach (glob(Releases::dir('tmp/*.part')) ?: [] as $old) { // أجزاء رفع متسابة من يوم
            if (filemtime($old) < time() - 86400) @unlink($old);
        }
        return redirect($this->url('/releases'))->with('ok', "تم رفع الإصدار {$d['version']}.");
    }

    public function releaseAction(Request $r, int $id)
    {
        $rel = DB::table('hq_releases')->find($id);
        abort_unless($rel, 404);
        if ($r->input('do') === 'delete') {
            @unlink(Releases::dir($rel->file));
            DB::table('hq_releases')->delete($id);
            return back()->with('ok', "تم حذف الإصدار {$rel->version} وملفه.");
        }
        if ($r->input('do') === 'notes') {
            DB::table('hq_releases')->where('id', $id)->update(['notes' => trim(mb_substr((string) $r->input('notes'), 0, 3000)), 'updated_at' => now()]);
            return back()->with('ok', "تم حفظ تغييرات الإصدار {$rel->version}.");
        }
        DB::table('hq_releases')->where('id', $id)->update(['hidden' => !$rel->hidden, 'updated_at' => now()]);
        return back()->with('ok', $rel->hidden ? "الإصدار {$rel->version} بقى ظاهر." : "الإصدار {$rel->version} اتخفى من الموقع.");
    }

    public function accountPage()
    {
        return $this->page('account');
    }

    public function account(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|max:150', 'username' => 'required|string|max:60', 'password' => 'nullable|string|min:8|max:100']);
        $u = ['email' => $d['email'], 'username' => $d['username'], 'updated_at' => now()];
        if (!empty($d['password'])) {
            $u['password'] = Hash::make($d['password']);
        }
        DB::table('hq_admins')->where('id', session('hq_admin'))->update($u);
        session(['hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', session('hq_admin'))->value('password')), 0, 16)]);
        return back()->with('ok', 'تم تحديث بيانات الدخول.');
    }
}
