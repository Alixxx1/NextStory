<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** سطور المشتريات القديمة كلها اتسجلت "قطعة" من غير باركود ← وحدة وباركود الصنف نفسه (الكميات والأسعار ما بتتلمسش) */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('purchase_invoice_items') || !Schema::hasTable('items')) return;
        DB::table('purchase_invoice_items as l')->join('items as i', 'i.id', '=', 'l.item_id')->where('l.unit', 'قطعة')->where('l.quantity_type', 'piece')->where(fn ($q) => $q->whereNull('l.barcode')->orWhere('l.barcode', ''))
            ->orderBy('l.id')->select(['l.id', 'i.unit', 'i.barcode'])->get()
            ->each(fn ($r) => DB::table('purchase_invoice_items')->where('id', $r->id)->update(['unit' => $r->unit ?: 'قطعة', 'barcode' => $r->barcode ?: '', 'quantity_type' => in_array($r->unit, ['كيلو', 'لتر']) ? 'weight' : 'piece']));
    }

    public function down(): void
    {
    }
};
