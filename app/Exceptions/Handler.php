<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        // أخطاء السيرفر الحقيقية بس (مش التحقق/صلاحيات/404) ← أخطاء الفروع في لوحة المالك
        $this->reportable(function (Throwable $e) {
            if ($this->shouldntReport($e) || $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) return;
            \App\Support\ErrorReport::record('server', class_basename($e) . ': ' . $e->getMessage(), str_replace(base_path(), '', $e->getFile()) . ':' . $e->getLine());
        });
    }
}
