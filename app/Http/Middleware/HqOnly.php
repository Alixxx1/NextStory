<?php

namespace App\Http\Middleware;

use App\Support\Hq;
use Closure;

/** لوحة المالك وAPI التراخيص والسحابة تعمل على سيرفر المالك فقط (HQ_ENABLED=true) وإلا 404. hq:auth يطلب دخول المالك. */
class HqOnly
{
    public function handle($request, Closure $next, ?string $auth = null)
    {
        abort_unless(config('license.hq_enabled'), 404);
        Hq::seed();
        if ($auth && session('hq_admin')) {
            $pw = \Illuminate\Support\Facades\DB::table('hq_admins')->where('id', session('hq_admin'))->value('password');
            if (!$pw || substr(sha1($pw), 0, 16) !== session('hq_pw')) {
                session()->forget(['hq_admin', 'hq_pw']);
            }
        }
        return $auth && !session('hq_admin') ? redirect('/' . config('license.portal')) : $next($request);
    }
}
