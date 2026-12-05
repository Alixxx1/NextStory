<?php

namespace Tests\Feature;

use App\Support\Releases;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** الموقع العام: الصفحة الرئيسية، رفع الإصدارات على أجزاء من لوحة المالك، التحميل بعدّاد، و/api/releases/latest */
class ReleasesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class, \Illuminate\Routing\Middleware\ThrottleRequests::class]);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'license.enforce' => false, 'license.hq_enabled' => true, 'cache.default' => 'array']);
        DB::purge('sqlite');
        Artisan::call('migrate:fresh', ['--force' => true]);
    }

    protected function tearDown(): void
    {
        foreach (glob(Releases::dir('NextStore-POS-Setup-9.*')) ?: [] as $f) @unlink($f);
        parent::tearDown();
    }

    private function upload(array $hq, string $version, bool $hidden = false): void
    {
        $id = bin2hex(random_bytes(16));
        $exe = 'MZ' . str_repeat('x', 1536 * 1024); // 1.5MB على جزئين
        $parts = str_split($exe, 1024 * 1024);
        $off = 0;
        foreach ($parts as $p) {
            $this->withSession($hq)->post('/ns-hq-portal/releases/chunk', ['upload' => $id, 'offset' => $off, 'chunk' => UploadedFile::fake()->createWithContent('c', $p)])
                ->assertOk()->assertJson(['size' => $off += strlen($p)]);
        }
        // جزء مكرر بـ offset قديم ← 409 بالحجم الحالي ومن غير ما يتضاف تاني
        $this->withSession($hq)->post('/ns-hq-portal/releases/chunk', ['upload' => $id, 'offset' => 0, 'chunk' => UploadedFile::fake()->createWithContent('c', $parts[0])])
            ->assertStatus(409)->assertJson(['size' => strlen($exe)]);
        $this->withSession($hq)->post('/ns-hq-portal/releases', ['version' => $version, 'notes' => "ميزة أولى\nإصلاح تاني", 'upload' => $id, 'hidden' => $hidden ? 1 : null])->assertRedirect();
    }

    public function test_owner_uploads_release_and_it_appears_on_homepage_and_downloads(): void
    {
        $this->get('/')->assertOk()->assertSee('البرنامج اللي بيقولك الحقيقة')->assertSee('og:image', false)->assertDontSee('ج/شهر');
        $this->get('/ns-hq-portal/releases')->assertRedirect(); // للمالك بس
        $this->get('/ns-hq-portal');
        $hq = ['hq_admin' => 1, 'hq_pw' => substr(sha1((string) DB::table('hq_admins')->where('id', 1)->value('password')), 0, 16)];

        $this->upload($hq, '9.0.9');
        $this->upload($hq, '9.0.10');
        $this->upload($hq, '9.1.0', true);
        $this->assertSame(3, DB::table('hq_releases')->count());

        // ملف مش exe بيترفض
        $bad = bin2hex(random_bytes(16));
        $this->withSession($hq)->post('/ns-hq-portal/releases/chunk', ['upload' => $bad, 'offset' => 0, 'chunk' => UploadedFile::fake()->createWithContent('c', str_repeat('a', 1100000))])->assertOk();
        $this->withSession($hq)->post('/ns-hq-portal/releases', ['version' => '9.2.0', 'upload' => $bad])->assertSessionHas('err');

        // الأحدث بالرقم (9.0.10 > 9.0.9) والمخفي مش ظاهر
        $this->getJson('/api/releases/latest')->assertOk()->assertJson(['version' => '9.0.10'])->assertJsonPath('url', url('/download/9.0.10'));
        $this->get('/')->assertSee('9.0.10')->assertSee('9.0.9')->assertSee('إصلاح تاني')->assertDontSee('9.1.0');
        $this->withSession($hq)->get('/ns-hq-portal/releases')->assertOk()->assertSee('9.1.0')->assertSee('مخفي')->assertSee('نسخ الفروع');

        $this->get('/download')->assertOk()->assertHeader('content-disposition', 'attachment; filename="NextStore POS Setup 9.0.10.exe"');
        $this->get('/download/9.0.9')->assertOk();
        $this->get('/download/9.0.9', ['Range' => 'bytes=500-'])->assertStatus(206); // كمّلة تحميل ما تتعدّش
        $this->get('/download/9.1.0')->assertNotFound();
        $this->assertSame([1, 1], DB::table('hq_releases')->whereIn('version', ['9.0.10', '9.0.9'])->orderBy('id')->pluck('downloads')->map(fn ($v) => (int) $v)->all());

        $id = DB::table('hq_releases')->where('version', '9.1.0')->value('id');
        $this->withSession($hq)->post("/ns-hq-portal/releases/$id", ['do' => 'toggle']);
        $this->getJson('/api/releases/latest')->assertJson(['version' => '9.1.0']);
        $this->withSession($hq)->post("/ns-hq-portal/releases/$id", ['do' => 'delete']);
        $this->assertFileDoesNotExist(Releases::dir('NextStore-POS-Setup-9.1.0.exe'));
        $this->withSession($hq)->post('/ns-hq-portal/releases', ['whatsapp' => '0100 123 4567']);
        $this->get('/')->assertSee('wa.me/201001234567', false);
    }

    public function test_cashier_device_root_still_opens_login(): void
    {
        config(['license.hq_enabled' => false]);
        $this->get('/')->assertRedirect('/login');
        $this->get('/download')->assertNotFound();
    }
}
