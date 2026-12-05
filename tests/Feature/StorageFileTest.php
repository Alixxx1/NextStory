<?php

namespace Tests\Feature;

use Tests\TestCase;

/** /storage/* بيتقري من storage/app/public من غير junction (التحديث كان بيمسح اللوجو) ومن غير الخروج برّه الفولدر. */
class StorageFileTest extends TestCase
{
    public function test_uploaded_logo_is_served_and_paths_outside_are_blocked(): void
    {
        $dir = storage_path('app/public/settings');
        @mkdir($dir, 0777, true);
        file_put_contents($f = $dir . '/ns-test-logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        try {
            $this->get('/storage/settings/ns-test-logo.png')->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->get('/storage/settings/missing.png')->assertNotFound();
            $this->get('/storage/..%2F..%2F.env')->assertNotFound();
            $this->get('/storage/../app/public/../../.env')->assertNotFound();
        } finally {
            @unlink($f);
        }
    }
}
