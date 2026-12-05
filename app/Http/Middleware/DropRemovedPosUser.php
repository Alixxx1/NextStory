<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Admin\AdminAuthController;
use App\Support\PosAuth;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** المستخدم اتمسح أو اتوقف أو باسورده اتغير أو ورديته اتقفلت ← جلسته بتتقفل في أول طلب، قبل أي صفحة أو API (حتى اللي برّه pos.auth زي النسخ الاحتياطي والتصفير) */
class DropRemovedPosUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->hasSession() ? $request->session()->get('pos_user') : null;
        if ($user === null) {
            return $next($request);
        }
        $row = is_array($user) ? DB::table('pos_users')->where('id', $user['id'] ?? 0)->where('is_active', 1)->whereNull('deleted_at')->first(['role', 'role_label', 'permissions', 'password']) : null;
        $shiftClosed = $row && isset($user['pw'], $user['shift_id']) && DB::table('pos_shifts')->where('id', $user['shift_id'])->where('status', '!=', 'open')->exists(); // الوردية اتقفلت (من الموقع) ← دخول تاني يفتح وردية جديدة
        if (!$row || $shiftClosed || (isset($user['pw']) && $user['pw'] !== AdminAuthController::pwStamp($row->password))) {
            $request->session()->forget(['pos_user', 'pos_temp_authorized_permissions', 'pos_temp_authorized_by']);
            $request->session()->regenerate();
        } elseif (isset($user['pw'])) { // الدور والصلاحيات من الداتابيز: أي تغيير من المدير بيمشي من أول طلب
            $perms = in_array($row->role, PosAuth::MANAGER_ROLES, true) ? array_keys(AdminAuthController::allSystemPermissions()) : (json_decode($row->permissions ?? '[]', true) ?: []);
            if ($user['role'] !== $row->role || $user['permissions'] != $perms) {
                $request->session()->put('pos_user', ['role' => $row->role, 'role_label' => $row->role_label, 'permissions' => $perms] + $user);
            }
        }
        return $next($request);
    }
}
