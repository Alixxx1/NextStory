<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Supplier extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'opening_balance' => 'float',
        'balance' => 'float',
        'is_synced' => 'boolean',
        'is_system' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public const CASH_NAME = 'مورد نقدي';

    /** المورد النقدي الثابت (is_system، كود 000): موجود دايماً، أول واحد في أي اختيار، وما يتمسحش */
    public static function cash(): self
    {
        $s = static::where('is_system', true)->first()
            ?? static::whereIn('company', [self::CASH_NAME, 'مورد نقدي عام'])->orderBy('id')->first();
        if ($s) {
            if (!$s->is_system || $s->code !== '000') $s->update(['is_system' => true, 'code' => '000']);
            return $s;
        }
        return static::create(['code' => '000', 'company' => self::CASH_NAME, 'contact' => self::CASH_NAME, 'opening_balance' => 0, 'balance' => 0, 'balance_type' => 'credit', 'is_system' => true]);
    }

    /** 'cash-supplier' أو فاضي أو مش رقم ← المورد النقدي */
    public static function resolveId($id): int
    {
        return is_numeric($id) && static::withTrashed()->whereKey((int) $id)->exists() ? (int) $id : static::cash()->id;
    }

    public function invoices()
    {
        return $this->hasMany(PurchaseInvoice::class, 'supplier_id');
    }

    public function transactions()
    {
        return $this->hasMany(SupplierTransaction::class, 'supplier_id')->orderByDesc('id');
    }
}
