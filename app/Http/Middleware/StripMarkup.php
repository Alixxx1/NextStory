<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/** أي نص داخل فيه وسم HTML (<img ...) بيتحول لـ ‹ قبل الحفظ: اسم عميل/صنف/مستخدم ما يشتغلش كود على شاشة المدير.
 *  مستثنى: الباسوردات، ومزامنة الفروع مع السيرفر (موقّعة وبتتعرض escaped) */
class StripMarkup extends TransformsRequest
{
    public function handle($request, \Closure $next)
    {
        return $request->is('api/cloud/*', 'api/hq/*') ? $next($request) : parent::handle($request, $next);
    }

    protected function transform($key, $value)
    {
        // html = صفوف سلة الفاتورة المعلقة نفسها (كانت بتتحول لنص فالمعلقة ترجع كود HTML وما تتحفظش)
        return is_string($value) && !str_contains($key, 'password') && !preg_match('/(^|\.)html$/', $key) ? preg_replace('/<(?=[a-z\/!?])/i', '‹', $value) : $value;
    }
}
