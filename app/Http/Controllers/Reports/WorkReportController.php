<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WorkReportController extends Controller
{
    // 1. شاشة التقرير الشامل / تلخيص / تقرير الدخل / ملخص الحسابات
    public function comprehensiveView(Request $request)
    {
        return view('reports.comprehensive', [
            'initialTab' => $request->query('tab', 'sales'),
            'initialMode' => $request->query('mode', 'all'),
        ]);
    }

    // 2. شاشة ملخص الوردية
    public function shiftSummaryView()
    {
        return view('reports.shift');
    }

    // =========================================================================
    // 3. API تحليل التقرير الشامل والمركز المالي (خفيف وسريع جداً للأجهزة الضعيفة)
    // =========================================================================
    public function comprehensiveDataApi(Request $request)
    {
        $periodMode = $request->query('period', 'all'); // all | today | month | custom
        $dateFrom = $request->query('from');
        $dateTo = $request->query('to');

        if ($periodMode === 'today') {
            $dateFrom = now()->toDateString();
            $dateTo = now()->toDateString();
        } elseif ($periodMode === 'month') {
            $dateFrom = now()->startOfMonth()->toDateString();
            $dateTo = now()->toDateString();
        }

        $applyDateFilter = function ($query, string $column) use ($periodMode, $dateFrom, $dateTo) {
            if ($periodMode !== 'all') {
                if (!empty($dateFrom)) {
                    $query->whereDate($column, '>=', $dateFrom);
                }
                if (!empty($dateTo)) {
                    $query->whereDate($column, '<=', $dateTo);
                }
            }
            return $query;
        };

        // 1) المبيعات والأرباح (Sales & Cost of Goods Sold)[cite: 3, 8]
        $grossSales = 0.0;
        $salesPaidInInvoices = 0.0;
        $costOfGoodsSold = 0.0;
        $itemsProfit = $deliveryIncome = $externalSales = $netCogs = $salesReturnsCost = 0.0;

        if (Schema::hasTable('sales_invoices')) {
            $salesQuery = DB::table('sales_invoices')->whereNull('deleted_at');
            $applyDateFilter($salesQuery, 'invoice_date');

            $salesRow = $salesQuery->selectRaw('
                COALESCE(SUM(net_value), 0) as total_sales,
                COALESCE(SUM(paid_amount), 0) as total_paid,
                COALESCE(SUM(cost_total), 0) as total_cost,
                COALESCE(SUM(profit_total), 0) as total_profit,
                COALESCE(SUM(service_fee), 0) as total_fee,
                COALESCE(SUM(external_sub_total), 0) as total_external
            ')->first();

            $grossSales = (float) ($salesRow->total_sales ?? 0);
            $salesPaidInInvoices = (float) ($salesRow->total_paid ?? 0);
            $costOfGoodsSold = (float) ($salesRow->total_cost ?? 0);
            // ربح أصناف المحل بعد المرتجعات (profit_total محدّث مع كل مرتجع)؛ الخوارج بتتباع بتكلفتها والتوصيل إيراد مستقل
            $itemsProfit = (float) ($salesRow->total_profit ?? 0);
            $deliveryIncome = (float) ($salesRow->total_fee ?? 0);
            $externalSales = (float) ($salesRow->total_external ?? 0);
            // تكلفة الأصناف المتبقية عند العملاء (بعد خصم المرتجع)
            $itemsQuery = DB::table('sales_invoice_items as i')->join('sales_invoices as s', 's.id', '=', 'i.sales_invoice_id')
                ->whereNull('s.deleted_at')->where('i.is_external', false);
            $applyDateFilter($itemsQuery, 's.invoice_date');
            $netCogs = (float) $itemsQuery->selectRaw('COALESCE(SUM(i.cost * (i.qty - i.returned_qty)), 0) as c')->value('c');
        }

        // مرتجعات العملاء[cite: 8]
        $salesReturnsTotal = 0.0;
        $salesReturnsCashRefund = 0.0;

        if (Schema::hasTable('sales_returns')) {
            $sRetQuery = DB::table('sales_returns as r')->join('sales_invoices as si', 'si.id', '=', 'r.sales_invoice_id')->whereNull('r.deleted_at')->whereNull('si.deleted_at');
            $applyDateFilter($sRetQuery, 'r.return_date');

            $sRetRow = $sRetQuery->selectRaw('
                COALESCE(SUM(r.total), 0) as total_returns,
                COALESCE(SUM(r.cost_total), 0) as total_cost,
                COALESCE(SUM(r.cash_refund), 0) as total_cash_refund
            ')->first();

            $salesReturnsCost = (float) ($sRetRow->total_cost ?? 0);
            $salesReturnsTotal = (float) ($sRetRow->total_returns ?? 0);
            $salesReturnsCashRefund = (float) ($sRetRow->total_cash_refund ?? 0);
        }

        // دفعات وحجوزات العملاء[cite: 8]
        $customerDirectPayments = 0.0;
        $customerDirectRefunds = 0.0;
        $reservationsTotal = 0.0;

        if (Schema::hasTable('customer_transactions')) {
            $cTxQuery = DB::table('customer_transactions');
            if (Schema::hasColumn('customer_transactions', 'deleted_at')) {
                $cTxQuery->whereNull('deleted_at');
            }
            $applyDateFilter($cTxQuery, 'transaction_date');

            $cTxRow = $cTxQuery->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'payment' THEN amount ELSE 0 END), 0) as payments,
                COALESCE(SUM(CASE WHEN type = 'refund' THEN amount ELSE 0 END), 0) as refunds,
                COALESCE(SUM(CASE WHEN type = 'reservation' THEN amount ELSE 0 END), 0) as reservations
            ")->first();

            $customerDirectPayments = (float) ($cTxRow->payments ?? 0);
            $customerDirectRefunds = (float) ($cTxRow->refunds ?? 0);
            $reservationsTotal = (float) ($cTxRow->reservations ?? 0);
        }

        $netSales = round($grossSales - $salesReturnsTotal, 3);
        $totalCollectedFromCustomers = round(($salesPaidInInvoices + $customerDirectPayments) - ($salesReturnsCashRefund + $customerDirectRefunds), 3);

        // أرصدة العملاء (حساب العملاء)[cite: 4]
        $custOpening = 0.0;
        $custCredit = 0.0; // دائن (لهم)
        $custDebit = 0.0;  // مدين (عليهم لصالح المحل)

        if (Schema::hasTable('customers')) {
            $custRow = DB::table('customers')->whereNull('deleted_at')->selectRaw("
                COALESCE(SUM(opening_balance), 0) as opening,
                COALESCE(SUM(CASE WHEN balance_type = 'credit' THEN balance ELSE 0 END), 0) as credit_sum,
                COALESCE(SUM(CASE WHEN balance_type = 'debit' THEN balance ELSE 0 END), 0) as debit_sum
            ")->first();

            $custOpening = (float) ($custRow->opening ?? 0);
            $custCredit = (float) ($custRow->credit_sum ?? 0);
            $custDebit = (float) ($custRow->debit_sum ?? 0);
        }
        $customersNetBalance = round($custDebit - $custCredit, 3);

        // 2) المشتريات وحساب الموردين (Purchases & Suppliers)[cite: 5, 9]
        $grossPurchases = 0.0;
        $purchasesPaidInInvoices = 0.0;

        if (Schema::hasTable('purchase_invoices')) {
            $purQuery = DB::table('purchase_invoices')->whereNull('deleted_at');
            $applyDateFilter($purQuery, 'invoice_date');

            $purRow = $purQuery->selectRaw('
                COALESCE(SUM(total), 0) as total_purchases,
                COALESCE(SUM(paid), 0) as total_paid
            ')->first();

            $grossPurchases = (float) ($purRow->total_purchases ?? 0);
            $purchasesPaidInInvoices = (float) ($purRow->total_paid ?? 0);
        }

        $purchaseReturnsTotal = 0.0;
        $purchaseReturnsCashRefund = 0.0;

        if (Schema::hasTable('purchase_returns')) {
            $pRetQuery = DB::table('purchase_returns')->whereNull('deleted_at');
            $applyDateFilter($pRetQuery, 'return_date');

            $pRetRow = $pRetQuery->selectRaw('
                COALESCE(SUM(total), 0) as total_returns,
                COALESCE(SUM(cash_refund), 0) as total_cash_refund
            ')->first();

            $purchaseReturnsTotal = (float) ($pRetRow->total_returns ?? 0);
            $purchaseReturnsCashRefund = (float) ($pRetRow->total_cash_refund ?? 0);
        }

        $supplierDirectPayments = 0.0;
        $supplierDirectCollections = 0.0;

        if (Schema::hasTable('supplier_transactions')) {
            $sTxQuery = DB::table('supplier_transactions')->whereNull('deleted_at');
            $applyDateFilter($sTxQuery, 'transaction_date');

            $sTxRow = $sTxQuery->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'payment' THEN amount ELSE 0 END), 0) as payments,
                COALESCE(SUM(CASE WHEN type IN ('collection', 'refund') THEN amount ELSE 0 END), 0) as collections
            ")->first();

            $supplierDirectPayments = (float) ($sTxRow->payments ?? 0);
            $supplierDirectCollections = (float) ($sTxRow->collections ?? 0);
        }

        $netPurchases = round($grossPurchases - $purchaseReturnsTotal, 3);
        $totalPaidToSuppliers = round(($purchasesPaidInInvoices + $supplierDirectPayments) - ($purchaseReturnsCashRefund + $supplierDirectCollections), 3);

        $supCredit = 0.0; // دائن (لهم علينا)
        $supDebit = 0.0;  // مدين (لنا عندهم)

        if (Schema::hasTable('suppliers')) {
            $supRow = DB::table('suppliers')->whereNull('deleted_at')->selectRaw("
                COALESCE(SUM(CASE WHEN balance_type = 'credit' THEN balance ELSE 0 END), 0) as credit_sum,
                COALESCE(SUM(CASE WHEN balance_type = 'debit' THEN balance ELSE 0 END), 0) as debit_sum
            ")->first();

            $supCredit = (float) ($supRow->credit_sum ?? 0);
            $supDebit = (float) ($supRow->debit_sum ?? 0);
        }
        $suppliersNetBalance = round($supCredit - $supDebit, 3);

        // 3) المصروفات (Expenses)[cite: 2]
        $capitalExpenses = 0.0;
        $operatingExpenses = 0.0;
        $wagesExpenses = 0.0;

        if (Schema::hasTable('expenses')) {
            $expQuery = DB::table('expenses')->whereNull('deleted_at');
            $applyDateFilter($expQuery, 'expense_date');

            $expRow = $expQuery->selectRaw("
                COALESCE(SUM(CASE WHEN account_name LIKE '%تأسيس%' THEN amount ELSE 0 END), 0) as capital_exp,
                COALESCE(SUM(CASE WHEN account_name NOT LIKE '%تأسيس%' THEN amount ELSE 0 END), 0) as operating_exp,
                COALESCE(SUM(CASE WHEN account_name NOT LIKE '%تأسيس%' AND (department_name LIKE '%أجور%' OR department_name LIKE '%مرتبات%') THEN amount ELSE 0 END), 0) as wages_exp
            ")->first();

            $capitalExpenses = (float) ($expRow->capital_exp ?? 0);
            $operatingExpenses = (float) ($expRow->operating_exp ?? 0);
            $wagesExpenses = (float) ($expRow->wages_exp ?? 0);
        }
        $otherOperatingExpenses = max(0, round($operatingExpenses - $wagesExpenses, 3));
        $totalAllExpenses = round($capitalExpenses + $operatingExpenses, 3);

        // 4) المخزن وتسويات الأرصدة (Inventory & Stock Adjustments)[cite: 1]
        $adjustmentsNetValue = $countShortage = $countSurplus = 0.0;
        if (Schema::hasTable('stock_adjustments')) {
            $adjQuery = DB::table('stock_adjustments')->whereNull('deleted_at');
            $applyDateFilter($adjQuery, 'adjustment_date');
            $adjustmentsNetValue = (float) $adjQuery->sum('net_value');
            // عجز/زيادة الجرد بالتكلفة (جرد الموبايل JRD + التسوية اليدوية) بيدخلوا في صافي الربح
            $countShortage = abs((float) (clone $adjQuery)->sum('deficit_cost'));
            $countSurplus = (float) (clone $adjQuery)->sum('surplus_cost');
        }

        $currentInventoryValue = 0.0;
        if (Schema::hasTable('items')) {
            $invRow = DB::table('items')
                ->whereNull('deleted_at')
                ->where('qty', '>', 0)
                ->selectRaw('COALESCE(SUM(qty * (CASE WHEN avg_cost > 0 THEN avg_cost ELSE last_buy_price END)), 0) as total_val')
                ->first();
            $currentInventoryValue = round((float) ($invRow->total_val ?? 0), 3);
        }

        $netInventoryMovements = round(
            $grossPurchases - $purchaseReturnsTotal - $costOfGoodsSold + $salesReturnsCost + $adjustmentsNetValue,
            3
        );

        // 5) حساب الأرباح: ربح الأصناف (بعد المرتجعات، بدون الخوارج) + إيراد التوصيل − مصروفات التشغيل
        $grossProfit = round($itemsProfit + $deliveryIncome, 3);
        // صافي الربح الحقيقي = ربح المبيعات − المصروفات − عجز الجرد + زيادة الجرد
        $profitBeforeCount = round($grossProfit - $operatingExpenses, 3);
        $netProfit = round($profitBeforeCount - $countShortage + $countSurplus, 3);

        // 6) إجمالي النقد والمركز المالي الصافي (أسفل الشاشة)[cite: 1, 2, 3, 4, 5, 8, 9]
        $totalCashOnHand = round($totalCollectedFromCustomers - $totalPaidToSuppliers - $totalAllExpenses, 3);
        $netPosition = round(($customersNetBalance + $currentInventoryValue + $totalCashOnHand) - $suppliersNetBalance, 3);

        return response()->json([
            'status' => 'success',
            'sales' => [
                'grossSales' => round($grossSales, 3),
                'returns' => round($salesReturnsTotal, 3),
                'netSales' => $netSales,
                'totalPaid' => $totalCollectedFromCustomers,
                'remainingWithCustomers' => max(0, $customersNetBalance),
                'reservationsTotal' => round($reservationsTotal, 3),
                'reservationsPaid' => 0,
                'reservationsRemaining' => round($reservationsTotal, 3),
            ],
            'purchases' => [
                'grossPurchases' => round($grossPurchases, 3),
                'returns' => round($purchaseReturnsTotal, 3),
                'netPurchases' => $netPurchases,
                'totalPaid' => $totalPaidToSuppliers,
                'remainingForSuppliers' => max(0, $suppliersNetBalance),
            ],
            'inventory' => [
                'openingBalance' => 0,
                'incomingValue' => round($grossPurchases, 3),
                'returnedPurchasesValue' => round(-$purchaseReturnsTotal, 3),
                'soldItemsCost' => round(-$costOfGoodsSold, 3),
                'salesReturnsValue' => round($salesReturnsCost, 3),
                'reservedValue' => round($reservationsTotal, 3),
                'remainingReservedValue' => 0,
                'adjustmentsValue' => round($adjustmentsNetValue, 3),
                'netMovementsValue' => $netInventoryMovements,
            ],
            'expenses' => [
                'capital' => round($capitalExpenses, 3),
                'operating' => round($operatingExpenses, 3),
                'wages' => round($wagesExpenses, 3),
                'other' => $otherOperatingExpenses,
                'total' => $totalAllExpenses,
            ],
            'profits' => [
                'netSales' => $netSales,
                'externalSales' => round($externalSales, 3),
                'storeSales' => round($itemsProfit + $netCogs, 3),
                'cogs' => round($netCogs, 3),
                'itemsProfit' => round($itemsProfit, 3),
                'deliveryIncome' => round($deliveryIncome, 3),
                'grossProfit' => $grossProfit,
                'nonCapitalExpenses' => round($operatingExpenses, 3),
                'profitBeforeCount' => $profitBeforeCount,
                'countShortage' => round($countShortage, 3),
                'countSurplus' => round($countSurplus, 3),
                'inventoryValue' => $currentInventoryValue,
                'netProfit' => $netProfit,
            ],
            'customersAccount' => [
                'opening' => round($custOpening, 3),
                'credit' => round($custCredit, 3),
                'debit' => round($custDebit, 3),
                'net' => $customersNetBalance,
            ],
            'suppliersAccount' => [
                'credit' => round($supCredit, 3),
                'debit' => round($supDebit, 3),
                'net' => $suppliersNetBalance,
            ],
            'globalPosition' => [
                'totalReceivable' => max(0, $customersNetBalance), // إجمالي دائن (لنا عند العملاء)
                'totalPayable' => max(0, $suppliersNetBalance),    // إجمالي مدين (علينا للموردين)
                'inventoryValue' => $currentInventoryValue,        // قيمة المخزن
                'totalCash' => $totalCashOnHand,                   // إجمالي النقد
                'netWorth' => $netPosition,                        // صافي
            ],
        ]);
    }

    // =========================================================================
    // 4. API ملخص الوردية المفصل (/api/reports/shift-data)[cite: 7]
    // =========================================================================
    public function shiftSummaryDataApi(Request $request)
    {
        $date = $request->query('date', now()->toDateString());
        $source = $request->query('source', 'all'); // all | drawer | bank
        $user = $request->query('user', 'all');

        // اختيار وردية محددة: المبيعات والمرتجعات بـ shift_id، وباقي الحركات بنافذة وقت الوردية
        $shiftParam = $request->query('shift_id');
        $shift = $shiftParam === 'current'
            ? DB::table('pos_shifts')->where('status', 'open')->orderByDesc('id')->first()
            : (is_numeric($shiftParam) ? DB::table('pos_shifts')->find((int) $shiftParam) : null);
        $window = $shift ? [$shift->started_at, $shift->ended_at ?: now()] : null;
        $byDay = fn ($q, string $dateColumn) => $shift ? $q->whereBetween('created_at', $window) : $q->whereDate($dateColumn, $date);

        // تجميع لكل كاشير/مدير: مبيعاته ومرتجعاته ومصروفاته والمطلوب تسليمه (يتحسب قبل فلتر المستخدم)
        $cashiers = [];
        $add = function (?string $by, array $v) use (&$cashiers) {
            $by = trim((string) $by) ?: 'غير معروف';
            $cashiers[$by] ??= ['name' => $by, 'salesCount' => 0, 'salesTotal' => 0, 'cash' => 0, 'bank' => 0, 'custPay' => 0, 'returns' => 0, 'returnsCount' => 0, 'returnsTotal' => 0, 'cancelled' => 0, 'cancelledCount' => 0, 'out' => 0, 'rider' => 0, 'suspendedCount' => 0, 'suspendedTotal' => 0];
            foreach ($v as $k => $x) {
                $cashiers[$by][$k] += $x;
            }
        };
        $mine = fn (?string $by) => $user === 'all' || trim((string) $by) === $user;

        // 1) المبيعات في تاريخ الوردية
        $salesList = [];
        $salesDrawer = 0.0;
        $salesBank = 0.0;

        if (Schema::hasTable('sales_invoices')) {
            // تشمل الفواتير التي أُلغيت لاحقاً: البيع دخل الدرج فعلاً، والإلغاء يُخصم في بند "فواتير ملغاة"
            $sQuery = DB::table('sales_invoices')
                ->when($shift, fn ($q) => $q->where('shift_id', $shift->id), fn ($q) => $q->whereDate('invoice_date', $date));

            $salesRows = $sQuery->orderByDesc('id')->get();
            foreach ($salesRows as $row) {
                $paid = (float) $row->paid_amount;
                $method = (string) ($row->payment_method ?? 'cash');
                $gone = !is_null($row->deleted_at);
                $add($row->created_by, ['salesCount' => $gone ? 0 : 1, 'salesTotal' => $gone ? 0 : (float) $row->net_value, $method === 'cash' ? 'cash' : 'bank' => $paid]);
                if (!$mine($row->created_by)) {
                    continue;
                }
                if ($method === 'cash') {
                    $salesDrawer += $paid;
                } else {
                    $salesBank += $paid;
                }

                $salesList[] = [
                    'orderNo' => $row->order_no,
                    'customer' => $row->customer_name ?: 'عميل نقدي',
                    'total' => (float) $row->net_value,
                    'paid' => $paid,
                    'method' => $method === 'cash' ? 'الدرج (كاش)' : 'حساب بنكي / محفظة',
                    'by' => $row->created_by,
                    'time' => substr((string) $row->created_at, 11, 5),
                    'cancelled' => !is_null($row->deleted_at),
                ];
            }
        }

        // 2) دفعات العملاء (سندات القبض)
        $custPaymentsList = [];
        $custPayDrawer = 0.0;
        $custPayBank = 0.0;
        $custRefundTotal = 0.0;

        if (Schema::hasTable('customer_transactions')) {
            $cTxRows = $byDay(DB::table('customer_transactions')->whereNull('deleted_at')->whereIn('type', ['payment', 'refund']), 'transaction_date')->get();

            foreach ($cTxRows as $tx) {
                $amt = (float) $tx->amount;
                $isBank = ($tx->payment_method ?? 'cash') !== 'cash' || str_contains((string) ($tx->safe_name ?? ''), 'بنك') || str_contains((string) ($tx->safe_name ?? ''), 'تحويل');
                if ($tx->type === 'refund') { // رد مبلغ لعميل نقداً: خارج من الدرج
                    if (!$isBank) {
                        $add($tx->user_name, ['out' => $amt]);
                        $mine($tx->user_name) && $custRefundTotal += $amt;
                    }
                    continue;
                }
                $isBank || $add($tx->user_name, ['custPay' => $amt]);
                if (!$mine($tx->user_name)) {
                    continue;
                }
                if ($isBank) {
                    $custPayBank += $amt;
                } else {
                    $custPayDrawer += $amt;
                }

                $custPaymentsList[] = [
                    'ref' => $tx->ref_no ?: ('VCH-' . $tx->id),
                    'amount' => $amt,
                    'safe' => $tx->safe_name ?: 'درج الكاشير',
                    'note' => $tx->note ?? '',
                ];
            }
        }

        // 3) المصروفات في تاريخ الوردية
        $expensesList = [];
        $expensesTotal = 0.0;

        if (Schema::hasTable('expenses')) {
            $expRows = $byDay(DB::table('expenses')->whereNull('deleted_at'), 'expense_date')->get();

            foreach ($expRows as $e) {
                $amt = (float) $e->amount;
                // عمولة الطيار سطر لوحدها على اللي سلّم الأوردر (دفعها من درجه)
                $e->source === 'الدرج' && $add($e->created_by, [$e->item_name === 'عمولة طيار' ? 'rider' : 'out' => $amt]);
                if (!$mine($e->created_by)) {
                    continue;
                }
                $expensesTotal += $amt;
                $expensesList[] = [
                    'item' => $e->item_name,
                    'department' => $e->department_name,
                    'amount' => $amt,
                    'source' => $e->source,
                    'desc' => $e->description ?? '',
                ];
            }
        }

        // 4) المشتريات المسددة في تاريخ الوردية
        $purchasesList = [];
        $purchasesPaidTotal = 0.0;

        if (Schema::hasTable('purchase_invoices')) {
            $pRows = $byDay(DB::table('purchase_invoices')->whereNull('deleted_at'), 'invoice_date')->get();

            foreach ($pRows as $p) {
                $paid = (float) $p->paid;
                $p->source === 'drawer' && $add($p->user_name, ['out' => $paid]);
                if (!$mine($p->user_name)) {
                    continue;
                }
                $purchasesPaidTotal += $paid;
                $purchasesList[] = [
                    'code' => $p->paper_number ?: ('PUR-' . $p->code),
                    'supplier' => $p->supplier_name,
                    'total' => (float) $p->total,
                    'paid' => $paid,
                    'source' => \App\Support\Safe::label($p->source),
                ];
            }
        }

        // 5) دفعات الموردين في تاريخ الوردية
        $supplierPaymentsList = [];
        $supplierPaidTotal = 0.0;
        $supplierCollectedTotal = 0.0;

        if (Schema::hasTable('supplier_transactions')) {
            $sRows = $byDay(DB::table('supplier_transactions')->whereNull('deleted_at')->whereIn('type', ['payment', 'collection', 'refund']), 'transaction_date')->get();

            foreach ($sRows as $st) {
                $amt = (float) $st->amount;
                ($st->source ?? '') === 'drawer' && $add($st->user_name, ['out' => $st->type === 'payment' ? $amt : -$amt]);
                if (!$mine($st->user_name)) {
                    continue;
                }
                if ($st->type === 'payment') {
                    $supplierPaidTotal += $amt;
                } else {
                    $supplierCollectedTotal += $amt;
                }

                $supplierPaymentsList[] = [
                    'ref' => $st->ref_no ?: ('PAY-' . $st->id),
                    'type' => $st->type === 'payment' ? 'دفعة لمورد' : 'تحصيل من مورد',
                    'amount' => $amt,
                    'method' => $st->payment_method ?? 'نقدي',
                    'note' => $st->note ?? '',
                ];
            }
        }

        // 5ب) مرتجعات المشتريات اللي المورد ردّ فلوسها في الدرج: داخلة للكاشير
        if (Schema::hasTable('purchase_returns')) {
            foreach ($byDay(DB::table('purchase_returns')->whereNull('deleted_at')->where('source', 'drawer')->where('cash_refund', '>', 0), 'return_date')->get(['user_name', 'cash_refund']) as $pr) {
                $add($pr->user_name, ['out' => -(float) $pr->cash_refund]);
                $mine($pr->user_name) && $supplierCollectedTotal += (float) $pr->cash_refund;
            }
        }

        // 6) مرتجعات المبيعات النقدية في تاريخ الوردية
        $salesReturnsRefund = 0.0;
        if (Schema::hasTable('sales_returns')) {
            $retRows = DB::table('sales_returns')->whereNull('deleted_at')
                ->when($shift,
                    fn ($q) => $q->where(fn ($w) => $w->where('shift_id', $shift->id)->orWhere(fn ($o) => $o->whereNull('shift_id')->whereBetween('created_at', $window))),
                    fn ($q) => $q->whereDate('return_date', $date))
                ->get(['user_name', 'cash_refund', 'total']);
            foreach ($retRows as $r) {
                $add($r->user_name, ['returns' => (float) $r->cash_refund, 'returnsCount' => 1, 'returnsTotal' => (float) $r->total]);
                $mine($r->user_name) && $salesReturnsRefund += (float) $r->cash_refund;
            }
        }

        // 7) فواتير أُلغيت خلال الوردية/اليوم: ما دُفع فيها (ناقص ما رُد سابقاً) يخرج من الدرج
        $cancelledList = [];
        $cancelledTotal = 0.0;
        $cancelled = DB::table('sales_invoices')->whereNotNull('cancelled_at')
            ->when($shift, fn ($q) => $q->where('cancelled_shift_id', $shift->id), fn ($q) => $q->whereDate('cancelled_at', $date))->get();
        foreach ($cancelled as $c) {
            $refunded = (float) DB::table('sales_returns')->where('sales_invoice_id', $c->id)->whereNull('deleted_at')->sum('cash_refund');
            $out = $c->payment_method === 'cash' ? max(0, (float) $c->paid_amount - $refunded) : 0;
            $add($c->cancelled_by, ['cancelled' => $out, 'cancelledCount' => 1]);
            if (!$mine($c->cancelled_by)) {
                continue;
            }
            $cancelledTotal += $out;
            $cancelledList[] = ['orderNo' => $c->order_no, 'customer' => $c->customer_name, 'amount' => $out, 'reason' => $c->cancel_reason, 'by' => $c->cancelled_by];
        }

        // 8) الأصناف المباعة (مجمعة) والفواتير المعلقة باسم كل كاشير
        $inScope = fn ($q, string $p = '') => $shift ? $q->where($p . 'shift_id', $shift->id) : $q->whereDate($p . ($p ? 'invoice_date' : 'created_at'), $date);
        $itemsList = $inScope(DB::table('sales_invoice_items as i')->join('sales_invoices as s', 's.id', '=', 'i.sales_invoice_id')->whereNull('s.deleted_at'), 's.')
            ->when($user !== 'all', fn ($q) => $q->where('s.created_by', $user))
            ->groupBy('i.name')->orderByDesc('total')->limit(500)
            ->selectRaw('i.name, SUM(i.qty * COALESCE(i.unit_factor, 1)) as qty, SUM(i.returned_qty * COALESCE(i.unit_factor, 1)) as returned, SUM(COALESCE(i.net_total, i.total)) as total')->get()
            ->map(fn ($r) => ['name' => $r->name, 'qty' => round((float) $r->qty, 3), 'returned' => round((float) $r->returned, 3), 'total' => round((float) $r->total, 2)])->all();

        $suspendedList = [];
        foreach ($inScope(DB::table('suspended_invoices'))->orderByDesc('id')->get(['invoice_number', 'customer_name', 'total', 'created_by', 'created_at']) as $sp) {
            $add($sp->created_by, ['suspendedCount' => 1, 'suspendedTotal' => (float) $sp->total]);
            $mine($sp->created_by) && $suspendedList[] = ['no' => $sp->invoice_number, 'customer' => $sp->customer_name ?: 'عميل نقدي', 'total' => (float) $sp->total, 'by' => $sp->created_by, 'time' => substr((string) $sp->created_at, 11, 5)];
        }

        $shiftsOfDay = DB::table('pos_shifts')->whereDate('shift_date', $date)
            ->orWhere(fn ($q) => $q->where('status', 'open'))->orderByDesc('id')->get()
            ->map(fn ($s) => ['id' => $s->id, 'label' => "وردية {$s->shift_no} — {$s->started_by_name} — " . ($s->status === 'open' ? 'مفتوحة' : 'مقفولة')]);

        // العهدة والجرد (وردية واحدة بس): المفروض في الدرج = الصافي + العهدة، والعجز/الزيادة = اللي اتعدّ − المفروض
        $custodyShift = Schema::hasTable('shift_custody') ? \App\Support\Custody::shiftId($shift, $date) : null;
        $custody = $custodyShift ? \App\Support\Custody::rows($custodyShift, array_keys($cashiers)) : [];
        // تسليم نقدية أثناء الوردية: حسبة بين الكاشير والمدير، بتقلل المفروض في درجه بس
        $handed = $custodyShift && Schema::hasTable('cash_handovers') ? \App\Http\Controllers\POS\CashHandoverController::byUser($custodyShift) : [];
        foreach (array_keys($custody + $handed) as $name) {
            $add($name, []);
        }
        $cashiers = collect($cashiers)->map(function ($c) use ($custody, $handed) {
            $c['netSales'] = round($c['salesTotal'] - $c['returnsTotal'], 2);
            $c['due'] = round($c['cash'] + $c['custPay'] - $c['returns'] - $c['cancelled'] - $c['out'] - $c['rider'], 2);
            $k = $custody[$c['name']] ?? null;
            $c['custody'] = $k ? (float) $k->amount : 0;
            $c['handed'] = $handed[$c['name']] ?? 0;
            $c['expectedDrawer'] = round($c['due'] + $c['custody'] - $c['handed'], 2);
            $c['counted'] = $k && $k->counted !== null ? (float) $k->counted : null;
            $c['countDiff'] = $c['counted'] === null ? null : (float) $k->diff; // لقطة وقت الجرد
            $c['countExpected'] = $c['counted'] === null ? null : (float) $k->expected;
            $c['countedBy'] = $k->counted_by ?? null;
            return $c;
        })->sortByDesc('salesTotal')->values()->all();
        $userNames = DB::table('pos_users')->whereNull('deleted_at')->pluck('full_name')->merge(collect($cashiers)->pluck('name'))->filter()->unique()->values()->all();

        $inflowDrawer = round($salesDrawer + $custPayDrawer + $supplierCollectedTotal, 3);
        $inflowBank = round($salesBank + $custPayBank, 3);

        if ($source === 'drawer') {
            $inflowBank = 0;
        } elseif ($source === 'bank') {
            $inflowDrawer = 0;
        }

        $totalInflow = round($inflowDrawer + $inflowBank, 3);
        $totalOutflow = round($expensesTotal + $purchasesPaidTotal + $supplierPaidTotal + $salesReturnsRefund + $cancelledTotal + $custRefundTotal, 3);
        $netShift = round($totalInflow - $totalOutflow, 3);

        return response()->json([
            'status' => 'success',
            'date' => $date,
            'shift' => $shift ? ['id' => $shift->id, 'no' => $shift->shift_no, 'status' => $shift->status, 'by' => $shift->started_by_name, 'from' => substr((string) $shift->started_at, 0, 16), 'to' => $shift->ended_at ? substr((string) $shift->ended_at, 0, 16) : null] : null,
            'shifts' => $shiftsOfDay,
            'items' => $itemsList,
            'suspended' => $suspendedList,
            'cancelled' => $cancelledList,
            'cashiers' => $cashiers,
            'users' => $userNames,
            'expectedDrawer' => $shift ? \App\Support\Drawer::expected($shift) : null,
            'custodyShiftId' => $custodyShift,
            'totals' => [
                'totalInflow' => $totalInflow,
                'drawerInflow' => $inflowDrawer,
                'bankInflow' => $inflowBank,
                'extraDrawer' => 0,
                'totalOutflow' => $totalOutflow,
                'cancelledTotal' => round($cancelledTotal, 3),
                'netShift' => $netShift,
            ],
            'stats' => [
                'salesCount' => count($salesList),
                'purchasesCount' => count($purchasesList),
                'expensesCount' => count($expensesList),
                'custPaymentsCount' => count($custPaymentsList),
                'supPaymentsCount' => count($supplierPaymentsList),
            ],
            'sales' => $salesList,
            'expenses' => $expensesList,
            'purchases' => $purchasesList,
            'supplierPayments' => $supplierPaymentsList,
            'customerPayments' => $custPaymentsList,
        ]);
    }
}