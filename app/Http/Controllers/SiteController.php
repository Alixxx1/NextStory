<?php

namespace App\Http\Controllers;

use App\Support\Releases;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** الموقع العام على سيرفر المالك (nextstoreapp.com): الصفحة الرئيسية + تحميل الإصدارات. على جهاز الكاشير "/" بتفتح البرنامج. */
class SiteController extends Controller
{
    public function home()
    {
        if (!config('license.hq_enabled')) {
            return redirect(session()->has('pos_user') ? '/pos/archive' : '/login');
        }
        $wa = preg_replace('/\D/', '', (string) Releases::setting('whatsapp'));
        $wa = str_starts_with($wa, '01') ? '2' . $wa : $wa;
        return view('site.home', ['releases' => Releases::all(), 'wa' => $wa]);
    }

    /** /download = الأحدث، /download/1.0.12 = إصدار بعينه. العدّاد بيزيد مرة لكل تحميل (مش لكل جزء Range). */
    public function download(Request $r, ?string $version = null)
    {
        $rel = Releases::find($version);
        $path = $rel ? Releases::dir($rel->file) : null;
        abort_unless($path && is_file($path), 404);
        if (!preg_match('/^bytes=(?!0-)/', (string) $r->header('Range'))) {
            DB::table('hq_releases')->where('id', $rel->id)->increment('downloads');
        }
        $name = 'NextStore POS Setup ' . $rel->version . '.exe';
        if (config('license.releases_accel')) { // Nginx بيبعت الملف بنفسه (internal) فـ PHP ما يفضلش ماسك العامل طول التحميل
            return response('', 200, ['X-Accel-Redirect' => '/_releases/' . $rel->file, 'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="' . $name . '"']);
        }
        return response()->download($path, $name, ['Content-Type' => 'application/octet-stream']);
    }

    public function latest()
    {
        return response()->json(Releases::payload(Releases::latest()))->header('Cache-Control', 'public, max-age=60');
    }
}
