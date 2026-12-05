<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cloud Pro: حسابات التجار ومستخدميهم + داتا الفروع الكاملة + الجرد بالموبايل + ترخيص لكل جهاز */
return new class extends Migration
{
    public function up(): void
    {
        $add = function (string $table, array $cols) {
            Schema::table($table, function (Blueprint $t) use ($table, $cols) {
                foreach ($cols as $c => $fn) {
                    if (!Schema::hasColumn($table, $c)) $fn($t, $c);
                }
            });
        };
        $str = fn ($n = 150) => fn ($t, $c) => $t->string($c, $n)->nullable();
        $dec = fn ($t, $c) => $t->decimal($c, 14, 3)->default(0);
        $dt = fn ($t, $c) => $t->dateTime($c)->nullable();

        Schema::create('cloud_users', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('merchant_id')->index(); $t->string('name', 120); $t->string('username', 60)->unique(); $t->string('password');
            $t->string('role', 10)->default('user'); $t->text('permissions')->nullable(); $t->text('stores')->nullable(); $t->boolean('active')->default(true);
            $t->dateTime('last_login_at')->nullable(); $t->timestamps();
        });
        $add('cloud_items', ['cost' => $dec, 'category' => $str(), 'unit' => $str(30), 'sub_units' => fn ($t, $c) => $t->text($c)->nullable()]);
        $add('cloud_invoices', ['cost_total' => $dec, 'profit_total' => $dec, 'returns_value' => $dec, 'created_by' => $str(), 'payment_type' => $str(30), 'invoice_time' => $dt]);
        $add('cloud_vouchers', ['created_by' => $str(120)]);
        foreach ([
            'cloud_invoice_items' => fn ($t) => [$t->unsignedBigInteger('invoice_local_id')->index(), $t->unsignedBigInteger('item_local_id')->nullable(), $t->string('name')->nullable(),
                $t->string('barcode', 100)->nullable(), $t->decimal('qty', 14, 3)->default(0), $t->decimal('returned_qty', 14, 3)->default(0), $t->decimal('price', 14, 2)->default(0),
                $t->decimal('total', 14, 2)->default(0), $t->decimal('cost', 14, 2)->default(0), $t->date('invoice_date')->nullable()->index()],
            'cloud_expenses' => fn ($t) => [$t->date('expense_date')->nullable()->index(), $t->string('account_name')->nullable(), $t->string('item_name')->nullable(),
                $t->decimal('amount', 14, 2)->default(0), $t->string('created_by')->nullable()],
            'cloud_returns' => fn ($t) => [$t->date('return_date')->nullable()->index(), $t->string('invoice_number', 40)->nullable(), $t->string('customer_name')->nullable(),
                $t->decimal('total', 14, 2)->default(0), $t->decimal('cost_total', 14, 2)->default(0), $t->string('user_name')->nullable()],
        ] as $name => $cols) {
            Schema::create($name, function (Blueprint $t) use ($cols) {
                $t->id(); $t->string('store_uuid', 40); $t->unsignedBigInteger('local_id'); $cols($t); $t->boolean('deleted')->default(false); $t->timestamps();
                $t->unique(['store_uuid', 'local_id']);
            });
        }

        // الجرد: ملف لكل فرع، وسطر لكل صنف (المتسجل وقت العدّ + اللي اتعدّ + مين وإمتى + سجل التعديلات + القفل)
        Schema::create('cloud_counts', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('merchant_id')->index(); $t->string('store_uuid', 40)->index(); $t->string('name', 120); $t->boolean('blind')->default(false);
            $t->string('status', 12)->default('open'); $t->string('created_by', 120)->nullable(); $t->string('approved_by', 120)->nullable();
            $t->dateTime('approved_at')->nullable(); $t->dateTime('applied_at')->nullable(); $t->text('result')->nullable(); $t->timestamps();
        });
        Schema::create('cloud_count_lines', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('count_id')->index(); $t->unsignedBigInteger('item_local_id'); $t->string('name'); $t->string('barcode', 100)->nullable();
            $t->decimal('expected', 14, 3)->nullable(); $t->decimal('counted', 14, 3)->nullable(); $t->decimal('cost', 14, 2)->default(0);
            $t->string('counted_by', 120)->nullable(); $t->dateTime('counted_at')->nullable(); $t->text('history')->nullable();
            $t->unsignedBigInteger('lock_user')->nullable(); $t->dateTime('lock_until')->nullable(); $t->timestamps();
            $t->unique(['count_id', 'item_local_id']);
        });
        // على جهاز الفرع: الجرد المعتمد اللي نزل واتطبق مرة واحدة
        Schema::create('remote_counts', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('remote_id')->unique(); $t->string('name', 120); $t->string('doc_code', 40)->nullable(); $t->boolean('acked')->default(false); $t->timestamps();
        });
        $add('remote_vouchers', ['created_by' => $str(120)]);

        // ترخيص لكل جهاز: الطلب بنوعه (رئيسي/تابع) والجهاز التابع بترخيصه
        $add('hq_requests', ['role' => fn ($t, $c) => $t->string($c, 10)->default('main'), 'parent_fp' => $str(64)]);
        $add('hq_devices', ['fingerprint' => fn ($t, $c) => $t->string($c, 64)->nullable()->index(), 'plan' => $str(40), 'expires_at' => $dt, 'status' => fn ($t, $c) => $t->string($c, 20)->default('active')]);
    }

    public function down(): void
    {
        foreach (['cloud_users', 'cloud_invoice_items', 'cloud_expenses', 'cloud_returns', 'cloud_counts', 'cloud_count_lines', 'remote_counts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
