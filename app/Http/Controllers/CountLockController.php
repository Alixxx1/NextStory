<?php

namespace App\Http\Controllers;

use App\Support\CountLock;
use App\Support\SecurityAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** فتح البيع للطوارئ من الجهاز نفسه وقت جرد بقفل (لو النت فصل والجرد اتعتمد ومش واصل) — بباسورد المدير وبيتسجل تنبيه */
class CountLockController extends Controller
{
    public function override(Request $r)
    {
        $pass = (string) $r->validate(['password' => 'required|string|max:255'])['password'];
        $mgr = DB::table('pos_users')->whereNull('deleted_at')->where('is_active', 1)->whereIn('role', ['system_admin', 'branch_admin'])->get()
            ->first(fn ($m) => Hash::check($pass, $m->password));
        if (!$mgr) {
            return response()->json(['ok' => false, 'message' => 'باسورد المدير غلط'], 422);
        }
        $lock = CountLock::override();
        $lock && SecurityAlert::raise('count_lock_override', 'فتح البيع للطوارئ أثناء الجرد', ['الجرد' => $lock['name'], 'المدير' => $mgr->full_name], null, (string) $lock['id'], 'danger');
        return response()->json(['ok' => true]);
    }
}
