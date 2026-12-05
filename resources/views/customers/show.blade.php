<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>حساب عميل | NextStore SaaS</title>

    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/vendor/sweetalert2/sweetalert2.min.css">

    <style>
        :root {
            --primary: #119744;
            --primary-dark: #0d7a35;
            --dark: #17283d;
            --dark-2: #223d59;
            --bg-color: #eef2f5;
            --border-color: #cfd8e3;
            --danger: #dc3545;
            --field-tint: #cfe2eb;
        }

        body {
            background-color: var(--bg-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            height: 100vh;
            overflow: hidden;
            margin: 0;
            padding: 10px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        /* توحيد الأرقام باللغة الإنجليزية */
        .en-digit, .numeric-input {
            font-family: Arial, Helvetica, sans-serif !important;
            direction: ltr !important;
            unicode-bidi: isolate;
            font-variant-numeric: tabular-nums;
            font-weight: 800;
        }

        /* 1. شريط العنوان والبحث الفوري العلوي */
        .top-search-header {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-right: 5px solid var(--primary);
            border-radius: 8px;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.03);
        }

        .page-title {
            margin: 0;
            font-size: 18px;
            font-weight: 900;
            color: var(--dark);
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .live-search-container {
            position: relative;
            flex-grow: 1;
        }

        .live-search-box {
            display: flex;
            align-items: center;
            background: #eef4ff;
            border: 2px solid #93b4f5;
            border-radius: 6px;
            padding: 3px 10px;
            transition: 0.2s;
        }

        .live-search-box:focus-within {
            background: #ffffff;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(17,151,68,0.14);
        }

        .live-search-box input {
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-weight: 800;
            font-size: 15px;
            color: var(--dark);
            padding: 4px 6px;
        }

        .shortcut-pill {
            background: #ffffff;
            color: #334155;
            font-size: 12px;
            font-weight: 900;
            padding: 2px 8px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            white-space: nowrap;
        }

        /* القائمة المنسدلة لنتائج البحث عن العميل */
        .customer-search-dropdown {
            display: none;
            position: absolute;
            top: calc(100% + 4px);
            right: 0;
            left: 0;
            z-index: 60;
            max-height: 290px;
            overflow-y: auto;
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-shadow: 0 12px 28px rgba(23,40,61,0.2);
        }

        .customer-result-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 9px 14px;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
            transition: 0.12s;
        }

        .customer-result-item:last-child { border-bottom: 0; }
        .customer-result-item:hover, .customer-result-item.active {
            background: #c9f0d5;
            color: #14532d;
            font-weight: 800;
        }

        .exit-btn {
            background-color: var(--danger);
            color: #fff;
            font-weight: 800;
            padding: 6px 16px;
            border-radius: 6px;
            border: none;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: 0.2s;
        }

        .exit-btn:hover { background-color: #bb2d3b; color: #fff; }

        /* 2. قسم بيانات العميل المدمج (مطابق للصورة) */
        .customer-details-box {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 10px 14px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.02);
        }

        .box-section-label {
            font-size: 12px;
            font-weight: 900;
            color: #475569;
            margin-bottom: 6px;
            display: block;
        }

        .details-rows-wrap {
            display: flex;
            align-items: stretch;
            gap: 10px;
        }

        .details-fields-col {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .detail-line {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .detail-field-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
        }

        .detail-field-group label {
            width: 55px;
            flex: 0 0 55px;
            font-size: 13px;
            font-weight: 800;
            color: #1e293b;
            margin: 0;
        }

        .tinted-readonly {
            width: 100%;
            height: 32px;
            background-color: var(--field-tint);
            border: 1px solid #9db8c7;
            border-radius: 4px;
            padding: 4px 12px;
            font-weight: 800;
            font-size: 14px;
            color: #0f172a;
            outline: none;
        }

        .btn-edit-cust-icon {
            padding: 0 14px; gap: 7px; font: 800 14px Cairo, sans-serif; white-space: nowrap;
            border: 1px solid #94a3b8;
            background: #f8fafc;
            color: var(--dark);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-edit-cust-icon:hover:not(:disabled) {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }

        .btn-edit-cust-icon:disabled { opacity: 0.5; cursor: not-allowed; }

        /* 3. شريط حساب العميل وأزرار الدفعات والرد */
        .account-actions-strip {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 8px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .balance-action-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .balance-display-input {
            width: 155px;
            height: 34px;
            border: 1px solid #94a3b8;
            background: #f8fafc;
            border-radius: 4px;
            text-align: center;
            font-size: 16px;
            font-weight: 900;
            color: var(--danger);
        }

        .btn-strip-action {
            font-weight: 800;
            font-size: 13px;
            padding: 6px 14px;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* 4. شريط التاريخ والتبويبات والمحتوى */
        .workspace-panel {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
            overflow: hidden;
            min-height: 0;
        }

        .date-bar {
            background: #f8fafc;
            border-bottom: 1px solid var(--border-color);
            padding: 7px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .date-controls-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .date-stepper {
            display: flex;
            align-items: center;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 2px;
            gap: 4px;
        }

        .step-btn {
            width: 26px;
            height: 26px;
            border: 1px solid #cbd5e1;
            background: #f1f5f9;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            cursor: pointer;
        }

        .step-btn:hover { background: #e2e8f0; }

        .date-text-box {
            min-width: 145px;
            text-align: center;
            font-size: 13.5px;
            font-weight: 900;
            color: var(--dark);
            padding: 0 8px;
        }

        /* التابات الـ 9 */
        .custom-tabs {
            display: flex;
            gap: 3px;
            padding: 6px 12px 0;
            background: #f1f5f9;
            border-bottom: 2px solid var(--primary);
            overflow-x: auto;
        }

        .custom-tab {
            padding: 8px 14px;
            font-weight: 800;
            font-size: 13px;
            color: #475569;
            background: #e2e8f0;
            border: 1px solid #cbd5e1;
            border-bottom: none;
            border-radius: 6px 6px 0 0;
            cursor: pointer;
            white-space: nowrap;
            transition: 0.15s;
        }

        .custom-tab:hover { background: #cbd5e1; color: var(--dark); }
        .custom-tab.active {
            background: #ffffff;
            color: var(--primary);
            border-color: var(--primary);
            position: relative;
            top: 2px;
            padding-bottom: 10px;
        }

        .tab-body-area {
            flex-grow: 1;
            overflow-y: auto;
            padding: 16px;
            background: #ffffff;
        }

        /* تصميم تاب الملخص المطابق للصورة تماماً */
        .summary-tab-layout {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 30px;
            flex-wrap: wrap;
            max-width: 960px;
        }

        .summary-right-stack {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 310px;
        }

        .sum-field-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .sum-field-row label {
            font-size: 14px;
            font-weight: 900;
            color: #1e293b;
            margin: 0;
        }

        .sum-field-box {
            width: 165px;
            height: 31px;
            border: 1px solid #94a3b8;
            background: #f1f5f9;
            border-radius: 3px;
            text-align: center;
            font-size: 15px;
            font-weight: 900;
            line-height: 29px;
            color: var(--dark);
        }

        .sum-divider {
            border-top: 2px solid #94a3b8;
            margin: 4px 0;
        }

        .profit-left-box {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f8fafc;
            padding: 12px 18px;
            border: 1px dashed #94a3b8;
            border-radius: 8px;
        }

        .profit-left-box label {
            font-size: 14.5px;
            font-weight: 900;
            color: var(--dark);
            margin: 0;
        }

        .profit-val-box {
            width: 170px;
            height: 33px;
            border: 1px solid #64748b;
            background: #ffffff;
            text-align: center;
            font-size: 16px;
            font-weight: 900;
            line-height: 31px;
            color: #1d4ed8;
            border-radius: 4px;
        }

        /* جداول السجلات داخل التابات */
        .records-table-wrap {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: auto;
        }

        .records-table {
            width: 100%;
            margin: 0;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 820px;
        }

        .records-table th {
            background: linear-gradient(115deg, var(--dark) 0%, var(--dark-2) 100%);
            color: #fff;
            position: sticky;
            top: 0;
            padding: 10px;
            font-size: 13px;
            font-weight: 800;
            text-align: center;
            border-left: 1px solid #334e68;
        }

        .records-table td {
            padding: 9px 10px;
            text-align: center;
            vertical-align: middle;
            font-size: 13.5px;
            font-weight: 700;
            border-bottom: 1px solid #e2e8f0;
            border-left: 1px solid #eef2f6;
            color: #1e293b;
        }

        .records-table tbody tr:nth-child(even) > td { background: #f8fafc; }
        .records-table tbody tr.order-clickable-row { cursor: pointer; transition: 0.12s; }
        .records-table tbody tr.order-clickable-row:hover > td {
            background: #c9f0d5 !important;
            color: #14532d;
        }

        /* 5. الفوتر السفلي */
        .bottom-footer-bar {
            background: #f1f5f9;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 7px 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        @media (max-width: 900px) {
            body { height: auto; overflow: auto; }
            .detail-line { flex-direction: column; align-items: stretch; }
            .workspace-panel { min-height: 55vh; }
        }

        @media print {
            .top-search-header, .btn-edit-cust-icon, .btn-strip-action, .date-bar, .custom-tabs, .bottom-footer-bar, .modal {
                display: none !important;
            }
            body { height: auto; overflow: visible; background: #fff; padding: 0; }
        }

        /* ===== شكل جديد: بيانات نص مش خانات، رصيد واضح بالألوان، ملخص كروت، والتبويبات بتلف بدل السكرول ===== */
        .tinted-readonly { background: transparent !important; border: 0 !important; box-shadow: none !important; padding: 2px 0 !important; font-weight: 800 !important; font-size: 15px !important; color: #17283d !important; height: auto !important; }
        .detail-field-group label { color: #64748b; font-weight: 700; }
        .tinted-readonly.en-digit { text-align: right !important; }
        .customer-details-box { background: #fff; border: 1px solid #cbd5e1; }
        .balance-display-input { font: 800 22px Arial, sans-serif !important; border: 0 !important; background: transparent !important; width: 140px !important; text-align: center; }
        .balance-display-input.is-his { color: #0d7a36 !important; } .balance-display-input.is-mine { color: #b91c1c !important; }
        #disp-balance-type.is-his { background: #dcfce7 !important; color: #0d7a36 !important; } #disp-balance-type.is-mine { background: #fee2e2 !important; color: #b91c1c !important; }
        .custom-tabs { flex-wrap: wrap !important; overflow: visible !important; gap: 4px !important; }
        .custom-tab { flex: 0 0 auto !important; }
        .cs-kpis { display: grid; grid-template-columns: repeat(auto-fill, minmax(165px, 1fr)); gap: 10px; }
        .cs-k { background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px 12px; display: grid; gap: 2px; }
        .cs-k span { color: #64748b; font-weight: 700; font-size: 12.5px; }
        .cs-k b { font: 800 20px Arial, sans-serif; color: #17283d; }
        .cs-k small { color: #94a3b8; font-weight: 700; font-size: 11.5px; }
        .cs-k.minus b { color: #b45309; } .cs-k.paid b { color: #1d4ed8; } .cs-k.profit b { color: #6d28d9; }
        .cs-k.bal { border-width: 2px; } .cs-k.bal.his { border-color: #86c99f; background: #f0faf4; } .cs-k.bal.his b { color: #0d7a36; }
        .cs-k.bal.mine { border-color: #fca5a5; background: #fef2f2; } .cs-k.bal.mine b { color: #b91c1c; }
        .cs-eq { margin-top: 12px; background: #fff; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 8px 12px; font-weight: 700; color: #475569; font-size: 13px; }
        .cs-eq b { font-family: Arial, sans-serif; color: #17283d; }
    </style>
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <link rel="stylesheet" href="/css/nextstore-statement.css?v={{ @filemtime(public_path('css/nextstore-statement.css')) }}">
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp st-page">

    {{-- 1. الهيدر العلوي وشريط البحث الفوري بالكتابة (F3) --}}
    <header class="top-search-header">
        <h1 class="page-title">
            <i class="fas fa-user-tag text-success"></i>
            <span>حساب عميل</span>
        </h1>

        <div class="live-search-container">
            <div class="live-search-box">
                <i class="fas fa-search text-primary me-2"></i>
                <input type="text" id="customer-live-search" placeholder="ابحث عن العميل بالاسم أو رقم التليفون أو الكود (اضغط F3 للبحث السريع)..." autocomplete="off" autofocus>
                <span class="shortcut-pill">F3</span>
            </div>
            <div class="customer-search-dropdown" id="customer-search-dropdown"></div>
        </div>

        <button type="button" class="exit-btn" id="btn-top-exit" title="الرجوع للصفحة السابقة (Esc)">
            <i class="fas fa-sign-out-alt"></i>
            <span>خروج (Esc)</span>
        </button>
    </header>

    {{-- 2. شريط العميل: البيانات ← الرصيد ← العمليات --}}
    <section class="party-bar">
        <div class="pb-info">
            <input type="text" class="pb-name" id="disp-cust-name" readonly placeholder="اختر عميل من البحث">
            <div class="pb-sub">
                <input type="text" class="en-digit" id="disp-cust-phones" readonly placeholder="—">
                <input type="text" id="disp-cust-address" readonly placeholder="—">
            </div>
        </div>
        <div class="pb-bal">
            <span id="disp-balance-type" class="badge">—</span>
            <input type="text" class="balance-display-input en-digit" id="disp-account-balance" value="0" readonly>
        </div>
        <div class="pb-acts">
            <button type="button" class="btn-strip-action is-main" id="btn-collect-payment" disabled>تحصيل دفعة (F4)</button>
            <button type="button" class="btn-strip-action" id="btn-refund-customer" disabled>رد مبلغ للعميل</button>
            <button type="button" class="btn-strip-action" id="btn-edit-customer" title="تعديل بيانات العميل (F2)" disabled>تعديل البيانات</button>
            <button type="button" class="btn-strip-action" id="btn-archived-files" disabled>ملفات مؤرشفة</button>
        </div>
    </section>

    {{-- 4. شريط التاريخ + التابات الـ 9 + منطقة العرض --}}
    <main class="workspace-panel">
        {{-- شريط التاريخ وإظهار الأرباح --}}
        <div class="date-bar">
            <div class="date-controls-right">
                <select class="form-select form-select-sm fw-bold w-auto" id="date-filter-mode">
                    <option value="all" selected>تحديد التاريخ (كل الفترات)</option>
                    <option value="range">فترة محددة</option>
                </select>

                <div class="date-stepper">
                    <button type="button" class="step-btn" id="from-prev"><i class="fas fa-arrow-right"></i></button>
                    <span class="date-text-box" id="from-date-label"></span>
                    <button type="button" class="step-btn" id="from-next"><i class="fas fa-arrow-left"></i></button>
                </div>

                <div class="date-stepper">
                    <button type="button" class="step-btn" id="to-prev"><i class="fas fa-arrow-right"></i></button>
                    <span class="date-text-box" id="to-date-label"></span>
                    <button type="button" class="step-btn" id="to-next"><i class="fas fa-arrow-left"></i></button>
                </div>

                <button type="button" class="btn btn-sm btn-secondary fw-bold px-3" id="btn-search-by-date">
                    بحث بالتاريخ
                </button>
            </div>

            <div class="form-check d-flex align-items-center gap-1 mb-0">
                <input class="form-check-input" type="checkbox" id="toggle-customer-profits" checked>
                <label class="form-check-label fw-bold small text-dark" for="toggle-customer-profits" style="cursor:pointer;">
                    <i class="fas fa-calculator text-primary me-1"></i> إظهار الأرباح
                </label>
            </div>
        </div>

        {{-- التبويبات الـ 9 المطابقة للصورة --}}
        <div class="custom-tabs" role="tablist">
            <button type="button" class="custom-tab active" data-tab="summary"><i class="fas fa-chart-pie me-1"></i> ملخص</button>
            <button type="button" class="custom-tab" data-tab="statement"><i class="fas fa-file-invoice-dollar me-1"></i> كشف الحساب</button>
            <button type="button" class="custom-tab" data-tab="orders">سجل الطلبات</button>
            <button type="button" class="custom-tab" data-tab="reservations">الحجوزات</button>
            <button type="button" class="custom-tab" data-tab="items">سجل الأصناف</button>
            <button type="button" class="custom-tab" data-tab="returns">سجل المرتجعات</button>
            <button type="button" class="custom-tab" data-tab="payments">سجل الدفعات</button>
            <button type="button" class="custom-tab" data-tab="settlements">سجل التسويات</button>
            <button type="button" class="custom-tab" data-tab="notes">سجل الملحوظات</button>
        </div>

        {{-- محتوى التاب النشط --}}
        <div class="tab-body-area" id="tab-body-content"></div>
    </main>

    {{-- 5. الشريط السفلي (طباعة ملخص + إغلاق) --}}
    <footer class="bottom-footer-bar">
        <button type="button" class="btn btn-sm btn-outline-dark bg-white fw-bold px-3" onclick="NextStorePagePrint.print()">
            <i class="fas fa-print text-primary me-1"></i> طباعة ملخص
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary bg-white fw-bold px-4" id="btn-bottom-close">
            <i class="fas fa-times-circle text-danger me-1"></i> إغلاق
        </button>
    </footer>

    {{-- ========================================================== --}}
    {{-- مودال تعديل بيانات العميل (في مكان مستقل عند الضغط على القلم) --}}
    {{-- ========================================================== --}}
    <div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content border-0 shadow-lg" id="edit-customer-form">
                <div class="modal-header bg-dark text-white py-2">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-user-pen text-warning me-2"></i> تعديل بيانات العميل
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">كود العميل</label>
                            <input type="text" class="form-control en-digit bg-light" id="edit-code" readonly>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold">اسم العميل <span class="text-danger">*</span></label>
                            <input type="text" class="form-control fw-bold" id="edit-name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">المنطقة</label>
                            <input type="text" class="form-control fw-bold" id="edit-area">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم التليفون 1 <span class="text-danger">*</span></label>
                            <input type="text" class="form-control numeric-input" id="edit-phone1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">رقم التليفون 2</label>
                            <input type="text" class="form-control numeric-input" id="edit-phone2">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">العنوان الأساسي</label>
                            <input type="text" class="form-control fw-bold" id="edit-addr1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">عنوان ثانٍ</label>
                            <input type="text" class="form-control" id="edit-addr2">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">ملاحظة</label>
                            <input type="text" class="form-control" id="edit-note">
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between bg-light">
                    <button type="button" class="btn btn-outline-secondary fw-bold" data-bs-dismiss="modal">إلغاء</button>
                    <a class="btn btn-outline-secondary fw-bold ms-auto me-2" id="edit-all" title="كل العناوين والمنطقة ورصيد أول المدة">كل البيانات</a>
                    <button type="submit" class="btn btn-success fw-bold px-4" id="btn-save-edit-cust">
                        <i class="fas fa-save me-1"></i> حفظ التعديلات
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="/vendor/jquery/jquery-3.6.0.min.js"></script>
    <script src="/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <script src="/js/nextstore-search.js"></script>
    <script>
        $(function() {
            'use strict';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const editModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('editCustomerModal'));

            let customers = [];
            let activeCustomer = null;
            let currentTab = 'summary';
            let matchedCustomers = [];
            let dropdownIndex = 0;

            // البيانات المحملة من قاعدة البيانات للعميل النشط
            let accountData = {
                summary: { opening: 0, totalSales: 0, returns: 0, netSales: 0, payments: 0, balance: 0, netProfit: 0 },
                orders: [],
                reservations: [],
                returns: [],
                payments: [],
                refunds: [],
                settlements: [],
                notes: []
            };

            let fromDateObj = new Date();
            let toDateObj = new Date();

            function toEnglishDigits(str) {
                return String(str == null ? '' : str)
                    .replace(/[٠-٩۰-۹]/g, d => String('٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹'.indexOf(d) % 10))
                    .replace(/\u066B/g, '.')
                    .replace(/\u066C/g, '');
            }

            function normalize(str) {
                return toEnglishDigits(str)
                    .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
                    .toLocaleLowerCase('ar')
                    .trim();
            }

            function escapeHtml(str) {
                return $('<div>').text(String(str == null ? '' : str)).html();
            }

            function formatMoney(val) {
                const n = Number(val) || 0;
                return Number.isInteger(n) ? String(n) : n.toFixed(2).replace(/\.00$/, '');
            }

            function toISODate(dateObj) {
                const y = dateObj.getFullYear();
                const m = String(dateObj.getMonth() + 1).padStart(2, '0');
                const d = String(dateObj.getDate()).padStart(2, '0');
                return `${y}-${m}-${d}`;
            }

            $(document).on('input', '.numeric-input, #customer-live-search', function() {
                const clean = toEnglishDigits(this.value);
                if (this.value !== clean) {
                    const pos = this.selectionStart;
                    this.value = clean;
                    if (typeof pos === 'number') this.setSelectionRange(pos, pos);
                }
            });

            function formatArabicDayLabel(dateObj) {
                const dayName = new Intl.DateTimeFormat('ar-EG', { weekday: 'long' }).format(dateObj);
                const iso = toISODate(dateObj).replace(/-/g, '/');
                return `${dayName} <span class="en-digit">${iso}</span>`;
            }

            function updateDateBoxes() {
                $('#from-date-label').html(formatArabicDayLabel(fromDateObj));
                $('#to-date-label').html(formatArabicDayLabel(toDateObj));
            }
            updateDateBoxes();

            $('#from-prev').on('click', () => { fromDateObj.setDate(fromDateObj.getDate() - 1); updateDateBoxes(); });
            $('#from-next').on('click', () => { fromDateObj.setDate(fromDateObj.getDate() + 1); updateDateBoxes(); });
            $('#to-prev').on('click', () => { toDateObj.setDate(toDateObj.getDate() - 1); updateDateBoxes(); });
            $('#to-next').on('click', () => { toDateObj.setDate(toDateObj.getDate() + 1); updateDateBoxes(); });

            $('#btn-search-by-date, #date-filter-mode').on('click change', function() {
                if (activeCustomer) {
                    fetchCustomerAccountDetails(activeCustomer.id);
                }
            });

            // ==========================================================
            // 1. جلب قائمة العملاء من قاعدة البيانات والبحث الفوري (F3)
            // ==========================================================
            async function loadCustomersListFromDB() {
                try {
                    const res = await fetch('/api/customers/search-list', {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) throw new Error('تعذر جلب قائمة العملاء');
                    const out = await res.json();
                    customers = Array.isArray(out.customers) ? out.customers : [];

                    // فتح عميل محدد إذا جاء الرابط بـ ?id=... أو اختيار أول عميل افتراضياً
                    const reqId = new URLSearchParams(window.location.search).get('id');
                    const initialCust = customers.find(c => String(c.id) === String(reqId)) || customers[0];
                    if (initialCust) {
                        selectCustomer(initialCust);
                    } else {
                        renderActiveTabContent();
                    }
                } catch (err) {
                    console.error(err);
                    renderActiveTabContent();
                }
            }

            async function fetchCustomerAccountDetails(customerId) {
                if (!customerId) return;

                const dateMode = $('#date-filter-mode').val() || 'all';
                const fromISO = toISODate(fromDateObj);
                const toISO = toISODate(toDateObj);

                try {
                    const url = `/api/customers/${encodeURIComponent(customerId)}/account-details?date_mode=${encodeURIComponent(dateMode)}&from_date=${encodeURIComponent(fromISO)}&to_date=${encodeURIComponent(toISO)}`;
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) throw new Error('تعذر تحميل تفاصيل حساب العميل');
                    const data = await res.json();

                    if (data.customer) {
                        activeCustomer = data.customer;
                        customers = customers.map(c => String(c.id) === String(activeCustomer.id) ? activeCustomer : c);
                        updateCustomerInfoFields(activeCustomer);
                    }

                    accountData = {
                        summary: data.summary || { opening: 0, totalSales: 0, returns: 0, netSales: 0, payments: 0, balance: 0, netProfit: 0 },
                        orders: Array.isArray(data.orders) ? data.orders : [],
                        reservations: Array.isArray(data.reservations) ? data.reservations : [],
                        returns: Array.isArray(data.returns) ? data.returns : [],
                        payments: Array.isArray(data.payments) ? data.payments : [],
                        refunds: Array.isArray(data.refunds) ? data.refunds : [],
                        settlements: Array.isArray(data.settlements) ? data.settlements : [],
                        notes: Array.isArray(data.notes) ? data.notes : [],
                        ledger: data.ledger || { opening: 0, rows: [], balance: 0 },
                        partyLink: !!data.partyLink
                    };

                    refreshAccountHeaderAndTab();
                } catch (err) {
                    console.error(err);
                    Swal.fire({
                        toast: true,
                        position: 'bottom-start',
                        icon: 'error',
                        title: 'تعذر جلب حركات العميل من قاعدة البيانات',
                        showConfirmButton: false,
                        timer: 2200
                    });
                }
            }

            function renderSearchDropdown(query = '') {
                const norm = normalize(query);
                matchedCustomers = customers.filter(c =>
                    !norm || normalize(`${c.code} ${c.name} ${c.phone1} ${c.phone2} ${c.addr1}`).includes(norm)
                );
                matchedCustomers = NSSearch.sort(matchedCustomers, norm, c => ({ code: c.code, name: c.name, phones: [c.phone1, c.phone2, c.phone] }));
                dropdownIndex = 0;

                const $drop = $('#customer-search-dropdown');
                if (!matchedCustomers.length) {
                    $drop.html('<div class="p-3 text-center text-muted fw-bold">لا يوجد عميل مطابق لبحثك</div>').show();
                    return;
                }

                $drop.html(matchedCustomers.map((c, idx) => {
                    const phones = [c.phone1, c.phone2].filter(Boolean).join(' / ') || '-';
                    return `
                        <div class="customer-result-item ${idx === 0 ? 'active' : ''}" data-index="${idx}">
                            <div>
                                <span class="badge bg-dark en-digit me-2">${escapeHtml(c.code || '-')}</span>
                                <strong>${escapeHtml(c.name)}</strong>
                                <small class="text-muted ms-2">${escapeHtml(c.area || '')}</small>
                            </div>
                            <span class="en-digit text-primary">${escapeHtml(phones)}</span>
                        </div>
                    `;
                }).join('')).show();
            }

            $('#customer-live-search').on('input focus', function() {
                renderSearchDropdown($(this).val());
            }).on('keydown', function(e) {
                const $items = $('#customer-search-dropdown .customer-result-item');
                if (!$items.length) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    dropdownIndex = Math.min(dropdownIndex + 1, $items.length - 1);
                    $items.removeClass('active').eq(dropdownIndex).addClass('active')[0].scrollIntoView({ block: 'nearest' });
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    dropdownIndex = Math.max(dropdownIndex - 1, 0);
                    $items.removeClass('active').eq(dropdownIndex).addClass('active')[0].scrollIntoView({ block: 'nearest' });
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (matchedCustomers[dropdownIndex]) {
                        selectCustomer(matchedCustomers[dropdownIndex]);
                    }
                }
            });

            $('#customer-search-dropdown').on('click', '.customer-result-item', function() {
                const chosen = matchedCustomers[Number($(this).attr('data-index'))];
                if (chosen) selectCustomer(chosen);
            });

            $(document).on('mousedown', function(e) {
                if (!$(e.target).closest('.live-search-container').length) {
                    $('#customer-search-dropdown').hide();
                }
            });

            function updateCustomerInfoFields(customer) {
                const phones = [customer.phone1, customer.phone2].filter(Boolean).join(' - ') || '-';
                const fullAddr = [customer.area, customer.addr1, customer.addr2].filter(v => v && v !== '-').join(' | ') || '-';

                $('#disp-cust-name').val(customer.name);
                $('#disp-cust-phones').val(phones);
                $('#disp-cust-address').val(fullAddr);
            }

            // اختيار العميل وتحديث الشاشة بالكامل من قاعدة البيانات
            function selectCustomer(customer) {
                activeCustomer = customer;
                $('#customer-live-search').val(''); // الاسم ظاهر تحت، وخانة البحث الفاضية تخلي Esc يخرج من أول مرة
                $('#customer-search-dropdown').hide();

                updateCustomerInfoFields(customer);
                $('#btn-edit-customer, #btn-collect-payment, #btn-refund-customer, #btn-archived-files').prop('disabled', false);

                const params = new URLSearchParams(window.location.search);
                params.set('id', customer.id);
                history.replaceState(null, '', `${window.location.pathname}?${params.toString()}`);

                fetchCustomerAccountDetails(customer.id);
            }

            function refreshAccountHeaderAndTab() {
                const sum = accountData.summary;
                const bal = Number(sum.balance) || 0;

                // من ناحية التاجر: عليه = أخضر (فلوس ليك عنده)، له = أحمر (فلوس عليك له)
                $('#disp-balance-type').removeClass('bg-secondary bg-success bg-danger is-his is-mine');
                $('#disp-account-balance').removeClass('is-his is-mine');
                if (bal > 0) {
                    $('#disp-balance-type').text('عليه (لك عنده)').addClass('is-his');
                    $('#disp-account-balance').val(formatMoney(bal)).addClass('is-his');
                } else if (bal < 0) {
                    $('#disp-balance-type').text('له (عليك له)').addClass('is-mine');
                    $('#disp-account-balance').val(formatMoney(Math.abs(bal))).addClass('is-mine');
                } else {
                    $('#disp-balance-type').text('حساب خالص').addClass('bg-secondary');
                    $('#disp-account-balance').val('0');
                }

                renderActiveTabContent();
            }

            // ==========================================================
            // 2. عرض محتوى التابات الـ 9 من قاعدة البيانات
            // ==========================================================
            function renderActiveTabContent() {
                const sum = accountData.summary;
                const showProfits = $('#toggle-customer-profits').is(':checked');
                const $container = $('#tab-body-content');

                if (currentTab === 'summary') {
                    // كروت: كل رقم في كارت، والرصيد كبير بلونه (أخضر = لك عنده، أحمر = عليك له)، وتحت المعادلة اللي طلّعته
                    const b = Number(sum.balance) || 0, n = (Array.isArray(accountData.orders) ? accountData.orders.length : 0);
                    const k = (cls, label, val, sub = '') => `<div class="cs-k ${cls}"><span>${label}</span><b class="en-digit">${formatMoney(val)}</b>${sub ? `<small>${sub}</small>` : ''}</div>`;
                    $container.html(`
                        <div class="cs-kpis">
                            ${k('', 'رصيد أول المدة', sum.opening, Number(sum.opening) > 0 ? 'كان عليه' : Number(sum.opening) < 0 ? 'كان له' : '')}
                            ${k('', 'المبيعات', sum.totalSales, n ? `${n} فاتورة` : '')}
                            ${k('minus', 'المرتجعات', sum.returns)}
                            ${k('', 'صافي المبيعات', sum.netSales)}
                            ${k('paid', 'اللي دفعه (نقدي ودفعات)', sum.payments)}
                            <div class="cs-k bal ${b > 0 ? 'his' : b < 0 ? 'mine' : ''}"><span>الرصيد الحالي</span><b class="en-digit">${formatMoney(Math.abs(b))}</b><small>${b > 0 ? 'عليه (لك عنده)' : b < 0 ? 'له (عليك له)' : 'خالص'}</small></div>
                            ${showProfits ? k('profit', 'صافي الربح من العميل', sum.netProfit) : ''}
                        </div>
                        <div class="cs-eq">الرصيد = أول المدة <b>${formatMoney(sum.opening)}</b> + صافي المبيعات <b>${formatMoney(sum.netSales)}</b> − اللي دفعه <b>${formatMoney(sum.payments)}</b> = <b>${formatMoney(b)}</b></div>
                    `);
                    return;
                }

                if (!activeCustomer) {
                    $container.html('<div class="text-center text-muted py-5 fw-bold">يرجى اختيار عميل من شريط البحث أعلاه (F3) لعرض سجلاته.</div>');
                    return;
                }

                const orders = accountData.orders || [];

                if (currentTab === 'orders') {
                    const rows = orders.map((o, idx) => `
                        <tr class="order-clickable-row" data-order-no="${escapeHtml(o.orderNo)}" title="اضغط مرتين (Double Click) لفتح الفاتورة في أرشيف الطلبات">
                            <td class="en-digit text-muted">${idx + 1}</td>
                            <td class="en-digit text-primary fw-bold">#${escapeHtml(o.orderNo)}</td>
                            <td class="en-digit">${escapeHtml(o.date)}</td>
                            <td>${escapeHtml(o.type)}</td>
                            <td class="en-digit">${o.itemsCount}</td>
                            <td class="en-digit">${formatMoney(o.total)} ج.م</td>
                            <td class="en-digit text-success">${formatMoney(o.paid)} ج.م</td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-bold btn-open-in-archive me-1" data-order-no="${escapeHtml(o.orderNo)}">
                                    <i class="fas fa-external-link-alt"></i> فتح الفاتورة
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger fw-bold btn-make-order-return" data-order-no="${escapeHtml(o.orderNo)}">
                                    <i class="fas fa-reply"></i> عمل مرتجع
                                </button>
                            </td>
                        </tr>
                    `).join('');

                    $container.html(`
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <small class="text-muted fw-bold"><i class="fas fa-hand-pointer text-success me-1"></i> اضغط مرتين (Double Click) على أي طلب لفتحه في شاشة أرشيف الطلبات</small>
                        </div>
                        <div class="records-table-wrap">
                            <table class="records-table">
                                <thead>
                                    <tr><th>م</th><th>رقم الطلب</th><th>التاريخ</th><th>نوع الطلب</th><th>الأصناف</th><th>الإجمالي</th><th>المدفوع</th><th>إجراءات</th></tr>
                                </thead>
                                <tbody>${rows || '<tr><td colspan="8" class="py-4 text-muted">لا توجد طلبات مسجلة لهذا العميل</td></tr>'}</tbody>
                            </table>
                        </div>
                    `);
                    return;
                }

                if (currentTab === 'reservations') {
                    const resList = accountData.reservations || [];
                    const resRows = resList.map((r, i) => `
                        <tr>
                            <td class="en-digit">${i + 1}</td>
                            <td class="en-digit fw-bold">#${escapeHtml(r.orderNo)}</td>
                            <td class="en-digit">${escapeHtml(r.date)}</td>
                            <td>${escapeHtml(r.type)}</td>
                            <td class="en-digit text-primary fw-bold">${formatMoney(r.total)} ج.م</td>
                            <td>${escapeHtml(r.notes || '-')}</td>
                        </tr>
                    `).join('');

                    $container.html(`
                        <div class="records-table-wrap">
                            <table class="records-table">
                                <thead><tr><th>م</th><th>رقم الحجز/الطلب</th><th>التاريخ</th><th>النوع</th><th>القيمة</th><th>ملاحظات</th></tr></thead>
                                <tbody>${resRows || '<tr><td colspan="6" class="py-4 text-muted">لا توجد حجوزات مسجلة</td></tr>'}</tbody>
                            </table>
                        </div>
                    `);
                    return;
                }

                if (currentTab === 'items') {
                    const itemRows = orders.flatMap(o => (o.items || []).map(item => `
                        <tr>
                            <td class="en-digit">#${escapeHtml(o.orderNo)}</td>
                            <td class="en-digit">${escapeHtml(o.date)}</td>
                            <td class="text-start fw-bold">${escapeHtml(item.name)}</td>
                            <td class="en-digit">${item.qty || 1}</td>
                            <td class="en-digit">${formatMoney(item.price || 0)} ج.م</td>
                            <td class="en-digit text-success">${formatMoney(item.total || ((item.qty || 1) * (item.price || 0)))} ج.م</td>
                        </tr>
                    `)).join('');

                    $container.html(`
                        <div class="records-table-wrap">
                            <table class="records-table">
                                <thead><tr><th>رقم الطلب</th><th>التاريخ</th><th>الصنف</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th></tr></thead>
                                <tbody>${itemRows || '<tr><td colspan="6" class="py-4 text-muted">لا توجد أصناف مسجلة</td></tr>'}</tbody>
                            </table>
                        </div>
                    `);
                    return;
                }

                if (currentTab === 'returns') {
                    const retList = accountData.returns || [];
                    const retRows = retList.map((r, i) => `
                        <tr>
                            <td class="en-digit">${i + 1}</td>
                            <td class="en-digit text-danger fw-bold">#${escapeHtml(r.returnNumber)}</td>
                            <td class="en-digit">#${escapeHtml(r.invoiceNumber)}</td>
                            <td class="en-digit">${escapeHtml(r.date)}</td>
                            <td>${escapeHtml(r.returnType)}</td>
                            <td class="text-start">${escapeHtml(r.summary)}</td>
                            <td class="en-digit text-danger fw-bold">${formatMoney(r.total)} ج.م</td>
                        </tr>
                    `).join('');

                    $container.html(`
                        <div class="records-table-wrap">
                            <table class="records-table">
                                <thead><tr><th>م</th><th>رقم المرتجع</th><th>رقم الفاتورة</th><th>التاريخ</th><th>النوع</th><th>الأصناف</th><th>الإجمالي</th></tr></thead>
                                <tbody>${retRows || '<tr><td colspan="7" class="py-4 text-muted">لا توجد مرتجعات مسجلة</td></tr>'}</tbody>
                            </table>
                        </div>
                    `);
                    return;
                }

                if (currentTab === 'payments') {
                    const payList = accountData.payments || [];
                    const payRows = payList.map((p, i) => `
                        <tr>
                            <td class="en-digit">${i + 1}</td>
                            <td class="en-digit">${escapeHtml(p.date)}</td>
                            <td class="en-digit text-success fw-bold">${formatMoney(p.amount)} ج.م</td>
                            <td>${escapeHtml(p.note || 'تحصيل دفعة نقدية')}</td>
                        </tr>
                    `).join('');

                    $container.html(`
                        <div class="records-table-wrap">
                            <table class="records-table">
                                <thead><tr><th>م</th><th>التاريخ</th><th>المبلغ المحصل</th><th>البيان</th></tr></thead>
                                <tbody>${payRows || '<tr><td colspan="4" class="py-4 text-muted">لا توجد دفعات مسجلة</td></tr>'}</tbody>
                            </table>
                        </div>
                    `);
                    return;
                }

                if (currentTab === 'settlements') {
                    const setList = accountData.settlements || [];
                    const setRows = setList.map((s, i) => `
                        <tr>
                            <td class="en-digit">${i + 1}</td>
                            <td class="en-digit">${escapeHtml(s.date)}</td>
                            <td class="en-digit text-primary fw-bold">${formatMoney(s.amount)} ج.م</td>
                            <td>${escapeHtml(s.note || 'تسوية حساب')}</td>
                        </tr>
                    `).join('');

                    $container.html(`
                        <div class="records-table-wrap">
                            <table class="records-table">
                                <thead><tr><th>م</th><th>التاريخ</th><th>قيمة التسوية</th><th>البيان</th></tr></thead>
                                <tbody>${setRows || '<tr><td colspan="4" class="py-4 text-muted">لا توجد تسويات مسجلة</td></tr>'}</tbody>
                            </table>
                        </div>
                    `);
                    return;
                }

                if (currentTab === 'notes') {
                    const noteList = accountData.notes || [];
                    const noteRows = noteList.map((n, i) => `
                        <tr><td class="en-digit">${i + 1}</td><td class="en-digit">${escapeHtml(n.date)}</td><td class="text-start">${escapeHtml(n.text)}</td></tr>
                    `).join('');

                    $container.html(`
                        <div class="d-flex justify-content-end mb-2">
                            <button type="button" class="btn btn-sm btn-success fw-bold" id="btn-add-cust-note"><i class="fas fa-plus me-1"></i> إضافة ملحوظة</button>
                        </div>
                        <div class="records-table-wrap">
                            <table class="records-table">
                                <thead><tr><th>م</th><th>التاريخ</th><th>الملحوظة</th></tr></thead>
                                <tbody>${noteRows || '<tr><td colspan="3" class="py-4 text-muted">لا توجد ملحوظات مسجلة</td></tr>'}</tbody>
                            </table>
                        </div>
                    `);
                    return;
                }

                if (currentTab === 'statement') {
                    // كشف حقيقي: كل فاتورة/مرتجع/دفعة/تسوية بتاريخها والرصيد بعدها؛ "فترة محددة" = رصيد سابق + حركات الفترة
                    const L = accountData.ledger || { opening: 0, rows: [] };
                    const range = $('#date-filter-mode').val() === 'range', from = range ? toISODate(fromDateObj) : '', to = range ? toISODate(toDateObj) : '';
                    let prev = Number(L.opening) || 0;
                    const rows = (L.rows || []).filter(r => { if (range && r.date < from) { prev = r.balance; return false; } return !range || r.date <= to; });
                    const bal = v => { const n = Number(v) || 0; return `<span class="${n > 0 ? 'text-success' : n < 0 ? 'text-danger' : 'text-muted'}">${formatMoney(Math.abs(n))}${n ? `<small style="display:inline-block;margin:0 5px;font-family:Cairo,sans-serif">${n > 0 ? 'عليه' : 'له'}</small>` : ''}</span>`; };
                    const tr = rows.map(r => `<tr class="${r.note ? 'text-muted' : ''}"><td class="en-digit">${escapeHtml(r.date.replace(/-/g, '/'))}</td><td class="text-start">${escapeHtml(r.text)}</td><td class="en-digit">${escapeHtml(r.ref || '')}</td>
                        <td class="en-digit">${r.debit ? formatMoney(r.debit) : ''}</td><td class="en-digit">${r.credit ? formatMoney(r.credit) : ''}</td><td class="en-digit fw-bold">${bal(r.balance)}</td></tr>`).join('');
                    const sumD = rows.reduce((s, r) => s + (Number(r.debit) || 0), 0), sumC = rows.reduce((s, r) => s + (Number(r.credit) || 0), 0), last = rows.length ? rows[rows.length - 1].balance : prev;
                    $container.html(`
                        ${accountData.partyLink ? `<div class="alert alert-info py-2 fw-bold mb-2"><i class="fas fa-link me-1"></i> العميل ده مورد كمان (حساب واحد): <a href="/customers/party-statement?customer=${encodeURIComponent(activeCustomer.id)}">الكشف الموحّد بالمشتريات</a></div>` : ''}
                        <div class="records-table-wrap">
                            <table class="records-table">
                                <thead><tr><th style="width:110px">التاريخ</th><th>البيان</th><th style="width:110px">المرجع</th><th style="width:120px">عليه (مدين)</th><th style="width:120px">له (دائن)</th><th style="width:150px">الرصيد</th></tr></thead>
                                <tbody>
                                    <tr class="table-light"><td>—</td><td class="text-start fw-bold">${range ? 'رصيد سابق (قبل الفترة)' : 'رصيد أول المدة'}</td><td></td><td></td><td></td><td class="en-digit fw-bold">${bal(prev)}</td></tr>
                                    ${tr || '<tr><td colspan="6" class="py-4 text-muted">مفيش حركات في الفترة دي</td></tr>'}
                                </tbody>
                                <tfoot><tr class="fw-bold"><td colspan="3" class="text-start">الإجمالي</td><td class="en-digit">${formatMoney(sumD)}</td><td class="en-digit">${formatMoney(sumC)}</td><td class="en-digit">${bal(last)}</td></tr></tfoot>
                            </table>
                        </div>
                        <small class="text-muted fw-bold d-block mt-1">الرصيد بالأخضر = عليه (لك عنده)، وبالأحمر = له (عليك له).</small>
                    `);
                    return;
                }
            }

            $('.custom-tab').on('click', function() {
                currentTab = $(this).attr('data-tab');
                $('.custom-tab').removeClass('active');
                $(this).addClass('active');
                renderActiveTabContent();
            });

            $('#toggle-customer-profits').on('change', function() {
                $('#customer-profit-card').toggleClass('d-none', !$(this).is(':checked'));
            });

            // ==========================================================
            // 3. الدبل كليك على الطلب لفتح أرشيف الطلبات أو شاشة المرتجع
            // ==========================================================
            $(document).on('dblclick', '.order-clickable-row', function() {
                const orderNo = $(this).attr('data-order-no');
                window.location.href = `/orders/archive?order_no=${encodeURIComponent(orderNo)}`;
            });

            $(document).on('click', '.btn-open-in-archive', function(e) {
                e.stopPropagation();
                const orderNo = $(this).attr('data-order-no');
                window.location.href = `/orders/archive?order_no=${encodeURIComponent(orderNo)}`;
            });

            $(document).on('click', '.btn-make-order-return', function(e) {
                e.stopPropagation();
                const orderNo = $(this).attr('data-order-no');
                window.location.href = `/pos/returns/partial?invoice=${encodeURIComponent(orderNo)}`;
            });

            // ==========================================================
            // 4. تعديل بيانات العميل في نافذة مستقلة وحفظها في قاعدة البيانات
            // ==========================================================
            $('#btn-edit-customer').on('click', function() {
                if (!activeCustomer) return;
                $('#edit-code').val(activeCustomer.code || '');
                $('#edit-name').val(activeCustomer.name || '');
                $('#edit-area').val(activeCustomer.area || '');
                $('#edit-phone1').val(activeCustomer.phone1 || '');
                $('#edit-phone2').val(activeCustomer.phone2 || '');
                $('#edit-addr1').val(activeCustomer.addr1 || '');
                $('#edit-addr2').val(activeCustomer.addr2 || '');
                $('#edit-note').val(activeCustomer.note || '');
                $('#edit-all').attr('href', `/customers?edit=${encodeURIComponent(activeCustomer.id)}`);
                editModal.show();
            });

            $('#edit-customer-form').on('submit', async function(e) {
                e.preventDefault();
                if (!activeCustomer) return;

                const payload = {
                    name: $('#edit-name').val().trim(),
                    area: $('#edit-area').val().trim(),
                    phone1: toEnglishDigits($('#edit-phone1').val().trim()),
                    phone2: toEnglishDigits($('#edit-phone2').val().trim()),
                    addr1: $('#edit-addr1').val().trim(),
                    addr2: $('#edit-addr2').val().trim(),
                    note: $('#edit-note').val().trim()
                };

                try {
                    const res = await fetch(`/api/customers/${encodeURIComponent(activeCustomer.id)}/quick-update`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify(payload)
                    });
                    if (!res.ok) throw new Error('تعذر تحديث بيانات العميل');
                    const out = await res.json();

                    activeCustomer = out.customer;
                    customers = customers.map(c => String(c.id) === String(activeCustomer.id) ? activeCustomer : c);

                    editModal.hide();
                    selectCustomer(activeCustomer);
                    Swal.fire({ title: 'تم تحديث بيانات العميل', icon: 'success', timer: 1100, showConfirmButton: false });
                } catch (err) {
                    Swal.fire('خطأ', err.message, 'error');
                }
            });

            // ==========================================================
            // 5. تحصيل دفعة (F4) أو رد مبلغ أو إضافة ملحوظة في قاعدة البيانات
            // ==========================================================
            $('#btn-collect-payment').on('click', function() {
                if (!activeCustomer) return;
                Swal.fire({
                    title: `تحصيل دفعة من: ${activeCustomer.name}`,
                    input: 'text',
                    inputLabel: 'أدخل المبلغ المحصل نقداً (ج.م):',
                    showCancelButton: true,
                    confirmButtonText: 'حفظ الدفعة',
                    cancelButtonText: 'إلغاء'
                }).then(async res => {
                    const amt = Number(toEnglishDigits(res.value));
                    if (!res.isConfirmed || !amt || amt <= 0) return;

                    try {
                        const r = await fetch(`/api/customers/${encodeURIComponent(activeCustomer.id)}/transactions`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                type: 'payment',
                                amount: amt,
                                note: 'تحصيل نقدي من العميل'
                            })
                        });
                        if (!r.ok) throw new Error('تعذر حفظ الدفعة');
                        await fetchCustomerAccountDetails(activeCustomer.id);
                        Swal.fire({ title: 'تم تسجيل الدفعة', icon: 'success', timer: 1100, showConfirmButton: false });
                    } catch (err) {
                        Swal.fire('خطأ', err.message, 'error');
                    }
                });
            });

            $('#btn-refund-customer').on('click', function() {
                if (!activeCustomer) return;
                Swal.fire({
                    title: `رد مبلغ للعميل: ${activeCustomer.name}`,
                    input: 'text',
                    inputLabel: 'أدخل المبلغ المردود للعميل (ج.م):',
                    showCancelButton: true,
                    confirmButtonText: 'تأكيد الرد',
                    cancelButtonText: 'إلغاء'
                }).then(async res => {
                    const amt = Number(toEnglishDigits(res.value));
                    if (!res.isConfirmed || !amt || amt <= 0) return;

                    try {
                        const r = await fetch(`/api/customers/${encodeURIComponent(activeCustomer.id)}/transactions`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                type: 'refund',
                                amount: amt,
                                note: 'رد مبلغ للعميل'
                            })
                        });
                        if (!r.ok) throw new Error('تعذر تسجيل رد المبلغ');
                        await fetchCustomerAccountDetails(activeCustomer.id);
                        Swal.fire({ title: 'تم تسجيل رد المبلغ', icon: 'success', timer: 1100, showConfirmButton: false });
                    } catch (err) {
                        Swal.fire('خطأ', err.message, 'error');
                    }
                });
            });

            $(document).on('click', '#btn-add-cust-note', function() {
                if (!activeCustomer) return;
                Swal.fire({
                    title: 'إضافة ملحوظة للعميل',
                    input: 'textarea',
                    showCancelButton: true,
                    confirmButtonText: 'حفظ',
                    cancelButtonText: 'إلغاء'
                }).then(async res => {
                    const textVal = String(res.value || '').trim();
                    if (!res.isConfirmed || !textVal) return;

                    try {
                        const r = await fetch(`/api/customers/${encodeURIComponent(activeCustomer.id)}/notes`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({ text: textVal })
                        });
                        if (!r.ok) throw new Error('تعذر حفظ الملحوظة');
                        await fetchCustomerAccountDetails(activeCustomer.id);
                    } catch (err) {
                        Swal.fire('خطأ', err.message, 'error');
                    }
                });
            });

            // دالة الخروج للصفحة السابقة (Esc)
            const exitPage = () => window.NextStoreNav ? NextStoreNav.requestClose() : (window.location.href = '/customers'); // نفس سلسلة الصفحات
            $('#btn-top-exit, #btn-bottom-close').on('click', exitPage);

            // اختصارات الكيبورد (Esc, F2, F3, F4)
            $(document).on('keydown', function(e) {
                if ($('.modal.show').length || Swal.isVisible()) return;
                if (e.key === 'Escape') {
                    e.preventDefault();
                    exitPage();
                } else if (e.key === 'F3') {
                    e.preventDefault();
                    $('#customer-live-search').trigger('focus').trigger('select');
                } else if (e.key === 'F2' && activeCustomer) {
                    e.preventDefault();
                    $('#btn-edit-customer').trigger('click');
                } else if (e.key === 'F4' && activeCustomer) {
                    e.preventDefault();
                    $('#btn-collect-payment').trigger('click');
                }
            });

            // التحميل الأولي من قاعدة البيانات
            loadCustomersListFromDB();
        });
    </script>
    @include('partials.page-print', ['page' => 'customer_statement'])
    <script src="/js/nextstore-nav.js"></script>
    <script src="/js/nextstore-alerts.js"></script>
</body>
</html>
