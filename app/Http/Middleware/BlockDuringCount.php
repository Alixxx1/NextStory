<?php

namespace App\Http\Middleware;

use App\Support\CountLock;
use Closure;
use Illuminate\Http\Request;

/** وقت جرد بقفل: أي عملية بتكتب (بيع/مرتجع/مشتريات/سند/تعديل...) بترجع 423، والقراية عادي */
class BlockDuringCount
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethodSafe() || $request->is(...CountLock::OPEN) || $request->is(config('license.portal'), config('license.portal') . '/*') || !($lock = CountLock::current())) {
            return $next($request);
        }
        $msg = $lock['name'] . ' شغال: البيع وأي عمليات موقوفة لحد ما المدير يعتمد الجرد.';
        return $request->expectsJson() || $request->is('api/*')
            ? response()->json(['ok' => false, 'count_lock' => true, 'message' => $msg], 423)
            : back()->with('err', $msg);
    }
}
