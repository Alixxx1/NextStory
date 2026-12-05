<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>إضافة مرتجع مورد | NextStore SaaS</title>

    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/vendor/sweetalert2/sweetalert2.min.css">

    <style>
        :root {
            --primary: #119744;
            --dark: #17283d;
            --warning-accent: #d97706;
            --danger: #dc3545;
            --bg-color: #eef2f5;
            --border-color: #dce1e6;
            --box-bg: #ffffff;
        }

        body {
            background-color: var(--bg-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            height: 100vh;
            overflow: hidden;
            padding: 15px;
            display: flex;
            flex-direction: column;
        }

        .return-wrapper {
            display: flex;
            flex-direction: column;
            height: 100%;
            gap: 15px;
        }

        .numeric-input, .en-digit {
            font-family: Arial, Helvetica, sans-serif !important;
            direction: ltr !important;
            font-variant-numeric: lining-nums tabular-nums;
            unicode-bidi: isolate;
        }
        .numeric-input { min-height: 40px; font-size: 18px !important; font-weight: 800; text-align: center; }
        .en-digit { font-weight: 800; }

        /* 1. الشريط العلوي الأساسي */
        .top-basics-bar {
            background: var(--box-bg);
            border: 1px solid var(--border-color);
            border-bottom: 3px solid var(--warning-accent);
            border-radius: 10px;
            padding: 12px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.03);
        }
        .basic-info-group { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .info-item { display: flex; align-items: center; gap: 8px; background: #f8f9fa; padding: 6px 14px; border-radius: 6px; border: 1px solid #e9ecef; }
        .info-item label { margin: 0; color: #6c757d; font-weight: 700; font-size: 13px; }
        .info-item .value { font-weight: 900; color: var(--dark); font-size: 16px; }

        /* شريط اختيار المورد */
        .supplier-selector {
            display: flex; align-items: center; gap: 12px;
            background: #fff8eb; border: 2px dashed #f59e0b;
            padding: 6px 16px; border-radius: 8px;
            flex-grow: 1; max-width: 460px; cursor: pointer; transition: 0.2s;
        }
        .supplier-selector:hover { background: #fef3c7; }
        .supplier-selector.is-selected {
            background: #e8f5e9; border: 2px solid var(--primary);
        }
        .supplier-name { font-weight: 900; color: #b45309; font-size: 15px; flex-grow: 1; }
        .supplier-selector.is-selected .supplier-name { color: var(--primary); }

        .exit-btn {
            background-color: var(--danger); color: white; font-weight: bold;
            padding: 8px 20px; border-radius: 6px; border: none; transition: 0.2s;
        }
        .exit-btn:hover { background-color: #bb2d3b; color: white; }

        /* 2. مساحة العمل الرئيسية */
        .main-workspace { display: flex; flex-grow: 1; gap: 15px; overflow: hidden; }

        .table-section {
            flex: 3; background: var(--box-bg); border-radius: 10px;
            border: 1px solid var(--border-color); display: flex; flex-direction: column;
            box-shadow: 0 2px 5px rgba(0,0,0,0.02); overflow: visible;
        }

        .search-box {
            padding: 15px; background: #f8f9fa; border-bottom: 2px solid var(--warning-accent);
            position: relative; z-index: 20;
        }
        .search-input-group { display: flex; gap: 8px; }
        .search-box input {
            font-size: 18px; font-weight: bold; height: 50px;
            text-align: center; border: 2px solid #ced4da; transition: 0.2s;
        }
        .search-box input:focus { border-color: var(--warning-accent); box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.15); }
        .search-box input:disabled { background-color: #e9ecef; cursor: not-allowed; color: #6c757d; }

        .search-results-dropdown {
            position: absolute; top: calc(100% - 2px); right: 15px; left: 15px;
            display: none; max-height: min(55vh, 420px); overflow-y: auto;
            background: #fff; border: 1px solid #ced4da; border-radius: 0 0 10px 10px;
            box-shadow: 0 14px 28px rgba(23, 40, 61, 0.22); z-index: 30;
        }
        .supplier-items-table { width: 100%; margin: 0; min-width: 850px; }
        .supplier-items-table th {
            position: sticky; top: 0; z-index: 2; padding: 11px 12px;
            background: #e7edf2; color: #263746; font-size: 13px; font-weight: 800; text-align: center;
        }
        .supplier-items-table td { padding: 11px 12px; vertical-align: middle; font-size: 14px; font-weight: 600; text-align: center; border-bottom: 1px solid #eee; }
        .supplier-item-result { cursor: pointer; transition: 0.12s; }
        .supplier-item-result:hover > *, .supplier-item-result.active > * { background: #fef3c7 !important; color: #78350f; }
        .supplier-item-result.active { font-weight: 800; }

        .table-responsive-custom { flex-grow: 1; overflow-y: auto; }
        .return-table { width: 100%; margin: 0; border-collapse: separate; border-spacing: 0; min-width: 950px; }
        .return-table th {
            background: var(--dark); color: white; position: sticky; top: 0;
            font-size: 13px; padding: 13px 9px; text-align: center; z-index: 10; border-left: 1px solid #34495e;
        }
        .return-table td {
            vertical-align: middle; text-align: center; padding: 10px 9px;
            border-bottom: 1px solid #e6eaee; border-left: 1px solid #e9edf0;
            color: #263238; font-size: 14px; font-weight: 700;
        }
        .return-table tbody tr:nth-child(even) { background: #f8fafb; }
        .return-table tbody tr { cursor: pointer; transition: background-color 0.12s; }
        .return-table tbody tr:hover > * { background: #fff8eb; }
        .return-table tbody tr.active-row > * {
            background: #fde68a !important; color: #78350f; font-weight: 800;
            box-shadow: inset 0 2px #d97706, inset 0 -2px #d97706;
        }
        .readonly-badge { background: #f8f9fa; font-weight: bold; color: #333; font-size: 14px; border: 1px solid #ddd; }

        /* 3. القسم الجانبي للملخص والتسوية */
        .summary-section {
            flex: 1; min-width: 330px; max-width: 360px; background: var(--box-bg);
            border-radius: 10px; border: 1px solid var(--border-color);
            display: flex; flex-direction: column; padding: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.02); overflow-y: auto;
        }
        .summary-group { background: #f8f9fa; border: 1px solid #e9ecef; padding: 12px; border-radius: 8px; margin-bottom: 12px; }
        .summary-group label.group-title { font-weight: 800; color: #495057; font-size: 13px; margin-bottom: 8px; display: block; }

        .balance-preview-row {
            display: flex; justify-content: space-between; align-items: center;
            font-size: 13px; font-weight: 700; padding: 5px 0; border-bottom: 1px dashed #dee2e6;
        }
        .balance-preview-row:last-child { border-bottom: 0; }

        .total-display-box {
            background: var(--dark); color: #fbbf24; text-align: center;
            padding: 15px; border-radius: 8px; margin-top: auto; margin-bottom: 12px;
        }
        .total-display-box h6 { color: #fff; margin-bottom: 5px; font-size: 14px; }
        .total-display-box h2 { font-weight: 900; margin: 0; font-size: 32px; }

        .action-btn { font-weight: bold; font-size: 16px; padding: 11px; border-radius: 6px; width: 100%; margin-bottom: 8px; }

        .supplier-picker-list { max-height: 340px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 8px; }
        .supplier-picker-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: 12px 15px; border-bottom: 1px solid #eee; cursor: pointer; transition: 0.12s;
        }
        .supplier-picker-item:last-child { border-bottom: 0; }
        .supplier-picker-item:hover, .supplier-picker-item.active { background: #e8f5e9; color: #14532d; }

        .product-detail-card {
            display: grid; grid-template-columns: minmax(220px, 0.85fr) minmax(0, 1.65fr);
            gap: 14px; padding: 14px; border: 1px solid #e1e7ec; border-radius: 10px; background: #f8fafb;
        }
        .product-detail-grid {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px; align-content: start;
        }
        .detail-metric { padding: 10px; border: 1px solid #e1e7ec; border-radius: 8px; background: #fff; }
        .detail-metric.full-span { grid-column: 1 / -1; }
        .detail-metric label { display: block; margin-bottom: 5px; color: #495057; font-size: 13px; font-weight: 800; }
        .detail-quantity-input { height: 58px; font-size: 26px !important; }
        .detail-total { color: #b45309; background: #fef3c7; height: 52px; font-size: 22px !important; font-weight: 900; }

        @media (max-width: 850px) {
            body { height: auto; overflow: auto; }
            .main-workspace { flex-direction: column; }
            .summary-section { max-width: none; width: 100%; }
            .product-detail-card { grid-template-columns: 1fr; }
        }
    </style>
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <style>
        /* نفس هوية فاتورة المشتريات (Clean Flat ERP) من غير البرتقالي */
        body.ns-erp { padding: 10px 12px; font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif; }
        .return-wrapper { gap: 10px; }
        .top-basics-bar { border-bottom: 1px solid var(--border-color); box-shadow: none; padding: 8px 14px; }
        .info-item { background: #f8fafc; border-color: #e2e8f0; }
        .supplier-selector { background: #f8fafc; border: 1px solid #cbd5e1; }
        .supplier-selector:hover { background: #f1f5f9; }
        .supplier-selector.is-selected { background: #ecfdf3; border: 1px solid #86d6a5; }
        .supplier-name, .supplier-selector.is-selected .supplier-name { color: #17283d; }
        #supplier-icon, .fa-rotate-left.text-warning, .modal-header .text-warning { color: #64748b !important; }
        #supplier-action-btn, #btn-reset-return { background: #fff; border: 1px solid #cbd5e1; color: #1e293b; }
        .search-box { border-bottom: 1px solid #e2e8f0; background: #fff; }
        .search-box input { height: 44px; font-size: 16px; border: 1px solid #cbd5e1; }
        .search-box input:focus { border-color: #119744; box-shadow: 0 0 0 3px rgba(17, 151, 68, .12); }
        .supplier-item-result:hover > *, .supplier-item-result.active > * { background: #dcfce7 !important; color: #0f172a; }
        .return-table th { background: #e9edf2; color: #334155; border-left: 0; border-bottom: 1px solid #cbd5e1; padding: 9px; }
        .return-table td { padding: 7px 9px; border-left: 0; }
        .return-table tbody tr:hover > * { background: #f0faf4; }
        .return-table tbody tr.active-row > * { background: #dcfce7 !important; color: #0f172a; box-shadow: inset 0 1px #86d6a5, inset 0 -1px #86d6a5; }
        .summary-group { background: #fff; border-color: #e2e8f0; }
        .total-display-box { color: #fff; } .total-display-box h2 { font-family: Arial, sans-serif; }
        .action-btn.shadow { box-shadow: none !important; }
        .detail-total { color: #0f172a; background: #f8fafc; }
        #btn-confirm-return-item { background: #119744; border-color: #119744; color: #fff; }
        .modal-header.bg-dark { background: #17283d !important; }
    </style>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>

<body class="ns-erp">

<div class="return-wrapper">

    {{-- 1. الشريط العلوي الأساسي --}}
    <div class="top-basics-bar">
        <div class="basic-info-group">
            <h5 class="m-0 fw-bold text-dark">
                <i class="fas fa-rotate-left text-warning me-2"></i> مرتجع مشتريات للمورد
            </h5>
            <div class="info-item">
                <label>رقم المرتجع:</label>
                <span class="value text-danger en-digit" id="return-code-display">#SRET-{{ str_pad((string)($initialNextReturnNumber ?? 1), 3, '0', STR_PAD_LEFT) }}</span>
            </div>
            <div class="info-item">
                <label><i class="fas fa-calendar-alt"></i> التاريخ:</label>
                <span class="value en-digit" id="current-date">--</span>
            </div>
        </div>

        {{-- شريط اختيار المورد (الخطوة الأولى الإجبارية) --}}
        <div class="supplier-selector" id="btn-open-supplier-modal" title="اضغط لاختيار المورد (F2)">
            <i class="fas fa-truck-field fs-5 text-warning" id="supplier-icon"></i>
            <div class="flex-grow-1">
                <small class="text-muted d-block fw-bold" style="font-size: 11px;">المورد (الخطوة 1 - اضغط F2):</small>
                <span class="supplier-name" id="selected-supplier-name">يرجى اختيار المورد أولاً...</span>
            </div>
            <button type="button" class="btn btn-sm btn-warning fw-bold" id="supplier-action-btn">
                اختيار (F2)
            </button>
        </div>

        <button class="exit-btn" id="btn-exit" title="الخروج (Esc)">
            <i class="fas fa-sign-out-alt me-1"></i> خروج (Esc)
        </button>
    </div>

    {{-- 2. مساحة العمل الرئيسية --}}
    <div class="main-workspace">

        {{-- قسم البحث والجدول --}}
        <div class="table-section">
            <div class="search-box">
                <div class="search-input-group">
                    <input type="search" class="form-control" id="return-item-search" placeholder="اختر المورد أولاً (F2) لتفعيل البحث وعرض أصنافه..." disabled autocomplete="off">
                    <button type="button" class="btn btn-outline-secondary fw-bold px-3" id="btn-show-all-supplier-items" disabled title="عرض كل أصناف المورد">
                        <i class="fas fa-list-ul me-1"></i> أصناف المورد
                    </button>
                </div>
                <small class="d-block text-muted mt-2" id="search-helper-text">
                    <i class="fas fa-lock text-warning me-1"></i> لا يمكن اختيار الأصناف قبل تحديد المورد (اضغط <kbd>F2</kbd> لاختيار المورد).
                </small>

                {{-- القائمة المنسدلة لأصناف المورد المختار فقط --}}
                <div class="search-results-dropdown" id="supplier-items-dropdown"></div>
            </div>

            <div class="table-responsive-custom">
                <table class="table return-table">
                    <thead>
                        <tr>
                            <th width="4%">م</th>
                            <th width="24%">الصنف / التصنيف</th>
                            <th width="12%">الباركود</th>
                            <th width="9%">الوحدة</th>
                            <th width="12%">الكمية المرتجعة</th>
                            <th width="13%">سعر الوحدة</th>
                            <th width="14%">إجمالي المرتجع</th>
                            <th width="7%">السبب</th>
                            <th width="5%"><i class="fas fa-trash"></i></th>
                        </tr>
                    </thead>
                    <tbody id="return-items-tbody">
                        <tr id="empty-return-state">
                            <td colspan="9" class="py-5 text-muted">
                                <i class="fas fa-box-open d-block fs-1 mb-2 text-secondary opacity-50"></i>
                                اختر المورد <kbd>F2</kbd> ثم اختر الأصناف المراد إرجاعها <kbd>F3</kbd>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- القسم الجانبي للملخص والتسوية --}}
        <div class="summary-section">

            <div class="summary-group">
                <label class="group-title"><i class="fas fa-wallet me-1 text-primary"></i> موقف حساب المورد</label>
                <div class="balance-preview-row">
                    <span class="text-muted">عدد الأصناف المرتجعة:</span>
                    <span class="en-digit text-dark" id="summary-items-count">0</span>
                </div>
                <div class="balance-preview-row">
                    <span class="text-muted">رصيد المورد الحالي:</span>
                    <span class="en-digit" id="summary-supplier-old-balance">0.00 ج.م</span>
                </div>
                <div class="balance-preview-row">
                    <span class="text-muted">الرصيد بعد المرتجع:</span>
                    <span class="en-digit text-primary" id="summary-supplier-new-balance">0.00 ج.م</span>
                </div>
            </div>

            <div class="summary-group">
                <label class="group-title"><i class="fas fa-hand-holding-dollar me-1 text-success"></i> طريقة تسوية المرتجع</label>
                <div class="d-flex gap-2 mb-2">
                    <input type="radio" class="btn-check" name="settlement_type" id="settle-credit" value="credit" checked>
                    <label class="btn btn-outline-primary btn-sm flex-grow-1 fw-bold" for="settle-credit" id="label-settle-credit">
                        خصم من حسابه
                    </label>

                    <input type="radio" class="btn-check" name="settlement_type" id="settle-cash" value="cash">
                    <label class="btn btn-outline-success btn-sm flex-grow-1 fw-bold" for="settle-cash">
                        استرداد نقدي
                    </label>
                </div>

                <div id="cash-safe-wrapper" class="d-none mt-2">
                    <label class="small fw-bold text-muted mb-1">توريد النقدية المستردة إلى:</label>
                    <select class="form-select form-select-sm fw-bold" id="safe-select">
                        @foreach ($places as $p)<option value="{{ $p['value'] }}">{{ $p['label'] }}</option>@endforeach
                    </select>
                </div>
            </div>

            <div class="summary-group">
                <label class="group-title" for="general-return-notes">ملاحظات على فاتورة المرتجع</label>
                <textarea class="form-control form-control-sm fw-bold" id="general-return-notes" rows="2" placeholder="اكتب بيان أو سبب عام للمرتجع..."></textarea>
            </div>

            <div class="total-display-box">
                <h6>إجمالي قيمة المرتجع</h6>
                <h2 id="final-return-total" class="en-digit">0.00</h2>
            </div>

            <button class="btn btn-success action-btn shadow" id="btn-save-supplier-return">
                <i class="fas fa-check-circle me-1"></i> حفظ وتأكيد المرتجع (F10)
            </button>
            <button class="btn btn-secondary action-btn mb-0" id="btn-reset-return" type="button">
                <i class="fas fa-broom me-1"></i> تفريغ وبدء جديد
            </button>
        </div>

    </div>
</div>

{{-- مودال 1: اختيار المورد (F2) --}}
<div class="modal fade" id="supplierPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-2">
                <h5 class="modal-title fw-bold"><i class="fas fa-truck me-2 text-warning"></i> اختر المورد لعمل مرتجع له (F2)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div class="input-group mb-3">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" class="form-control form-control-lg fw-bold" id="supplier-modal-search" placeholder="ابحث باسم المورد أو الشركة أو رقم الهاتف أو الكود..." autocomplete="off">
                </div>
                <small class="text-muted d-block mb-2">استخدم الأسهم <kbd>⬆️</kbd> <kbd>⬇️</kbd> واضغط <kbd>Enter</kbd> لاختيار المورد — مورد جديد؟ اضغط <kbd>F2</kbd></small>
                <div class="supplier-picker-list" id="supplier-picker-list"></div>
            </div>
        </div>
    </div>
</div>

{{-- مودال 2: تفاصيل الصنف المراد إرجاعه --}}
<div class="modal fade" id="returnItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-2">
                <div>
                    <h5 class="modal-title fw-bold" id="modal-product-title">تفاصيل إرجاع الصنف</h5>
                    <small class="text-white-50" id="modal-product-supplier-badge"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <div class="product-detail-card">
                    <div class="d-flex flex-column gap-2">
                        <div class="p-3 bg-white border rounded">
                            <span class="badge bg-primary mb-2" id="modal-product-category"></span>
                            <div class="small text-muted mb-1">الباركود: <strong class="text-dark en-digit" id="modal-product-barcode"></strong></div>
                            <div class="small text-muted mb-1">فاتورة الشراء الأصلية: <strong class="text-success en-digit" id="modal-product-stock"></strong></div>
                            <div class="small text-muted">الكمية المتاحة للمرتجع: <strong class="text-primary en-digit" id="modal-product-purchased"></strong></div>
                        </div>
                        <div>
                            <label class="form-label fw-bold mb-1" for="modal-return-reason">سبب الإرجاع / ملاحظة</label>
                            <select class="form-select form-select-sm fw-bold mb-2" id="modal-return-reason">
                                <option value="توالف مصنع / نقل">توالف مصنع / نقل</option>
                                <option value="قرب انتهاء الصلاحية">قرب انتهاء الصلاحية</option>
                                <option value="كمية زائدة عن الطلب">كمية زائدة عن الطلب</option>
                                <option value="عدم مطابقة المواصفات">عدم مطابقة المواصفات</option>
                                <option value="أخرى">أخرى</option>
                            </select>
                            <textarea class="form-control form-control-sm" id="modal-return-notes" rows="2" placeholder="تفاصيل إضافية على الصنف..."></textarea>
                        </div>
                    </div>

                    <div class="product-detail-grid">
                        <div class="detail-metric full-span">
                            <label for="modal-return-qty">الكمية المراد إرجاعها للمورد</label>
                            <div class="d-flex gap-2">
                                <input type="text" inputmode="decimal" class="form-control detail-quantity-input numeric-input en-digit" id="modal-return-qty" value="1">
                                <select class="form-select fw-bold d-none" id="modal-weight-unit" style="max-width: 115px;">
                                    <option value="kg">كيلو</option>
                                    <option value="g">جرام</option>
                                </select>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-2" id="modal-qty-steps"></div>
                        </div>

                        <div class="detail-metric">
                            <label for="modal-return-cost">سعر إرجاع الوحدة (الشراء)</label>
                            <div class="input-group">
                                <input type="text" inputmode="decimal" class="form-control numeric-input en-digit" id="modal-return-cost">
                                <span class="input-group-text">ج.م</span>
                            </div>
                        </div>

                        <div class="detail-metric">
                            <label for="modal-return-total">إجمالي قيمة الصنف المرتجع</label>
                            <div class="input-group">
                                <input type="text" inputmode="decimal" class="form-control detail-total numeric-input en-digit" id="modal-return-total">
                                <span class="input-group-text">ج.م</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-secondary fw-bold" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn btn-warning fw-bold px-4" id="btn-confirm-return-item">
                    <i class="fas fa-plus-circle me-1"></i> إضافة لفاتورة المرتجع (Enter)
                </button>
            </div>
        </div>
    </div>
</div>

<script src="/vendor/jquery/jquery-3.6.0.min.js"></script>
<script src="/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<script src="/js/nextstore-supplier-add.js"></script>

<script>
$(document).ready(function() {
    window.nsDirty = () => $('#return-items-tbody .return-row').length > 0;
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let suppliersList = @json($initialSuppliersList ?? []);
    let supplierProductsCatalog = @json($initialSupplierProductsCatalog ?? []);
    let nextReturnNumber = Number(@json($initialNextReturnNumber ?? 1)) || 1;

    let selectedSupplier = null;
    let filteredSupplierMatches = [];
    let activeSupplierModalIndex = 0;
    let activeProductForModal = null;
    let editingReturnRow = null;

    const supplierModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('supplierPickerModal'));
    const itemModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('returnItemModal'));

    $('#current-date').text(new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Africa/Cairo',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    }).format(new Date()));

    async function refreshReturnDataFromDatabase() {
        try {
            const res = await fetch('/api/purchases/returns/bootstrap', {
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                const data = await res.json();
                suppliersList = Array.isArray(data.initialSuppliersList) ? data.initialSuppliersList : [];
                supplierProductsCatalog = Array.isArray(data.initialSupplierProductsCatalog) ? data.initialSupplierProductsCatalog : [];
                if (data.initialNextReturnNumber) {
                    nextReturnNumber = Number(data.initialNextReturnNumber);
                    $('#return-code-display').text(`#SRET-${String(nextReturnNumber).padStart(3, '0')}`);
                }
                if (selectedSupplier) {
                    const updatedSup = suppliersList.find(s => String(s.id) === String(selectedSupplier.id));
                    if (updatedSup) selectedSupplier = updatedSup;
                }
            }
        } catch (error) {
            console.error('تعذر تحديث بيانات مرتجعات الموردين:', error);
        }
    }

    function toEnglishDigits(value) {
        return String(value == null ? '' : value)
            .replace(/[٠-٩۰-۹]/g, d => String('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'.indexOf(d) % 10))
            .replace(/\u066B/g, '.')
            .replace(/\u066C/g, '');
    }

    function normalizeText(value) {
        return toEnglishDigits(value)
            .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
            .toLocaleLowerCase('ar')
            .trim();
    }

    function escapeHtml(value) {
        return $('<div>').text(toEnglishDigits(value)).html();
    }

    const fmtQty = v => String(Number(Number(v).toFixed(3)));
    const numOf = sel => { const v = toEnglishDigits($(sel).val()).replace(/،/g, '.').replace(/\s/g, '').trim(); return v === '' ? NaN : (window.NSNum && /,/.test(v) ? NSNum.parse(v) : Number(v)); };

    $(document).on('input', '.numeric-input, #return-item-search, #supplier-modal-search', function() {
        let eng = toEnglishDigits(this.value);
        if (this.value !== eng) {
            let pos = this.selectionStart;
            this.value = eng;
            if (typeof pos === 'number') this.setSelectionRange(pos, pos);
        }
    });

    // ==========================================================
    // 1. إدارة اختيار المورد (الخطوة الأولى الإجبارية)
    // ==========================================================
    function renderSupplierPickerList(query = '') {
        let norm = normalizeText(query);
        let matches = suppliersList.filter(s =>
            normalizeText(`${s.code} ${s.name} ${s.phone}`).includes(norm)
        ).slice(0, 100);

        let $list = $('#supplier-picker-list');
        if (!matches.length) {
            $list.html('<div class="p-4 text-center text-muted">لا يوجد مورد بهذا الاسم. اضغط <kbd>F2</kbd> لإضافة مورد جديد.</div>');
            return;
        }

        activeSupplierModalIndex = 0;
        $list.html(matches.map((s, idx) => `
            <div class="supplier-picker-item ${idx === 0 ? 'active' : ''}" data-supplier-id="${escapeHtml(s.id)}" data-index="${idx}">
                <div>
                    <span class="badge bg-secondary en-digit me-2">${escapeHtml(s.code || '-')}</span>
                    <strong class="fs-6">${escapeHtml(s.name)}</strong>
                    <small class="d-block text-muted mt-1">الهاتف: <span class="en-digit">${escapeHtml(s.phone)}</span></small>
                </div>
                <div class="text-end">
                    <span class="badge ${s.isCash ? 'bg-success' : 'bg-warning text-dark'} en-digit fs-6">
                        ${s.isCash ? 'تعامل نقدي' : `دائن: ${Number(s.balance || 0).toFixed(2)} ج.م`}
                    </span>
                </div>
            </div>
        `).join(''));
    }

    async function openSupplierModal() {
        await refreshReturnDataFromDatabase();
        $('#supplier-modal-search').val('');
        renderSupplierPickerList('');
        supplierModal.show();
        setTimeout(() => $('#supplier-modal-search').trigger('focus'), 250);
    }

    $('#btn-open-supplier-modal').on('click', openSupplierModal);
    $('#supplier-modal-search').on('input', function() {
        renderSupplierPickerList($(this).val());
    });

    async function addSupplierFromPicker() {
        const typed = $('#supplier-modal-search').val();
        supplierModal.hide();
        await new Promise(r => setTimeout(r, 300));
        const sup = await NextStoreSupplierAdd(typed);
        if (!sup) return openSupplierModal();
        suppliersList.push({ id: String(sup.id), code: sup.code, name: sup.company || sup.contact, phone: sup.phone || '-', balance: sup.balanceType === 'debit' ? -sup.balance : sup.balance, isCash: false });
        attemptSelectSupplier(String(sup.id));
    }

    $('#supplierPickerModal').on('keydown', function(e) {
        if (e.key === 'F2') { e.preventDefault(); e.stopPropagation(); addSupplierFromPicker(); return; }
        let $items = $('#supplier-picker-list .supplier-picker-item');
        if (!$items.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeSupplierModalIndex = Math.min(activeSupplierModalIndex + 1, $items.length - 1);
            $items.removeClass('active').eq(activeSupplierModalIndex).addClass('active')[0].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeSupplierModalIndex = Math.max(activeSupplierModalIndex - 1, 0);
            $items.removeClass('active').eq(activeSupplierModalIndex).addClass('active')[0].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            let chosenId = $items.eq(activeSupplierModalIndex).attr('data-supplier-id');
            attemptSelectSupplier(chosenId);
        }
    });

    $(document).on('click', '.supplier-picker-item', function() {
        attemptSelectSupplier($(this).attr('data-supplier-id'));
    });

    function attemptSelectSupplier(supplierId) {
        let nextSup = suppliersList.find(s => String(s.id) === String(supplierId));
        if (!nextSup) return;

        let hasItems = $('#return-items-tbody .return-row').length > 0;
        if (selectedSupplier && String(selectedSupplier.id) !== String(nextSup.id) && hasItems) {
            Swal.fire({
                title: 'تغيير المورد؟',
                text: 'الأصناف الموجودة حالياً مرتبطة بالمورد السابق. تغيير المورد سيؤدي إلى تفريغ الفاتورة الحالية.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'نعم، غيّر المورد وفرّغ الأصناف',
                cancelButtonText: 'إلغاء'
            }).then(res => {
                if (res.isConfirmed) {
                    clearReturnTable();
                    applySupplierSelection(nextSup);
                }
            });
        } else {
            applySupplierSelection(nextSup);
        }
    }

    function applySupplierSelection(supplier) {
        selectedSupplier = supplier;
        supplierModal.hide();

        $('#btn-open-supplier-modal').addClass('is-selected');
        $('#supplier-icon').removeClass('text-warning').addClass('text-success');
        $('#selected-supplier-name').text(`${supplier.name}${supplier.code ? ` (${supplier.code})` : ''}`);
        $('#supplier-action-btn').removeClass('btn-warning').addClass('btn-outline-success').text('تغيير (F2)');

        $('#return-item-search')
            .prop('disabled', false)
            .attr('placeholder', `ابحث في أصناف (${supplier.name}) أو اضغط لعرض القائمة وعمل Scroll...`);
        $('#btn-show-all-supplier-items').prop('disabled', false);

        let supplierItemsCount = supplierProductsCatalog.filter(p => p.supplierIds.includes(String(supplier.id))).length;
        $('#search-helper-text').html(
            `<i class="fas fa-check-circle text-success me-1"></i> تم ربط المورد: متاح <strong class="en-digit">${supplierItemsCount}</strong> صنف من فواتير الشراء. اضغط <kbd>F3</kbd> أو انقر لعرضها.`
        );

        if (supplier.isCash) {
            $('#settle-cash').prop('checked', true).trigger('change');
            $('#settle-credit').prop('disabled', true);
            $('#label-settle-credit').addClass('disabled opacity-50');
        } else {
            $('#settle-credit').prop('disabled', false).prop('checked', true).trigger('change');
            $('#label-settle-credit').removeClass('disabled opacity-50');
        }

        calculateReturnSummary();

        setTimeout(() => {
            $('#return-item-search').trigger('focus');
            renderSupplierProductsDropdown('');
        }, 250);
    }

    // ==========================================================
    // 2. عرض وبحث الأصناف الخاصة بالمورد المختار فقط
    // ==========================================================
    function renderSupplierProductsDropdown(query = '') {
        if (!selectedSupplier) return;

        let normQuery = normalizeText(query);
        let terms = normQuery.split(/\s+/).filter(Boolean);

        filteredSupplierMatches = supplierProductsCatalog.filter(prod => {
            if (!prod.supplierIds.includes(String(selectedSupplier.id))) return false;
            if (!terms.length) return true;
            let searchable = normalizeText(`${prod.name} ${prod.category} ${prod.barcode} ${prod.purchaseInvoiceCode}`);
            return terms.every(t => searchable.includes(t));
        });

        let $dropdown = $('#supplier-items-dropdown');
        if (!filteredSupplierMatches.length) {
            $dropdown.html(`
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-box-open d-block fs-3 mb-2"></i>
                    لا توجد أصناف متاحة للمرتجع في فواتير هذا المورد وتطابق بحثك.
                </div>
            `).show();
            return;
        }

        let rowsHtml = filteredSupplierMatches.map((item, idx) => `
            <tr class="supplier-item-result ${idx === 0 ? 'active' : ''}" data-index="${idx}">
                <td class="text-start fw-bold">
                    ${escapeHtml(item.name)}
                    <small class="d-block text-muted">${escapeHtml(item.category)}</small>
                </td>
                <td class="en-digit">${escapeHtml(item.barcode)}</td>
                <td><span class="badge bg-secondary">${escapeHtml(item.unit)}</span></td>
                <td class="en-digit text-primary">${fmtQty(item.remainingQty)} / ${fmtQty(item.purchasedQty)} ${escapeHtml(item.unit)}</td>
                <td class="en-digit text-success">${escapeHtml(item.purchaseInvoiceCode)}</td>
                <td class="en-digit fw-bold text-danger">${Number(item.lastCost).toFixed(2)} ج.م</td>
            </tr>
        `).join('');

        $dropdown.html(`
            <div class="table-responsive">
                <table class="table table-hover supplier-items-table">
                    <thead>
                        <tr>
                            <th class="text-start">الصنف (أصناف ${escapeHtml(selectedSupplier.name)})</th>
                            <th>الباركود</th>
                            <th>الوحدة</th>
                            <th>المتاح / المشتَرى</th>
                            <th>فاتورة الشراء</th>
                            <th>سعر الشراء منه</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>
        `).show();
    }

    $('#return-item-search').on('focus input', function() {
        if (!selectedSupplier) return;
        renderSupplierProductsDropdown($(this).val());
    });

    $('#btn-show-all-supplier-items').on('click', function() {
        if (!selectedSupplier) return;
        $('#return-item-search').val('').trigger('focus');
        renderSupplierProductsDropdown('');
    });

    $(document).on('mousedown', function(e) {
        if (!$(e.target).closest('.search-box').length) {
            $('#supplier-items-dropdown').hide();
        }
    });

    $('#return-item-search').on('keydown', function(e) {
        let $dropdown = $('#supplier-items-dropdown');
        let $rows = $dropdown.find('.supplier-item-result');
        if (!$dropdown.is(':visible') || !$rows.length) return;

        let activeIdx = $rows.index($rows.filter('.active'));
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            e.stopPropagation();
            let next = Math.min(activeIdx + 1, $rows.length - 1);
            $rows.removeClass('active').eq(next).addClass('active')[0].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            e.stopPropagation();
            let prev = Math.max(activeIdx - 1, 0);
            $rows.removeClass('active').eq(prev).addClass('active')[0].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            e.stopPropagation();
            let chosenProd = filteredSupplierMatches[Math.max(0, activeIdx)];
            if (chosenProd) openReturnItemModal(chosenProd);
        } else if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            $dropdown.hide();
        }
    });

    $(document).on('click', '.supplier-item-result', function() {
        let idx = Number($(this).attr('data-index'));
        openReturnItemModal(filteredSupplierMatches[idx]);
    });

    // ==========================================================
    // 3. مودال تحديد كمية وسعر المرتجع
    // ==========================================================
    function getModalBaseQuantity() {
        let raw = numOf('#modal-return-qty');
        if (activeProductForModal && activeProductForModal.quantityType === 'weight' && $('#modal-weight-unit').val() === 'g') {
            return raw / 1000;
        }
        return raw;
    }

    function updateModalTotalFromQtyAndCost() {
        let qty = getModalBaseQuantity();
        let cost = numOf('#modal-return-cost');
        let total = (Number.isFinite(qty) && qty > 0 && Number.isFinite(cost) && cost >= 0) ? (qty * cost) : 0;
        $('#modal-return-total').val(total.toFixed(2));
    }

    $('#modal-return-total').on('input', function() {
        let qty = getModalBaseQuantity();
        let total = numOf(this);
        if (Number.isFinite(qty) && qty > 0 && Number.isFinite(total) && total >= 0) {
            $('#modal-return-cost').val(Number((total / qty).toFixed(4)));
        }
    });

    $('#modal-return-qty, #modal-return-cost').on('input', updateModalTotalFromQtyAndCost);

    $('#modal-weight-unit').on('change', function() {
        let qty = numOf('#modal-return-qty') || 0;
        let converted = $(this).val() === 'g' ? qty * 1000 : qty / 1000;
        $('#modal-return-qty').val(converted ? fmtQty(converted) : '');
        updateModalTotalFromQtyAndCost();
    });

    function openReturnItemModal(product, rowToEdit = null) {
        if (!product) return;
        activeProductForModal = product;
        editingReturnRow = rowToEdit;

        let isWeight = product.quantityType === 'weight';
        let maxQty = getRemainingReturnableQuantity(product, rowToEdit);
        if (!rowToEdit && maxQty <= 0) { $('#supplier-items-dropdown').hide(); return Swal.fire({ icon: 'info', title: 'الصنف ده اتحط كله في المرتجع', text: 'كل الكمية المتاحة من الفاتورة دي موجودة تحت. اضغط على سطره لو عايز تعدّلها.', timer: 2600, showConfirmButton: false }); }
        let qty = rowToEdit ? Number(rowToEdit.attr('data-qty')) : Math.min(1, maxQty);
        let cost = rowToEdit ? Number(rowToEdit.attr('data-cost')) : Number(product.lastCost);
        let reason = rowToEdit ? rowToEdit.attr('data-reason') : 'توالف مصنع / نقل';
        let notes = rowToEdit ? rowToEdit.attr('data-notes') : '';

        $('#modal-product-title').text(rowToEdit ? `تعديل مرتجع: ${product.name}` : product.name);
        $('#modal-product-supplier-badge').text(`المورد: ${selectedSupplier.name}`);
        $('#modal-product-category').text(product.category);
        $('#modal-product-barcode').text(product.barcode);
        $('#modal-product-stock').text(product.purchaseInvoiceCode);
        $('#modal-product-purchased').text(`${fmtQty(maxQty)} من ${fmtQty(product.purchasedQty)} ${product.unit}`);

        $('#modal-weight-unit').toggleClass('d-none', !isWeight).val('kg');
        $('#modal-return-qty').val(qty);
        $('#modal-return-qty').attr('max', maxQty);
        $('#modal-return-cost').val(cost.toFixed(2));
        $('#modal-return-reason').val(reason);
        $('#modal-return-notes').val(notes);

        let steps = isWeight
            ? [{ v: 0.25, l: '+ ¼' }, { v: 0.5, l: '+ ½' }, { v: 1, l: '+ 1' }, { v: 5, l: '+ 5' }]
            : [{ v: 1, l: '+ 1' }, { v: 2, l: '+ 2' }, { v: 5, l: '+ 5' }, { v: 10, l: '+ 10' }];

        $('#modal-qty-steps').html(steps.map(s =>
            `<button type="button" class="btn btn-outline-secondary btn-sm fw-bold qty-step-btn en-digit" data-step="${s.v}">${s.l}</button>`
        ).join('') + `<button type="button" class="btn btn-outline-primary btn-sm fw-bold" id="btn-return-all">الكل (<span class="en-digit">${fmtQty(maxQty)}</span>)</button>`);
        $('#btn-return-all').on('click', () => { $('#modal-weight-unit').val('kg'); $('#modal-return-qty').val(fmtQty(maxQty)).trigger('input').trigger('focus'); });

        $('#btn-confirm-return-item').html(rowToEdit
            ? '<i class="fas fa-check me-1"></i> حفظ التعديل (Enter)'
            : '<i class="fas fa-plus-circle me-1"></i> إضافة لفاتورة المرتجع (Enter)'
        );

        updateModalTotalFromQtyAndCost();
        $('#supplier-items-dropdown').hide();
        $('#returnItemModal').one('shown.bs.modal', () => $('#modal-return-qty').trigger('focus').trigger('select')); // بعد الظهور مش بتوقيت
        itemModal.show();
    }

    $(document).on('click', '.qty-step-btn', function() {
        let step = Number($(this).attr('data-step')) || 0;
        if ($('#modal-weight-unit').val() === 'g') step *= 1000;
        let current = numOf('#modal-return-qty') || 0;
        $('#modal-return-qty').val(fmtQty(current + step)).trigger('input');
    });

    $('#returnItemModal').on('keydown', function(e) {
        if (e.key === 'Enter' && !$(e.target).is('textarea')) {
            e.preventDefault();
            $('#btn-confirm-return-item').trigger('click');
        }
    });

    $('#btn-confirm-return-item').on('click', function() {
        if (!activeProductForModal) return;
        let qty = Number(getModalBaseQuantity().toFixed(3));
        let cost = numOf('#modal-return-cost');
        const badQty = text => Swal.fire({ icon: 'warning', title: 'راجع الكمية', text, confirmButtonText: 'تمام', didClose: () => $('#modal-return-qty').trigger('focus').trigger('select') });
        let reason = $('#modal-return-reason').val();
        let notes = $('#modal-return-notes').val().trim();

        if (!Number.isFinite(qty)) return badQty('اكتب الكمية بالأرقام، مثال: 5 أو 1.5');
        if (qty <= 0) return badQty('الكمية لازم تكون أكبر من صفر.');
        if (activeProductForModal.quantityType === 'piece' && !Number.isInteger(qty)) return badQty(`الصنف ده بالـ${activeProductForModal.unit}، فالكمية لازم عدد من غير كسور.`);
        const maxQty = getRemainingReturnableQuantity(activeProductForModal, editingReturnRow);
        if (qty > (maxQty + 0.0001)) {
            return badQty(`المتاح ترجّعه من الفاتورة دي ${fmtQty(maxQty)} ${activeProductForModal.unit} بس.`);
        }
        if (!Number.isFinite(cost) || cost < 0) {
            Swal.fire('سعر غير صحيح', 'أدخل سعر وحدة صحيحاً.', 'warning');
            return;
        }

        $('#empty-return-state').remove();

        if (editingReturnRow && editingReturnRow.length) {
            let idx = editingReturnRow.index() + 1;
            let newRow = buildReturnTableRow(activeProductForModal, qty, cost, reason, notes, idx);
            editingReturnRow.replaceWith(newRow);
            selectReturnRow(newRow);
        } else {
            let $existing = $('#return-items-tbody .return-row').filter(function() {
                return $(this).attr('data-id') === activeProductForModal.id &&
                       Number($(this).attr('data-cost')) === cost &&
                       $(this).attr('data-reason') === reason;
            }).first();

            if ($existing.length) {
                let combinedQty = Number((Number($existing.attr('data-qty')) + qty).toFixed(3));
                if (combinedQty > (maxQty + Number($existing.attr('data-qty')) + 0.0001)) {
                    return badQty('إجمالي الكمية المرتجعة أكبر من المتاح في فاتورة الشراء.');
                }
                let idx = $existing.index() + 1;
                let updated = buildReturnTableRow(activeProductForModal, combinedQty, cost, reason, notes, idx);
                $existing.replaceWith(updated);
                selectReturnRow(updated);
            } else {
                let rowNum = $('#return-items-tbody .return-row').length + 1;
                let $newRow = buildReturnTableRow(activeProductForModal, qty, cost, reason, notes, rowNum);
                $('#return-items-tbody').append($newRow);
                selectReturnRow($newRow);
            }
        }

        itemModal.hide();
        calculateReturnSummary();
        $('#return-item-search').val('').trigger('focus');
    });

    function getRemainingReturnableQuantity(product, excludedRow = null) {
        if (!product) return 0;
        let currentReturnQty = 0;
        $('#return-items-tbody .return-row').each(function() {
            const $row = $(this);
            if (excludedRow && excludedRow.length && $row.is(excludedRow)) return;
            if ($row.attr('data-purchase-invoice-id') === String(product.purchaseInvoiceId) &&
                $row.attr('data-purchase-item-id') === String(product.purchaseItemId)) {
                currentReturnQty += Number($row.attr('data-qty')) || 0;
            }
        });
        return Math.max(0, Number((Number(product.remainingQty) - currentReturnQty).toFixed(3)));
    }

    function buildReturnTableRow(product, qty, cost, reason, notes, rowNumber) {
        let total = qty * cost;
        return $(`
            <tr class="return-row" tabindex="0"
                data-id="${escapeHtml(product.id)}"
                data-product-id="${escapeHtml(product.productId)}"
                data-product-category="${escapeHtml(product.category)}"
                data-barcode="${escapeHtml(product.barcode)}"
                data-purchase-invoice-id="${escapeHtml(product.purchaseInvoiceId)}"
                data-purchase-invoice-code="${escapeHtml(product.purchaseInvoiceCode)}"
                data-purchase-item-id="${escapeHtml(product.purchaseItemId)}"
                data-qty="${qty}"
                data-cost="${cost}"
                data-reason="${escapeHtml(reason)}"
                data-notes="${escapeHtml(notes)}">
                <td class="row-num en-digit text-muted">${rowNumber}</td>
                <td class="text-start">
                    <span class="fw-bold text-dark d-block">${escapeHtml(product.name)}</span>
                    <small class="text-muted">${escapeHtml(product.category)}</small>
                    <small class="d-block text-primary">${escapeHtml(product.purchaseInvoiceCode)}</small>
                    ${notes ? `<small class="d-block text-warning-emphasis">ملاحظة: ${escapeHtml(notes)}</small>` : ''}
                </td>
                <td><span class="badge readonly-badge en-digit">${escapeHtml(product.barcode)}</span></td>
                <td><span class="badge bg-secondary">${escapeHtml(product.unit)}</span></td>
                <td class="en-digit text-primary">${fmtQty(qty)}</td>
                <td class="en-digit">${cost.toFixed(2)}</td>
                <td class="en-digit text-danger fw-bold row-total-cell">${total.toFixed(2)}</td>
                <td><span class="badge bg-warning text-dark">${escapeHtml(reason)}</span></td>
                <td>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-row" title="حذف الصنف">
                        <i class="fas fa-trash-can"></i>
                    </button>
                </td>
            </tr>
        `);
    }

    function selectReturnRow($row) {
        $('#return-items-tbody .return-row').removeClass('active-row');
        if ($row && $row.length) {
            $row.addClass('active-row').attr('tabindex', '0');
            $row[0].scrollIntoView({ block: 'nearest' });
        }
    }

    document.getElementById('returnItemModal').addEventListener('hidden.bs.modal', function() {
        $('#return-items-tbody .return-row.active-row').trigger('focus');
    });

    $('#return-items-tbody').on('click', '.return-row', function(e) {
        if ($(e.target).closest('.btn-delete-row').length) return;
        let $row = $(this);
        selectReturnRow($row);
        let prod = supplierProductsCatalog.find(p => p.id === $row.attr('data-id'));
        if (prod) openReturnItemModal(prod, $row);
    });

    $('#return-items-tbody').on('click', '.btn-delete-row', function(e) {
        e.stopPropagation();
        $(this).closest('.return-row').remove();
        renumberReturnRows();
        calculateReturnSummary();
    });

    function renumberReturnRows() {
        let $rows = $('#return-items-tbody .return-row');
        if (!$rows.length) {
            $('#return-items-tbody').html(`
                <tr id="empty-return-state">
                    <td colspan="9" class="py-5 text-muted">
                        <i class="fas fa-box-open d-block fs-1 mb-2 text-secondary opacity-50"></i>
                        اختر الأصناف المراد إرجاعها للمورد <kbd>F3</kbd>
                    </td>
                </tr>
            `);
            return;
        }
        $rows.each(function(idx) {
            $(this).find('.row-num').text(idx + 1);
        });
    }

    function clearReturnTable() {
        $('#return-items-tbody').empty();
        renumberReturnRows();
        calculateReturnSummary();
    }

    // ==========================================================
    // 4. حساب الإجماليات وتأثيرها على رصيد المورد
    // ==========================================================
    $('input[name="settlement_type"]').on('change', function() {
        let isCash = $('#settle-cash').is(':checked');
        $('#cash-safe-wrapper').toggleClass('d-none', !isCash);
        calculateReturnSummary();
    });

    function calculateReturnSummary() {
        let totalReturn = 0;
        let itemsCount = 0;

        $('#return-items-tbody .return-row').each(function() {
            let q = Number($(this).attr('data-qty')) || 0;
            let c = Number($(this).attr('data-cost')) || 0;
            totalReturn += (q * c);
            itemsCount++;
        });

        $('#summary-items-count').text(itemsCount);
        $('#final-return-total').text(totalReturn.toFixed(2));

        if (!selectedSupplier) {
            $('#summary-supplier-old-balance').text('0.00 ج.م');
            $('#summary-supplier-new-balance').text('0.00 ج.م');
            return;
        }

        let oldBal = Number(selectedSupplier.balance) || 0;
        $('#summary-supplier-old-balance').text(`${oldBal.toFixed(2)} ج.م`);

        if ($('#settle-credit').is(':checked') && !selectedSupplier.isCash) {
            let newBal = oldBal - totalReturn;
            let statusLabel = newBal >= 0 ? `دائن: ${newBal.toFixed(2)} ج.م` : `مدين (لنا): ${Math.abs(newBal).toFixed(2)} ج.م`;
            $('#summary-supplier-new-balance').text(statusLabel);
        } else {
            $('#summary-supplier-new-balance').text(`${oldBal.toFixed(2)} ج.م (تسوية نقدية)`);
        }
    }

    // ==========================================================
    // 5. اختصارات الكيبورد وحفظ المرتجع في قاعدة البيانات
    // ==========================================================
    $(document).on('keydown', function(e) {
        if ($('.modal.show').length || Swal.isVisible()) return;

        if (e.key === 'F2') {
            e.preventDefault();
            openSupplierModal();
        } else if (e.key === 'F3') {
            e.preventDefault();
            if (!selectedSupplier) {
                openSupplierModal();
            } else {
                $('#return-item-search').trigger('focus').trigger('select');
                renderSupplierProductsDropdown($('#return-item-search').val());
            }
        } else if (e.key === 'F10') {
            e.preventDefault();
            $('#btn-save-supplier-return').trigger('click');
        } else if (e.key === 'Escape') {
            e.preventDefault();
            $('#btn-exit').trigger('click');
        } else if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && !$(e.target).is('input, textarea, select, [contenteditable="true"]')) {
            const $rows = $('#return-items-tbody .return-row');
            if (!$rows.length) return;
            e.preventDefault();
            const activeIndex = $rows.index($rows.filter('.active-row'));
            const nextIndex = activeIndex < 0
                ? (e.key === 'ArrowDown' ? 0 : $rows.length - 1)
                : Math.max(0, Math.min($rows.length - 1, activeIndex + (e.key === 'ArrowDown' ? 1 : -1)));
            selectReturnRow($rows.eq(nextIndex));
        } else if (e.key === 'Enter' && !$(e.target).is('input, textarea, select, button, [contenteditable="true"]')) {
            const $row = $('#return-items-tbody .return-row.active-row').first();
            if (!$row.length) return;
            e.preventDefault();
            const product = supplierProductsCatalog.find(item => item.id === $row.attr('data-id'));
            if (product) openReturnItemModal(product, $row);
        }
    });

    $('#btn-save-supplier-return').on('click', async function() {
        if (!selectedSupplier) {
            Swal.fire('تنبيه', 'يرجى اختيار المورد أولاً (F2).', 'warning');
            return;
        }
        let rowsCount = $('#return-items-tbody .return-row').length;
        if (!rowsCount) {
            Swal.fire('الفاتورة فارغة', 'أضف صنفاً واحداً على الأقل لإتمام المرتجع.', 'info');
            return;
        }

        const items = $('#return-items-tbody .return-row').map(function() {
            const $row = $(this);
            return {
                productId: $row.attr('data-product-id'),
                productName: $row.find('td:eq(1) .fw-bold').text(),
                category: $row.attr('data-product-category') || '',
                barcode: $row.attr('data-barcode') || '',
                purchaseInvoiceId: $row.attr('data-purchase-invoice-id'),
                purchaseInvoiceCode: $row.attr('data-purchase-invoice-code'),
                purchaseItemId: $row.attr('data-purchase-item-id'),
                quantity: Number($row.attr('data-qty')) || 0,
                cost: Number($row.attr('data-cost')) || 0,
                reason: $row.attr('data-reason') || '',
                notes: $row.attr('data-notes') || ''
            };
        }).get();

        try {
            $('#btn-save-supplier-return').prop('disabled', true);
            const res = await fetch('/api/purchases/returns/save', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    supplierId: String(selectedSupplier.id),
                    supplier: selectedSupplier.name,
                    settlementType: $('#settle-cash').is(':checked') ? 'cash' : 'credit',
                    safe: $('#safe-select').val() || 'drawer',
                    notes: $('#general-return-notes').val().trim(),
                    items: items
                })
            });

            const out = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(out.message || 'تعذر حفظ مرتجع المورد في قاعدة البيانات.');
            }

            if (out.bootstrap) {
                suppliersList = out.bootstrap.initialSuppliersList || [];
                supplierProductsCatalog = out.bootstrap.initialSupplierProductsCatalog || [];
                nextReturnNumber = Number(out.bootstrap.initialNextReturnNumber) || (nextReturnNumber + 1);
                const updatedSup = suppliersList.find(s => String(s.id) === String(selectedSupplier.id));
                if (updatedSup) selectedSupplier = updatedSup;
            }

            $('#return-code-display').text(`#SRET-${String(nextReturnNumber).padStart(3, '0')}`);

            Swal.fire({
                title: 'تم حفظ مرتجع المورد بنجاح!',
                text: `تم تسجيل المرتجع رقم ${out.paperNumber} وخصم الكميات من المخزن وتحديث الفاتورة ${(out.invoiceCodes || []).join('، ')}.`,
                icon: 'success',
                timer: 1800,
                showConfirmButton: false
            }).then(() => {
                clearReturnTable();
                $('#general-return-notes').val('');
                renderSupplierProductsDropdown($('#return-item-search').val());
            });
        } catch (error) {
            console.error('تعذر حفظ مرتجع المورد:', error);
            Swal.fire('تعذر حفظ المرتجع', error.message, 'error');
        } finally {
            $('#btn-save-supplier-return').prop('disabled', false);
        }
    });

    // جاي من سجل المشتريات (زرار مرتجع): المورد متحدد والبحث برقم الفاتورة
    const pre = new URLSearchParams(location.search);
    if (pre.get('supplier')) {
        attemptSelectSupplier(pre.get('supplier'));
        setTimeout(() => $('#return-item-search').val(pre.get('invoice') || '').trigger('focus'), 300);
    }

    $('#btn-reset-return').on('click', function() {
        clearReturnTable();
        $('#general-return-notes').val('');
    });

    $('#btn-exit').on('click', function() {
        window.location.href = '/returns/suppliers';
    });
});
</script>
    <script src="/js/nextstore-nav.js"></script>
    <script src="/js/nextstore-alerts.js"></script>
</body>
</html>
