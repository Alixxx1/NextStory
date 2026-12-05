<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminAuthController extends Controller
{
    /**
     * قائمة جميع الصلاحيات المتاحة في النظام
     */
    public static function allSystemPermissions(): array
    {
        return [
            'pos.sales'               => 'فتح شاشة البيع وإضافة فواتير المبيعات (POS)',
            'pos.discount'            => 'منح خصم على الفاتورة في الكاشير',
            'pos.credit'              => 'البيع آجل على حساب العميل (من غيرها يطلب باسورد مدير)',
            'pos.edit_price'          => 'تعديل سعر بيع صنف داخل الفاتورة',
            'pos.cost'                => 'رؤية سعر الشراء والتكلفة في شاشة البيع والأرشيف',
            'pos.delete_item'         => 'حذف صنف من الفاتورة أو حذف فاتورة معلقة',
            'pos.returns'             => 'عمل مرتجع مبيعات (كلي أو جزئي)',
            'orders.archive'          => 'الدخول إلى أرشيف الطلبات ومراجعة الفواتير',
            'orders.delete'           => 'حذف أو تعديل تكلفة فاتورة في الأرشيف',
            'returns.log'             => 'مراجعة سجل المرتجعات',
            'inventory.items'         => 'الدخول إلى أصناف المخزن وتعديل الأسعار',
            'inventory.categories'    => 'إدارة التصنيفات ووحدات القياس',
            'inventory.movement'      => 'مراجعة حركة الأصناف الشاملة',
            'inventory.stocktaking'   => 'جرد الأصناف الفوري وتعديل الرصيد',
            'inventory.manufacturing' => 'التصنيع والخلطات وسجل التصنيع',
            'inventory.adjustments'   => 'تسوية وضبط الأرصدة وتصفير المخزن',
            'inventory.orders'        => 'الأوامر المخزنية والأذون الإدارية',
            'purchases.manage'        => 'إضافة فواتير المشتريات ومرتجعات الموردين وسجلها',
            'suppliers.manage'        => 'مراجعة قائمة الموردين وكشف الحساب والدفعات',
            'customers.manage'        => 'إدارة العملاء وكشف الحساب وسندات القبض ومناطق التوصيل',
            'expenses.manage'         => 'تسجيل المصروفات ومراجعة تقارير المصروفات',
            'reports.shift'           => 'مراجعة ملخص الوردية',
            'reports.comprehensive'   => 'مراجعة التقرير الشامل وتقرير الدخل والأرباح',
            'employees.manage'        => 'إدارة شئون العاملين والرواتب وتصفية الحسابات',
            'admin.users'             => 'إدارة المستخدمين وتعديل كلمات المرور والصلاحيات',
            'admin.shifts'            => 'مراجعة سجل الورديات وتغيير/إغلاق الوردية',
            'admin.login_log'         => 'مراجعة سجل دخول المستخدمين والعمليات',
            'admin.safes'             => 'إدارة الخزائن (الدرج / الخزنة / البنك) والإيداع والسحب',
            'delivery.riders'         => 'إدارة الطيارين وسجل تسليم طلبات التوصيل وعمولاتهم',
            'settings.manage'         => 'الدخول إلى الإعدادات العامة للنظام وربط الواتساب',
        ];
    }

    /**
     * بناء الجداول الـ 5 تلقائياً وزرع المستخدمين والخزائن دون الحاجة لـ migrate
     */
    public function ensureSeeded(): void
    {
        if (!Schema::hasTable('pos_users')) {
            Schema::create('pos_users', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->integer('tenant_id')->default(1)->index();
                $table->integer('branch_id')->default(1)->index();
                $table->string('username', 80)->unique();
                $table->string('full_name', 120);
                $table->string('password');
                $table->string('plain_hint', 60)->nullable();
                $table->string('role', 40)->default('user');
                $table->string('role_label', 60)->default('مستخدم');
                $table->json('permissions')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_synced')->default(false)->index();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pos_shifts')) {
            Schema::create('pos_shifts', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->integer('tenant_id')->default(1)->index();
                $table->integer('branch_id')->default(1)->index();
                $table->integer('shift_no')->index();
                $table->string('status', 20)->default('open');
                $table->date('shift_date')->index();
                $table->dateTime('started_at');
                $table->string('started_time_label', 40);
                $table->integer('started_by_id')->nullable();
                $table->string('started_by_name', 100);
                $table->string('start_device', 100)->default('DESKTOP-0BV4S0U');
                $table->dateTime('ended_at')->nullable();
                $table->string('ended_time_label', 40)->nullable();
                $table->string('duration_label', 60)->nullable();
                $table->integer('ended_by_id')->nullable();
                $table->string('ended_by_name', 100)->nullable();
                $table->string('end_device', 100)->nullable();
                $table->decimal('opening_cash', 14, 3)->default(0);
                $table->decimal('expected_drawer_cash', 14, 3)->default(0);
                $table->decimal('counted_drawer_cash', 14, 3)->default(0);
                $table->decimal('cash_difference', 14, 3)->default(0);
                $table->boolean('report_sent')->default(false);
                $table->text('notes')->nullable();
                $table->boolean('is_synced')->default(false)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('user_activity_logs')) {
            Schema::create('user_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->integer('tenant_id')->default(1)->index();
                $table->integer('branch_id')->default(1)->index();
                $table->date('log_date')->index();
                $table->string('time_label', 45);
                $table->integer('user_id')->nullable()->index();
                $table->string('user_name', 100)->index();
                $table->string('operation_type', 80)->index();
                $table->string('status', 30)->default('-');
                $table->string('device_name', 100)->default('DESKTOP-0BV4S0U');
                $table->string('description', 255)->nullable();
                $table->string('note', 255)->nullable();
                $table->boolean('is_synced')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('safes')) {
            Schema::create('safes', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->integer('tenant_id')->default(1)->index();
                $table->integer('branch_id')->default(1)->index();
                $table->string('code', 20);
                $table->string('name', 100);
                $table->string('type', 50)->default('خزينة');
                $table->string('description', 150)->nullable();
                $table->string('payment_method_ar', 80)->nullable();
                $table->string('payment_method_en', 80)->nullable();
                $table->string('status', 30)->default('مفعل');
                $table->decimal('opening_balance', 14, 3)->default(0);
                $table->decimal('balance', 14, 3)->default(0);
                $table->boolean('is_basic')->default(true);
                $table->boolean('is_synced')->default(false);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('safe_transactions')) {
            Schema::create('safe_transactions', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('safe_id')->constrained('safes')->cascadeOnDelete();
                $table->integer('to_safe_id')->nullable();
                $table->date('tx_date')->index();
                $table->string('time_label', 45);
                $table->string('type', 40);
                $table->decimal('amount', 14, 3)->default(0);
                $table->decimal('balance_before', 14, 3)->default(0);
                $table->decimal('balance_after', 14, 3)->default(0);
                $table->string('statement', 255)->nullable();
                $table->string('user_name', 100)->default('مدير الفرع');
                $table->boolean('is_synced')->default(false);
                $table->timestamps();
            });
        }

        if (DB::table('pos_users')->count() === 0) {
            $allPermsKeys = array_keys(self::allSystemPermissions());
            $cashierDefaultPerms = ['pos.sales', 'pos.credit'];

            DB::table('pos_users')->insert([
                [
                    'uuid'        => (string) Str::uuid(),
                    'username'    => 'Cashier1',
                    'full_name'   => 'كاشير1',
                    'password'    => Hash::make('123'),
                    'role'        => 'user',
                    'role_label'  => 'مستخدم',
                    'permissions' => json_encode($cashierDefaultPerms),
                    'is_active'   => 1,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'uuid'        => (string) Str::uuid(),
                    'username'    => 'Cashier2',
                    'full_name'   => 'كاشير2',
                    'password'    => Hash::make('123'),
                    'role'        => 'user',
                    'role_label'  => 'مستخدم',
                    'permissions' => json_encode($cashierDefaultPerms),
                    'is_active'   => 1,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'uuid'        => (string) Str::uuid(),
                    'username'    => 'admin',
                    'full_name'   => 'مدير النظام',
                    'password'    => Hash::make('123'),
                    'role'        => 'system_admin',
                    'role_label'  => 'مدير',
                    'permissions' => json_encode($allPermsKeys),
                    'is_active'   => 1,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
                [
                    'uuid'        => (string) Str::uuid(),
                    'username'    => 'BranchAdmin',
                    'full_name'   => 'مدير الفرع',
                    'password'    => Hash::make('123'),
                    'role'        => 'branch_admin',
                    'role_label'  => 'مدير',
                    'permissions' => json_encode($allPermsKeys),
                    'is_active'   => 1,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ],
            ]);
        }

        if (DB::table('safes')->count() === 0) {
            DB::table('safes')->insert([
                [
                    'uuid'              => (string) Str::uuid(),
                    'code'              => '001',
                    'name'              => 'الدرج',
                    'type'              => 'خزينة',
                    'description'       => '',
                    'payment_method_ar' => '',
                    'payment_method_en' => 'Cash',
                    'status'            => 'مفعل',
                    'opening_balance'   => 0,
                    'balance'           => 0,
                    'is_basic'          => 1,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ],
                [
                    'uuid'              => (string) Str::uuid(),
                    'code'              => '002',
                    'name'              => 'الخزنة',
                    'type'              => 'خزينة',
                    'description'       => 'الخزنة الرئيسية',
                    'payment_method_ar' => 'الخزنة',
                    'payment_method_en' => 'الخزنة',
                    'status'            => 'مفعل',
                    'opening_balance'   => 0,
                    'balance'           => 0,
                    'is_basic'          => 1,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ],
                [
                    'uuid'              => (string) Str::uuid(),
                    'code'              => '003',
                    'name'              => 'الحساب البنكي',
                    'type'              => 'حساب بنكي',
                    'description'       => '',
                    'payment_method_ar' => '',
                    'payment_method_en' => 'Credit Card',
                    'status'            => 'مفعل',
                    'opening_balance'   => 0,
                    'balance'           => 0,
                    'is_basic'          => 1,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ],
            ]);
        }

        DB::table('pos_users')->whereNotNull('plain_hint')->update(['plain_hint' => null]);
    }

    public static function logActivity(string $userName, string $operationType, string $status = '-', string $description = '', string $note = '', ?int $userId = null): void
    {
        if (!Schema::hasTable('user_activity_logs')) {
            return;
        }

        $deviceName = gethostname() ?: 'DESKTOP-0BV4S0U';
        $now = Carbon::now('Africa/Cairo');

        DB::table('user_activity_logs')->insert([
            'uuid'           => (string) Str::uuid(),
            'log_date'       => $now->format('Y-m-d'),
            'time_label'     => $now->format('Y/m/d - h:iA'),
            'user_id'        => $userId,
            'user_name'      => $userName,
            'operation_type' => $operationType,
            'status'         => $status,
            'device_name'    => strtoupper($deviceName),
            'description'    => $description,
            'note'           => $note,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
    }

    private function hasAdminAccess(Request $request, string $permission): bool
    {
        $posUser = $request->session()->get('pos_user');
        if (!is_array($posUser)) {
            return false;
        }

        $role = $posUser['role'] ?? '';
        if (!empty($posUser['is_admin'])
            || !empty($posUser['is_manager'])
            || in_array($role, ['admin', 'branch_manager', 'system_admin', 'branch_admin', 'مدير النظام', 'مدير الفرع'], true)) {
            return true;
        }

        $permissions = $posUser['permissions'] ?? [];
        if (is_string($permissions)) {
            $permissions = json_decode($permissions, true) ?: [];
        }
        if (is_array($permissions)
            && (in_array('*', $permissions, true) || in_array('all', $permissions, true) || in_array($permission, $permissions, true))) {
            return true;
        }

        $temporaryGrants = $request->session()->get('pos_temp_authorized_permissions', []);
        return is_array($temporaryGrants)
            && (int) ($temporaryGrants[$permission] ?? 0) >= now()->timestamp;
    }

    private function adminAccessError(Request $request, string $permission): ?JsonResponse
    {
        if (!$request->session()->has('pos_user')) {
            return response()->json(['ok' => false, 'message' => 'يجب تسجيل الدخول أولاً'], 401);
        }
        if (!$this->hasAdminAccess($request, $permission)) {
            return response()->json(['ok' => false, 'message' => 'ليس لديك صلاحية تنفيذ هذا الإجراء'], 403);
        }
        return null;
    }

    /** غير المدير (حتى بصلاحية admin.users أو تصريح مؤقت): ما يلمسش حساب مدير ولا نفسه، ولا يدي دور مدير أو صلاحية مش عنده */
    private function userEditError(?object $target, string $role = 'user', array $permissions = []): ?JsonResponse
    {
        if (!in_array($role, ['user', ...\App\Support\PosAuth::MANAGER_ROLES], true)) {
            return response()->json(['ok' => false, 'message' => 'نوع الحساب غير صحيح.'], 422);
        }
        if (\App\Support\PosAuth::isManager()) {
            return null;
        }
        $manager = in_array($role, \App\Support\PosAuth::MANAGER_ROLES, true) || ($target && in_array($target->role, \App\Support\PosAuth::MANAGER_ROLES, true));
        $self = $target && (int) $target->id === (int) \App\Support\PosAuth::id();
        $extra = collect($permissions)->reject(fn ($p) => \App\Support\PosAuth::hasPermission((string) $p))->diff(json_decode($target->permissions ?? '[]', true) ?: []);
        return $manager || $self || $extra->isNotEmpty()
            ? response()->json(['ok' => false, 'message' => $extra->isNotEmpty() && !$manager && !$self ? 'ما ينفعش تدّي صلاحية مش عندك، لازم المدير يدخل بحسابه.' : 'حسابات المديرين وحسابك انت بتتعدل من حساب المدير بس.'], 403)
            : null;
    }

    /** بصمة الباسورد في الجلسة: لو اتغير الجلسات القديمة بتتقفل (DropRemovedPosUser) */
    public static function pwStamp(string $hash): string
    {
        return substr(hash('sha256', $hash), 0, 16);
    }

    private function requireAdminPageAccess(Request $request, string $permission): void
    {
        if (!$request->session()->has('pos_user')) {
            abort(redirect('/login'));
        }
        abort_unless($this->hasAdminAccess($request, $permission), 403);
    }

    public function loginView(Request $request)
    {
        $this->ensureSeeded();

        if ($request->session()->has('pos_user') && !$request->boolean('switch')) {
            return redirect('/pos/sales');
        }

        $users = DB::table('pos_users')->whereNull('deleted_at')->where('is_active', 1)->orderBy('id', 'asc')->get();

        return view('auth.login', compact('users'));
    }

    public function loginSubmit(Request $request)
    {
        $this->ensureSeeded();

        $username = trim((string) $request->input('username'));
        $password = trim((string) $request->input('password'));
        if ($blocked = \App\Support\LoginGuard::blocked('pos', $username)) {
            return response()->json(['ok' => false, 'message' => $blocked], 429);
        }

        $user = DB::table('pos_users')
            ->whereNull('deleted_at')
            ->where('username', $username)
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            \App\Support\LoginGuard::failed('pos', $username);
            self::logActivity(
                $user ? $user->full_name : ($username ?: 'غير معروف'),
                'تسجيل دخول',
                'فشلت',
                'محاولة تسجيل دخول بكلمة مرور غير صحيحة',
                'كلمة المرور خاطئة',
                $user ? $user->id : null
            );

            return response()->json([
                'ok'      => false,
                'message' => 'كلمة المرور غير صحيحة!',
            ], 422);
        }

        if (!$user->is_active) { // القايمة بتخفي الموقوف بس، والطلب المباشر كان بيعدّي
            self::logActivity($user->full_name, 'تسجيل دخول', 'فشلت', 'محاولة دخول بحساب موقوف', 'الحساب موقوف', $user->id);
            return response()->json(['ok' => false, 'message' => 'الحساب موقوف، كلّم المدير.'], 403);
        }

        \App\Support\LoginGuard::passed('pos', $username);
        $permissions = json_decode($user->permissions ?? '[]', true) ?: [];
        if (in_array($user->role, ['system_admin', 'branch_admin'])) {
            $permissions = array_keys(self::allSystemPermissions());
        }

        $openShift = DB::table('pos_shifts')->where('status', 'open')->orderBy('id', 'desc')->first();
        if (!$openShift) {
            $lastShiftNo = (int) DB::table('pos_shifts')->max('shift_no');
            $now = Carbon::now('Africa/Cairo');
            $shiftId = DB::table('pos_shifts')->insertGetId([
                'uuid'               => (string) Str::uuid(),
                'shift_no'           => $lastShiftNo + 1,
                'status'             => 'open',
                'shift_date'         => $now->format('Y-m-d'),
                'started_at'         => $now,
                'started_time_label' => $now->format('Y/m/d - h:iA'),
                'started_by_id'      => $user->id,
                'started_by_name'    => $user->full_name,
                'start_device'       => strtoupper(gethostname() ?: 'DESKTOP-0BV4S0U'),
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
            $openShift = DB::table('pos_shifts')->find($shiftId);
        }

        $sessionData = [
            'id'          => $user->id,
            'username'    => $user->username,
            'full_name'   => $user->full_name,
            'role'        => $user->role,
            'role_label'  => $user->role_label,
            'permissions' => $permissions,
            'shift_id'    => $openShift ? $openShift->id : 1,
            'shift_no'    => $openShift ? $openShift->shift_no : null,
            'pw'          => self::pwStamp($user->password),
        ];

        $request->session()->forget(['pos_temp_authorized_permissions', 'pos_temp_authorized_by']);
        $request->session()->regenerate();
        $request->session()->put('pos_user', $sessionData);

        self::logActivity($user->full_name, 'تسجيل دخول', 'نجحت', 'تسجيل دخول للبرنامج وفتح شاشة المبيعات', '', $user->id);
        \App\Support\License::nudge();

        return response()->json([
            'ok'       => true,
            'redirect' => '/pos/sales',
            'user'     => $sessionData,
        ]);
    }

    public function logout(Request $request)
    {
        $posUser = $request->session()->get('pos_user');
        if ($posUser) {
            self::logActivity($posUser['full_name'], 'تسجيل خروج', 'نجحت', 'خروج من الجلسة الحالية', '', $posUser['id']);
        }
        $request->session()->forget(['pos_user', 'pos_temp_authorized_permissions']);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'redirect' => '/login']);
        }
        return redirect('/login');
    }

    public function authorizeManagerAction(Request $request)
    {
        $this->ensureSeeded();

        $currentUser = $request->session()->get('pos_user');
        if (!is_array($currentUser)) {
            return response()->json(['ok' => false, 'message' => 'يجب تسجيل الدخول قبل طلب اعتماد المدير'], 401);
        }

        $validated = $request->validate([
            'password' => 'required|string|max:255',
            'action_name' => 'nullable|string|max:255',
            'permission' => 'nullable|string|max:100',
        ]);
        $password   = trim($validated['password']);
        $actionName = trim((string) $request->input('action_name', 'صلاحية إدارية'));

        $managers = DB::table('pos_users')
            ->whereNull('deleted_at')
            ->where('is_active', 1)
            ->whereIn('role', ['system_admin', 'branch_admin'])
            ->get();

        $authorizedManager = null;
        foreach ($managers as $mgr) {
            if (Hash::check($password, $mgr->password)) {
                $authorizedManager = $mgr;
                break;
            }
        }

        if (!$authorizedManager) {
            self::logActivity($currentUser['full_name'], 'تصريح عملية', 'فشلت', $actionName, 'فشل إدخال كلمة مرور المدير', $currentUser['id']);
            return response()->json(['ok' => false, 'message' => 'باسورد المدير غلط'], 422);
        }

        $permission = trim((string) $request->input('permission', ''));
        if ($permission !== '' && array_key_exists($permission, self::allSystemPermissions())) {
            $grantedPermissions = $request->session()->get('pos_temp_authorized_permissions', []);
            if (!is_array($grantedPermissions)) {
                $grantedPermissions = [];
            }
            $grantedPermissions[$permission] = now()->addMinutes(15)->timestamp;
            $request->session()->put('pos_temp_authorized_permissions', $grantedPermissions);
            $grantedBy = (array) $request->session()->get('pos_temp_authorized_by', []);
            $grantedBy[$permission] = $authorizedManager->full_name;
            $request->session()->put('pos_temp_authorized_by', $grantedBy);
        }

        self::logActivity($currentUser['full_name'], 'تصريح عملية', 'نجحت', $actionName, "تم التصريح بواسطة: {$authorizedManager->full_name}", $currentUser['id']);

        return response()->json([
            'ok'           => true,
            'manager_name' => $authorizedManager->full_name,
        ]);
    }

    /** قفل الوردية المفتوحة (من الجهاز بباسورد المدير، أو من موقع التاجر عن طريق RemoteOrders). بيرجّع الوردية اللي اتقفلت والمتوقع في الدرج */
    public static function closeOpenShift(?int $byId, string $byName, ?float $drawerCash, string $notes = '', string $device = ''): ?array
    {
        $now = Carbon::now('Africa/Cairo');
        $openShift = DB::table('pos_shifts')->where('status', 'open')->orderBy('id', 'desc')->first();

        if (!$openShift) return null;
        $startedAt = Carbon::parse($openShift->started_at);
        $diffMinutes = max(1, $startedAt->diffInMinutes($now));
        $hours = floor($diffMinutes / 60);
        $mins  = $diffMinutes % 60;
        $durationLabel = ($hours > 0 ? "{$hours} ساعة و " : '') . "{$mins} دقيقة";

        $expectedDrawer = \App\Support\Drawer::expected($openShift);
        $drawerCash ??= $expectedDrawer;

        DB::table('pos_shifts')->where('id', $openShift->id)->update([
            'status'               => 'closed',
            'ended_at'             => $now,
            'ended_time_label'     => $now->format('Y/m/d - h:iA'),
            'duration_label'       => $durationLabel,
            'ended_by_id'          => $byId,
            'ended_by_name'        => $byName,
            'end_device'           => $device ?: strtoupper(gethostname() ?: 'DESKTOP-0BV4S0U'),
            'expected_drawer_cash' => $expectedDrawer,
            'counted_drawer_cash'  => $drawerCash,
            'cash_difference'      => round($drawerCash - $expectedDrawer, 3),
            'report_sent'          => 1,
            'notes'                => $notes,
            'updated_at'           => $now,
        ]);
        return ['id' => $openShift->id, 'no' => $openShift->shift_no, 'expected' => $expectedDrawer, 'counted' => $drawerCash];
    }

    public function closeShiftAndSwitch(Request $request)
    {
        \App\Support\License::nudge();
        $this->ensureSeeded();

        $currentUser = $request->session()->get('pos_user');
        if (!is_array($currentUser)) {
            return response()->json(['ok' => false, 'message' => 'يجب تسجيل الدخول قبل إغلاق الوردية'], 401);
        }

        $password    = trim((string) $request->input('manager_password', $request->input('password')));
        $drawerCash  = (float) $request->input('drawer_cash', 0);
        $notes       = trim((string) $request->input('notes', ''));

        $managers = DB::table('pos_users')
            ->whereNull('deleted_at')
            ->where('is_active', 1)
            ->whereIn('role', ['system_admin', 'branch_admin'])
            ->get();

        $authorizedManager = null;
        foreach ($managers as $mgr) {
            if (Hash::check($password, $mgr->password)) {
                $authorizedManager = $mgr;
                break;
            }
        }

        if (!$authorizedManager) {
            self::logActivity($currentUser['full_name'], 'صلاحية تغيير الوردية', 'فشلت', 'محاولة تقفيل الوردية بكلمة مرور خاطئة', '', $currentUser['id']);
            return response()->json(['ok' => false, 'message' => 'باسورد المدير غلط'], 422);
        }

        self::closeOpenShift($authorizedManager->id, $currentUser['full_name'], $drawerCash, $notes);

        self::logActivity($currentUser['full_name'], 'إغلاق الوردية', 'نجحت', 'تقفيل الوردية وجرد النقدية بالدرج: ' . number_format($drawerCash, 2) . ' ج.م', "تصريح: {$authorizedManager->full_name}", $currentUser['id']);

        $request->session()->forget(['pos_user', 'pos_temp_authorized_permissions']);

        return response()->json([
            'ok'       => true,
            'redirect' => '/login',
            'message'  => 'تم إغلاق الوردية بنجاح وتسجيل المبلغ الموجود بالدرج.',
        ]);
    }

    public function usersView(Request $request)
    {
        $this->ensureSeeded();
        $this->requireAdminPageAccess($request, 'admin.users');
        return view('admin.users');
    }

    public function usersBootstrapApi(Request $request)
    {
        $this->ensureSeeded();
        if ($error = $this->adminAccessError($request, 'admin.users')) {
            return $error;
        }

        $users = DB::table('pos_users')->orderBy('id', 'asc')->get()->map(function ($u) {
            return [
                'id'          => $u->id,
                'username'    => $u->username,
                'fullName'    => $u->full_name,
                'role'        => $u->role,
                'roleLabel'   => $u->role_label,
                'permissions' => json_decode($u->permissions ?? '[]', true) ?: [],
                'isDeleted'   => !is_null($u->deleted_at),
            ];
        });

        return response()->json([
            'ok'             => true,
            'users'          => $users,
            'allPermissions' => self::allSystemPermissions(),
        ]);
    }

    public function saveUserApi(Request $request)
    {
        $this->ensureSeeded();
        if ($error = $this->adminAccessError($request, 'admin.users')) {
            return $error;
        }

        $id          = $request->input('id');
        $username    = trim((string) $request->input('username'));
        $fullName    = trim((string) $request->input('fullName'));
        $password    = trim((string) $request->input('password'));
        $role        = $request->input('role', 'user');
        $permissions = $request->input('permissions', []);

        if ($username === '' || $fullName === '') {
            return response()->json(['ok' => false, 'message' => 'يرجى إدخال اسم المستخدم والاسم بالكامل.'], 422);
        }

        $dupQuery = DB::table('pos_users')->where('username', $username);
        if ($id) {
            $dupQuery->where('id', '!=', $id);
        }
        if ($dupQuery->exists()) {
            return response()->json(['ok' => false, 'message' => 'اسم المستخدم مسجل مسبقاً!'], 422);
        }

        $targetUser = $id ? DB::table('pos_users')->where('id', $id)->first() : null;
        if ($error = $this->userEditError($targetUser, (string) $role, (array) $permissions)) {
            return $error;
        }
        if (!$id && $password === '') {
            return response()->json(['ok' => false, 'message' => 'اكتب كلمة مرور للمستخدم الجديد.'], 422);
        }
        $permissions = array_values(array_intersect((array) $permissions, array_keys(self::allSystemPermissions())));

        $roleLabel = in_array($role, ['system_admin', 'branch_admin']) ? 'مدير' : 'مستخدم';
        if (in_array($role, ['system_admin', 'branch_admin'])) {
            $permissions = array_keys(self::allSystemPermissions());
        }

        $data = [
            'username'    => $username,
            'full_name'   => $fullName,
            'role'        => $role,
            'role_label'  => $roleLabel,
            'permissions' => json_encode(array_values($permissions)),
            'updated_at'  => now(),
        ];

        if ($password !== '') {
            $data['password']   = Hash::make($password);
            $data['plain_hint'] = null;
        }

        if ($id) {
            if (!$targetUser) {
                return response()->json(['ok' => false, 'message' => 'المستخدم غير موجود'], 404);
            }
            DB::table('pos_users')->where('id', $id)->update($data);
        } else {
            $data['uuid']       = (string) Str::uuid();
            $data['created_at'] = now();
            $id = DB::table('pos_users')->insertGetId($data);
        }

        $posUser = $request->session()->get('pos_user');
        if ($posUser && (int) $posUser['id'] === (int) $id) {
            $posUser['full_name']   = $fullName;
            $posUser['role']        = $role;
            $posUser['role_label']  = $roleLabel;
            $posUser['permissions'] = $permissions;
            if (isset($data['password'])) {
                $posUser['pw'] = self::pwStamp($data['password']);
            }
            $request->session()->put('pos_user', $posUser);
        }

        self::logActivity(
            $posUser['full_name'] ?? 'مدير النظام',
            'إدارة المستخدمين',
            'نجحت',
            ($id && isset($targetUser) ? 'تعديل بيانات وصلاحيات المستخدم: ' : 'إضافة مستخدم جديد: ') . $fullName,
            'إدارة المستخدمين',
            isset($posUser['id']) ? (int) $posUser['id'] : null
        );

        return $this->usersBootstrapApi($request);
    }

    public function changeUserPasswordApi(Request $request, $id)
    {
        $this->ensureSeeded();
        if ($error = $this->adminAccessError($request, 'admin.users')) {
            return $error;
        }

        $password = trim((string) $request->input('password'));
        if ($password === '') {
            return response()->json(['ok' => false, 'message' => 'أدخل كلمة المرور الجديدة.'], 422);
        }

        $user = DB::table('pos_users')->where('id', $id)->whereNull('deleted_at')->first();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'المستخدم غير موجود'], 404);
        }
        if ($error = $this->userEditError($user)) {
            return $error;
        }

        DB::table('pos_users')->where('id', $id)->update([
            'password'   => $hash = Hash::make($password),
            'plain_hint' => null,
            'updated_at' => now(),
        ]);

        $posUser = $request->session()->get('pos_user', []);
        if ((int) ($posUser['id'] ?? 0) === (int) $id) { // اللي غيّر باسورده بنفسه يفضل داخل، وباقي جلساته بتتقفل
            $posUser['pw'] = self::pwStamp($hash);
            $request->session()->put('pos_user', $posUser);
        }
        self::logActivity(
            $posUser['full_name'] ?? 'مدير النظام',
            'إدارة المستخدمين',
            'نجحت',
            'تغيير كلمة مرور المستخدم: ' . $user->full_name,
            'تم حفظ كلمة المرور مشفرة',
            isset($posUser['id']) ? (int) $posUser['id'] : null
        );

        return response()->json(['ok' => true, 'message' => 'تم تغيير كلمة المرور بنجاح.']);
    }

    public function toggleDeleteUserApi(Request $request, $id)
    {
        $this->ensureSeeded();
        if ($error = $this->adminAccessError($request, 'admin.users')) {
            return $error;
        }

        $user = DB::table('pos_users')->where('id', $id)->first();
        if (!$user) {
            return response()->json(['ok' => false, 'message' => 'المستخدم غير موجود'], 404);
        }

        if ($user->username === 'admin' && is_null($user->deleted_at)) {
            return response()->json(['ok' => false, 'message' => 'لا يمكن حذف حساب مدير النظام الرئيسي (admin)!'], 422);
        }
        if ((int) $user->id === (int) \App\Support\PosAuth::id()) {
            return response()->json(['ok' => false, 'message' => 'ما ينفعش تحذف الحساب اللي انت داخل بيه.'], 422);
        }
        if ($error = $this->userEditError($user)) {
            return $error;
        }

        DB::table('pos_users')->where('id', $id)->update([
            'deleted_at' => is_null($user->deleted_at) ? now() : null,
            'updated_at' => now(),
        ]);

        $posUser = $request->session()->get('pos_user', []);
        self::logActivity(
            $posUser['full_name'] ?? 'مدير النظام',
            'إدارة المستخدمين',
            'نجحت',
            (is_null($user->deleted_at) ? 'حذف المستخدم: ' : 'استعادة المستخدم: ') . $user->full_name,
            'إدارة المستخدمين',
            isset($posUser['id']) ? (int) $posUser['id'] : null
        );

        return $this->usersBootstrapApi($request);
    }

    public function shiftsLogView(Request $request)
    {
        $this->ensureSeeded();
        $this->requireAdminPageAccess($request, 'admin.shifts');
        return view('admin.shifts_log');
    }

    public function shiftsLogApi(Request $request)
    {
        $this->ensureSeeded();
        if ($error = $this->adminAccessError($request, 'admin.shifts')) {
            return $error;
        }

        $validated = $request->validate([
            'date_mode' => ['sometimes', 'in:all,exact,before,after,range'],
            'date1' => ['required_if:date_mode,exact,before,after,range', 'date_format:Y-m-d'],
            'date2' => ['required_if:date_mode,range', 'date_format:Y-m-d'],
            'user' => ['nullable', 'string', 'max:120'],
        ]);
        $dateMode = $validated['date_mode'] ?? 'all';
        $date1    = $validated['date1'] ?? null;
        $date2    = $validated['date2'] ?? null;
        $user     = $validated['user'] ?? 'all';

        $q = DB::table('pos_shifts')->orderByDesc('started_at')->orderByDesc('id');

        if ($dateMode === 'exact' && $date1) {
            $q->where('shift_date', $date1);
        } elseif ($dateMode === 'before' && $date1) {
            $q->where('shift_date', '<=', $date1);
        } elseif ($dateMode === 'after' && $date1) {
            $q->where('shift_date', '>=', $date1);
        } elseif ($dateMode === 'range' && $date1 && $date2) {
            $q->whereBetween('shift_date', [min($date1, $date2), max($date1, $date2)]);
        }

        if ($user !== 'all' && $user !== '') {
            $q->where(function ($sub) use ($user) {
                $sub->where('started_by_name', $user)->orWhere('ended_by_name', $user);
            });
        }

        $shifts = $q->limit(500)->get();
        $usersList = DB::table('pos_users')->pluck('full_name')->unique()->values();
        $latestDate = DB::table('pos_shifts')->max('shift_date');

        return response()->json([
            'ok'          => true,
            'shifts'      => $shifts,
            'users'       => $usersList,
            'latest_date' => $latestDate ? substr((string) $latestDate, 0, 10) : null,
        ]);
    }

    public function loginLogView(Request $request)
    {
        $this->ensureSeeded();
        $this->requireAdminPageAccess($request, 'admin.login_log');
        return view('admin.login_log');
    }

    public function loginLogApi(Request $request)
    {
        $this->ensureSeeded();
        if ($error = $this->adminAccessError($request, 'admin.login_log')) {
            return $error;
        }

        $dateMode = $request->query('date_mode', 'exact');
        $date1    = $request->query('date1', now()->format('Y-m-d'));
        $date2    = $request->query('date2', now()->format('Y-m-d'));
        $user     = $request->query('user', 'all');
        $opType   = $request->query('op_type', 'all');
        $device   = trim((string) $request->query('device', ''));
        $desc     = trim((string) $request->query('description', ''));

        $q = DB::table('user_activity_logs')->orderBy('id', 'asc');

        if ($dateMode === 'exact' && $date1) {
            $q->where('log_date', $date1);
        } elseif ($dateMode === 'before' && $date1) {
            $q->where('log_date', '<=', $date1);
        } elseif ($dateMode === 'after' && $date1) {
            $q->where('log_date', '>=', $date1);
        } elseif ($dateMode === 'range' && $date1 && $date2) {
            $q->whereBetween('log_date', [min($date1, $date2), max($date1, $date2)]);
        }

        if ($user !== 'all' && $user !== '') {
            $q->where('user_name', $user);
        }
        if ($opType !== 'all' && $opType !== '') {
            $q->where('operation_type', $opType);
        }
        if ($device !== '') {
            $q->where('device_name', 'like', "%{$device}%");
        }
        if ($desc !== '') {
            $q->where(function ($sub) use ($desc) {
                $sub->where('description', 'like', "%{$desc}%")
                    ->orWhere('note', 'like', "%{$desc}%");
            });
        }

        $logs = $q->limit(1000)->get();
        $usersList = DB::table('pos_users')->pluck('full_name')->unique()->values();

        return response()->json([
            'ok'    => true,
            'logs'  => $logs,
            'users' => $usersList,
        ]);
    }

    public function safesView()
    {
        $this->ensureSeeded();
        return view('admin.safes');
    }

    private function calculateRealDrawerBalance(): float
    {
        $salesCash = Schema::hasTable('sales_invoices')
            ? (float) DB::table('sales_invoices')->whereNull('deleted_at')->where('status', 'closed')->where('payment_method', 'cash')->sum('paid_amount')
            : 0;

        $returnsCash = Schema::hasTable('sales_returns')
            ? (float) DB::table('sales_returns')->whereNull('deleted_at')->sum('cash_refund')
            : 0;

        $custIn = Schema::hasTable('customer_transactions')
            ? (float) DB::table('customer_transactions')->whereNull('deleted_at')->where('type', 'payment')->sum('amount')
            : 0;

        $custOut = Schema::hasTable('customer_transactions')
            ? (float) DB::table('customer_transactions')->whereNull('deleted_at')->where('type', 'refund')->sum('amount')
            : 0;

        // المشتريات ومرتجعاتها وسندات الموردين اللي من الدرج بس (الخزنة/البنك ليهم رصيدهم)
        $purchasesCash = Schema::hasTable('purchase_invoices')
            ? (float) DB::table('purchase_invoices')->whereNull('deleted_at')->where('source', 'drawer')->sum('paid')
                - (float) DB::table('purchase_returns')->whereNull('deleted_at')->where('source', 'drawer')->sum('cash_refund')
                + (float) DB::table('supplier_transactions')->whereNull('deleted_at')->where('source', 'drawer')->selectRaw("SUM(CASE WHEN type = 'payment' THEN amount WHEN type IN ('collection','refund') THEN -amount ELSE 0 END) s")->value('s')
            : 0;

        $expensesCash = Schema::hasTable('expenses')
            ? (float) DB::table('expenses')->whereNull('deleted_at')->sum('amount')
            : 0;

        $drawerSafe = Schema::hasTable('safes') ? DB::table('safes')->where('code', '001')->first() : null;
        $manualAdjust = $drawerSafe ? (float) $drawerSafe->balance : 0;

        return round($salesCash - $returnsCash + $custIn - $custOut - $purchasesCash - $expensesCash + $manualAdjust, 3);
    }

    public function safesBootstrapApi()
    {
        $this->ensureSeeded();

        $realDrawer = $this->calculateRealDrawerBalance();

        $safes = DB::table('safes')->orderBy('code', 'asc')->get()->map(function ($s) use ($realDrawer) {
            $computedVal = $s->code === '001' ? $realDrawer : (float) $s->balance;
            return [
                'id'              => $s->id,
                'code'            => $s->code,
                'name'            => $s->name,
                'type'            => $s->type,
                'description'     => $s->description ?? '',
                'paymentMethodAr' => $s->payment_method_ar ?? '',
                'paymentMethodEn' => $s->payment_method_en ?? '',
                'status'          => $s->status,
                'value'           => round($computedVal, 3),
                'isBasic'         => (bool) $s->is_basic,
                'isDeleted'       => !is_null($s->deleted_at),
            ];
        });

        $transactions = DB::table('safe_transactions')
            ->join('safes', 'safes.id', '=', 'safe_transactions.safe_id')
            ->select('safe_transactions.*', 'safes.name as safe_name')
            ->orderBy('safe_transactions.id', 'desc')
            ->limit(200)
            ->get();

        return response()->json([
            'ok'           => true,
            'safes'        => $safes,
            'transactions' => $transactions,
        ]);
    }

    public function saveSafeApi(Request $request)
    {
        $id   = $request->input('id');
        $name = trim((string) $request->input('name'));
        $type = $request->input('type', 'خزينة');

        if ($name === '') {
            return response()->json(['ok' => false, 'message' => 'أدخل اسم الخزنة'], 422);
        }

        $payload = [
            'name'              => $name,
            'type'              => $type,
            'description'       => trim((string) $request->input('description', '')),
            'payment_method_ar' => trim((string) $request->input('paymentMethodAr', '')),
            'payment_method_en' => trim((string) $request->input('paymentMethodEn', 'Cash')),
            'status'            => $request->input('status', 'مفعل'),
            'updated_at'        => now(),
        ];

        if ($id) {
            DB::table('safes')->where('id', $id)->update($payload);
        } else {
            $count = DB::table('safes')->count() + 1;
            $payload['uuid']       = (string) Str::uuid();
            $payload['code']       = str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $payload['is_basic']   = 0;
            $payload['created_at'] = now();
            DB::table('safes')->insert($payload);
        }

        return $this->safesBootstrapApi();
    }

    public function safeTransactionApi(Request $request)
    {
        $safeId    = (int) $request->input('safe_id');
        $toSafeId  = $request->input('to_safe_id') ? (int) $request->input('to_safe_id') : null;
        $type      = $request->input('type');
        $amount    = (float) $request->input('amount', 0);
        $statement = trim((string) $request->input('statement', ''));

        if ($amount <= 0) {
            return response()->json(['ok' => false, 'message' => 'أدخل مبلغاً أكبر من صفر'], 422);
        }

        $safe = DB::table('safes')->where('id', $safeId)->first();
        if (!$safe) {
            return response()->json(['ok' => false, 'message' => 'الخزنة غير موجودة'], 404);
        }

        $now = Carbon::now('Africa/Cairo');
        $posUser = $request->session()->get('pos_user', ['full_name' => 'مدير الفرع']);

        DB::transaction(function () use ($safe, $toSafeId, $type, $amount, $statement, $now, $posUser) {
            $before = (float) $safe->balance;
            $after  = $type === 'deposit' ? ($before + $amount) : ($before - $amount);

            DB::table('safes')->where('id', $safe->id)->update([
                'balance'    => $after,
                'updated_at' => $now,
            ]);

            DB::table('safe_transactions')->insert([
                'uuid'           => (string) Str::uuid(),
                'safe_id'        => $safe->id,
                'to_safe_id'     => $toSafeId,
                'tx_date'        => $now->format('Y-m-d'),
                'time_label'     => $now->format('Y/m/d - h:iA'),
                'type'           => $type,
                'amount'         => $amount,
                'balance_before' => $before,
                'balance_after'  => $after,
                'statement'      => $statement ?: ($type === 'deposit' ? 'إيداع نقدي' : ($type === 'withdraw' ? 'سحب نقدي' : 'تحويل بين الخزائن')),
                'user_name'      => $posUser['full_name'],
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);

            if ($type === 'transfer' && $toSafeId) {
                $targetSafe = DB::table('safes')->where('id', $toSafeId)->first();
                if ($targetSafe) {
                    $tBefore = (float) $targetSafe->balance;
                    $tAfter  = $tBefore + $amount;
                    DB::table('safes')->where('id', $targetSafe->id)->update([
                        'balance'    => $tAfter,
                        'updated_at' => $now,
                    ]);
                }
            }
        });

        self::logActivity($posUser['full_name'], 'صلاحية متاحة', '-', "حركة خزينة ({$safe->name}): {$amount} ج.م", $statement);

        return $this->safesBootstrapApi();
    }





// =========================================================================
    // 1. تحميل نسخة احتياطية مشفرة بالكامل (.nsbak) لا يمكن فتحها خارج النظام
    // =========================================================================
    public function downloadEncryptedBackup(Request $request)
    {
        \App\Support\License::nudge();
        if ($error = $this->adminAccessError($request, 'settings.manage')) {
            return $error;
        }

        try {
            $encryptedContent = $this->buildEncryptedBackup();
            $fileName = 'NextStore_Backup_' . now()->format('Y_m_d_His') . '.nsbak';
            $this->keepLocalBackupCopy($fileName, $encryptedContent); // نسخة كمان جوه البرنامج لو الملف المتحمّل ضاع

            return response($encryptedContent, 200, [
                'Content-Type'        => 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                'Cache-Control'       => 'no-store, no-cache',
            ]);
        } catch (\Throwable $e) {
            Log::error('Database backup creation failed.', ['exception' => $e]);
            return response()->json(['ok' => false, 'message' => 'تعذر إنشاء النسخة الاحتياطية. راجع سجل النظام.'], 500);
        }
    }

    /** نسخة احتياطية على الجهاز بس (قبل التحديث) ← اسم الملف */
    public function makeLocalBackup(): string
    {
        $name = 'NextStore_BeforeUpdate_' . now()->format('Y_m_d_His') . '.nsbak';
        $this->keepLocalBackupCopy($name, $this->buildEncryptedBackup());
        return $name;
    }

    /** يحفظ نسخة في storage/app/backups ويحتفظ بآخر 20 نسخة بس */
    private function keepLocalBackupCopy(string $fileName, string $content): string
    {
        $dir = storage_path('app/backups');
        is_dir($dir) || mkdir($dir, 0775, true);
        $path = $dir . DIRECTORY_SEPARATOR . $fileName;
        file_put_contents($path, $content, LOCK_EX);
        $files = glob($dir . DIRECTORY_SEPARATOR . 'NextStore_*.nsbak') ?: [];
        usort($files, fn ($x, $y) => filemtime($y) <=> filemtime($x));
        foreach (array_slice($files, 20) as $old) {
            @unlink($old);
        }
        return $path;
    }

    /** ملفات المحل المرفوعة (اللوجو وصور الإعدادات والفاتورة) من storage/app/public: [مسار نسبي => base64] */
    private function collectUploadedFiles(): array
    {
        $root = storage_path('app/public');
        if (!is_dir($root)) {
            return [];
        }
        $files = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getFilename() !== '.gitignore') {
                $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                $files[$rel] = base64_encode((string) file_get_contents($file->getPathname()));
            }
        }
        return $files;
    }

    /** يرجّع ملفات المحل زي ما كانت وقت النسخة بالظبط (اللي اتضاف بعدها بيتشال) */
    private function restoreUploadedFiles(array $files): void
    {
        $root = storage_path('app/public');
        foreach (array_keys($files) as $rel) {
            if (!is_string($rel) || $rel === '' || str_contains($rel, '..') || preg_match('#^([A-Za-z]:|/|\\\\)#', $rel)) {
                throw new \UnexpectedValueException('The backup contains an invalid file path.');
            }
        }
        if (is_dir($root)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $item) {
                if ($item->getFilename() === '.gitignore') {
                    continue;
                }
                $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
            }
        }
        foreach ($files as $rel => $b64) {
            $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            is_dir(dirname($path)) || mkdir(dirname($path), 0775, true);
            file_put_contents($path, base64_decode((string) $b64, true) ?: '');
        }
    }

    /** محتوى نسخة .nsbak مشفرة لقاعدة البيانات الحالية (يُستخدم للتحميل وقبل التحديث). */
    public function buildEncryptedBackup(): string
    {
            $driver = DB::connection()->getDriverName();
            $payload = [
                'system'     => 'NextStore_POS_Protected_Backup',
                'version'    => '2026.2',
                'driver'     => $driver,
                'created_at' => now()->toDateTimeString(),
            ];

            if ($driver === 'sqlite') {
                $dbPath = $this->sqliteDatabasePath();
                if (!is_file($dbPath)) {
                    throw new \RuntimeException('SQLite database file not found.');
                }
                // VACUUM INTO بيعمل لقطة كاملة ومتسقة حتى لو في جهاز تاني بيكتب في نفس اللحظة (WAL)
                $snapshot = tempnam(sys_get_temp_dir(), 'nsbak');
                @unlink($snapshot);
                try {
                    DB::connection()->getPdo()->exec('VACUUM INTO ' . DB::connection()->getPdo()->quote($snapshot));
                    $sqliteBinary = file_get_contents($snapshot);
                    if ($sqliteBinary === false || substr($sqliteBinary, 0, 16) !== "SQLite format 3\0") {
                        throw new \RuntimeException('Unable to read the SQLite snapshot.');
                    }
                } finally {
                    is_file($snapshot) && @unlink($snapshot);
                }
                $payload['raw_sqlite_base64'] = base64_encode($sqliteBinary);
            } elseif ($driver === 'mysql') {
                $tablesData = [];
                foreach (DB::select('SHOW TABLES') as $tableObj) {
                    $tableName = array_values((array) $tableObj)[0];
                    if ($tableName === 'migrations') {
                        continue;
                    }
                    $tablesData[$tableName] = DB::table($tableName)->get()->map(fn ($row) => (array) $row)->all();
                }
                $payload['tables_data'] = $tablesData;
            } else {
                throw new \RuntimeException('Unsupported database driver for backup.');
            }

            $payload['files'] = $this->collectUploadedFiles();

            $compressed = gzencode(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 9);
            if ($compressed === false) {
                throw new \RuntimeException('Unable to compress the database backup.');
            }
            return \Illuminate\Support\Facades\Crypt::encryptString(base64_encode($compressed));
    }

    // =========================================================================
    // 2. استيراد واستعادة النسخة الاحتياطية المشفرة (.nsbak)
    // =========================================================================
    public function restoreEncryptedBackup(Request $request)
    {
        if ($error = $this->adminAccessError($request, 'settings.manage')) {
            return $error;
        }

        $request->validate(['backup_file' => 'required|file|max:512000']);

        try {
            $encryptedContent = file_get_contents($request->file('backup_file')->getRealPath());
            if ($encryptedContent === false) {
                return response()->json(['ok' => false, 'message' => 'تعذر قراءة ملف النسخة الاحتياطية.'], 422);
            }
            $compressedBase64 = \Illuminate\Support\Facades\Crypt::decryptString($encryptedContent);
            $compressed = base64_decode($compressedBase64, true);
            $jsonString = $compressed === false ? false : gzdecode($compressed);
            if ($jsonString === false) {
                return response()->json([
                    'ok'      => false,
                    'message' => 'بيانات ملف النسخة الاحتياطية تالفة.',
                ], 422);
            }
            $payload = json_decode($jsonString, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($payload) || ($payload['system'] ?? '') !== 'NextStore_POS_Protected_Backup') {
                return response()->json(['ok' => false, 'message' => 'ملف النسخة الاحتياطية غير صالح أو لا ينتمي لنظام NextStore.'], 422);
            }

            $currentDriver = DB::connection()->getDriverName();

            if ($currentDriver === 'sqlite' && isset($payload['raw_sqlite_base64'])) {
                if (($payload['driver'] ?? null) !== 'sqlite') {
                    return response()->json(['ok' => false, 'message' => 'نوع قاعدة البيانات في الملف غير متوافق.'], 422);
                }
                $sqliteBinary = base64_decode($payload['raw_sqlite_base64'], true);
                if ($sqliteBinary === false || substr($sqliteBinary, 0, 16) !== "SQLite format 3\0") {
                    return response()->json([
                        'ok'      => false,
                        'message' => 'البيانات الداخلية للملف ليست قاعدة SQLite صالحة.',
                    ], 422);
                }

                $safety = $this->keepLocalBackupCopy('NextStore_BeforeRestore_' . now()->format('Y_m_d_His') . '.nsbak', $this->buildEncryptedBackup());
                $this->replaceSqliteDatabase($sqliteBinary);
                $this->afterRestore($request, $payload);

                return response()->json([
                    'ok'      => true,
                    'message' => 'تم استعادة النسخة الاحتياطية بالكامل (تاريخ النسخة: ' . ($payload['created_at'] ?? '') . '). البيانات قبل الاستعادة اتحفظت في: ' . basename($safety),
                    'relogin' => true,
                ]);
            }

            if ($currentDriver === 'mysql'
                && ($payload['driver'] ?? null) === 'mysql'
                && isset($payload['tables_data'])
                && is_array($payload['tables_data'])) {
                $safety = $this->keepLocalBackupCopy('NextStore_BeforeRestore_' . now()->format('Y_m_d_His') . '.nsbak', $this->buildEncryptedBackup());
                $this->restoreTableBackup($payload['tables_data']);
                $this->afterRestore($request, $payload);
                return response()->json([
                    'ok'      => true,
                    'message' => 'تم استبدال كل البيانات ببيانات النسخة الاحتياطية. البيانات قبل الاستعادة اتحفظت في: ' . basename($safety),
                    'relogin' => true,
                ]);
            }

            return response()->json([
                'ok'      => false,
                'message' => 'نوع قاعدة البيانات في الملف لا يتطابق مع الإعداد الحالي.',
            ], 422);
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            return response()->json([
                'ok'      => false,
                'message' => 'فشل فك تشفير الملف! هذا الملف غير صالح أو تم التلاعب به.',
            ], 422);
        } catch (\UnexpectedValueException $e) {
            return response()->json(['ok' => false, 'message' => 'بيانات النسخة الاحتياطية غير صالحة أو لا تطابق بنية قاعدة البيانات.'], 422);
        } catch (\JsonException $e) {
            return response()->json(['ok' => false, 'message' => 'محتوى النسخة الاحتياطية غير صالح.'], 422);
        } catch (\Throwable $e) {
            Log::error('Database backup restore failed.', ['exception' => $e]);
            return response()->json([
                'ok'      => false,
                'message' => 'تعذرت استعادة النسخة الاحتياطية. لم يتم اعتماد بيانات ناقصة؛ راجع سجل النظام.',
            ], 500);
        }
    }

    /** بعد الاستعادة: ملفات المحل، تحديث بنية الداتابيز لو النسخة أقدم، تفريغ الكاش، وتسجيل دخول من جديد */
    private function afterRestore(Request $request, array $payload): void
    {
        if (isset($payload['files']) && is_array($payload['files'])) {
            $this->restoreUploadedFiles($payload['files']);
        }
        try { // نسخة أقدم من البرنامج الحالي: تحديث البنية (لو فشل بيتعاد تلقائياً مع أول تشغيل للبرنامج)
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        } catch (\Throwable $e) {
            Log::warning('Post-restore migrate failed.', ['exception' => $e]);
        }
        \Illuminate\Support\Facades\Cache::flush();
        $request->hasSession() && $request->session()->flush();
    }

    private function sqliteDatabasePath(): string
    {
        $databaseName = DB::connection()->getDatabaseName();
        if ($databaseName === ':memory:' || str_starts_with($databaseName, 'file:')) {
            throw new \RuntimeException('SQLite backup restore requires a file-backed database.');
        }

        if (!preg_match('/^(?:[A-Za-z]:[\\\\\/]|\\\\\\\\|\/)/', $databaseName)) {
            $databaseName = base_path($databaseName);
        }

        return $databaseName;
    }

    private function isValidSqliteDatabase(string $path): bool
    {
        try {
            $pdo = new \PDO('sqlite:' . $path, null, null, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ]);
            $integrity = $pdo->query('PRAGMA integrity_check')->fetchColumn();
            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);

            return $integrity === 'ok'
                && in_array('sales_invoices', $tables, true)
                && in_array('items', $tables, true);
        } catch (\PDOException $e) {
            return false;
        }
    }

    private function replaceSqliteDatabase(string $sqliteBinary): void
    {
        $databasePath = $this->sqliteDatabasePath();
        $directory = dirname($databasePath);
        if (!is_dir($directory) || !is_writable($directory)) {
            throw new \RuntimeException('SQLite database directory is not writable.');
        }

        $temporaryPath = tempnam($directory, '.nextstore-restore-');
        if ($temporaryPath === false) {
            throw new \RuntimeException('Unable to stage the restored SQLite database.');
        }

        $rollbackPath = $databasePath . '.restore-' . Str::uuid() . '.bak';
        $originalExists = is_file($databasePath);
        $originalPermissions = $originalExists ? fileperms($databasePath) : false;
        $databaseReplaced = false;

        try {
            $written = file_put_contents($temporaryPath, $sqliteBinary, LOCK_EX);
            if ($written !== strlen($sqliteBinary) || !$this->isValidSqliteDatabase($temporaryPath)) {
                throw new \UnexpectedValueException('The restored SQLite file failed integrity validation.');
            }
            if ($originalPermissions !== false) {
                if (!chmod($temporaryPath, $originalPermissions & 0777)) {
                    throw new \RuntimeException('Unable to preserve SQLite database permissions.');
                }
            }

            if ($originalExists) {
                DB::connection()->getPdo()->query('PRAGMA wal_checkpoint(FULL)');
            }
            DB::purge();

            if ($originalExists && !rename($databasePath, $rollbackPath)) {
                throw new \RuntimeException('Unable to preserve the current SQLite database before restore.');
            }
            foreach (['-wal', '-shm', '-journal'] as $suffix) {
                $sidecarPath = $databasePath . $suffix;
                if (is_file($sidecarPath) && !unlink($sidecarPath)) {
                    throw new \RuntimeException('Unable to clear an old SQLite journal file.');
                }
            }
            if (!rename($temporaryPath, $databasePath)) {
                throw new \RuntimeException('Unable to replace the current SQLite database.');
            }
            $databaseReplaced = true;

            DB::reconnect();
            if (!$this->isValidSqliteDatabase($databasePath)) {
                throw new \RuntimeException('The restored SQLite database failed post-restore validation.');
            }
            if ($originalExists && is_file($rollbackPath) && !unlink($rollbackPath)) {
                Log::warning('The previous SQLite database backup could not be removed after restore.');
            }
        } catch (\Throwable $e) {
            DB::purge();
            foreach (['-wal', '-shm', '-journal'] as $suffix) {
                $sidecarPath = $databasePath . $suffix;
                if (is_file($sidecarPath) && !unlink($sidecarPath)) {
                    Log::warning('A SQLite sidecar could not be removed during restore rollback.');
                }
            }
            if ($originalExists && is_file($rollbackPath)) {
                if (!rename($rollbackPath, $databasePath)) {
                    Log::critical('Failed to restore the previous SQLite database after a failed backup restore.');
                }
            } elseif ($databaseReplaced && is_file($databasePath) && !unlink($databasePath)) {
                Log::critical('Failed to remove a partially restored SQLite database.');
            }
            DB::reconnect();
            throw $e;
        } finally {
            if (is_file($temporaryPath) && !unlink($temporaryPath)) {
                Log::warning('A temporary SQLite restore file could not be removed.');
            }
        }
    }

    private function restoreTableBackup(array $tablesData): void
    {
        if ($tablesData === []) {
            throw new \UnexpectedValueException('The backup contains no table data.');
        }

        $validatedTables = [];
        foreach ($tablesData as $tableName => $rows) {
            if (!is_string($tableName)
                || !preg_match('/^[A-Za-z0-9_]+$/', $tableName)
                || $tableName === 'migrations'
                || !Schema::hasTable($tableName)
                || !is_array($rows)) {
                throw new \UnexpectedValueException('The backup contains an invalid table definition.');
            }

            $columns = Schema::getColumnListing($tableName);
            foreach ($rows as $row) {
                if (!is_array($row) || array_diff(array_keys($row), $columns) !== []) {
                    throw new \UnexpectedValueException('The backup contains invalid row data.');
                }
            }
            $validatedTables[$tableName] = $rows;
        }

        $currentTables = array_map(
            fn ($table) => array_values((array) $table)[0],
            DB::select('SHOW TABLES')
        );
        $constraintsDisabled = false;
        try {
            Schema::disableForeignKeyConstraints();
            $constraintsDisabled = true;

            DB::transaction(function () use ($validatedTables, $currentTables) {
                foreach ($currentTables as $tableName) {
                    if ($tableName !== 'migrations') {
                        DB::table($tableName)->delete();
                    }
                }

                foreach ($validatedTables as $tableName => $rows) {
                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($tableName)->insert($chunk);
                    }
                }
            });
        } finally {
            if ($constraintsDisabled) {
                Schema::enableForeignKeyConstraints();
            }
        }
    }

    // =========================================================================
    // 3. تصفير النظام بالكامل (Zero Reset) — مسح الفواتير والحركات وتصفير الأرصدة مع بقاء الأصناف والعملاء والموردين
    // =========================================================================
    public function factoryZeroReset(Request $request)
    {
        if ($error = $this->adminAccessError($request, 'settings.manage')) {
            return $error;
        }
        // باسورد مدير مرتين (نفس الباسورد) + mode=full يمسح كمان الأصناف والعملاء والموردين وكل الداتا (البرنامج يرجع جديد، المستخدمين والإعدادات بس)
        $pass = (string) $request->input('password');
        $mgr = $pass !== '' && $pass === (string) $request->input('password2') ? DB::table('pos_users')->whereNull('deleted_at')->where('is_active', 1)
            ->whereIn('role', ['system_admin', 'branch_admin'])->get()->first(fn ($m) => Hash::check($pass, $m->password)) : null;
        if (!$mgr) {
            return response()->json(['ok' => false, 'message' => $pass !== (string) $request->input('password2') ? 'الباسوردين مش زي بعض' : 'باسورد المدير غلط'], 422);
        }
        $full = $request->input('mode') === 'full';

        $this->ensureSeeded();
        $posUser = $request->session()->get('pos_user', []);
        $now = Carbon::now('Africa/Cairo');
        $constraintsDisabled = false;

        try {
            Schema::disableForeignKeyConstraints();
            $constraintsDisabled = true;

            $newShiftId = DB::transaction(function () use ($posUser, $now, $full) {
                $transactionalTables = [
                    'delivery_run_items',
                    'delivery_runs',
                    'orders',
                    'order_items',
                    'pos_orders',
                    'pos_order_items',
                    'sales_returns',
                    'sales_return_items',
                    'sales_invoice_items',
                    'sales_invoices',
                    'purchases',
                    'purchase_items',
                    'purchase_returns',
                    'purchase_return_items',
                    'purchase_invoice_items',
                    'purchase_invoices',
                    'item_movements',
                    'stock_adjustments',
                    'stock_adjustment_items',
                    'warehouse_orders',
                    'inventory_orders',
                    'inventory_order_items',
                    'admin_permissions',
                    'inventory_permissions',
                    'inventory_permission_items',
                    'manufacturing_batches',
                    'manufacturing_batch_items',
                    'customer_transactions',
                    'customer_notes',
                    'supplier_transactions',
                    'expenses',
                    'employee_transactions',
                    'employee_settlements',
                    'safe_transactions',
                    'pos_safe_transactions',
                    'suspended_invoices',
                    'pos_shifts',
                ];
                // ترقيم الفواتير والمرتجعات يبدأ من 1 (نحتفظ بحماية الساعة clock_last_seen)
                if (Schema::hasTable('sequences')) {
                    DB::table('sequences')->where('key', '!=', 'clock_last_seen')->delete();
                }

                if ($full) {
                    array_push($transactionalTables, 'items', 'categories', 'customers', 'delivery_zones', 'delivery_riders', 'offers', 'offer_items', 'coupons', 'coupon_batches',
                        'employees', 'cash_handovers', 'shift_custody', 'cash_counts', 'cart_audits', 'security_alerts', 'whatsapp_messages', 'remote_vouchers', 'remote_orders', 'remote_counts',
                        'idempotency_keys', 'user_activity_logs');
                }
                if ($full && Schema::hasTable('suppliers')) { // المورد النقدي الثابت بيفضل
                    DB::table('suppliers')->when(Schema::hasColumn('suppliers', 'is_system'), fn ($q) => $q->where('is_system', false))->delete();
                }
                foreach ($transactionalTables as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }

                if (Schema::hasTable('items')) {
                    $itemUpdate = ['qty' => 0];
                    foreach (['last_move_date', 'last_buy_date'] as $col) {
                        if (Schema::hasColumn('items', $col)) {
                            $itemUpdate[$col] = null;
                        }
                    }
                    if (Schema::hasColumn('items', 'has_purchase_invoice')) {
                        $itemUpdate['has_purchase_invoice'] = false;
                    }
                    if (Schema::hasColumn('items', 'is_synced')) {
                        $itemUpdate['is_synced'] = false;
                    }
                    DB::table('items')->update($itemUpdate);
                }

                if (Schema::hasTable('customers')) {
                    $custUpdate = [];
                    foreach (['opening_balance', 'balance', 'current_balance', 'debit', 'credit'] as $col) {
                        if (Schema::hasColumn('customers', $col)) {
                            $custUpdate[$col] = 0;
                        }
                    }
                    if (Schema::hasColumn('customers', 'balance_type')) {
                        $custUpdate['balance_type'] = 'debit';
                    }
                    if (!empty($custUpdate)) {
                        DB::table('customers')->update($custUpdate);
                    }
                }

                if (Schema::hasTable('suppliers')) {
                    $suppUpdate = [];
                    foreach (['opening_balance', 'balance', 'current_balance', 'total_purchases', 'invoices_count'] as $col) {
                        if (Schema::hasColumn('suppliers', $col)) {
                            $suppUpdate[$col] = 0;
                        }
                    }
                    if (Schema::hasColumn('suppliers', 'balance_type')) {
                        $suppUpdate['balance_type'] = 'credit';
                    }
                    if (!empty($suppUpdate)) {
                        DB::table('suppliers')->update($suppUpdate);
                    }
                }

                if (Schema::hasTable('safes')) {
                    $safeUpdate = [];
                    foreach (['opening_balance', 'balance'] as $column) {
                        if (Schema::hasColumn('safes', $column)) {
                            $safeUpdate[$column] = 0;
                        }
                    }
                    if (Schema::hasColumn('safes', 'is_synced')) {
                        $safeUpdate['is_synced'] = false;
                    }
                    if ($safeUpdate !== []) {
                        DB::table('safes')->update($safeUpdate);
                    }
                }

                $newShiftId = null;
                if (Schema::hasTable('pos_shifts')) {
                    $startedByName = $posUser['full_name'] ?? $posUser['name'] ?? 'مدير النظام';
                    $newShiftId = DB::table('pos_shifts')->insertGetId([
                        'uuid'               => (string) Str::uuid(),
                        'shift_no'           => 1,
                        'status'             => 'open',
                        'shift_date'         => $now->toDateString(),
                        'started_at'         => $now,
                        'started_time_label' => $now->format('Y/m/d - h:iA'),
                        'started_by_id'      => $posUser['id'] ?? null,
                        'started_by_name'    => $startedByName,
                        'start_device'       => strtoupper(gethostname() ?: 'DESKTOP-0BV4S0U'),
                        'created_at'         => $now,
                        'updated_at'         => $now,
                    ]);
                }

                self::logActivity(
                    $posUser['full_name'] ?? $posUser['name'] ?? 'مدير النظام',
                    'تصفير النظام',
                    'نجحت',
                    'تم مسح حركات النظام وتصفير المخزون والأرصدة مع الاحتفاظ بالبيانات الأساسية',
                    '',
                    isset($posUser['id']) ? (int) $posUser['id'] : null
                );

                return $newShiftId;
            });

            if ($newShiftId !== null) {
                $posUser['shift_id'] = $newShiftId;
                $posUser['shift_no'] = 1;
                $request->session()->put('pos_user', $posUser);
            }
            $request->session()->put('pos_shift_number', 1);

            return response()->json([
                'ok'      => true,
                'message' => 'تم حذف الفواتير والحركات وتصفير أرصدة المخزون والعملاء والموردين والخزائن، مع الاحتفاظ بالبيانات الأساسية وسجل التدقيق.',
            ]);
        } catch (\Throwable $e) {
            Log::error('System zero reset failed.', ['exception' => $e]);
            return response()->json([
                'ok'      => false,
                'message' => 'تعذر إكمال تصفير النظام. راجع سجل النظام.',
            ], 500);
        } finally {
            if ($constraintsDisabled) {
                Schema::enableForeignKeyConstraints();
            }
        }
    }









}


