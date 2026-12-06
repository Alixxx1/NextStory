<?php

namespace App\Http\Controllers\Suppliers;

use App\Http\Controllers\Controller;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\SupplierTransaction;
use App\Support\Safe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    // =========================================================================
    // 1. شاشة قائمة الموردين (/suppliers)
    // =========================================================================
    public function index()
    {
        return view('suppliers.index', [
            'initialSuppliers' => $this->getFormattedSuppliersList(),
        ]);
    }

    // 2. شاشة حساب وكشف تعاملات المورد (/suppliers/show) — بيانات المورد المختار بس
    public function show(Request $request)
    {
        return view('suppliers.show', $this->buildShowBootstrapPayload($request));
    }

    // 3. شاشة تقرير دفعات الموردين (/suppliers/payments)
    public function payments()
    {
        return view('suppliers.payments', $this->buildPaymentsReportPayload());
    }

    // =========================================================================
    // 4. API قائمة الموردين وإحصائياتهم
    // =========================================================================
    public function listApi()
    {
        return response()->json([
            'status' => 'success',
            'suppliers' => $this->getFormattedSuppliersList(),
        ]);
    }

    private function getFormattedSuppliersList(): array
    {
        $statsBySupplier = PurchaseInvoice::select(
            'supplier_id',
            DB::raw('COUNT(*) as invoices_count'),
            DB::raw('SUM(total) as total_purchases'),
            DB::raw('MIN(invoice_date) as first_date'),
            DB::raw('MAX(invoice_date) as last_date')
        )
            ->whereNotNull('supplier_id')
            ->groupBy('supplier_id')
            ->get()
            ->keyBy('supplier_id');

        \App\Models\Supplier::cash(); // المورد النقدي موجود دايماً وأول واحد
        return DB::table('suppliers')->whereNull('deleted_at')->orderByDesc('is_system')->orderBy('id')
            ->get()
            ->map(function ($s) use ($statsBySupplier) {
                $stat = $statsBySupplier->get($s->id);
                $firstDate = $stat && $stat->first_date
                    ? str_replace('-', '/', substr((string) $stat->first_date, 0, 10))
                    : ($s->created_at ? str_replace('-', '/', substr((string) $s->created_at, 0, 10)) : '');
                $lastDate = $stat && $stat->last_date
                    ? str_replace('-', '/', substr((string) $stat->last_date, 0, 10))
                    : '';

                return [
                    'id' => (string) $s->id,
                    'code' => $s->code ?: str_pad((string) $s->id, 3, '0', STR_PAD_LEFT),
                    'company' => $s->company ?? '',
                    'contact' => $s->contact ?: $s->company,
                    'phone' => $s->phone ?? '',
                    'address' => $s->address ?? '',
                    'email' => $s->email ?? '',
                    'taxNumber' => $s->tax_number ?? '',
                    'taxCard' => $s->tax_card ?? '',
                    'notes' => $s->notes ?? '',
                    'firstDate' => $firstDate,
                    'lastDate' => $lastDate,
                    'invoices' => $stat ? (int) $stat->invoices_count : 0,
                    'purchases' => $stat ? (float) $stat->total_purchases : 0.0,
                    'openingBalance' => (float) $s->opening_balance,
                    'balance' => (float) $s->balance,
                    'balanceType' => $s->balance_type ?: 'credit',
                    'isCash' => (bool) $s->is_system,
                ];
            })
            ->values()
            ->all();
    }

    // 5. إضافة أو تعديل مورد
    public function save(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable',
            'code' => 'nullable|string|max:50',
            'company' => 'nullable|string|max:150',
            'contact' => 'required|string|max:150',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:150',
            'openingBalance' => 'nullable|numeric|min:0',
            'balanceType' => 'nullable|in:credit,debit',
            'taxNumber' => 'nullable|string|max:60',
            'taxCard' => 'nullable|string|max:60',
            'notes' => 'nullable|string|max:1000',
        ]);

        $alsoCustomer = $request->boolean('alsoCustomer') && \App\Support\PartyLink::enabled(); // "عميل ومورد (حساب واحد)"
        return DB::transaction(function () use ($data, $alsoCustomer) {
            $editingId = !empty($data['id']) && is_numeric($data['id']) ? (int) $data['id'] : null;
            $supplier = $editingId ? Supplier::findOrFail($editingId) : null;

            $companyName = trim($data['company'] ?? '') ?: trim($data['contact']);
            $contactName = trim($data['contact']);

            if ($supplier) {
                if ($supplier->is_system) return response()->json(['message' => 'المورد النقدي ثابت وما بيتعدلش.'], 422);
                // اللي الشاشة بعتته بس هو اللي بيتغير: تعديل كشف الحساب بيبعت الاسم والتليفون والعنوان، وكان بيصفّر رصيد أول المدة ويمسح الملاحظات
                $sent = array_intersect_key(['phone' => 'phone', 'address' => 'address', 'email' => 'email', 'taxNumber' => 'tax_number', 'taxCard' => 'tax_card', 'notes' => 'notes'], $data);
                $supplier->update(collect($sent)->mapWithKeys(fn ($col, $k) => [$col => trim($data[$k] ?? '')])->all() + [
                    'company' => $companyName, 'contact' => $contactName, 'is_synced' => false,
                ] + (array_key_exists('openingBalance', $data) ? ['opening_balance' => (($data['balanceType'] ?? 'credit') === 'debit' ? -1 : 1) * (float) $data['openingBalance']] : []));
                $this->recalculateSupplierBalance($supplier->id);
            } else {
                $nextId = (Supplier::withTrashed()->max('id') ?? 0) + 1;
                $code = !empty($data['code']) ? trim($data['code']) : str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);
                $openBal = (float) ($data['openingBalance'] ?? 0);
                $balType = $data['balanceType'] ?? 'credit';
                // نخزن الرصيد الافتتاحي بإشارة موجبة لو دائن وسالبة لو مدين لسهولة المعادلات، أو نحفظ القيمة المطلقة ونعيد الحساب
                $signedOpening = $balType === 'debit' ? -$openBal : $openBal;

                $supplier = Supplier::create([
                    'code' => $code,
                    'company' => $companyName,
                    'contact' => $contactName,
                    'phone' => trim($data['phone'] ?? ''),
                    'address' => trim($data['address'] ?? ''),
                    'email' => trim($data['email'] ?? ''),
                    'tax_number' => trim($data['taxNumber'] ?? ''),
                    'tax_card' => trim($data['taxCard'] ?? ''),
                    'notes' => trim($data['notes'] ?? ''),
                    'opening_balance' => $signedOpening,
                    'balance' => $openBal,
                    'balance_type' => $balType,
                    'is_synced' => false,
                ]);
            }
            if ($alsoCustomer) \App\Support\PartyLink::customerFor($supplier);

            $all = collect($this->getFormattedSuppliersList());
            $formatted = $all->firstWhere('id', (string) $supplier->id);

            return response()->json([
                'status' => 'success',
                'supplier' => $formatted,
                'suppliers' => $all->values()->all(),
            ]);
        });
    }

    // 6. حذف مورد (SoftDelete)
    public function destroy($id)
    {
        $supplier = Supplier::findOrFail($id);
        if ($supplier->is_system) {
            return response()->json(['message' => 'المورد النقدي ثابت في النظام وما ينفعش يتمسح.'], 422);
        }
        if (\App\Support\PartyLink::forSupplier($supplier->id)) {
            return response()->json(['message' => 'المورد ده مربوط بعميل (حساب واحد): فك الربط الأول من "ربط العملاء والموردين"'], 422);
        }
        $supplier->update(['is_synced' => false]);
        $supplier->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'تم حذف المورد بنجاح.',
        ]);
    }

    // =========================================================================
    // 7. دوال شاشة حساب المورد وكشف التعاملات (/suppliers/show)
    // =========================================================================
    public function showBootstrapApi(Request $request)
    {
        return response()->json($this->buildShowBootstrapPayload($request));
    }

    private function buildShowBootstrapPayload(Request $request): array
    {
        $suppliers = $this->getFormattedSuppliersList();
        $want = (string) ($request->query('supplier') ?: $request->query('supplierId'));
        $code = (string) $request->query('code');
        $active = collect($suppliers)->first(fn ($s) => ($want !== '' && $s['id'] === $want) || ($code !== '' && (string) $s['code'] === $code))
            ?? collect($suppliers)->firstWhere('isCash', false) ?? ($suppliers[0] ?? null);
        if (!$active) {
            return ['initialSuppliers' => [], 'initialPurchaseInvoices' => [], 'initialAccountData' => [], 'activeId' => null];
        }
        $id = (int) $active['id'];
        // المورد النقدي بياخد كمان الحركات القديمة اللي من غير مورد
        $scope = fn ($q) => $active['isCash'] ? $q->where(fn ($w) => $w->where('supplier_id', $id)->orWhereNull('supplier_id')) : $q->where('supplier_id', $id);

        $purchaseInvoices = $scope(PurchaseInvoice::with('items'))->orderBy('invoice_date')->orderBy('id')->get()
            ->map(fn (PurchaseInvoice $inv) => [
                'id' => (string) $inv->id,
                'code' => (int) $inv->code,
                'paperNumber' => $inv->paper_number ?: ('INV-' . str_pad((string) $inv->code, 4, '0', STR_PAD_LEFT)),
                'date' => $inv->invoice_date ? $inv->invoice_date->format('Y-m-d') : now()->format('Y-m-d'),
                'supplierId' => $active['id'],
                'productCount' => (int) ($inv->product_count ?: $inv->items->count()),
                'total' => (float) $inv->total,
                'paid' => (float) $inv->paid,
                'notes' => $inv->notes ?? '',
                'user' => $inv->user_name ?: 'مدير الفرع',
                'shiftOpen' => !\App\Support\ShiftLock::closed($inv->created_at, $inv->shift_id),
                'items' => $inv->items->map(fn ($item) => [
                    'name' => $item->name,
                    'quantity' => (float) $item->quantity,
                    'unit' => $item->unit ?: 'قطعة',
                    'cost' => (float) $item->cost,
                ])->values()->all(),
            ])->values()->all();

        $entries = [];
        foreach ($scope(PurchaseReturn::query())->orderBy('return_date')->orderBy('id')->get() as $ret) {
            $entries[] = [
                'id' => 'ret-' . $ret->id,
                'type' => 'return',
                'reference' => $ret->return_number,
                'date' => $ret->return_date ? $ret->return_date->format('Y-m-d') : now()->format('Y-m-d'),
                'amount' => (float) $ret->total,
                'cashRefund' => (float) $ret->cash_refund,
                'accountDeduction' => (float) $ret->account_deduction,
                'note' => $ret->notes ?: 'مرتجع مشتريات لمورد',
                'user' => $ret->user_name ?: 'مدير الفرع',
            ];
        }
        foreach (SupplierTransaction::where('supplier_id', $id)->orderBy('transaction_date')->orderBy('id')->get() as $tx) {
            $entries[] = [
                'id' => 'tx-' . $tx->id,
                'type' => $tx->type === 'refund' ? 'collection' : $tx->type, // payment | collection | settlement | note
                'direction' => $tx->direction ?: 'debit',
                'reference' => $tx->ref_no ?: ('TX-' . $tx->id),
                'date' => $tx->transaction_date ? $tx->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                'amount' => (float) $tx->amount,
                'method' => $tx->payment_method ?: $tx->source,
                'note' => $tx->note ?? '',
                'user' => $tx->user_name ?: 'مدير الفرع',
            ];
        }

        return [
            'initialSuppliers' => $suppliers,
            'initialPurchaseInvoices' => $purchaseInvoices,
            'initialAccountData' => [$active['id'] => ['openingBalance' => (float) $active['openingBalance'], 'entries' => $entries]],
            'activeId' => $active['id'],
        ];
    }

    // =========================================================================
    // 8. حفظ أو تعديل أو حذف حركة مورد (دفعة / تحصيل / تسوية / ملاحظة)
    // =========================================================================
    public function saveTransaction(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable',
            'supplierId' => 'required',
            'type' => 'required|in:payment,collection,settlement,note',
            'direction' => 'nullable|in:debit,credit',
            'amount' => 'nullable|numeric|min:0',
            'method' => 'nullable|string|max:120',
            'date' => 'nullable|date',
            'shift' => 'nullable|string|max:80',
            'note' => 'nullable|string|max:1000',
        ]);

        if (!is_numeric($data['supplierId']) || Supplier::whereKey($data['supplierId'])->value('is_system')) {
            return response()->json(['message' => 'يرجى اختيار مورد مسجل أولاً (لا يمكن تسجيل حركات آجلة للمورد النقدي).'], 422);
        }

        return DB::transaction(function () use ($data) {
            $supplier = Supplier::lockForUpdate()->findOrFail((int) $data['supplierId']);

            $rawId = !empty($data['id']) ? preg_replace('/^tx-/', '', (string) $data['id']) : null;
            $editingTx = ($rawId && is_numeric($rawId)) ? SupplierTransaction::withTrashed()->find((int) $rawId) : null;
            if ($editingTx && ($locked = \App\Support\ShiftLock::guard($editingTx->created_at, null, 'السند ده'))) return $locked;

            $type = $data['type'];
            $amount = $type === 'note' ? 0 : (float) ($data['amount'] ?? 0);
            $date = !empty($data['date']) ? $data['date'] : now()->toDateString();
            // المكان (درج/خزنة/بنك) اللي الفلوس طالعة منه أو داخلة فيه
            $method = trim($data['method'] ?? '');
            $source = Safe::check($method) ?? (str_contains($method, 'درج') ? 'drawer' : (Safe::check('main-treasury') ?? 'drawer'));
            $method = Safe::check($method) ? Safe::label($source) : ($method ?: Safe::label($source));
            $moveOf = fn ($t) => ['payment' => -1, 'collection' => 1, 'refund' => 1][$t->type] ?? 0;
            $shift = trim($data['shift'] ?? 'مدير الفرع');
            $direction = $data['direction'] ?? 'debit';
            $note = trim($data['note'] ?? '');

            if ($editingTx) {
                if (!$editingTx->trashed()) Safe::move($editingTx->source, -$moveOf($editingTx) * (float) $editingTx->amount, "تعديل سند مورد {$editingTx->ref_no}");
                $editingTx->update([
                    'supplier_id' => $supplier->id,
                    'type' => $type,
                    'direction' => $type === 'settlement' ? $direction : null,
                    'transaction_date' => $date,
                    'amount' => $amount,
                    'payment_method' => $method,
                    'source' => $source,
                    'shift' => $shift,
                    'note' => $note,
                    'is_synced' => false,
                ]);
                $tx = $editingTx;
            } else {
                $nextNo = \App\Support\Sequence::next('supplier_tx');
                $prefix = match ($type) {
                    'collection' => 'COL',
                    'settlement' => 'SET',
                    'note' => 'NOTE',
                    default => 'PAY',
                };
                $refNo = $prefix . '-' . str_pad((string) $nextNo, 4, '0', STR_PAD_LEFT);

                $tx = SupplierTransaction::create([
                    'supplier_id' => $supplier->id,
                    'type' => $type,
                    'direction' => $type === 'settlement' ? $direction : null,
                    'transaction_date' => $date,
                    'amount' => $amount,
                    'payment_method' => $method,
                    'source' => $source,
                    'shift' => $shift,
                    'ref_no' => $refNo,
                    'note' => $note ?: ($type === 'collection' ? 'تحصيل نقدي من المورد' : ($type === 'payment' ? 'سداد نقدي للمورد' : '')),
                    'user_name' => \App\Support\PosAuth::name(),
                    'is_synced' => false,
                ]);
            }
            $tx->trashed() || Safe::move($tx->source, $moveOf($tx) * (float) $tx->amount, ($tx->type === 'payment' ? 'دفعة لمورد ' : 'تحصيل من مورد ') . "{$tx->ref_no} - {$supplier->company}");

            // إعادة حساب الرصيد الفعلي للمورد وحفظه في جدول suppliers
            $updatedSupplier = $this->recalculateSupplierBalance($supplier->id);

            return response()->json([
                'status' => 'success',
                'entry' => [
                    'id' => 'tx-' . $tx->id,
                    'dbId' => $tx->id,
                    'type' => $tx->type,
                    'direction' => $tx->direction ?: 'debit',
                    'reference' => $tx->ref_no,
                    'date' => $tx->transaction_date ? $tx->transaction_date->format('Y-m-d') : $date,
                    'registeredAt' => $tx->created_at ? $tx->created_at->format('Y-m-d h:i A') : now()->format('Y-m-d h:i A'),
                    'supplierId' => (string) $supplier->id,
                    'supplierName' => $supplier->company ?: $supplier->contact,
                    'amount' => (float) $tx->amount,
                    'method' => $tx->payment_method,
                    'shift' => $tx->shift ?: 'مدير الفرع',
                    'user' => $tx->user_name ?: 'مدير الفرع',
                    'note' => $tx->note ?? '',
                    'deleted' => $tx->trashed(),
                ],
                'supplierBalance' => (float) $updatedSupplier->balance,
                'supplierBalanceType' => $updatedSupplier->balance_type,
            ]);
        });
    }

    public function deleteTransaction($id)
    {
        return DB::transaction(function () use ($id) {
            $cleanId = preg_replace('/^tx-/', '', (string) $id);
            $tx = SupplierTransaction::findOrFail($cleanId);
            if ($locked = \App\Support\ShiftLock::guard($tx->created_at, null, 'السند ده')) return $locked;
            $supplierId = $tx->supplier_id;

            Safe::move($tx->source, -(['payment' => -1, 'collection' => 1, 'refund' => 1][$tx->type] ?? 0) * (float) $tx->amount, "حذف سند مورد {$tx->ref_no}");
            $tx->update(['is_synced' => false]);
            $tx->delete();

            $this->recalculateSupplierBalance($supplierId);

            return response()->json([
                'status' => 'success',
                'message' => 'تم حذف الحركة وتحديث رصيد المورد.',
            ]);
        });
    }

    // =========================================================================
    // 9. دوال شاشة تقرير دفعات الموردين (/suppliers/payments)
    // =========================================================================
    public function paymentsReportApi()
    {
        return response()->json($this->buildPaymentsReportPayload());
    }

    private function buildPaymentsReportPayload(): array
    {
        $suppliers = Supplier::orderBy('company')->get()->map(fn (Supplier $s) => [
            'id' => (string) $s->id,
            'code' => $s->code ?: str_pad((string) $s->id, 3, '0', STR_PAD_LEFT),
            'company' => $s->company,
            'contact' => $s->contact ?: $s->company,
        ])->values()->all();

        $txRecords = SupplierTransaction::withTrashed()
            ->whereIn('type', ['payment', 'collection', 'refund', 'settlement'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        $supMap = Supplier::withTrashed()->pluck('company', 'id');

        $paymentsList = $txRecords->map(function (SupplierTransaction $tx) use ($supMap) {
            $mappedType = $tx->type === 'refund' ? 'collection' : $tx->type;
            return [
                'id' => 'tx-' . $tx->id,
                'dbId' => $tx->id,
                'type' => $mappedType,
                'direction' => $tx->direction ?: 'debit',
                'reference' => $tx->ref_no ?: ('PAY-' . $tx->id),
                'date' => $tx->transaction_date ? $tx->transaction_date->format('Y-m-d') : now()->format('Y-m-d'),
                'registeredAt' => $tx->created_at ? $tx->created_at->format('Y-m-d h:i A') : now()->format('Y-m-d h:i A'),
                'supplierId' => (string) $tx->supplier_id,
                'supplierName' => $supMap[$tx->supplier_id] ?? 'مورد',
                'amount' => (float) $tx->amount,
                'method' => $tx->payment_method ?: 'نقدي - الخزينة الرئيسية',
                'shift' => $tx->shift ?: 'مدير الفرع',
                'user' => $tx->user_name ?: 'مدير الفرع',
                'note' => $tx->note ?? '',
                'deleted' => $tx->trashed(),
                'canEdit' => true,
            ];
        })->values()->all();

        // إضافة المرتجعات المالية النقدية من جدول purchase_returns لتظهر عند فلتر "مرتجعات مالية فقط"
        $cashReturns = PurchaseReturn::withTrashed()
            ->where('cash_refund', '>', 0)
            ->orderByDesc('return_date')
            ->get()
            ->map(function (PurchaseReturn $ret) {
                return [
                    'id' => 'ret-' . $ret->id,
                    'dbId' => $ret->id,
                    'type' => 'return',
                    'reference' => $ret->return_number,
                    'date' => $ret->return_date ? $ret->return_date->format('Y-m-d') : now()->format('Y-m-d'),
                    'registeredAt' => $ret->created_at ? $ret->created_at->format('Y-m-d h:i A') : now()->format('Y-m-d h:i A'),
                    'supplierId' => $ret->supplier_id ? (string) $ret->supplier_id : 'cash-supplier',
                    'supplierName' => $ret->supplier_name ?: 'مورد نقدي',
                    'amount' => (float) $ret->cash_refund,
                    'method' => $ret->source === 'cashier_drawer' ? 'نقدي - درج الكاشير' : 'نقدي - الخزينة الرئيسية',
                    'shift' => 'مدير الفرع',
                    'user' => $ret->user_name ?: 'مدير الفرع',
                    'note' => $ret->notes ?: 'مرتجع مالي نقدي',
                    'deleted' => $ret->trashed(),
                    'canEdit' => false,
                ];
            })->values()->all();

        $merged = array_merge($paymentsList, $cashReturns);

        return [
            'initialPayments' => $merged,
            'initialSuppliers' => $suppliers,
        ];
    }

    // =========================================================================
    // 10. المعادلة المحاسبية الموحدة لإعادة حساب رصيد المورد في قاعدة البيانات
    // =========================================================================
    public function recalculateSupplierBalance($supplierId): ?Supplier
    {
        $supplier = Supplier::find($supplierId);
        if (!$supplier) {
            return null;
        }

        $opening = (float) $supplier->opening_balance;

        // إجمالي المشتريات والمدفوع داخل فواتير الشراء
        $invoices = PurchaseInvoice::where('supplier_id', $supplier->id)->get();
        $purchasesTotal = (float) $invoices->sum('total');
        $paidInInvoices = (float) $invoices->sum('paid');

        // إجمالي المرتجعات للمورد
        // المرتجع بيقلل اللي علينا بالجزء المخصوم من الحساب بس؛ اللي رجع لنا كاش اتقبض فعلاً
        $returnsTotal = (float) PurchaseReturn::where('supplier_id', $supplier->id)->sum('account_deduction');

        // الحركات المالية المباشرة (دفعات، تحصيلات، تسويات)
        $txs = SupplierTransaction::where('supplier_id', $supplier->id)->get();
        $directPayments = (float) $txs->where('type', 'payment')->sum('amount');
        $collections = (float) $txs->whereIn('type', ['collection', 'refund'])->sum('amount');

        $settlementsDelta = 0.0;
        foreach ($txs->where('type', 'settlement') as $st) {
            $settlementsDelta += ($st->direction === 'debit' ? -1 : 1) * (float) $st->amount;
        }

        $netPurchases = $purchasesTotal - $returnsTotal;
        $totalPayments = $paidInInvoices + $directPayments;

        // موجب = دائن (له مستحقات علينا)، سالب = مدين (لنا أموال عنده)
        $signedBalance = $opening + $netPurchases - $totalPayments + $collections + $settlementsDelta;

        $supplier->update([
            'balance' => round(abs($signedBalance), 2),
            'balance_type' => $signedBalance < -0.001 ? 'debit' : 'credit',
            'is_synced' => false,
        ]);

        return $supplier->fresh();
    }
}
