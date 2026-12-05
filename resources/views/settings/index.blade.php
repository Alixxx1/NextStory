<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>الإعدادات الشاملة والطباعة | NextStore POS</title>
    <!-- خط Cairo المعتمد -->
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <!-- أيقونات FontAwesome 6 -->
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <!-- Bootstrap 5 RTL -->
    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <!-- SweetAlert2 -->
    <script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
    <style>
        :root {
            --ns-green: #119744;
            --ns-green-hover: #0d7a36;
            --ns-green-soft: #ecfdf5;
            --ns-navy: #17283d;
            --ns-navy-dark: #0f1c2c;
            --ns-bg: #eef2f5;
            --ns-card: #ffffff;
            --ns-border: #cbd5e1;
            --ns-text: #1e293b;
            --ns-muted: #64748b;
            --ns-danger: #dc2626;
            --ns-warning: #d97706;
            --ns-info: #0284c7;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Cairo', sans-serif;
        }
        body {
            background-color: var(--ns-bg);
            color: var(--ns-text);
            height: 100vh;
            width: 100vw;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            font-size: 13.5px;
            user-select: none;
        }
        .en-digit {
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif !important;
            font-variant-numeric: tabular-nums;
            direction: ltr;
            text-align: right;
        }
        /* 1. الهيدر العلوي */
        .ns-header {
            background: linear-gradient(135deg, var(--ns-navy) 0%, var(--ns-navy-dark) 100%);
            color: #fff;
            height: 52px;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 3px solid var(--ns-green);
            flex-shrink: 0;
        }
        .ns-header-title {
            font-size: 16px;
            font-weight: 900;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .btn-exit {
            background-color: var(--ns-danger);
            color: #fff;
            border: none;
            padding: 6px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: 0.15s;
        }
        .btn-exit:hover {
            background-color: #b91c1c;
        }
        /* 2. مساحة العمل المقسمة */
        .settings-workspace {
            display: grid;
            grid-template-columns: 260px 1fr;
            gap: 14px;
            flex-grow: 1;
            padding: 14px;
            overflow: hidden;
            max-width: 1400px;
            margin: 0 auto;
            width: 100%;
        }
        /* القائمة الجانبية */
        .settings-sidebar {
            background: var(--ns-card);
            border: 1px solid var(--ns-border);
            border-radius: 10px;
            padding: 10px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
        }
        .settings-tab-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 14px;
            background: transparent;
            border: none;
            border-radius: 8px;
            color: var(--ns-text);
            font-weight: 800;
            font-size: 13.5px;
            text-align: right;
            cursor: pointer;
            transition: all 0.15s;
        }
        .settings-tab-btn:hover {
            background: #f1f5f9;
            color: var(--ns-green);
        }
        .settings-tab-btn.active {
            background: var(--ns-green-soft);
            color: var(--ns-green);
            border-right: 4px solid var(--ns-green);
        }
        /* المحتوى الرئيسي */
        .settings-content-area {
            background: var(--ns-card);
            border: 1px solid var(--ns-border);
            border-radius: 10px;
            padding: 20px;
            overflow-y: auto;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .settings-pane {
            display: none;
            flex-direction: column;
            gap: 16px;
        }
        .settings-pane.active {
            display: flex;
        }
        .pane-title {
            font-size: 17px;
            font-weight: 900;
            color: var(--ns-navy);
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .form-group-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 14px;
        }
        .ns-form-control {
            height: 40px;
            border: 1.5px solid var(--ns-border);
            border-radius: 7px;
            padding: 6px 12px;
            font-weight: 700;
            color: var(--ns-text);
            background: #fff;
            width: 100%;
            transition: 0.15s;
        }
        .ns-form-control:focus {
            outline: none;
            border-color: var(--ns-green);
            box-shadow: 0 0 0 3px rgba(17,151,68,0.12);
        }
        .ns-label {
            font-weight: 800;
            color: var(--ns-navy);
            margin-bottom: 5px;
            display: block;
            font-size: 13px;
        }
        /* ربط واتساب + طابور الرسايل */
        .wa-link { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px; display: grid; grid-template-columns: 225px 1fr; gap: 18px; align-items: center; }
        .wa-info { display: grid; gap: 10px; justify-items: start; }
        .wa-hint { color: #475569; font-weight: 700; font-size: 13px; line-height: 1.8; }
        .wa-phone { font-family: Arial, sans-serif; font-size: 20px; font-weight: 800; color: #0f172a; direction: ltr; }
        .wa-queue { border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; overflow: hidden; }
        .wa-qhead { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 10px 12px; background: #f8fafc; border-bottom: 1px solid #cbd5e1; }
        .wa-chips { display: flex; gap: 6px; flex-wrap: wrap; }
        .wa-vars { display: flex; gap: 5px; flex-wrap: wrap; }
        .wa-var { display: inline-block; background: #e8f5ee; color: #0d7a36; border: 1px solid #9fd8b6; border-radius: 6px; padding: 0 6px; margin: 0 1px; font-weight: 700; font-size: 13px; cursor: grab; user-select: all; }
        button.wa-var { cursor: pointer; line-height: 24px; }
        .wa-var .wa-x { font-style: normal; margin-inline-start: 4px; padding: 0 3px; border-radius: 4px; color: #b91c1c; cursor: pointer; font-weight: 800; }
        .wa-var .wa-x:hover { background: #fee2e2; }
        button.wa-var .wa-x { display: none; }
        .wa-tpl-grid { display: grid; grid-template-columns: 1fr 340px; gap: 10px; margin-top: 8px; }
        .wa-editor { min-height: 330px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px 12px; background: #fff; white-space: pre-wrap; line-height: 1.9; font-size: 14px; outline: none; }
        .wa-editor:focus { border-color: #119744; }
        .wa-preview { border: 1px solid #cbd5e1; border-radius: 8px; background: #e9edf2; padding: 8px; }
        .wa-preview pre { margin: 6px 0 0; background: #dcf8c6; border-radius: 8px; padding: 10px; white-space: pre-wrap; font-family: inherit; font-size: 13px; max-height: 330px; overflow: auto; }
        .wa-reply { display: inline-block; margin-inline-start: 6px; border-radius: 10px; padding: 0 7px; font-size: 11.5px; font-weight: 700; background: #fef3c7; color: #92400e; }
        .wa-reply.r1 { background: #dcfce7; color: #166534; }
        @media (max-width: 900px) { .wa-tpl-grid { grid-template-columns: 1fr; } }
        .wa-chips button { height: 30px; border: 1px solid #cbd5e1; background: #fff; border-radius: 15px; padding: 0 11px; font: inherit; font-size: 12.5px; font-weight: 700; color: #475569; cursor: pointer; }
        .wa-chips button.on { background: #17283d; border-color: #17283d; color: #fff; }
        .wa-table-wrap { max-height: 340px; overflow: auto; }
        .wa-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .wa-table th { position: sticky; top: 0; background: #f1f5f9; padding: 7px 10px; text-align: right; border-bottom: 1px solid #cbd5e1; font-size: 12px; color: #475569; }
        .wa-table td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; font-weight: 600; vertical-align: middle; }
        .wa-table tr.wa-row { cursor: pointer; }
        .wa-table tr.wa-row:hover { background: #f8fafc; }
        .wa-table pre { margin: 0; white-space: pre-wrap; font-family: inherit; font-size: 12.5px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 10px; max-height: 220px; overflow: auto; }
        .wa-st { border-radius: 10px; padding: 1px 9px; font-size: 11.5px; font-weight: 800; white-space: nowrap; }
        .wa-st.pending { background: #fef3c7; color: #92400e; } .wa-st.sending { background: #dbeafe; color: #1e40af; } .wa-st.sent { background: #dcfce7; color: #166534; } .wa-st.failed { background: #fee2e2; color: #991b1b; }
        .wa-err { display: block; color: #b91c1c; font-size: 11.5px; }
        .wa-act { border: 0; background: none; cursor: pointer; padding: 2px 6px; color: #475569; }
        @media (max-width: 900px) { .wa-link { grid-template-columns: 1fr; } }
        .qr-display-box {
            width: 205px;
            height: 205px;
            background: #ffffff;
            border: 2px dashed #94a3b8;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
            padding: 8px;
            text-align: center;
        }
        .qr-display-box img {
            width: 185px;
            height: 185px;
            object-fit: contain;
            border-radius: 6px;
        }
        .connection-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 800;
        }
        .connection-status-badge.disconnected {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        .connection-status-badge.connecting {
            background: #fffbeb;
            color: #d97706;
            border: 1px solid #fde68a;
        }
        .connection-status-badge.connected {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .btn-ns-primary {
            background: var(--ns-green);
            color: #fff;
            border: none;
            padding: 9px 18px;
            border-radius: 7px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.15s;
        }
        .btn-ns-primary:hover:not(:disabled) {
            background: var(--ns-green-hover);
        }
        .btn-ns-primary:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }
        .btn-ns-danger {
            background: #dc2626;
            color: #fff;
            border: none;
            padding: 9px 18px;
            border-radius: 7px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-ns-danger:hover {
            background: #b91c1c;
        }
        .btn-ns-secondary {
            background: #e2e8f0;
            color: var(--ns-navy);
            border: none;
            padding: 9px 16px;
            border-radius: 7px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-ns-secondary:hover {
            background: #cbd5e1;
        }
        .save-bar-footer {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            position: sticky;
            bottom: -20px;
            background: #fff;
            padding-bottom: 4px;
            z-index: 3;
        }
        .setting-field { min-width: 0; }
        .settings-search {
            max-width: 250px;
            height: 36px;
            border: 1px solid var(--ns-border);
            border-radius: 7px;
            padding: 5px 10px;
            font-weight: 700;
        }
        .image-setting-card, .preview-card, .lan-card {
            background: #f8fafc;
            border: 1px solid var(--ns-border);
            border-radius: 10px;
            padding: 14px;
        }
        .image-setting-preview {
            width: 100%;
            height: 110px;
            object-fit: contain;
            background: #fff;
            border: 1px dashed #94a3b8;
            border-radius: 7px;
            margin: 8px 0;
        }
        .autosave-status { font-size: 12.5px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
        .autosave-status.is-dirty { color: #b45309; }
        .autosave-status.is-saved { color: #119744; }
        .autosave-status.is-error { color: #dc2626; white-space: normal; max-width: 280px; }
        .printer-split {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(320px, .8fr);
            gap: 14px;
            align-items: start;
        }
        .printer-options { display: grid; gap: 12px; }
        .print-template-card {
            padding: 14px;
            border: 1px solid #cbd5e1;
            border-right: 4px solid var(--ns-green);
            border-radius: 10px;
            background: linear-gradient(135deg, #f8fafc, #fff);
        }
        .print-template-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 10px 14px;
            margin-top: 12px;
        }
        .receipt-preview-wrap {
            position: sticky;
            top: 0;
            padding: 14px;
            background: #e2e8f0;
            border-radius: 10px;
            min-height: 430px;
        }
        #receiptPreview {
            background: #fff;
            color: #111;
            margin: auto;
            padding: 12px;
            min-height: 400px;
            width: min(100%, 300px);
            box-shadow: 0 2px 8px rgba(0,0,0,.12);
            direction: rtl;
            overflow-wrap: anywhere;
        }
        #receiptPreview.paper-a4 { width: min(100%, 440px); min-height: 560px; }
        #receiptPreview table { width: 100%; border-collapse: collapse; }
        #receiptPreview th, #receiptPreview td { padding: 4px; text-align: right; }
        #receiptPreview img { max-width: 100%; object-fit: contain; }
        @media (max-width: 900px) {
            .settings-workspace { grid-template-columns: 1fr; overflow: auto; }
            .settings-sidebar { flex-direction: row; overflow-x: auto; }
            .settings-content-area { overflow: visible; }
            .printer-split { grid-template-columns: 1fr; }
            .receipt-preview-wrap { position: static; }
            body { height: auto; min-height: 100vh; overflow: auto; }
            .save-bar-footer { position: sticky; bottom: 0; flex-wrap: wrap; }
        }
        /* إعدادات عامة: كروت مجموعات ← نافذة خيارات ← نافذة تفاصيل */
        .gs-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; max-width: 760px; }
        .gs-card { display: grid; grid-template-columns: 36px 1fr; grid-template-rows: auto auto auto; column-gap: 10px; text-align: start; background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px; cursor: pointer; }
        .gs-card:hover, .gs-card:focus { border-color: #119744; outline: none; box-shadow: 0 0 0 3px rgba(17,151,68,.12); }
        .gs-card > i { grid-row: 1 / 4; font-size: 22px; color: #119744; align-self: start; margin-top: 3px; }
        .gs-card b { font-size: 15px; color: #17283d; } .gs-card small { color: #64748b; font-weight: 700; font-size: 12px; }
        .gs-on { font-size: 11.5px; font-weight: 800; color: #0d7a36; margin-top: 4px; }
        .gs-overlay { position: fixed; inset: 0; background: rgba(15,23,42,.45); z-index: 1060; display: grid; place-items: center; padding: 16px; }
        .gs-overlay[hidden] { display: none; }
        .gs-box { background: #fff; border-radius: 10px; width: min(560px, 100%); max-height: 85vh; overflow: auto; border: 1px solid #cbd5e1; }
        .gs-head { display: flex; align-items: center; padding: 12px 16px; background: #17283d; color: #fff; font-size: 16px; position: sticky; top: 0; }
        .gs-x { margin-inline-start: auto; border: 0; background: transparent; color: #fff; font-size: 18px; cursor: pointer; }
        .gs-group { padding: 6px 16px; } .gs-group[hidden] { display: none; }
        .gs-opt { display: flex; align-items: center; gap: 10px; padding: 12px 0; border-bottom: 1px solid #eef2f6; font-weight: 800; color: #17283d; }
        .gs-opt:last-child { border-bottom: 0; }
        .gs-opt .form-check { flex: 1; margin: 0; display: flex; align-items: center; gap: 10px; padding-inline-start: 2.6em; }
        .gs-sel { flex: 1; display: flex; flex-direction: column; gap: 6px; margin: 0; }
        .gs-help { border: 1px solid #cbd5e1; background: #fff; color: #334155; border-radius: 999px; padding: 3px 12px; font-size: 12px; font-weight: 800; white-space: nowrap; }
        .gs-help:hover { border-color: #119744; color: #0d7a36; }
        .gs-foot { padding: 8px 16px 12px; color: #94a3b8; font-size: 12px; font-weight: 700; }
        .gs-doc { text-align: start; font-weight: 600; font-size: 14px; color: #334155; line-height: 1.9; }
        .gs-doc h6 { font-weight: 800; color: #17283d; margin: 10px 0 2px; font-size: 14px; }
        .gs-doc .ex { background: #f0faf4; border: 1px solid #bfe5cd; border-radius: 8px; padding: 8px 10px; }
        .gs-doc .wr { background: #fff7ed; border: 1px solid #fed7aa; border-radius: 8px; padding: 8px 10px; color: #9a3412; }
    </style>
    <link rel="stylesheet" href="/css/nextstore-erp.css">
    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp">
    <!-- الهيدر العلوي -->
    <header class="ns-header">
        <div class="ns-header-title">
            <i class="fas fa-gears text-success"></i>
            <span>الإعدادات الشاملة وإعدادات الطباعة</span>
        </div>
        <button type="button" class="btn-exit" id="btnExitSettings" title="الرجوع (Esc)">
            <i class="fas fa-sign-out-alt"></i>
            <span>خروج (Esc)</span>
        </button>
    </header>

    <!-- مساحة العمل الرئيسية -->
    <main class="settings-workspace">
        <!-- القائمة الجانبية -->
        <aside class="settings-sidebar">
            <button type="button" class="settings-tab-btn" data-target="tab-whatsapp">
                <i class="fab fa-whatsapp text-success fs-5"></i>
                <span>ربط وإعدادات الواتساب</span>
            </button>
            <button type="button" class="settings-tab-btn active" data-target="tab-general">
                <i class="fas fa-store text-primary fs-5"></i>
                <span>المتجر والهوية</span>
            </button>
            <button type="button" class="settings-tab-btn" data-target="tab-printer">
                <i class="fas fa-print text-warning fs-5"></i>
                <span>الطباعة والمعاينة</span>
            </button>
            <button type="button" class="settings-tab-btn" data-target="tab-page-print">
                <i class="fas fa-file-lines text-secondary fs-5"></i>
                <span>طباعة الصفحات</span>
            </button>
            <button type="button" class="settings-tab-btn" data-target="tab-network">
                <i class="fas fa-network-wired text-info fs-5"></i>
                <span>الشبكة وأجهزة الكاشير</span>
            </button>
            <button type="button" class="settings-tab-btn" data-target="tab-security">
                <i class="fas fa-sliders text-secondary fs-5"></i>
                <span>إعدادات عامة</span>
            </button>
            <button type="button" class="settings-tab-btn" data-target="tab-update">
                <i class="fas fa-cloud-arrow-down text-success fs-5"></i>
                <span>تحديث النظام</span>
            </button>
        </aside>

        <!-- المحتوى -->
        <section class="settings-content-area">
            <!-- 1. تبويب إعدادات وربط الواتساب -->
            <div class="settings-pane" id="tab-whatsapp">
                <div class="pane-title">
                    <div>
                        <i class="fab fa-whatsapp text-success me-1"></i>
                        <span>ربط واتساب وإرسال فواتير التوصيل تلقائياً</span>
                    </div>
                </div>

                <div class="form-group-grid">
                    <div class="setting-field">
                        <label class="ns-label">اسم المتجر / الفرع في الرسالة:</label>
                        <input type="text" id="setStoreName" class="ns-form-control" data-setting="whatsapp_store_name" value="عطارة التقوى" placeholder="مثال: عطارة التقوى">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">وقت التوصيل المتوقع (بالدقائق):</label>
                        <input type="number" id="setEstimatedMinutes" class="ns-form-control en-digit" data-setting="whatsapp_estimated_minutes" value="10" min="1" max="999">
                    </div>
                </div>
                {{-- الدفع بالتحويل: كل واحد سطر لوحده في الرسالة (الرقم + الاسم اللي بيظهر للعميل وقت التحويل) + الطريقة المفضلة --}}
                <div class="form-group-grid mt-2">
                    <div class="setting-field">
                        <label class="ns-label">رقم إنستا باي:</label>
                        <input type="text" class="ns-form-control en-digit" data-setting="whatsapp_instapay_number" maxlength="40" placeholder="01xxxxxxxxx أو name@instapay">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">الاسم على إنستا باي:</label>
                        <input type="text" class="ns-form-control" data-setting="whatsapp_instapay_name" maxlength="60" placeholder="مثال: محمد ع. ح.">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">رقم المحفظة (فودافون كاش وغيرها):</label>
                        <input type="text" id="setWalletNumber" class="ns-form-control en-digit numeric-input" data-setting="whatsapp_wallet_number" maxlength="15">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">الاسم على المحفظة:</label>
                        <input type="text" class="ns-form-control" data-setting="whatsapp_wallet_name" maxlength="60" placeholder="مثال: محمد ع. ح.">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">الدفع المفضّل:</label>
                        <select class="ns-form-control" data-setting="whatsapp_pay_pref">
                            <option value="instapay">إنستا باي أفضل (ولو مش متاح المحفظة)</option>
                            <option value="wallet">المحفظة أفضل (ولو مش متاح إنستا باي)</option>
                            <option value="none">مفيش تفضيل</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2 mt-1">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="setEnabledOnDelivery" data-setting="whatsapp_delivery_enabled" checked style="width: 45px; height: 22px; cursor: pointer;">
                        <label class="form-check-label fw-bold ms-2" for="setEnabledOnDelivery" style="cursor: pointer;">
                            تفعيل الإرسال التلقائي الصامت للرسالة عند حفظ/طباعة فاتورة (توصيل)
                        </label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="setOwnerAlert" data-setting="whatsapp_owner_alert" checked style="width: 45px; height: 22px; cursor: pointer;">
                        <label class="form-check-label fw-bold ms-2" for="setOwnerAlert" style="cursor: pointer;">
                            إرسال تنبيه تلقائي لصاحب المحل على رقمه المربوط في حال كان رقم العميل خاطئاً أو ناقصاً
                        </label>
                    </div>
                </div>

                <div class="form-group-grid mt-2">
                    <div class="setting-field">
                        <label class="ns-label">طريقة الإرسال:</label>
                        <select class="ns-form-control" data-setting="whatsapp_mode">
                            <option value="auto">تلقائي (الربط بكود QR من هنا)</option>
                            <option value="app">من برنامج واتساب على الجهاز (الرسالة بتتفتح جاهزة والكاشير يدوس إرسال)</option>
                        </select>
                        <small class="text-muted fw-bold d-block mt-1">وضع البرنامج: نزّل WhatsApp من Microsoft Store على جهاز الكاشير واربطه بالـ QR العادي مرة واحدة. في شاشة البيع هيظهر زرار أخضر "واتساب" بعدد الرسايل المستنية.</small>
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">وقت إرسال رسالة الطلب للعميل:</label>
                        <select class="ns-form-control" data-setting="whatsapp_send_on">
                            <option value="save">أول ما الفاتورة تتحفظ</option>
                            <option value="run">لما الطلب يتسلم للطيار (فيها اسم الطيار ورقمه، ودقيقة لدقيقتين بين كل رسالة)</option>
                        </select>
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">رابط الجروب (بيتبعت في أول {{ \App\Support\WhatsApp::GROUP_MAX }} رسايل لكل عميل):</label>
                        <input type="url" class="ns-form-control en-digit" data-setting="whatsapp_group_link" maxlength="300" placeholder="https://chat.whatsapp.com/...">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">العملاء:</label>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn-ns-secondary" id="waGroupAll"><i class="fas fa-rotate"></i> تفعيل رابط الجروب للكل</button>
                            <a class="btn-ns-secondary" href="/api/customers/contacts.vcf"><i class="fas fa-address-book"></i> تصدير العملاء لجهات الاتصال</a>
                            <a class="btn-ns-secondary" href="/api/customers/contacts.vcf?new=1">الجداد بس من آخر تصدير</a>
                        </div>
                    </div>
                </div>

                <!-- نص الرسالة: نص حر + خانات ملونة بتتملي لوحدها (public/js/nextstore-whatsapp.js) -->
                <div class="wa-tpl mt-3" id="waTpl" data-vars='@json(\App\Support\WhatsApp::VARS)' data-default='@json(\App\Support\WhatsApp::DEFAULT_TEMPLATE)'>
                    <div class="wa-qhead">
                        <b><i class="fas fa-pen-to-square text-success me-1"></i> نص الرسالة</b>
                        <span class="text-muted" style="font-size:12.5px">دوس على خانة عشان تضيفها مكان المؤشر:</span>
                        <div class="wa-vars" id="waVars"></div>
                        <button type="button" class="btn-ns-secondary ms-auto" id="waTplReset"><i class="fas fa-rotate-left"></i> النص الافتراضي</button>
                    </div>
                    <div class="wa-tpl-grid">
                        <div class="wa-editor" id="waTplEditor" contenteditable="true" spellcheck="false"></div>
                        <div class="wa-preview"><small>شكل الرسالة عند العميل (مثال)</small><pre id="waTplPreview"></pre></div>
                    </div>
                    <textarea class="d-none" id="waTplValue" data-setting="whatsapp_template"></textarea>
                    <div class="text-muted mt-1" style="font-size:12.5px">الخانات الملونة بتتملي من الفاتورة لوحدها: تقدر تمسحها أو تقصها وتحطها في مكان تاني. أي سطر كل خاناته فاضية بيختفي (زي سطر الطيار لو الرسالة اتبعتت وقت حفظ الفاتورة). ردود العميل 1/2/3 بتظهر في الطابور، والمشكلة بتطلع تنبيه.</div>
                </div>

                <!-- ربط واتساب: الحالة والـ QR والرقم المتصل + طابور الرسايل (public/js/nextstore-whatsapp.js) -->
                <div class="wa-link mt-2">
                    <div class="qr-display-box" id="waQr"><div class="spinner-border text-success"></div></div>
                    <div class="wa-info">
                        <span class="connection-status-badge disconnected" id="waBadge"><i class="fas fa-circle-notch fa-spin"></i> جاري الفحص...</span>
                        <div class="wa-hint" id="waHint"></div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn-ns-secondary" id="waNewQr"><i class="fas fa-rotate"></i> كود جديد</button>
                            <button type="button" class="btn-ns-secondary d-none" id="waTest"><i class="fas fa-paper-plane text-success"></i> رسالة تجربة لرقم المحل</button>
                            <button type="button" class="btn-ns-danger d-none" id="waLogout"><i class="fas fa-right-from-bracket"></i> تسجيل خروج / تغيير الرقم</button>
                        </div>
                    </div>
                </div>

                <div class="wa-queue mt-3">
                    <div class="wa-qhead">
                        <b><i class="fas fa-list-check text-success me-1"></i> طابور الرسايل</b>
                        <div class="wa-chips" id="waChips"></div>
                        <div class="d-flex flex-wrap gap-2 ms-auto">
                            <button type="button" class="btn-ns-secondary" id="waRetryAll"><i class="fas fa-redo"></i> إعادة إرسال الفاشل</button>
                            <button type="button" class="btn-ns-danger" id="waClearQueue"><i class="fas fa-trash"></i> حذف كل اللي في الطابور</button>
                            <button type="button" class="btn-ns-secondary" id="waClearSent"><i class="fas fa-broom"></i> مسح سجل المبعوت</button>
                        </div>
                    </div>
                    <div class="wa-table-wrap"><table class="wa-table"><thead><tr><th>#</th><th>الطلب</th><th>إلى</th><th>الحالة</th><th>الوقت</th><th></th></tr></thead><tbody id="waRows"></tbody></table></div>
                </div>
            </div>

            <!-- 2. تبويب إعدادات المتجر العامة -->
            <div class="settings-pane active" id="tab-general">
                <div class="pane-title">
                    <div><i class="fas fa-store text-primary me-1"></i> <span>بيانات المتجر والهوية البصرية</span></div>
                </div>
                <div class="form-group-grid">
                    <div class="setting-field">
                        <label class="ns-label">اسم المكان</label>
                        <input type="text" class="ns-form-control" data-setting="shop_name">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">العنوان التفصيلي</label>
                        <input type="text" class="ns-form-control" data-setting="shop_address">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">رقم الهاتف الأول</label>
                        <input type="text" class="ns-form-control en-digit" data-setting="shop_phone1">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">رقم الهاتف الثاني</label>
                        <input type="text" class="ns-form-control en-digit" data-setting="shop_phone2">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">هاتف / واتساب الشكاوى</label>
                        <input type="text" class="ns-form-control en-digit" data-setting="complaint_phone">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">وسيلة تواصل 1</label>
                        <input type="text" class="ns-form-control" data-setting="social_1" placeholder="رابط أو اسم حساب">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">وسيلة تواصل 2</label>
                        <input type="text" class="ns-form-control" data-setting="social_2" placeholder="رابط أو اسم حساب">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">عنوان آخر سطور الفاتورة</label>
                        <input type="text" class="ns-form-control" data-setting="receipt_above_footer">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">قبل آخر سطر في الفاتورة</label>
                        <input type="text" class="ns-form-control" data-setting="receipt_penultimate_line">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">آخر سطر في الفاتورة</label>
                        <input type="text" class="ns-form-control" data-setting="receipt_final_line">
                    </div>
                    <div class="setting-field">
                        <label class="ns-label">تقريب إجمالي الفاتورة</label>
                        <select class="ns-form-control" data-setting="invoice_rounding">
                            <option value="1">لأقرب جنيه (10.75 تصبح 11)</option>
                            <option value="0.5">لأقرب نصف جنيه (10.30 تصبح 10.50)</option>
                            <option value="none">بدون تقريب</option>
                        </select>
                    </div>
                </div>
                <div class="form-group-grid mt-3">
                    <div class="image-setting-card setting-field">
                        <label class="ns-label">بانر الشاشة الرئيسية</label>
                        <select class="ns-form-control" data-setting="banner_mode">
                            <option value="repeat-x">تكرار أفقي منتظم</option>
                            <option value="cover">ملء البانر (Cover)</option>
                        </select>
                        <img class="image-setting-preview" data-image-preview="banner_image" alt="معاينة صورة البانر">
                        <input type="file" class="d-none" data-image-upload="banner_image" accept="image/png,image/jpeg,image/webp">
                        <button type="button" class="btn-ns-secondary" data-choose-image="banner_image">تغيير</button>
                        <button type="button" class="btn-ns-secondary mt-2" data-reset-image="banner_image">إعادة تعيين</button>
                    </div>
                    <div class="image-setting-card setting-field">
                        <label class="ns-label">لوجو الفاتورة</label>
                        <img class="image-setting-preview" data-image-preview="receipt_logo" alt="معاينة لوجو الفاتورة">
                        <input type="file" class="d-none" data-image-upload="receipt_logo" accept="image/png,image/jpeg,image/webp">
                        <button type="button" class="btn-ns-secondary" data-choose-image="receipt_logo">تغيير</button>
                        <button type="button" class="btn-ns-secondary mt-2" data-reset-image="receipt_logo">إعادة تعيين</button>
                    </div>
                    <div class="image-setting-card setting-field">
                        <label class="ns-label">أكواد QR في الفاتورة</label>
                        <select class="ns-form-control mb-2" data-setting="qr_mode">
                            <option value="both">الاتنين جنب بعض</option>
                            <option value="link">QR اللينك بس</option>
                            <option value="pay">QR إنستا باي بس</option>
                            <option value="none">بدون QR (إلغاؤهم من الفاتورة)</option>
                        </select>
                        <input type="text" class="ns-form-control mb-2" dir="ltr" data-setting="qr_link" placeholder="لينك فيسبوك / موقع / رقم تليفون">
                        <input type="text" class="ns-form-control mb-2" data-setting="qr_link_label" placeholder="الكلام تحت الكود (مثلاً: تابعنا)">
                        <input type="text" class="ns-form-control mb-2" dir="ltr" data-setting="instapay_value" placeholder="لينك الدفع ipn.eg أو name@instapay">
                        <small class="text-muted d-block mb-2">الأكواد بتتعمل من الكلام ده فتطلع واضحة في الطباعة. الصورة تحت بتستخدم بس لو لينك الـ QR فاضي.</small>
                        <label class="ns-label">صورة QR جاهزة (اختياري)</label>
                        <img class="image-setting-preview" data-image-preview="receipt_qr" alt="معاينة QR الفاتورة">
                        <input type="file" class="d-none" data-image-upload="receipt_qr" accept="image/png,image/jpeg,image/webp">
                        <button type="button" class="btn-ns-secondary" data-choose-image="receipt_qr">تغيير</button>
                        <button type="button" class="btn-ns-secondary mt-2" data-reset-image="receipt_qr">إعادة تعيين</button>
                    </div>
                </div>
            </div>

            <!-- 3. تبويب الطباعة والفواتير -->
            <div class="settings-pane" id="tab-printer">
                <div class="pane-title">
                    <div><i class="fas fa-print text-warning me-1"></i> <span>إعدادات الطباعة ومعاينة الفاتورة</span></div>
                </div>
                <div class="small fw-bold mb-2" style="color:#0d7a36;background:#f0faf4;border:1px solid #bfe5cd;border-radius:8px;padding:6px 10px"><i class="fas fa-desktop me-1"></i> الطابعة والاحتياطية والورق والهوامش والقص وفتح الدرج بتتحفظ <b>للجهاز ده بس</b> (الرئيسي والتابع كل واحد بإعداداته)، وشكل الفاتورة مشترك.</div>
                <section class="print-template-card">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-1"><i class="fas fa-layer-group text-success me-1"></i> قوالب الطباعة حسب نوع المستند</h6>
                            <small class="text-muted fw-bold">كل نوع له مقاس ورق ونصوص وعناصر مستقلة، ويمكن إضافة أنواع أخرى لاحقاً.</small>
                        </div>
                        <label class="ns-label mb-0" for="printTemplateType">نوع المستند
                            <select class="ns-form-control" id="printTemplateType">
                                <option value="sales_invoice">فاتورة مبيعات / عميل</option>
                                <option value="supplier_invoice">فاتورة مورد / مشتريات</option>
                                <option value="inventory_document">مستندات المخزن</option>
                                <option value="report">التقارير</option>
                                <option value="customer_payment">تحصيل مبلغ من عميل</option>
                                <option value="supplier_payment">دفع أو تحصيل مبلغ مورد</option>
                                <option value="account_statement">كشف الحساب</option>
                            </select>
                        </label>
                    </div>
                    <div class="print-template-options">
                        <label class="ns-label">مقاس الورق
                            <select class="ns-form-control" data-template-setting="paper">
                                <option value="80mm">حراري 80 مم</option>
                                <option value="58mm">حراري 58 مم</option>
                                <option value="a5">ورقة كبيرة (A5)</option>
                                <option value="a4">ورق A4</option>
                            </select>
                        </label>
                        <label class="ns-label">موضع الباركود
                            <select class="ns-form-control" data-template-setting="barcodePosition">
                                <option value="top">أعلى الإيصال</option>
                                <option value="top-right">أعلى اليمين بجوار الشعار</option>
                            </select>
                        </label>
                        <label class="ns-label">عنوان المستند المطبوع
                            <input type="text" class="ns-form-control" maxlength="160" data-template-setting="titleText" placeholder="العنوان الافتراضي حسب نوع المستند">
                        </label>
                        <label class="ns-label">نص أعلى التفاصيل
                            <input type="text" class="ns-form-control" maxlength="500" data-template-setting="headerText">
                        </label>
                        <label class="ns-label">نص أسفل الفاتورة
                            <input type="text" class="ns-form-control" maxlength="500" data-template-setting="footerText">
                        </label>
                        <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-template-setting="showBarcode"> إظهار باركود المستند</label>
                        <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-template-setting="showLogo"> إظهار الشعار</label>
                        <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-template-setting="showShopInfo"> إظهار بيانات المحل</label>
                        <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-template-setting="showCounterparty"> إظهار العميل أو المورد</label>
                        <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-template-setting="showCashier"> إظهار اسم المستخدم / الكاشير</label>
                        <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-template-setting="showItems"> إظهار تفاصيل الأصناف</label>
                        <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-template-setting="showTotals"> إظهار الإجماليات</label>
                    </div>
                </section>
                <div class="printer-split">
                    <div class="printer-options">
                        <div class="form-group-grid">
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="print_silent"> عرض الفاتورة بدون طباعة</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="printer_backup_auto"> التحويل تلقائياً للطابعة الاحتياطية</label>
                            <label class="form-check fw-bold setting-field" title="فعّلها لو الطابعة بتقص في أول الفاتورة أو مش بتقص: اقفل القص من درايفر الطابعة والبرنامج هيقص بعد آخر سطر"><input class="form-check-input" type="checkbox" data-setting="app_cut"> القص من البرنامج بعد آخر سطر</label>
                            <label class="form-check fw-bold setting-field" title="لو الجهاز ده بيطبع فراغ كبير فوق الفاتورة (طابعات زي إبسون TM-T20): البرنامج يبعت صفحة رول كاملة 80×297 والفاتورة فوق، وخلّي Paper Reduction في الدرايفر على Bottom margin أو Top &amp; Bottom"><input class="form-check-input" type="checkbox" data-setting="print_roll_page"> طابعة إبسون (فراغ فوق الفاتورة): اطبع على صفحة رول كاملة</label>
                            <label class="form-check fw-bold setting-field" title="الدرج المتوصل بالطابعة الأساسية بيفتح مع طباعة فاتورة البيع، وF11 في البيع بيفتحه من غير طباعة (وبيتسجل تنبيه للمدير)"><input class="form-check-input" type="checkbox" data-setting="drawer_with_print"> فتح الدرج مع طباعة الفاتورة</label>
                            @foreach (['printer_primary' => 'الطابعة الأساسية', 'printer_backup' => 'الطابعة الاحتياطية'] as $key => $label)
                            <label class="ns-label setting-field">{{ $label }}
                                <select class="ns-form-control" data-setting="{{ $key }}" data-printer-select><option value="">— اختر الطابعة —</option>@if ($settings[$key] ?? '')<option>{{ $settings[$key] }}</option>@endif</select>
                            </label>
                            @endforeach
                            <label class="ns-label setting-field">منفذ COM<input class="ns-form-control en-digit" data-setting="com_port" placeholder="COM3"></label>
                            <label class="ns-label setting-field">عرض الطباعة (px)<input type="number" class="ns-form-control en-digit" data-setting="page_width_px" min="200" max="2000"></label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="save_print_images"> حفظ نسخة الطباعة للتشخيص (تطبيق سطح المكتب)</label>
                            <label class="ns-label setting-field">تأخير قبل الطباعة (ms)<input type="number" class="ns-form-control en-digit" data-setting="print_delay_before" min="0" max="30000"></label>
                            <label class="ns-label setting-field">تأخير بعد الطباعة (ms)<input type="number" class="ns-form-control en-digit" data-setting="print_delay_after" min="0" max="30000"></label>
                            <label class="ns-label setting-field">خط الفاتورة
                                <select class="ns-form-control" data-setting="print_font_family"><option>Arial</option><option>Cairo</option><option>Tahoma</option><option>Segoe UI</option><option>IBM Plex Sans Arabic</option></select>
                            </label>
                            <label class="ns-label setting-field">حجم الخط الأساسي<input type="number" class="ns-form-control en-digit" data-setting="print_font_size" min="6" max="48"></label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="print_bold"> خط أساسي عريض</label>
                        </div>
                        <h6 class="fw-bold border-bottom pb-2">أحجام الخطوط والتمييز</h6>
                        <div class="form-group-grid">
                            <label class="ns-label setting-field">اسم المكان<input type="number" class="ns-form-control" data-setting="font_size_shop"><input type="checkbox" data-setting="bold_shop"> عريض</label>
                            <label class="ns-label setting-field">رقم الطلب<input type="number" class="ns-form-control" data-setting="font_size_order"><input type="checkbox" data-setting="bold_order"> عريض</label>
                            <label class="ns-label setting-field">العنوان<input type="number" class="ns-form-control" data-setting="font_size_address"><input type="checkbox" data-setting="bold_address"> عريض</label>
                            <label class="ns-label setting-field">التفاصيل الإضافية<input type="number" class="ns-form-control" data-setting="font_size_details"><input type="checkbox" data-setting="bold_details"> عريض</label>
                            <label class="ns-label setting-field">آخر سطر<input type="number" class="ns-form-control" data-setting="font_size_footer"><input type="checkbox" data-setting="bold_footer"> عريض</label>
                            <label class="ns-label setting-field">الملاحظات<input type="number" class="ns-form-control" data-setting="font_size_notes"><input type="checkbox" data-setting="bold_notes"> عريض</label>
                        </div>
                        <h6 class="fw-bold border-bottom pb-2">الهوامش والحدود ومحتوى الفاتورة</h6>
                        <div class="form-group-grid">
                            <label class="ns-label setting-field">X Left (mm)<input type="number" class="ns-form-control" data-setting="margin_left"></label>
                            <label class="ns-label setting-field">X Right (mm)<input type="number" class="ns-form-control" data-setting="margin_right"></label>
                            <label class="ns-label setting-field">Y Top (mm)<input type="number" class="ns-form-control" data-setting="margin_top"></label>
                            <label class="ns-label setting-field">Y Bottom (mm)<input type="number" class="ns-form-control" data-setting="margin_bottom"></label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="receipt_frame"> إطار للفاتورة</label>
                            <label class="ns-label setting-field">حدود الجدول<select class="ns-form-control" data-setting="table_borders"><option value="full">كامل</option><option value="none">بدون</option><option value="horizontal">أفقي فقط</option></select></label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="totals_border"> حدود جدول الإجماليات</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="show_logo"> إظهار لوجو المكان</label>
                            <label class="ns-label setting-field">عرض اللوجو (مم)<input type="number" min="10" max="72" class="ns-form-control" data-setting="logo_size_mm"></label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="show_invoice_barcode"> باركود رقم الفاتورة</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="show_qr"> إظهار QR</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="show_cashier"> إظهار اسم الكاشير</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="show_customer"> إظهار العميل وعنوانه</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="show_discount_column"> إظهار عمود الخصم</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-setting="show_customer_balance"> إظهار رصيد العميل</label>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="button" class="btn-ns-secondary" id="btnRefreshPrinters"><i class="fas fa-rotate"></i> تحديث قائمة الطابعات</button>
                            <span class="text-muted fw-bold" id="printerLoadStatus" aria-live="polite"></span>
                        </div>
                    </div>
                    <div class="preview-card">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>معاينة مباشرة</strong>
                            <button type="button" class="btn-ns-secondary" id="btnUpdatePreview">تحديث المعاينة</button>
                        </div>
                        <div class="receipt-preview-wrap"><div id="receiptPreview"></div></div>
                    </div>
                </div>
            </div>

            <div class="settings-pane" id="tab-page-print">
                <div class="pane-title">
                    <div><i class="fas fa-file-lines me-1"></i> <span>شكل الطباعة لكل صفحة</span></div>
                </div>
                <div class="printer-split">
                    <section class="print-template-card">
                        <label class="ns-label">الصفحة
                            <select class="ns-form-control" id="pagePrintType">
                                @foreach (\App\Support\SystemSettings::PAGE_PRINT_PAGES as $pageKey => $pageLabel)
                                    <option value="{{ $pageKey }}">{{ $pageLabel }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="print-template-options">
                            <label class="ns-label">مقاس الورق
                                <select class="ns-form-control" data-page-setting="paper"><option value="a4">A4</option><option value="a5">ورقة كبيرة (A5)</option><option value="80mm">حراري 80 مم</option><option value="58mm">حراري 58 مم</option></select>
                            </label>
                            <label class="ns-label">اتجاه الورقة
                                <select class="ns-form-control" data-page-setting="orientation"><option value="portrait">طولي</option><option value="landscape">عرضي</option></select>
                            </label>
                            <label class="ns-label">حجم الخط<input type="number" class="ns-form-control en-digit" min="8" max="24" data-page-setting="fontSize"></label>
                            <label class="ns-label">عنوان الطباعة<input type="text" class="ns-form-control" maxlength="160" data-page-setting="titleText" placeholder="اسم الصفحة افتراضياً"></label>
                            <label class="ns-label">نص أسفل الصفحة<input type="text" class="ns-form-control" maxlength="500" data-page-setting="footerText"></label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-page-setting="showLogo"> الشعار</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-page-setting="showShopInfo"> بيانات المحل</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-page-setting="showDateTime"> التاريخ والوقت</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-page-setting="showUser"> اسم المستخدم</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-page-setting="showFilters"> الفلاتر / الفترة</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-page-setting="showTotals"> الإجماليات</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-page-setting="showSignature"> خانات التوقيع</label>
                            <label class="form-check fw-bold setting-field"><input class="form-check-input" type="checkbox" data-page-setting="zebra"> تظليل الصفوف</label>
                        </div>
                    </section>
                    <div class="preview-card">
                        <strong class="d-block mb-2">معاينة مباشرة</strong>
                        <div class="receipt-preview-wrap"><div id="pagePrintPreview" style="background:#fff;margin:auto;box-shadow:0 2px 8px rgba(0,0,0,.12);overflow-wrap:anywhere"></div></div>
                    </div>
                </div>
            </div>

            <div class="settings-pane" id="tab-network">
                <div class="pane-title"><div><i class="fas fa-network-wired text-info me-1"></i> أجهزة الكاشير على الشبكة المحلية</div></div>
                <div class="lan-card" id="netCard">
                    <div class="fw-bold mb-2">وضع الجهاز ده</div>
                    <div class="d-flex flex-column gap-2 mb-3" id="netModes">
                        <label class="form-check fw-bold"><input class="form-check-input" type="radio" name="netMode" value="standalone"> جهاز مستقل <small class="text-muted fw-normal">— الداتا على الجهاز ده بس (الافتراضي)</small></label>
                        <label class="form-check fw-bold"><input class="form-check-input" type="radio" name="netMode" value="server"> جهاز رئيسي <small class="text-muted fw-normal">— الداتا عليه، والأجهزة التانية في المحل بتتصل بيه</small></label>
                        <label class="form-check fw-bold"><input class="form-check-input" type="radio" name="netMode" value="client"> جهاز كاشير تابع <small class="text-muted fw-normal">— بيشتغل على داتا الجهاز الرئيسي</small></label>
                    </div>
                    <div class="mb-3" id="netServerWrap" style="display:none">
                        <label class="form-label fw-bold">عنوان الجهاز الرئيسي</label>
                        <input type="text" class="form-control en-digit" id="netServer" placeholder="192.168.1.10:8787" dir="ltr" style="max-width:280px">
                    </div>
                    <div class="mb-3 p-2 rounded" id="netThisBox" style="background:#f8fafc;border:1px solid #e2e8f0;display:none">
                        <div class="small text-muted fw-bold">عنوان الجهاز ده (اكتبه في الأجهزة التابعة):</div>
                        <div class="en-digit fs-5 fw-bold" id="netThisIps" dir="ltr"></div>
                    </div>
                    <button type="button" class="btn btn-success fw-bold" id="netSave"><i class="fas fa-rotate"></i> حفظ وإعادة تشغيل البرنامج</button>
                    <div class="small fw-bold mt-2" id="netMsg"></div>
                    <div class="text-muted small mt-3" id="netBrowserNote">
                        @if($lanAddress)
                            من متصفح على جهاز تاني: <span class="en-digit fw-bold" dir="ltr">{{ request()->getScheme() }}://{{ $lanAddress }}:{{ request()->getPort() }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 4. تبويب الأمان -->
            <div class="settings-pane" id="tab-security">
                <div class="pane-title">
                    <div><i class="fas fa-sliders text-secondary me-1"></i> <span>إعدادات عامة</span></div>
                </div>
                {{-- مجموعات: كارت لكل مجموعة ← نافذة فيها الخيارات (اسم + مفتاح + "تفاصيل" بمثال وتحذيرات) --}}
                <div class="gs-cards">
                    <button type="button" class="gs-card" data-gs="gs-trade"><i class="fas fa-store"></i><b>إعدادات التجار والجملة</b><small>البيع الآجل وأسعار العملاء الخاصة</small><span class="gs-on" data-gs-count="gs-trade"></span></button>
                    <button type="button" class="gs-card" data-gs="gs-cashier"><i class="fas fa-user-shield"></i><b>حماية الكاشير</b><small>حذف الأصناف من الفاتورة المفتوحة</small><span class="gs-on" data-gs-count="gs-cashier"></span></button>
                </div>
                <div class="gs-overlay" id="gsOverlay" hidden>
                    <div class="gs-box" role="dialog" aria-modal="true">
                        <div class="gs-head"><b id="gsTitle"></b><button type="button" class="gs-x" id="gsClose" title="إغلاق (Esc)">✕</button></div>
                        <div class="gs-group" id="gs-trade" data-title="إعدادات التجار والجملة">
                            <div class="gs-opt"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" data-setting="sale_credit_default"><span>البيع للعميل آجل افتراضياً</span></label><button type="button" class="gs-help" data-help="sale_credit_default">تفاصيل</button></div>
                            <div class="gs-opt"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" data-setting="customer_prices_enabled"><span>سعر خاص لكل عميل</span></label><button type="button" class="gs-help" data-help="customer_prices_enabled">تفاصيل</button></div>
                            <div class="gs-opt"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" data-setting="party_link_enabled" id="gsPartyLink"><span>حساب موحّد للعميل والمورد</span></label><a class="gs-help" href="/customers/links" id="gsPartyLinkGo">الربط</a><button type="button" class="gs-help" data-help="party_link_enabled">تفاصيل</button></div>
                        </div>
                        <div class="gs-group" id="gs-cashier" data-title="حماية الكاشير">
                            <div class="gs-opt"><label class="gs-sel"><span>حذف صنف من الفاتورة المفتوحة</span><select class="ns-form-control" data-setting="cart_delete_mode"><option value="manager">يطلب باسورد المدير</option><option value="log">يحذف عادي ويتسجل للمراجعة</option></select></label><button type="button" class="gs-help" data-help="cart_delete_mode">تفاصيل</button></div>
                        </div>
                        <div class="gs-foot">التغيير بيتحفظ لوحده</div>
                    </div>
                </div>
            </div>

            <!-- 5. تبويب تحديث النظام -->
            <div class="settings-pane" id="tab-update">
                <div class="pane-title"><div><i class="fas fa-cloud-arrow-down text-success me-1"></i> تحديث النظام</div></div>
                <div class="lan-card">
                    <div class="d-flex flex-wrap gap-4 mb-3">
                        <div>الإصدار الحالي: <b class="en-digit fs-5" id="updCurrent">-</b></div>
                        <div class="text-muted">تاريخه: <span class="en-digit" id="updDate">-</span></div>
                        <div class="text-muted" id="updShell"></div>
                    </div>
                    <div id="updCard" class="mb-3"></div>
                    <details class="mb-2"><summary class="text-muted fw-bold" style="cursor:pointer">تحديث يدوي (ملف ZIP أو رابط) للدعم الفني</summary>
                    <p class="text-muted fw-bold mb-3">قبل أي تحديث بيتاخد نسخة احتياطية مشفرة (.nsbak) تلقائياً، وبعدها يتم استبدال ملفات البرنامج وتحديث قاعدة البيانات. بيانات المحل (الفواتير والأصناف والعملاء) لا تُمسح.</p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تحديث أوفلاين (ملف ZIP)</label>
                            <div class="input-group">
                                <input type="file" class="form-control" id="updFile" accept=".zip">
                                <button type="button" class="btn btn-success fw-bold" data-upd="upload">تحديث من الملف</button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">تحديث أونلاين (رابط ملف ZIP)</label>
                            <div class="input-group">
                                <input type="url" class="form-control en-digit" id="updUrl" placeholder="https://...">
                                <button type="button" class="btn btn-outline-success fw-bold" data-upd="online">تحميل وتحديث</button>
                            </div>
                        </div>
                    </div>
                    </details>
                    <div class="mt-3 small fw-bold" id="updStatus"></div>
                    <div class="mt-2 small text-muted" id="updBackups"></div>
                </div>
            </div>

            <!-- شريط الحفظ السفلي -->
            <div class="save-bar-footer">
                <small class="text-muted fw-bold">
                    <i class="fas fa-keyboard me-1"></i> اختصارات: <kbd class="en-digit">F2</kbd> حفظ الإعدادات | <kbd class="en-digit">Esc</kbd> خروج
                </small>
                <input type="search" class="settings-search" id="settingsSearch" placeholder="بحث في الإعدادات...">
                <span class="autosave-status" id="autosaveStatus" aria-live="polite"><i class="fas fa-cloud"></i> الحفظ تلقائي</span>
                <button type="button" class="btn-ns-secondary" id="btnSaveClose">حفظ وإغلاق</button>
                <button type="button" class="btn-ns-primary px-5 py-2 fs-6 shadow-sm" id="btnSaveSettings">
                    <i class="fas fa-floppy-disk me-1"></i> حفظ كافة الإعدادات (F2)
                </button>
            </div>
        </section>
    </main>

    <script src="/js/nextstore-printer.js"></script>
    <script src="/js/nextstore-receipt.js"></script>
    <script src="/vendor/jsbarcode/JsBarcode.all.min.js"></script>
    <script src="/vendor/qrcode/qrcode.js"></script>
    <!-- الجافاسكريبت والمنطق المتصل بـ Node.js Bridge -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const dbSettings = @json($settings);

            const btnSaveSettings = document.getElementById('btnSaveSettings');
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

            const printTemplateType = document.getElementById('printTemplateType');
            const printTemplateFields = Array.from(document.querySelectorAll('[data-template-setting]'));
            let printTemplates = dbSettings.print_templates && typeof dbSettings.print_templates === 'object'
                ? JSON.parse(JSON.stringify(dbSettings.print_templates))
                : {};
            const printTemplateDefaults = {
                paper: 'a4',
                barcodePosition: 'top-right',
                showBarcode: false,
                showLogo: true,
                showShopInfo: true,
                showCounterparty: true,
                showCashier: false,
                showItems: true,
                showTotals: true,
                titleText: '',
                headerText: '',
                footerText: ''
            };

            function toEnglishDigits(str) {
                return String(str || '')
                    .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                    .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
            }

            document.querySelectorAll('.en-digit, .numeric-input').forEach(input => {
                input.addEventListener('input', function() {
                    let val = toEnglishDigits(this.value);
                    if (this.classList.contains('numeric-input')) {
                        val = val.replace(/[^0-9]/g, '');
                    }
                    if (this.value !== val) this.value = val;
                });
            });

            const tabBtns = document.querySelectorAll('.settings-tab-btn');
            const panes = document.querySelectorAll('.settings-pane');
            tabBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    tabBtns.forEach(b => b.classList.remove('active'));
                    panes.forEach(p => p.classList.remove('active'));
                    this.classList.add('active');
                    document.getElementById(this.getAttribute('data-target')).classList.add('active');
                });
            });

            function activePrintTemplate() {
                const key = printTemplateType.value;
                if (!printTemplates[key]) {
                    printTemplates[key] = { ...printTemplateDefaults };
                }
                return printTemplates[key];
            }

            function savePrintTemplateForm() {
                const template = activePrintTemplate();
                printTemplateFields.forEach(input => {
                    template[input.dataset.templateSetting] = input.type === 'checkbox' ? input.checked : input.value;
                });
            }

            function loadPrintTemplateForm() {
                const template = { ...printTemplateDefaults, ...activePrintTemplate() };
                printTemplateFields.forEach(input => {
                    const value = template[input.dataset.templateSetting];
                    if (input.type === 'checkbox') input.checked = Boolean(value);
                    else input.value = value ?? '';
                });
            }

            const pagePrintType = document.getElementById('pagePrintType');
            const pagePrintFields = Array.from(document.querySelectorAll('[data-page-setting]'));
            let pagePrintTemplates = JSON.parse(JSON.stringify(dbSettings.page_print_templates || {}));
            const pageSamples = {
                customers: [['الاسم', 'التليفون', 'العنوان', 'الرصيد'], [['محمد النعماني', '01124763970', 'حدائق الأهرام', '1250.00'], ['عطارة الشيخ هاني', '01066932148', 'شارع الخزان', '137588.55']]],
                suppliers: [['المورد', 'التليفون', 'الرصيد'], [['أولاد سلامة', '01040813807', '20380.00'], ['مورد تجريبي', '01000000000', '0.00']]],
                profit_report: [['اليوم', 'المبيعات', 'التكلفة', 'الربح'], [['2026/11/07', '15000', '11200', '3800'], ['2026/11/08', '9800', '7300', '2500']]]
            };
            const pageSampleDefault = [['م', 'البيان', 'الكمية', 'القيمة'], [['1', 'ارز فوده عريض سوبر', '125', '3625'], ['2', 'عدس اصفر الزعيم', '5', '2150']]];

            function savePagePrintForm() {
                const cfg = pagePrintTemplates[pagePrintType.value] ||= {};
                pagePrintFields.forEach(input => {
                    cfg[input.dataset.pageSetting] = input.type === 'checkbox' ? input.checked : input.type === 'number' ? Number(input.value || 12) : input.value;
                });
            }

            function loadPagePrintForm() {
                const cfg = pagePrintTemplates[pagePrintType.value] || {};
                pagePrintFields.forEach(input => {
                    const value = cfg[input.dataset.pageSetting];
                    if (input.type === 'checkbox') input.checked = Boolean(value);
                    else input.value = value ?? '';
                });
                updatePagePrintPreview();
            }

            function updatePagePrintPreview() {
                savePagePrintForm();
                const cfg = pagePrintTemplates[pagePrintType.value];
                const [columns, rows] = pageSamples[pagePrintType.value] || pageSampleDefault;
                const preview = document.getElementById('pagePrintPreview');
                const landscape = cfg.orientation === 'landscape';
                preview.style.width = { a4: landscape ? '560px' : '420px', a5: landscape ? '420px' : '320px', '80mm': '300px', '58mm': '220px' }[cfg.paper];
                preview.style.maxWidth = '100%';
                preview.style.padding = ['80mm', '58mm'].includes(cfg.paper) ? '3mm' : '8mm';
                const settings = collectSettings();
                const logo = document.querySelector('[data-image-preview="receipt_logo"]');
                settings.receipt_logo = logo && !logo.classList.contains('d-none') ? logo.src : '';
                preview.innerHTML = window.NextStoreReceipt.page(cfg, settings, {
                    title: pagePrintType.selectedOptions[0].textContent, user: 'مدير الفرع',
                    filters: 'الفترة: من 2026/11/01 إلى 2026/11/08', columns, rows, totals: 'الإجمالي: 5775.00 ج.م'
                });
            }

            pagePrintType.addEventListener('change', loadPagePrintForm);
            pagePrintFields.forEach(input => ['input', 'change'].forEach(ev => input.addEventListener(ev, updatePagePrintPreview)));

            function loadSettings() {
                document.querySelectorAll('[data-setting]').forEach(input => {
                    const key = input.dataset.setting;
                    if (!(key in dbSettings)) return;
                    if (input.type === 'checkbox') input.checked = Boolean(dbSettings[key]);
                    else input.value = dbSettings[key] ?? '';
                });
                document.querySelectorAll('[data-image-preview]').forEach(preview => {
                    const url = dbSettings[preview.dataset.imagePreview];
                    preview.src = url || '';
                    preview.classList.toggle('d-none', !url);
                });
                loadPrintTemplateForm();
                loadPagePrintForm();
                updateReceiptPreview();
            }

            function collectSettings() {
                const values = {};
                document.querySelectorAll('[data-setting]').forEach(input => {
                    if (input.type === 'checkbox') values[input.dataset.setting] = input.checked;
                    else if (input.type === 'number') values[input.dataset.setting] = Number(input.value || 0);
                    else values[input.dataset.setting] = input.value.trim();
                });
                return values;
            }

            async function saveAllSettings(showSuccess = true, quiet = false) {
                savePrintTemplateForm();
                savePagePrintForm();
                const formData = new FormData(), sent = [...changedKeys], all = { ...collectSettings(), print_templates: JSON.stringify(printTemplates), page_print_templates: JSON.stringify(pagePrintTemplates) };
                const hasImage = [...document.querySelectorAll('[data-image-upload]')].some(i => i.files && i.files[0]);
                if (!sent.length && !hasImage) {
                    if (showSuccess) await Swal.fire({ icon: 'success', title: 'كل حاجة محفوظة', timer: 1100, showConfirmButton: false });
                    return true;
                }
                // اللي اتغير بس: باقي الإعدادات ما تتلمسش (خانة ما اتملتش أو جهاز تاني غيّرها كانت بتتكتب فوق المحفوظ)
                (sent.length ? sent : ['shop_name']).forEach(key => formData.append(`settings[${key}]`, typeof all[key] === 'boolean' ? (all[key] ? '1' : '0') : String(all[key])));
                changedKeys.clear();
                document.querySelectorAll('[data-image-upload]').forEach(input => {
                    if (input.files && input.files[0]) {
                        formData.append(`images[${input.dataset.imageUpload}]`, input.files[0]);
                    }
                });

                btnSaveSettings.disabled = true;
                try {
                    const response = await fetch('/api/settings/save', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                        body: formData
                    });
                    const data = await response.json();
                    if (!response.ok || !data.ok) {
                        const details = data.errors ? Object.values(data.errors).flat().join('\n') : data.message;
                        throw new Error(details || 'تعذر حفظ الإعدادات.');
                    }
                    Object.assign(dbSettings, data.settings || {});
                    printTemplates = dbSettings.print_templates && typeof dbSettings.print_templates === 'object'
                        ? JSON.parse(JSON.stringify(dbSettings.print_templates))
                        : printTemplates;
                    pagePrintTemplates = JSON.parse(JSON.stringify(dbSettings.page_print_templates || pagePrintTemplates));
                    localStorage.setItem('nextstore_custom_banner_image', dbSettings.banner_image || '');
                    localStorage.setItem('nextstore_custom_banner_repeat', dbSettings.banner_mode || 'repeat-x');
                    localStorage.setItem('nextstore_custom_store_title', dbSettings.shop_name || '');
                    document.querySelectorAll('[data-image-upload]').forEach(input => {
                        input.value = '';
                        const preview = document.querySelector(`[data-image-preview="${input.dataset.imageUpload}"]`);
                        preview.src = dbSettings[input.dataset.imageUpload] || '';
                        preview.classList.toggle('d-none', !dbSettings[input.dataset.imageUpload]);
                    });
                    updateReceiptPreview();
                    if (showSuccess) {
                        await Swal.fire({ icon: 'success', title: 'تم الحفظ', text: 'تم حفظ الإعدادات في قاعدة البيانات.', timer: 1300, showConfirmButton: false });
                    }
                    return true;
                } catch (error) {
                    sent.forEach(k => changedKeys.add(k)); // ما اتحفظتش، تتبعت مع المحاولة الجاية
                    lastSaveError = error.message || 'تحقق من الاتصال ثم أعد المحاولة.';
                    if (!quiet) await Swal.fire({ icon: 'error', title: 'تعذر الحفظ', text: lastSaveError });
                    return false;
                } finally {
                    btnSaveSettings.disabled = false;
                }
            }

            // ═══ الحفظ التلقائي: أي تعديل يتسجل في قاعدة البيانات بعد ثانية من آخر تغيير ═══
            let lastSaveError = '';
            let autosaveTimer = null;
            let autosaveRunning = false;
            let autosavePending = false;
            let settingsDirty = false;
            const changedKeys = new Set();
            function markChanged(t) {
                const key = t.closest('[data-setting]')?.dataset.setting || (t.closest('[data-template-setting]') ? 'print_templates' : t.closest('[data-page-setting]') ? 'page_print_templates' : null);
                if (key) changedKeys.add(key);
                scheduleAutosave();
            }
            const autosaveStatus = document.getElementById('autosaveStatus');
            function setAutosaveStatus(state, text) {
                autosaveStatus.className = `autosave-status is-${state}`;
                const icon = { dirty: 'fa-pen', saving: 'fa-spinner fa-spin', saved: 'fa-circle-check', error: 'fa-triangle-exclamation' }[state];
                autosaveStatus.innerHTML = `<i class="fas ${icon}"></i> ${escapeHtml(text)}`;
            }
            function scheduleAutosave() {
                settingsDirty = true;
                setAutosaveStatus('dirty', 'تغييرات لم تُحفظ بعد...');
                clearTimeout(autosaveTimer);
                autosaveTimer = setTimeout(runAutosave, 900);
            }
            async function runAutosave() {
                clearTimeout(autosaveTimer);
                if (autosaveRunning) { autosavePending = true; return true; }
                autosaveRunning = true;
                setAutosaveStatus('saving', 'جاري الحفظ...');
                const ok = await saveAllSettings(false, true);
                autosaveRunning = false;
                settingsDirty = !ok;
                setAutosaveStatus(ok ? 'saved' : 'error', ok ? 'تم الحفظ تلقائياً' : `تعذر الحفظ: ${lastSaveError}`);
                if (autosavePending) { autosavePending = false; return runAutosave(); }
                return ok;
            }
            document.addEventListener('input', e => { if (e.target.closest('[data-setting], [data-template-setting], [data-page-setting]')) markChanged(e.target); });
            document.addEventListener('change', e => { if (e.target.closest('[data-setting], [data-template-setting], [data-page-setting], [data-image-upload]')) markChanged(e.target); });
            window.addEventListener('beforeunload', e => {
                if (settingsDirty || autosaveRunning) {
                    runAutosave();
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            async function loadPrinters() {
                const status = document.getElementById('printerLoadStatus');
                try {
                    const names = [...new Set((await window.NextStorePrinter.getPrinters())
                        .map(p => typeof p === 'string' ? p : (p.name || p.displayName || '')).filter(Boolean))];
                    // الطابعة المحفوظة تفضل ظاهرة حتى لو مش متوصلة دلوقتي عشان الحفظ التلقائي ما يمسحهاش
                    document.querySelectorAll('[data-printer-select]').forEach(select => {
                        const current = select.value;
                        const missing = current && !names.includes(current);
                        select.replaceChildren(new Option('— اختر الطابعة —', ''), ...names.map(n => new Option(n, n)),
                            ...(missing ? [new Option(`${current} (غير متصلة)`, current)] : []));
                        select.value = current;
                    });
                    status.textContent = names.length ? `تم تحميل ${names.length} طابعة من الجهاز.` : 'لا توجد طابعات معرفة على الجهاز.';
                    status.className = names.length ? 'text-success fw-bold' : 'text-danger fw-bold';
                } catch (error) {
                    status.textContent = error.message || 'تعذر قراءة طابعات الجهاز.';
                    status.className = 'text-danger fw-bold';
                }
            }

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, char => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[char]));
            }

            function updateReceiptPreview() {
                const settings = collectSettings();
                savePrintTemplateForm();
                const template = activePrintTemplate();
                const paper = template.paper || settings.receipt_paper;
                const preview = document.getElementById('receiptPreview');
                const wide = paper === 'a4' || paper === 'a5';
                preview.className = wide ? 'paper-a4' : '';
                preview.style.width = paper === 'a4' ? 'min(100%, 520px)' : paper === 'a5' ? 'min(100%, 440px)' : paper === '58mm' ? '220px' : `${settings.page_width_px}px`;
                preview.style.maxWidth = '100%';
                preview.style.padding = `${settings.margin_top}mm ${settings.margin_right}mm ${settings.margin_bottom}mm ${settings.margin_left}mm`;
                preview.style.background = '#fff';
                settings.receipt_logo = settings.receipt_logo || ((el) => el && !el.classList.contains('d-none') ? el.src : '')(document.querySelector('[data-image-preview="receipt_logo"]'));
                settings.receipt_qr = settings.receipt_qr || ((el) => el && !el.classList.contains('d-none') ? el.src : '')(document.querySelector('[data-image-preview="receipt_qr"]'));
                const demo = {
                    number: '1076', date: '2026/11/07 07:43 PM', cashier: 'مدير الفرع',
                    customerName: 'محمد النعماني', customerPhone: '01124763970', customerAddress: '361ن د3 ش 13',
                    items: [
                        { name: 'كاندي مشكل', unit: 'كيلو', price: 250, quantity: 0.507, total: 126.75 },
                        { name: 'ارز فوده عريض سوبر', unit: 'كيس', price: 29, quantity: 5, total: 145 },
                        { name: 'مكرونه شيح البركه', unit: 'كيس', price: 275, quantity: 2, total: 550 }
                    ],
                    subtotal: 821.75, discount: 0, deliveryFee: 10, totalBeforeRounding: 831.75, rounding: 0.25, total: 832, paid: 0, due: 832,
                    customerBalanceBefore: 117208.55, customerBalanceAfter: 118040.3
                };
                preview.innerHTML = window.NextStoreReceipt.sales(demo, settings, template);
                window.NextStoreReceipt.barcode(preview, demo.number);
            }

            btnSaveSettings.addEventListener('click', () => saveAllSettings(true));
            document.getElementById('btnSaveClose').addEventListener('click', async () => {
                if (await saveAllSettings(true)) exitPage();
            });
            document.getElementById('btnRefreshPrinters').addEventListener('click', loadPrinters);
            document.getElementById('btnUpdatePreview').addEventListener('click', updateReceiptPreview);
            printTemplateType.addEventListener('change', function() {
                loadPrintTemplateForm();
                updateReceiptPreview();
            });
            printTemplateFields.forEach(input => {
                input.addEventListener('input', updateReceiptPreview);
                input.addEventListener('change', updateReceiptPreview);
            });
            document.querySelectorAll('[data-setting]').forEach(input => {
                input.addEventListener('input', updateReceiptPreview);
                input.addEventListener('change', updateReceiptPreview);
            });
            document.querySelectorAll('[data-image-upload]').forEach(input => {
                input.addEventListener('change', () => {
                    const file = input.files && input.files[0];
                    const preview = document.querySelector(`[data-image-preview="${input.dataset.imageUpload}"]`);
                    if (file) {
                        preview.src = URL.createObjectURL(file);
                        preview.classList.remove('d-none');
                        updateReceiptPreview();
                    }
                });
            });
            document.querySelectorAll('[data-choose-image]').forEach(button => {
                button.addEventListener('click', () => {
                    document.querySelector(`[data-image-upload="${button.dataset.chooseImage}"]`).click();
                });
            });
            document.querySelectorAll('[data-reset-image]').forEach(button => {
                button.addEventListener('click', async () => {
                    try {
                        const response = await fetch('/api/settings/reset-image', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                            body: JSON.stringify({ image: button.dataset.resetImage })
                        });
                        const data = await response.json();
                        if (!response.ok || !data.ok) throw new Error(data.message || 'تعذر إعادة تعيين الصورة.');
                        dbSettings[button.dataset.resetImage] = '';
                        document.querySelector(`[data-image-preview="${button.dataset.resetImage}"]`).classList.add('d-none');
                        document.querySelector(`[data-image-upload="${button.dataset.resetImage}"]`).value = '';
                        updateReceiptPreview();
                    } catch (error) {
                        Swal.fire('تعذر إعادة التعيين', error.message, 'error');
                    }
                });
            });

            document.getElementById('settingsSearch').addEventListener('input', function() {
                const query = this.value.trim().toLocaleLowerCase();
                const fields = Array.from(document.querySelectorAll('.settings-pane .setting-field'));
                const matches = [];
                fields.forEach(field => {
                    const match = !query || field.textContent.toLocaleLowerCase().includes(query);
                    field.classList.toggle('d-none', !match);
                    if (query && match) matches.push(field);
                });
                if (!query || !matches.length) return;
                const targetPane = matches[0].closest('.settings-pane');
                panes.forEach(pane => pane.classList.toggle('active', pane === targetPane));
                tabBtns.forEach(button => button.classList.toggle('active', button.dataset.target === targetPane.id));
            });
            async function exitPage() {
                if (settingsDirty && !(await runAutosave())) return;
                if (window.history.length > 1) {
                    window.history.back();
                } else {
                    window.location.href = '/pos/sales';
                }
            }
            document.getElementById('btnExitSettings').addEventListener('click', exitPage);

            window.addEventListener('keydown', function(e) {
                if (Swal.isVisible()) return;
                if (e.key === 'Escape') {
                    e.preventDefault();
                    exitPage();
                } else if (e.key === 'F2') {
                    e.preventDefault();
                    saveAllSettings(true);
                }
            });

            loadSettings();
            loadPrinters();

            // ===== تحديث النظام =====
            const updStatus = document.getElementById('updStatus');
            const setUpd = (text, cls) => { updStatus.textContent = text; updStatus.className = `mt-3 small fw-bold ${cls}`; };
            // ===== وضع الشبكة (برنامج سطح المكتب بس) =====
            (async () => {
                const api = window.electronAPI;
                if (!api?.getNetwork) { document.getElementById('netModes').innerHTML = '<div class="text-muted fw-bold">إعداد الشبكة متاح من برنامج سطح المكتب بس.</div>'; document.getElementById('netSave').style.display = 'none'; return; }
                const n = await api.getNetwork();
                const sync = () => {
                    const m = document.querySelector('[name="netMode"]:checked')?.value;
                    document.getElementById('netServerWrap').style.display = m === 'client' ? '' : 'none';
                    document.getElementById('netThisBox').style.display = m === 'server' ? '' : 'none';
                };
                document.querySelector(`[name="netMode"][value="${n.mode}"]`).checked = true;
                document.getElementById('netServer').value = n.server || '';
                document.getElementById('netThisIps').textContent = n.ips.length ? n.ips.map(x => `${x.ip}:${n.port} (${x.wifi ? 'واي فاي' : 'كابل'})`).join('   ') : 'غير متصل بشبكة';
                document.querySelectorAll('[name="netMode"]').forEach(r => r.addEventListener('change', sync));
                sync();
                document.getElementById('netSave').addEventListener('click', async () => {
                    const mode = document.querySelector('[name="netMode"]:checked').value, server = document.getElementById('netServer').value.trim();
                    const ok = await Swal.fire({ icon: 'question', title: 'إعادة تشغيل البرنامج', text: mode === 'client' ? 'الجهاز ده هيشتغل على داتا الجهاز الرئيسي، وداتاه المحلية هتفضل محفوظة زي ما هي. متابعة؟' : 'البرنامج هيتقفل ويفتح تاني بالوضع الجديد. متابعة؟', showCancelButton: true, confirmButtonText: 'متابعة', cancelButtonText: 'إلغاء', confirmButtonColor: '#119744' });
                    if (!ok.isConfirmed) return;
                    const r = await api.setNetwork({ mode, server });
                    const msg = document.getElementById('netMsg');
                    msg.className = 'small fw-bold mt-2 ' + (r.ok ? 'text-success' : 'text-danger');
                    msg.textContent = r.ok ? 'جاري إعادة التشغيل...' : r.message;
                });
            })();

            async function loadUpdateInfo() {
                const res = await fetch('/api/system/update/info', { headers: { Accept: 'application/json' } });
                const d = await res.json().catch(() => ({}));
                if (!d.ok) return setUpd(d.message || 'تعذر قراءة رقم الإصدار.', 'text-danger');
                document.getElementById('updCurrent').textContent = d.version;
                document.getElementById('updDate').textContent = d.released_at || '-';
                document.getElementById('updBackups').textContent = d.backups.length ? `آخر نسخ احتياطية قبل التحديث: ${d.backups.join(' ، ')}` : '';
                const info = await window.electronAPI?.getAppInfo?.();
                if (info) document.getElementById('updShell').textContent = `برنامج سطح المكتب: ${info.shellVersion}`;
                showLatest(info && info.shellVersion);
            }
            // آخر إصدار من سيرفر NextStore: كارت فيه الجديد وزرار تحميل وتثبيت (تحميل كامل الأول، وبعدين نسخة احتياطية، وبعدين تثبيت)
            // ===== إعدادات عامة: المجموعات والتفاصيل =====
            const GS_HELP = {
                sale_credit_default: { t: 'البيع للعميل آجل افتراضياً',
                    what: 'أول ما تختار عميل في شاشة البيع، الفاتورة بتتحوّل لوحدها "آجل" على حسابه وتظهر شارة حمرا "آجل". من غير عميل الفاتورة بتفضل نقدي زي ما هي.',
                    ex: 'تاجر جملة بيبيع لعم حسن بالحساب: يختار حسن (F2) ويضرب الأصناف ويحفظ، والفاتورة تتضاف على رصيده من غير ما يغيّر الدفع كل مرة. لو حسن دفع كاش النهارده، غيّرها لنقدي من F12.',
                    warn: 'الكاشير اللي مالوش صلاحية "البيع آجل" هيطلب باسورد المدير. اتأكد إنك اخترت العميل الصح قبل الحفظ لأن المبلغ بيتضاف على حسابه.' },
                customer_prices_enabled: { t: 'سعر خاص لكل عميل',
                    what: 'لما تعدّل سعر صنف في البيع لعميل مسجّل، البرنامج يسألك: "للفاتورة دي بس" (Enter) ولا "سعر دايم للعميل". الدايم بيطلع للعميل ده لوحده كل مرة، والعملاء التانيين بياخدوا السعر العادي. القطعة والعلبة كل واحدة ليها سعرها لوحدها.',
                    ex: 'الفلفل بـ 500 للكل، وأحمد بتبيعه له بـ 480: عدّل السعر لـ 480 واختار "سعر دايم لأحمد". المرة الجاية أحمد يطلع له 480 ومحمد 500. لو اشتريت الفلفل وسعر البيع بقى 520 (زيادة 4%)، أحمد يبقى 499.20 لوحده بنفس النسبة.',
                    warn: 'حفظ السعر الدايم محتاج صلاحية تعديل السعر أو باسورد المدير. لو التكلفة زادت وسعر عميل بقى أقل منها، هيظهر "أقل من التكلفة" بالأحمر على السطر في البيع، وتحذير بعد حفظ فاتورة المشتريات بأسماء العملاء. لو فيه عرض على الصنف، العميل ياخد الأرخص.' },
                party_link_enabled: { t: 'حساب موحّد للعميل والمورد',
                    what: 'لو فيه حد بتبيع له وبتشتري منه (عميل ومورد في نفس الوقت)، بتربط حسابه كعميل بحسابه كمورد فيبقى ليه رصيد واحد صافي وكشف حساب واحد. في إضافة عميل أو مورد هيظهر خيار "عميل ومورد (حساب واحد)" يسجّله في الاتنين مرة واحدة. الحسابين بيفضلوا زي ما هم (الفواتير والتقارير ما بتتغيرش) والصافي بيتحسب منهم.',
                    ex: 'اشتريت من أحمد آجل بـ 1000 ← ليه عندك 1000. بعت له آجل بـ 500 ← الصافي: ليه عندك 500 بس. لو اتفقتوا تقفلوا الحساب على كده، زرار "مقاصة" بيسجّل سند واحد يخصم 500 من الحسابين.',
                    warn: 'الربط وفكه والمقاصة للمدير بس وكل واحدة بتتسجل وبتطلّع تنبيه. العميل يتربط بمورد واحد بس، والمورد النقدي ما يتربطش. لو قفلت الميزة الربط بيفضل محفوظ ويرجع لو فعّلتها تاني.' },
                cart_delete_mode: { t: 'حذف صنف من الفاتورة المفتوحة',
                    what: 'بيحدد الكاشير اللي مالوش صلاحية الحذف يعمل إيه لما يشيل صنف من فاتورة لسه ما اتحفظتش: يطلب باسورد المدير، ولا يحذف عادي والبرنامج يسجّل كل حاجة للمراجعة.',
                    ex: 'في وضع "يتسجل للمراجعة": الكاشير ضرب 3 أصناف وشال واحد قبل الحفظ ← الفاتورة تظهر للمدير في التنبيهات الأمنية ← مراجعة فواتير الكاشير بوقت كل إضافة وحذف.',
                    warn: 'وضع المراجعة أسرع للكاشير لكن محتاج المدير يراجع بنفسه. الحالات المشبوهة (حذف 3 أصناف أو نص قيمة الفاتورة أو مسح كامل) بتطلّع تنبيه للمدير على طول.' },
            };
            const gsOverlay = document.getElementById('gsOverlay');
            const gsCount = () => document.querySelectorAll('[data-gs-count]').forEach(el => {
                const g = document.getElementById(el.dataset.gsCount), checks = g.querySelectorAll('input[type=checkbox]'), on = [...checks].filter(c => c.checked).length;
                el.textContent = checks.length ? (on ? `${on} من ${checks.length} شغّال` : 'مقفول') : '';
            });
            function gsOpen(id) {
                document.querySelectorAll('.gs-group').forEach(g => g.hidden = g.id !== id);
                document.getElementById('gsTitle').textContent = document.getElementById(id).dataset.title;
                gsOverlay.hidden = false;
                document.querySelector(`#${id} input, #${id} select`)?.focus();
            }
            const gsClose = () => { gsOverlay.hidden = true; gsCount(); };
            document.querySelectorAll('[data-gs]').forEach(b => b.onclick = () => gsOpen(b.dataset.gs));
            document.getElementById('gsClose').onclick = gsClose;
            gsOverlay.addEventListener('click', e => { if (e.target === gsOverlay) gsClose(); });
            window.addEventListener('keydown', e => { if (e.key === 'Escape' && !gsOverlay.hidden && !document.querySelector('.swal2-container')) { e.preventDefault(); e.stopImmediatePropagation(); gsClose(); } }, true);
            gsOverlay.addEventListener('change', gsCount);
            document.querySelectorAll('.gs-help[data-help]').forEach(b => b.onclick = () => { // لينك "الربط" نفس الشكل من غير تفاصيل
                const h = GS_HELP[b.dataset.help];
                Swal.fire({ title: h.t, confirmButtonText: 'فهمت', confirmButtonColor: '#119744', width: 560,
                    html: `<div class="gs-doc"><h6>بيعمل إيه؟</h6><div>${h.what}</div><h6>مثال عملي</h6><div class="ex">${h.ex}</div><h6>خلي بالك</h6><div class="wr">${h.warn}</div></div>` });
            });
            setTimeout(gsCount, 800); // بعد ما الإعدادات تتملى
            // تفعيل الحساب الموحّد ← سؤال: فيه ناس متسجلين عميل ومورد؟ أيوه ← شاشة الربط
            document.getElementById('gsPartyLink').addEventListener('change', async function () {
                if (!this.checked) return;
                const r = await Swal.fire({ title: 'حساب موحّد للعميل والمورد', html: 'عندك حد متسجل <b>عميل</b> ومتسجل كمان <b>مورد</b> وهما نفس الشخص؟', showDenyButton: true,
                    confirmButtonText: 'أيوه، اربطهم دلوقتي', denyButtonText: 'لأ، مفيش', confirmButtonColor: '#119744', denyButtonColor: '#64748b' });
                if (r.isConfirmed) setTimeout(() => { location.href = '/customers/links'; }, 1500); // بعد ما التفعيل يتحفظ
                else Swal.fire({ icon: 'success', title: 'اتفعّلت', text: 'خيار "عميل ومورد (حساب واحد)" هيظهر في إضافة العملاء والموردين. ولو افتكرت حد بعدين: زرار "الربط" جنب الخيار.', timer: 3500, showConfirmButton: false });
            });

            async function showLatest(device) {
                const box = document.getElementById('updCard');
                box.innerHTML = '<div class="text-muted fw-bold"><i class="fas fa-spinner fa-spin"></i> بيدور على تحديثات...</div>';
                // السؤال بيحصل في الخلفية على الجهاز (pending)، فبنسأل تاني كل ثانية ونص لحد ما نتيجة أحدث من دلوقتي توصل (20 ثانية بالكتير)
                const q = fresh => fetch('/api/system/update/check?' + (fresh ? 'fresh=1&' : '') + (device ? 'device=' + encodeURIComponent(device) : ''), { headers: { Accept: 'application/json' } }).then(r => r.json()).catch(() => ({}));
                const t0 = Math.floor(Date.now() / 1000) - 2;
                let d = await q(true);
                for (let i = 0; i < 13 && d.pending && !(d.checkedAt >= t0); i++) { await new Promise(r => setTimeout(r, 1500)); d = await q(false); }
                if (!d.ok && !d.reachable) return box.innerHTML = `<div class="text-danger fw-bold">${escapeHtmlSafe(d.message || 'تعذر الوصول لسيرفر التحديثات.')}</div>`;
                if (!d.newer) return box.innerHTML = `<div class="p-3 rounded fw-bold" style="background:#f0faf4;border:1px solid #bfe5cd;color:#0d7a36"><i class="fas fa-circle-check me-1"></i> البرنامج على آخر نسخة (${escapeHtmlSafe(d.current)})</div>`;
                const L = d.latest, notes = String(L.notes || '').split(/\n+/).map(s => s.replace(/^[-•*]\s*/, '').trim()).filter(Boolean);
                box.innerHTML = `<div class="p-3 rounded" style="border:2px solid #119744;background:#fff">
                    <div class="d-flex align-items-center gap-2 mb-2"><span class="badge" style="background:#119744;font-size:13px">جديد</span><b class="fs-5">نسخة <span class="en-digit">${escapeHtmlSafe(L.version)}</span></b>
                        <small class="text-muted ms-auto en-digit">${escapeHtmlSafe(L.date || '')} · ${L.size ? (L.size / 1048576).toFixed(0) + ' MB' : ''}</small></div>
                    ${notes.length ? `<ul class="fw-bold mb-3" style="color:#334155">${notes.slice(0, 12).map(n => `<li>${escapeHtmlSafe(n)}</li>`).join('')}</ul>` : ''}
                    <div class="progress mb-2 d-none" id="updBar" style="height:22px"><div class="progress-bar bg-success fw-bold" style="width:0%">0%</div></div>
                    <button type="button" class="btn btn-success fw-bold px-4" id="btnInstallUpd"><i class="fas fa-download me-1"></i> ${window.electronAPI?.updateDownload ? 'تحميل وتثبيت' : 'تحميل الملف'}</button>
                    <small class="d-block text-muted fw-bold mt-2">التحديث بيتحمّل كامل الأول، ولو النت فصل البرنامج بيفضل زي ما هو. حدّث الجهاز الرئيسي الأول وبعده أجهزة الكاشير.</small></div>`;
                document.getElementById('btnInstallUpd').onclick = () => installUpdate(L);
            }
            const escapeHtmlSafe = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            async function installUpdate(L) {
                const api = window.electronAPI;
                if (!api?.updateDownload) return void (location.href = L.url); // متصفح: تحميل الملف بس
                if (!navigator.onLine) return Swal.fire('مفيش إنترنت', 'التحديث محتاج إنترنت عشان يتحمّل.', 'warning');
                const btn = document.getElementById('btnInstallUpd'), bar = document.getElementById('updBar'), fill = bar.firstElementChild;
                btn.disabled = true; bar.classList.remove('d-none');
                const off = api.onUpdateProgress(p => { const pc = p.total ? Math.min(100, Math.round(p.got * 100 / p.total)) : 0; fill.style.width = pc + '%'; fill.textContent = `${pc}%  (${(p.got / 1048576).toFixed(0)} / ${(p.total / 1048576).toFixed(0)} MB)`; });
                setUpd('بيتحمّل التحديث... تقدر تكمّل شغلك بس سيب الصفحة دي مفتوحة.', 'text-primary');
                const r = await api.updateDownload({ url: L.url, sha256: L.sha256, version: L.version, size: L.size });
                off && off();
                if (!r.ok) { btn.disabled = false; return setUpd(r.message, 'text-danger'); }
                setUpd('اتحمّل كامل واتأكدنا إنه سليم ✔', 'text-success');
                const ok = await Swal.fire({ icon: 'question', title: `تثبيت نسخة ${L.version}؟`, html: '<div style="text-align:right;line-height:2">التحديث بياخد حوالي <b>3 لـ 4 دقايق</b>، وفيهم:<br>• البرنامج هيقفل على الجهاز ده <b>والأجهزة التابعة كمان</b>، ومش هتقدر تبيع<br>• هناخد <b>نسخة احتياطية</b> الأول، وبعدين يرجع يفتح لوحده<br><b style="color:#b45309">اختار وقت مفيش فيه زباين، واتأكد إن مفيش فاتورة مفتوحة على أي جهاز.</b><br><small class="text-muted">لو اخترت "بعدين" الملف بيفضل متحمّل، وتثبّته في أي وقت من هنا من غير تحميل تاني.</small></div>', showCancelButton: true, confirmButtonText: 'تثبيت الآن', cancelButtonText: 'بعدين', confirmButtonColor: '#119744' });
                if (!ok.isConfirmed) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-rotate me-1"></i> تثبيت النسخة (متحمّلة)'; return; }
                const wait = (t, sub) => Swal.fire({ title: t, html: sub, allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false, didOpen: () => Swal.showLoading() });
                wait('بياخد نسخة احتياطية...', 'ثواني وبيبدأ التثبيت، ما تقفلش البرنامج.');
                const b = await fetch('/api/system/update/backup', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' } }).then(x => x.json()).catch(() => ({}));
                const fail = t => { btn.disabled = false; setUpd(t, 'text-danger'); Swal.fire({ icon: 'error', title: 'التحديث وقف', text: t, confirmButtonText: 'تمام' }); };
                if (!b.ok) return fail(b.message || 'تعذر أخذ نسخة احتياطية، التحديث اتلغى.');
                wait(`بيبدأ تثبيت نسخة ${escapeHtmlSafe(L.version)}`, 'البرنامج هيقفل دلوقتي، وهتظهر لك نافذة <b>"جاري تحديث NextStore"</b> لحد ما يخلص ويفتح لوحده.');
                const i = await api.updateInstall(r.file, L.version);
                if (!i.ok) fail(i.message);
            }
            document.querySelectorAll('[data-upd]').forEach(btn => btn.addEventListener('click', async () => {
                const online = btn.dataset.upd === 'online';
                const body = online ? JSON.stringify({ url: document.getElementById('updUrl').value.trim() }) : new FormData();
                if (!online) {
                    const file = document.getElementById('updFile').files[0];
                    if (!file) return setUpd('اختار ملف التحديث (.zip) الأول.', 'text-danger');
                    body.append('update_file', file);
                }
                const ok = await Swal.fire({ icon: 'question', title: 'تأكيد تحديث النظام', text: 'هيتم أخذ نسخة احتياطية ثم تحديث البرنامج. متابعة؟', showCancelButton: true, confirmButtonText: 'تحديث الآن', cancelButtonText: 'إلغاء', confirmButtonColor: '#119744' });
                if (!ok.isConfirmed) return;
                document.querySelectorAll('[data-upd]').forEach(b => b.disabled = true);
                setUpd('جاري أخذ نسخة احتياطية وتحديث النظام... لا تقفل البرنامج.', 'text-primary');
                try {
                    const res = await fetch(`/api/system/update/${online ? 'online' : 'upload'}`, {
                        method: 'POST', body,
                        headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json', ...(online ? { 'Content-Type': 'application/json' } : {}) },
                    });
                    const d = await res.json().catch(() => ({}));
                    if (!res.ok || !d.ok) throw new Error(d.message || 'فشل التحديث.');
                    setUpd(`${d.message} (${d.files} ملف، النسخة الاحتياطية: ${d.backup})`, 'text-success');
                    await Swal.fire({ icon: 'success', title: 'تم التحديث', text: d.message, confirmButtonText: 'إعادة تحميل', confirmButtonColor: '#119744' });
                    location.reload();
                } catch (e) {
                    setUpd(e.message, 'text-danger');
                } finally {
                    document.querySelectorAll('[data-upd]').forEach(b => b.disabled = false);
                }
            }));
            loadUpdateInfo();
        });
    </script>
    <script src="/js/nextstore-nav.js"></script>
    <script src="/js/nextstore-alerts.js"></script>
    <script src="/js/nextstore-whatsapp.js"></script>
</body>
</html>
