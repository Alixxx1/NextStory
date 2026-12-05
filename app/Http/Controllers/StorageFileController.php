<?php

namespace App\Http\Controllers;

/** /storage/* (اللوجو والصور المرفوعة) من storage/app/public مباشرة بدل junction في فولدر البرنامج:
 * مسح فولدر البرنامج وقت التحديث كان بيمشي ورا الـ junction ويمسح صور المحل من بيانات المستخدم. */
class StorageFileController extends Controller
{
    public function show(string $path)
    {
        $root = realpath(storage_path('app/public'));
        $file = $root ? realpath($root . DIRECTORY_SEPARATOR . $path) : false;
        abort_unless($file && is_file($file) && str_starts_with($file, $root . DIRECTORY_SEPARATOR), 404);
        return response()->file($file, ['Cache-Control' => 'private, max-age=86400']);
    }
}
