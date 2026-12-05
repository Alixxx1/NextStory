<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'برنامج إدارة الطلبات - النافذة الرئيسية | NextStore POS')</title>

    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="/css/nextstore-pass.css">
    <script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>

    <style>
        :root {
            --ns-green: #119744;
            --ns-navy: #17283d;
            --ns-gold: #f59e0b;
        }

        body {
            background-color: #e9edf2;
            font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            user-select: none;
        }

        /* 1. المنيو العلوي */
        .top-menubar {
            position: relative;
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 5px 12px;
            background: linear-gradient(115deg, #17283d 0%, #223d59 58%, #1c344c 100%);
            border-bottom: 3px solid #22b573;
            box-shadow: 0 4px 14px rgba(20, 39, 59, .18);
            z-index: 1050;
            flex-shrink: 0;
        }
        .saas-brand {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            margin-left: 8px;
            padding: 3px 12px 3px 14px;
            border-left: 1px solid rgba(255, 255, 255, .2);
            color: #fff;
            font-size: 20px;
            font-weight: 900;
            direction: ltr;
            text-decoration: none;
        }
        .saas-brand::before { content: ""; width: 30px; height: 30px; margin-right: 8px; border-radius: 8px; background: url(/brand/logo-64.png) center / cover; flex: none; }
        .saas-brand span { color: #ffc857; }

        .nav-item-wrapper { position: relative; flex: 0 0 auto; }
        .nav-item-wrapper::after { position: absolute; top: 100%; right: 0; left: 0; height: 10px; content: ""; }
        .nav-item-title {
            display: flex;
            align-items: center;
            gap: 6px;
            min-height: 36px;
            padding: 6px 10px;
            border: 1px solid transparent;
            border-radius: 8px;
            color: #e5edf5;
            cursor: pointer;
            font-size: 13px;
            font-weight: 800;
            white-space: nowrap;
            transition: all .18s ease;
            text-decoration: none;
        }
        .nav-item-title i { color: var(--nav-accent, #57d6a0); font-size: 14px; }
        .nav-item-title::after {
            content: "\f107";
            margin-right: 2px;
            color: #aebdcb;
            font-family: "Font Awesome 6 Free";
            font-size: 10px;
            font-weight: 900;
        }

        .nav-item-title.nav-direct { text-decoration: none; }
        .nav-item-title.nav-direct::after { display: none; }
        .nav-item-wrapper:nth-of-type(10) { --nav-accent: #94a3b8; --nav-tint: rgba(148, 163, 184, .15); }
        .nav-item-wrapper:nth-of-type(1) { --nav-accent: #4ade80; --nav-tint: rgba(74, 222, 128, .14); }
        .nav-item-wrapper:nth-of-type(2) { --nav-accent: #55c8fa; --nav-tint: rgba(54, 169, 226, .14); }
        .nav-item-wrapper:nth-of-type(3) { --nav-accent: #ffbd59; --nav-tint: rgba(255, 189, 89, .14); }
        .nav-item-wrapper:nth-of-type(4) { --nav-accent: #a99bff; --nav-tint: rgba(169, 155, 255, .15); }
        .nav-item-wrapper:nth-of-type(5) { --nav-accent: #54d6a0; --nav-tint: rgba(84, 214, 160, .15); }
        .nav-item-wrapper:nth-of-type(6) { --nav-accent: #ff8f9c; --nav-tint: rgba(255, 143, 156, .15); }
        .nav-item-wrapper:nth-of-type(7) { --nav-accent: #38bdf8; --nav-tint: rgba(56, 189, 248, .15); }
        .nav-item-wrapper:nth-of-type(8) { --nav-accent: #f472b6; --nav-tint: rgba(244, 114, 182, .15); }
        .nav-item-wrapper:nth-of-type(9) { --nav-accent: #ffc857; --nav-tint: rgba(255, 200, 87, .15); }

        .nav-item-wrapper:hover .nav-item-title {
            border-color: rgba(255, 255, 255, .14);
            background: var(--nav-tint, rgba(255, 255, 255, .1));
            color: #fff;
        }

        .web-sync-pill-btn {
            margin-right: auto;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: linear-gradient(135deg, rgba(14, 165, 233, 0.25), rgba(17, 151, 68, 0.28));
            border: 1px solid rgba(56, 189, 248, 0.5);
            color: #f8fafc;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
        }
        /* المنيو يفضل جوه الشاشة: ضغط تدريجي بدل ما يخرج بره */
        .top-menubar { max-width: 100vw; overflow-x: clip; }
        .nav-item-title { padding: 6px clamp(5px, .7vw, 10px); font-size: clamp(11.5px, .95vw, 13px); }
        @media (max-width: 1800px) { .web-sync-pill-btn span { display: none; } .web-sync-pill-btn { padding: 6px 10px; } }
        @media (max-width: 1700px) { .top-menubar { gap: 0; padding-inline: 6px; } .nav-item-title { padding-inline: 5px; gap: 3px; } .nav-item-title::after { display: none; } } @media (max-width: 1700px) { .nav-item-title i:not(.fa-chevron-down) { display: none; } .saas-brand { font-size: 17px; padding-inline: 8px; } }
        .cloud-pill { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; flex: none; background: transparent; border: 1px solid rgba(148, 163, 184, .45); color: #94a3b8; padding: 5px 12px; border-radius: 999px; font: 800 12px Arial, sans-serif; cursor: pointer; margin-inline-start: 6px; }
        .cloud-pill.on { border-color: rgba(212, 160, 23, .7); color: #f5c518; }
        .cloud-pill:not(.on) i { color: #64748b; }
        .soon-badge {
            background: #f59e0b;
            color: #0f172a;
            font-size: 10px;
            font-weight: 900;
            padding: 1px 6px;
            border-radius: 999px;
        }

        .custom-dropdown-menu {
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            min-width: 265px;
            margin: 0;
            padding: 8px;
            list-style: none;
            border: 1px solid #e2e8ef;
            border-top: 3px solid var(--nav-accent, #22b573);
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 16px 38px rgba(21, 39, 58, .22);
            font-size: 13.5px;
            font-weight: 700;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transform: translateY(8px);
            transition: all .16s ease;
            z-index: 1100;
        }
        .nav-item-wrapper:hover .custom-dropdown-menu,
        .nav-item-wrapper:focus-within .custom-dropdown-menu {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            transform: translateY(0);
        }
        /* قايمة واحدة بس في المرة: لو الماوس على قايمة تانية، اللي واخدة الفوكس من ضغطة قبل كده تستخبى */
        .top-menubar:hover .nav-item-wrapper:focus-within:not(:hover) .custom-dropdown-menu { opacity: 0; visibility: hidden; pointer-events: none; transform: translateY(8px); }
        .custom-dropdown-item {
            display: flex;
            align-items: center;
            min-height: 38px;
            padding: 7px 11px;
            border-radius: 8px;
            color: #34465a;
            text-decoration: none;
            transition: all .15s ease;
        }
        .custom-dropdown-item:hover {
            background-color: #f0f8f5;
            color: #117a41;
            padding-right: 15px;
        }
        .custom-dropdown-item i:not(.submenu-arrow) {
            width: 28px;
            color: var(--nav-accent, #119744);
            font-size: 15px;
            text-align: center;
        }
        .custom-dropdown-divider {
            height: 1px;
            margin: 5px 4px;
            background: #e2e8f0;
        }

        .has-submenu { position: relative; }
        .submenu-arrow { margin-right: auto; font-size: 11px !important; color: #94a3b8 !important; }
        .custom-submenu {
            position: absolute;
            top: -6px;
            right: calc(100% + 6px);
            min-width: 245px;
            margin: 0;
            padding: 8px;
            list-style: none;
            background: #ffffff;
            border: 1px solid #e2e8ef;
            border-top: 3px solid var(--nav-accent, #22b573);
            border-radius: 12px;
            box-shadow: -12px 16px 36px rgba(21, 39, 58, .22);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: all .16s ease;
            z-index: 1200;
        }
        /* للقوائم الفرعية الموجودة في قائمة الإدارة على اليسار حتى تفتح لليمين داخل الشاشة */
        .custom-dropdown-menu.align-left .custom-submenu {
            right: auto;
            left: calc(100% + 6px);
            box-shadow: 12px 16px 36px rgba(21, 39, 58, .22);
        }
        .has-submenu:hover > .custom-submenu,
        .has-submenu.submenu-open > .custom-submenu {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        /* 2. شريط الاختصارات السريعة المكبّر */
        .quick-toolbar {
            background: linear-gradient(180deg, #ffffff 0%, #eff3f8 100%);
            border-bottom: 2px solid #cbd5e1;
            padding: 6px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-shrink: 0;
        }

        .toolbar-icons-strip {
            display: flex;
            align-items: center;
            gap: 7px;
            flex-wrap: wrap;
        }

        .toolbar-icon-box {
            height: 40px;
            min-width: 44px;
            padding: 0 11px;
            border-radius: 8px;
            border: 1.5px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: 13px;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(15, 23, 42, 0.05);
            transition: all 0.14s ease;
        }
        .toolbar-icon-box i {
            font-size: 19px;
            transition: transform 0.14s ease;
        }
        .toolbar-icon-box:hover {
            border-color: #119744;
            background: #f0fdf4;
            color: #0f172a;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(17, 151, 68, 0.14);
        }
        .toolbar-icon-box:hover i {
            transform: scale(1.1);
        }

        .toolbar-icon-box.pos-sale-shortcut {
            background: linear-gradient(135deg, #16a34a, #119744);
            border-color: #0d7a36;
            color: #ffffff;
        }
        .toolbar-icon-box.pos-sale-shortcut i { color: #ffffff; }
        .toolbar-icon-box.pos-sale-shortcut:hover { background: #0d7a36; color: #fff; }

        .toolbar-icon-box.switch-user-shortcut {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1e40af;
        }
        .toolbar-icon-box.close-shift-shortcut {
            background: #fffbeb;
            border-color: #fcd34d;
            color: #92400e;
        }
        .toolbar-icon-box.expenses-shortcut {
            background: #fef2f2;
            border-color: #fca5a5;
            color: #b91c1c;
        }
        .toolbar-icon-box.safes-shortcut {
            background: #ecfdf5;
            border-color: #86efac;
            color: #065f46;
        }

        .shift-status-strip {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f8fafc;
            border: 1.5px solid #94a3b8;
            padding: 5px 14px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 800;
            color: #1e293b;
            white-space: nowrap;
        }
        .shift-status-strip .current-user-box {
            border: 1.5px solid #475569;
            background: #ffffff;
            padding: 2px 10px;
            border-radius: 4px;
            color: #0f172a;
        }

        /* 3. مساحة العمل */
        .workspace {
            flex-grow: 1;
            padding: 10px 14px;
            overflow-y: auto;
            background-color: #dce3ea;
        }

        /* كروت نافذة صلاحيات المدير (نسخ احتياطي / استعادة / تصفير النظام) */
        .mgr-power-card {
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
            padding: 16px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: all 0.16s ease;
        }
        .mgr-power-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
        }
        .mgr-power-card.backup-card { border-top: 4px solid #119744; }
        .mgr-power-card.restore-card { border-top: 4px solid #0284c7; }
        .mgr-power-card.reset-card { border-top: 4px solid #dc2626; background: #fffafa; }
    </style>
    <link rel="stylesheet" href="/css/nextstore-shell.css?v={{ @filemtime(public_path('css/nextstore-shell.css')) }}">
</head>
<body>

@php
    $defaultAllPerms = [
        'pos.sales', 'orders.archive', 'returns.log', 'pos.returns', 'purchases.manage',
        'inventory.items', 'inventory.categories', 'inventory.movement', 'inventory.stocktaking',
        'inventory.manufacturing', 'inventory.adjustments', 'inventory.orders',
        'suppliers.manage', 'customers.manage', 'expenses.manage',
        'reports.shift', 'reports.comprehensive', 'employees.manage',
        'admin.shifts', 'admin.login_log', 'admin.safes', 'settings.manage'
    ];

    $posSessionUser = session('pos_user', [
        'id'          => 4,
        'username'    => 'BranchAdmin',
        'full_name'   => 'مدير الفرع',
        'role'        => 'branch_admin',
        'role_label'  => 'مدير',
        'permissions' => $defaultAllPerms,
        'shift_no'    => null,
    ]);

    // جلب بيانات الوردية المفتوحة حالياً بأمان تام مهما اختلف اسم العمود في الجدول
    $activeShiftObj = null;
    if (\Illuminate\Support\Facades\Schema::hasTable('pos_shifts')) {
        $activeShiftObj = \Illuminate\Support\Facades\DB::table('pos_shifts')
            ->where('status', 'open')
            ->orderByDesc('id')
            ->first();
    }

    $activeShiftNumber = $activeShiftObj
        ? ($activeShiftObj->shift_no ?? $activeShiftObj->id)
        : ($posSessionUser['shift_no'] ?? '—');

    $activeShiftStartedBy = $activeShiftObj
        ? ($activeShiftObj->started_by_name ?? ($posSessionUser['full_name'] ?? 'مدير الفرع'))
        : ($posSessionUser['full_name'] ?? 'مدير الفرع');

    $rawStartTime = $activeShiftObj
        ? ($activeShiftObj->started_at ?? $activeShiftObj->opened_at ?? $activeShiftObj->created_at ?? null)
        : null;

    $activeShiftStartLabel = $rawStartTime
        ? \Carbon\Carbon::parse($rawStartTime)->format('Y/m/d - الساعة h:iA')
        : now()->format('Y/m/d - الساعة h:iA');
@endphp

    <!-- 1. شريط القوائم العلوي -->
    <div class="top-menubar">
        <a href="/pos/archive" class="saas-brand">{{ \App\Support\SystemSettings::get('shop_name', 'NextStore') }}</a>

        <!-- 1. المبيعات -->
        <div class="nav-item-wrapper">
            <div class="nav-item-title" tabindex="0">
                <i class="fas fa-cash-register"></i>المبيعات
            </div>
            <ul class="custom-dropdown-menu">
                <li><a class="custom-dropdown-item fw-bold text-success" href="/pos/sales" data-perm="pos.sales" data-perm-title="شاشة البيع"><i class="fas fa-desktop text-success"></i> شاشة البيع (F2)</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/orders/archive" data-perm="orders.archive" data-perm-title="سجل وأرشيف الطلبات"><i class="fas fa-list-alt text-primary"></i> أرشيف الطلبات</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/sales/offers" data-perm="inventory.items" data-perm-title="العروض والخصومات"><i class="fas fa-tags text-success"></i> العروض</a></li>
                <div class="custom-dropdown-divider"></div>
                <li><a class="custom-dropdown-item" href="/returns/log" data-perm="returns.log" data-perm-title="سجل المرتجعات"><i class="fas fa-clipboard-list"></i> سجل المرتجعات</a></li>
                <li><a class="custom-dropdown-item" href="#" id="open-sales-return" data-perm="pos.returns" data-perm-title="عمل مرتجع مبيعات"><i class="fas fa-undo"></i> مرتجع مبيعات</a></li>
            </ul>
        </div>

        <!-- 2. المشتريات -->
        <div class="nav-item-wrapper">
            <div class="nav-item-title" tabindex="0">
                <i class="fas fa-cart-shopping"></i>المشتريات
            </div>
            <ul class="custom-dropdown-menu">
                <li><a class="custom-dropdown-item" href="/purchases/create" data-perm="purchases.manage" data-perm-title="إضافة فاتورة مشتريات"><i class="fas fa-cart-plus"></i> إضافة فاتورة مشتريات</a></li>
                <li><a class="custom-dropdown-item" href="/purchases/invoices" data-perm="purchases.manage" data-perm-title="سجل فواتير المشتريات"><i class="fas fa-file-invoice"></i> سجل فواتير المشتريات</a></li>
                <div class="custom-dropdown-divider"></div>
                <li><a class="custom-dropdown-item" href="/returns/suppliers" data-perm="purchases.manage" data-perm-title="سجل مرتجعات الموردين"><i class="fas fa-clipboard-list"></i> سجل مرتجعات الموردين</a></li>
                <li><a class="custom-dropdown-item" href="/returns/suppliers/create" data-perm="purchases.manage" data-perm-title="عمل مرتجع مورد"><i class="fas fa-undo-alt"></i> عمل مرتجع مورد</a></li>
            </ul>
        </div>

        <!-- 3. مخزن (تم نقل الاستيراد لقسم الأدوات كما طلبت) -->
        <div class="nav-item-wrapper">
            <div class="nav-item-title" tabindex="0">
                <i class="fas fa-boxes-stacked"></i>مخزن
            </div>
            <ul class="custom-dropdown-menu">
                <li><a class="custom-dropdown-item" href="/inventory/items" data-perm="inventory.items" data-perm-title="أصناف المخزن"><i class="fas fa-boxes"></i> أصناف المخزن</a></li>
                <li><a class="custom-dropdown-item" href="/inventory/categories" data-perm="inventory.categories" data-perm-title="التصنيفات"><i class="fas fa-sitemap"></i> التصنيفات</a></li>
                <li><a class="custom-dropdown-item" href="/inventory/categories/assign" data-perm="inventory.categories" data-perm-title="توزيع الأصناف على التصنيفات"><i class="fas fa-right-left"></i> توزيع الأصناف على التصنيفات</a></li>
                <li><a class="custom-dropdown-item" href="/inventory/units" data-perm="inventory.categories" data-perm-title="وحدات القياس"><i class="fas fa-ruler-combined"></i> وحدات القياس</a></li>
                <div class="custom-dropdown-divider"></div>
                <li><a class="custom-dropdown-item" href="/inventory/movement" data-perm="inventory.movement" data-perm-title="حركة الأصناف"><i class="fas fa-border-all"></i> حركة الأصناف</a></li>
                <li><a class="custom-dropdown-item fw-bold text-success" href="/inventory/stocktaking" data-perm="inventory.stocktaking" data-perm-title="جرد الأصناف الفوري"><i class="fas fa-clipboard-check text-success"></i> جرد الأصناف الفوري</a></li>
                <div class="custom-dropdown-divider"></div>
                <li class="has-submenu">
                    <a class="custom-dropdown-item" href="/inventory/manufacturing" data-perm="inventory.manufacturing" data-perm-title="التصنيع والخلطات">
                        <i class="fas fa-industry"></i> التصنيع والخلطات
                        <i class="fas fa-caret-left submenu-arrow"></i>
                    </a>
                    <ul class="custom-submenu">
                        <li><a class="custom-dropdown-item" href="/inventory/manufacturing" data-perm="inventory.manufacturing"><i class="fas fa-flask"></i> تصنيع صنف جديد</a></li>
                        <li><a class="custom-dropdown-item" href="/inventory/manufacturing-log" data-perm="inventory.manufacturing"><i class="fas fa-boxes-packing"></i> سجل الأصناف المصنعة</a></li>
                    </ul>
                </li>
                <li class="has-submenu">
                    <a class="custom-dropdown-item" href="/inventory/adjustments" data-perm="inventory.adjustments" data-perm-title="تسوية الأرصدة">
                        <i class="fas fa-sliders"></i> تسوية الأرصدة
                        <i class="fas fa-caret-left submenu-arrow"></i>
                    </a>
                    <ul class="custom-submenu">
                        <li><a class="custom-dropdown-item" href="/inventory/adjustments" data-perm="inventory.adjustments"><i class="fas fa-sliders"></i> تسوية أرصدة</a></li>
                        <li><a class="custom-dropdown-item" href="/inventory/adjustments-log" data-perm="inventory.adjustments"><i class="fas fa-table-list"></i> سجل تسوية الأرصدة</a></li>
                        <li><a class="custom-dropdown-item" href="/inventory/adjustments-movement" data-perm="inventory.adjustments"><i class="fas fa-file-invoice"></i> حركة تسوية أرصدة الأصناف</a></li>
                    </ul>
                </li>
                <li class="has-submenu">
                    <a class="custom-dropdown-item" href="/inventory/orders?type=supply" data-perm="inventory.orders" data-perm-title="الأوامر المخزنية">
                        <i class="fas fa-folder-open"></i> أوامر مخزنية
                        <i class="fas fa-caret-left submenu-arrow"></i>
                    </a>
                    <ul class="custom-submenu">
                        <li><a class="custom-dropdown-item" href="/inventory/orders?type=supply" data-perm="inventory.orders"><i class="fas fa-arrow-down"></i> أمر توريد</a></li>
                        <li><a class="custom-dropdown-item" href="/inventory/orders?type=issue" data-perm="inventory.orders"><i class="fas fa-arrow-up"></i> أمر صرف</a></li>
                        <li><a class="custom-dropdown-item" href="/inventory/orders-log?tab=log" data-perm="inventory.orders"><i class="fas fa-clipboard-list"></i> سجل التوريد والصرف</a></li>
                    </ul>
                </li>
                <li class="has-submenu">
                    <a class="custom-dropdown-item" href="/inventory/permissions?type=supply" data-perm="inventory.orders" data-perm-title="الأذون الإدارية">
                        <i class="fas fa-file-export"></i> أذون إدارية
                        <i class="fas fa-caret-left submenu-arrow"></i>
                    </a>
                    <ul class="custom-submenu">
                        <li><a class="custom-dropdown-item" href="/inventory/permissions?type=supply" data-perm="inventory.orders"><i class="fas fa-file-circle-plus"></i> إذن توريد</a></li>
                        <li><a class="custom-dropdown-item" href="/inventory/permissions?type=issue" data-perm="inventory.orders"><i class="fas fa-file-circle-minus"></i> إذن صرف</a></li>
                        <li><a class="custom-dropdown-item" href="/inventory/permissions-log?tab=log" data-perm="inventory.orders"><i class="fas fa-folder-tree"></i> سجل أذون التوريد والصرف</a></li>
                    </ul>
                </li>
            </ul>
        </div>

        <!-- 4. الموردين والعملاء -->
        <div class="nav-item-wrapper">
            <div class="nav-item-title" tabindex="0">
                <i class="fas fa-users"></i>الموردين والعملاء
            </div>
            <ul class="custom-dropdown-menu">
                <li><a class="custom-dropdown-item fw-bold" href="/suppliers" data-perm="suppliers.manage" data-perm-title="قائمة الموردين"><i class="fas fa-user-tie text-primary"></i> قائمة الموردين</a></li>
                <li><a class="custom-dropdown-item" href="/suppliers/show" data-perm="suppliers.manage" data-perm-title="حساب المورد"><i class="fas fa-clipboard-list text-secondary"></i> حساب المورد</a></li>
                <li><a class="custom-dropdown-item" href="/suppliers/payments" data-perm="suppliers.manage" data-perm-title="تقرير دفعات الموردين"><i class="fas fa-hand-holding-usd text-success"></i> تقرير دفعات الموردين</a></li>
                <div class="custom-dropdown-divider"></div>
                <li><a class="custom-dropdown-item fw-bold" href="/customers" data-perm="customers.manage" data-perm-title="قائمة العملاء"><i class="fas fa-users text-info"></i> قائمة العملاء</a></li>
                <li><a class="custom-dropdown-item" href="/customers/show" data-perm="customers.manage" data-perm-title="حساب العميل"><i class="fas fa-address-book text-secondary"></i> حساب العميل</a></li>
                <li><a class="custom-dropdown-item" href="/customers/delivery-areas" data-perm="customers.manage" data-perm-title="مناطق التوصيل"><i class="fas fa-map-location-dot text-info"></i> مناطق التوصيل وأسعارها</a></li>
                <li><a class="custom-dropdown-item" href="/customers/payment" data-perm="customers.manage" data-perm-title="دفعة عميل"><i class="fas fa-money-check-alt text-success"></i> دفعة عميل</a></li>
                <li><a class="custom-dropdown-item" href="/customers/payments-report" data-perm="customers.manage" data-perm-title="تقرير دفعات العملاء"><i class="fas fa-hand-holding-usd text-success"></i> تقرير دفعات العملاء</a></li>
            </ul>
        </div>

        <!-- 5. مصروفات -->
        <div class="nav-item-wrapper">
            <div class="nav-item-title" tabindex="0">
                <i class="fas fa-money-bill-wave"></i>مصروفات
            </div>
            <ul class="custom-dropdown-menu">
                <li><a class="custom-dropdown-item" href="/expenses" data-perm="expenses.manage" data-perm-title="المصروفات"><i class="fas fa-plus-circle"></i> المصروفات</a></li>
                <li><a class="custom-dropdown-item" href="/expenses/reports" data-perm="expenses.manage" data-perm-title="تقارير المصروفات"><i class="fas fa-receipt"></i> تقارير المصروفات</a></li>
            </ul>
        </div>

        <!-- 6. تقارير العمل -->
        <div class="nav-item-wrapper">
            <div class="nav-item-title" tabindex="0">
                <i class="fas fa-chart-line"></i>تقارير العمل
            </div>
            <ul class="custom-dropdown-menu">
                <li><a class="custom-dropdown-item fw-bold" href="/reports/shift" data-perm="reports.shift" data-perm-title="ملخص الوردية"><i class="fas fa-clock text-primary"></i> ملخص الوردية</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/reports/cash-counts" data-perm="reports.shift" data-perm-title="عجز وزيادة الكاشير"><i class="fas fa-scale-balanced text-danger"></i> عجز وزيادة الكاشير</a></li>
                <li><a class="custom-dropdown-item" href="/reports/comprehensive?tab=profits" data-perm="reports.comprehensive" data-perm-title="تقرير الدخل"><i class="fas fa-sack-dollar text-success"></i> تقرير الدخل</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/reports/comprehensive?tab=sales" data-perm="reports.comprehensive" data-perm-title="التقرير الشامل"><i class="fas fa-chart-pie text-warning"></i> تقرير شامل (تلخيص)</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/reports/period" data-perm="reports.comprehensive" data-perm-title="تقرير الفترة"><i class="fas fa-scale-unbalanced text-success"></i> تقرير الفترة (كسبت ولا خسرت)</a></li>
                <li><a class="custom-dropdown-item" href="/reports/comprehensive?tab=customers" data-perm="reports.comprehensive" data-perm-title="ملخص الحسابات"><i class="fas fa-scale-balanced text-info"></i> ملخص الحسابات (الوضع الحالي)</a></li>
                <div class="custom-dropdown-divider"></div>
                <li><a class="custom-dropdown-item" href="/reports/comprehensive?tab=website" data-perm="reports.comprehensive" data-perm-title="تقارير الموقع أونلاين"><i class="fas fa-globe text-primary"></i> تقارير الموقع والأرباح أونلاين</a></li>
            </ul>
        </div>

        <!-- 7. شئون العاملين -->
        <div class="nav-item-wrapper">
            <div class="nav-item-title" tabindex="0">
                <i class="fas fa-user-shield"></i>شئون العاملين
            </div>
            <ul class="custom-dropdown-menu">
                <li><a class="custom-dropdown-item fw-bold text-success" href="/employees/create" data-perm="employees.manage" data-perm-title="إضافة موظفين"><i class="fas fa-user-plus text-success"></i> إضافة موظفين</a></li>
                <div class="custom-dropdown-divider"></div>
                <li class="has-submenu">
                    <a class="custom-dropdown-item" href="/employees/log?tab=active" data-perm="employees.manage" data-perm-title="سجل الموظفين">
                        <i class="fas fa-id-card"></i> سجل الموظفين وفصلهم
                        <i class="fas fa-caret-left submenu-arrow"></i>
                    </a>
                    <ul class="custom-submenu">
                        <li><a class="custom-dropdown-item" href="/employees/log?tab=active" data-perm="employees.manage"><i class="fas fa-users-gear text-primary"></i> سجل الموظفين (الحاليين)</a></li>
                        <li><a class="custom-dropdown-item" href="/employees/log?tab=terminated" data-perm="employees.manage"><i class="fas fa-user-slash text-danger"></i> فصل الموظفين (المفصولين)</a></li>
                    </ul>
                </li>
            </ul>
        </div>

        <!-- 8. أدوات (تضم الآن الثلاث استيرادات: المخزون، العملاء، الموردين) -->
        <div class="nav-item-wrapper">
            <div class="nav-item-title" tabindex="0">
                <i class="fas fa-toolbox"></i>أدوات
            </div>
            <ul class="custom-dropdown-menu">
                <li><a class="custom-dropdown-item" href="/tools/barcode-print"><i class="fas fa-barcode"></i> طباعة باركود</a></li>
                <li><a class="custom-dropdown-item" href="/tools/scale-barcode-print"><i class="fas fa-weight-scale"></i> طباعة باركود الموازين</a></li>
                <div class="custom-dropdown-divider"></div>
                <li><a class="custom-dropdown-item fw-bold text-success" href="/tools/stocktaking" data-perm="inventory.stocktaking" data-perm-title="جرد الأصناف"><i class="fas fa-clipboard-check text-success"></i> جرد الأصناف</a></li>
                <div class="custom-dropdown-divider"></div>
                <li><a class="custom-dropdown-item fw-bold text-primary" href="/tools/import-items" data-perm="inventory.items" data-perm-title="استيراد المخزون من إكسيل"><i class="fas fa-boxes-stacked text-success"></i> استيراد المخزون (Excel)</a></li>
                <li><a class="custom-dropdown-item fw-bold text-info" href="/tools/import-customers" data-perm="customers.manage" data-perm-title="استيراد العملاء من إكسيل"><i class="fas fa-users text-info"></i> استيراد العملاء (Excel)</a></li>
                <li><a class="custom-dropdown-item fw-bold text-warning" href="/tools/import-suppliers" data-perm="suppliers.manage" data-perm-title="استيراد الموردين من إكسيل"><i class="fas fa-truck text-warning"></i> استيراد الموردين (Excel)</a></li>
            </ul>
        </div>

        <!-- 9. الإدارة والإعدادات (تضم قسم "صلاحيات المدير" للنسخ الاحتياطي والاستعادة وتصفير النظام) -->
        <div class="nav-item-wrapper">
            <div class="nav-item-title" tabindex="0">
                <i class="fas fa-gears"></i>الإدارة
            </div>
            <ul class="custom-dropdown-menu align-left" style="left: 0; right: auto;">
                <li><a class="custom-dropdown-item fw-bold" href="/admin/users" data-require-manager="1" data-perm-title="إدارة المستخدمين والصلاحيات"><i class="fas fa-user-gear text-primary"></i> المستخدمين</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/admin/shifts-log" data-perm="admin.shifts" data-perm-title="سجل الورديات"><i class="fas fa-business-time text-warning"></i> سجل الورديات</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/admin/security-alerts"><i class="fas fa-shield-halved text-danger"></i> التنبيهات الأمنية</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/license/status"><i class="fas fa-key"></i> الاشتراك والتفعيل</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/admin/remote-vouchers"><i class="fas fa-mobile-screen"></i> عمليات الموقع</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/admin/login-log" data-perm="admin.login_log" data-perm-title="سجل دخول المستخدمين"><i class="fas fa-clock-rotate-left text-info"></i> سجل دخول المستخدمين</a></li>
                <div class="custom-dropdown-divider"></div>
                <li><a class="custom-dropdown-item fw-bold" href="/admin/safes" data-perm="admin.safes" data-perm-title="إدارة الخزائن"><i class="fas fa-vault text-success"></i> إدارة الخزائن</a></li>
                <li><a class="custom-dropdown-item fw-bold" href="/admin/riders" data-perm="delivery.riders" data-perm-title="الطيارين وتسليمات التوصيل"><i class="fas fa-motorcycle text-success"></i> الطيارين</a></li>
                <li><a class="custom-dropdown-item" href="/customers/delivery-areas" data-perm="customers.manage" data-perm-title="تحرير مناطق التوصيل"><i class="fas fa-map-location-dot text-info"></i> تحرير مناطق التوصيل</a></li>
                <div class="custom-dropdown-divider"></div>

                <!-- قسم صلاحيات المدير (نسخة احتياطية / استيراد نسخة احتياطية / تصفير النظام) -->
                <li class="has-submenu">
                    <a class="custom-dropdown-item fw-bold text-danger" href="#" id="trigger-manager-powers-menu">
                        <i class="fas fa-user-shield text-danger"></i> صلاحيات المدير
                        <i class="fas fa-caret-right submenu-arrow"></i>
                    </a>
                    <ul class="custom-submenu">
                        <li>
                            <a class="custom-dropdown-item fw-bold text-success" href="/admin/backup/download" data-require-manager="1" data-perm-title="عمل وتحميل نسخة احتياطية للداتابيز" data-ui-action="backup_download">
                                <i class="fas fa-download text-success"></i> عمل نسخة احتياطية للداتابيز
                            </a>
                        </li>
                        <li>
                            <a class="custom-dropdown-item fw-bold text-primary" href="/admin/backup/restore" data-require-manager="1" data-perm-title="استيراد واستعادة نسخة احتياطية" data-ui-action="backup_restore">
                                <i class="fas fa-upload text-primary"></i> استيراد النسخة الاحتياطية
                            </a>
                        </li>
                        <div class="custom-dropdown-divider"></div>
                        <li>
                            <a class="custom-dropdown-item fw-bold text-danger" href="/admin/system/factory-reset" data-require-manager="1" data-perm-title="تصفير النظام بالكامل (إرجاع الأرصدة والحركات أصفار)" data-ui-action="system_zero_reset">
                                <i class="fas fa-eraser text-danger"></i> تصفير النظام (Zero Reset)
                            </a>
                        </li>
                    </ul>
                </li>

            </ul>
        </div>

        <div class="nav-item-wrapper">
            <a class="nav-item-title nav-direct" href="/settings" data-perm="settings.manage" data-perm-title="الإعدادات العامة"><i class="fas fa-sliders-h"></i>الإعدادات</a>
        </div>

        <a href="/site" class="site-pill" data-perm="pos.sales" data-perm-title="الموقع" title="طلبات الموقع وإعداداته"><i class="fas fa-globe"></i><span>الموقع</span><b data-site-count hidden></b></a>
        @php $cloudPro = \App\Support\CloudSync::enabled(); @endphp
        <button type="button" class="cloud-pill {{ $cloudPro ? 'on' : '' }}" data-bs-toggle="modal" data-bs-target="#cloudProModal" title="{{ $cloudPro ? 'Cloud Pro مفعّل' : 'Cloud Pro مش مفعّل' }}">
            <i class="fas fa-star"></i><span>Cloud Pro</span>
        </button>
        <button type="button" class="cloud-pill" onclick="NSAbout.open()" title="حول NextStore والدعم الفني"><i class="fas fa-circle-info"></i><span>حول</span></button>
    </div>

    <!-- 2. شريط الأدوات السريع المكبّر -->
    <div class="quick-toolbar">
        <div class="toolbar-icons-strip">
            <!-- 1. شاشة البيع (F2) -->
            <a href="/pos/sales" class="toolbar-icon-box pos-sale-shortcut" title="فتح شاشة البيع الفوري (F2)">
                <i class="fa-solid fa-cash-register"></i>
                <span>شاشة البيع (F2)</span>
            </a>

            <!-- 2. تبديل المستخدم / الكاشير -->
            <a href="/logout" class="toolbar-icon-box switch-user-shortcut" title="تبديل المستخدم / تغيير الكاشير">
                <i class="fa-solid fa-user-check"></i>
                <i class="fa-solid fa-arrows-rotate" style="font-size: 13px;"></i>
                <span>تبديل الكاشير</span>
            </a>

            <!-- 3. تقفيل / إنهاء الوردية -->
            <button type="button" class="toolbar-icon-box close-shift-shortcut" id="btn-open-close-shift-modal" title="إنهاء وتقفيل الوردية الحالية وتسليم الدرج">
                <i class="fa-solid fa-user-lock"></i>
                <i class="fa-solid fa-key" style="font-size: 14px; color:#d97706;"></i>
                <span>تقفيل الوردية</span>
            </button>

            <!-- 4. المصروفات -->
            <a href="/expenses" class="toolbar-icon-box expenses-shortcut" data-perm="expenses.manage" data-perm-title="المصروفات" title="تسجيل ومراجعة المصروفات">
                <i class="fa-solid fa-wallet"></i>
                <i class="fa-solid fa-sack-dollar" style="font-size: 14px;"></i>
                <span>المصروفات</span>
            </a>

            <!-- تسليم طلبات التوصيل لطيار (طلبات النهارده اللي ما اتسلمتش) -->
            <button type="button" class="toolbar-icon-box" onclick="NextStoreDispatch.open()" title="تسليم طلبات التوصيل لطيار">
                <i class="fa-solid fa-motorcycle text-success"></i>
                <span>تسليم طيار</span>
            </button>

            <!-- 5. الخزنة / إدارة الخزائن -->
            <a href="/admin/safes" class="toolbar-icon-box safes-shortcut" data-perm="admin.safes" data-perm-title="إدارة الخزائن" title="إدارة الخزائن والدرج">
                <i class="fa-solid fa-vault"></i>
                <span>الخزنة</span>
            </a>

            <!-- 6. جرد الأصناف الفوري -->
            <a href="/tools/stocktaking" class="toolbar-icon-box" data-perm="inventory.stocktaking" data-perm-title="جرد الأصناف" title="جرد الأصناف الفوري">
                <i class="fa-solid fa-boxes-packing text-primary"></i>
                <span>جرد الأصناف</span>
            </a>

            <!-- 7. ملخص الوردية -->
            <a href="/reports/shift" class="toolbar-icon-box" data-perm="reports.shift" data-perm-title="ملخص الوردية" title="تقرير ملخص الوردية">
                <i class="fa-solid fa-file-invoice-dollar text-success"></i>
            </a>

            <!-- 8. الإعدادات -->
            <a href="/settings" class="toolbar-icon-box" data-perm="settings.manage" data-perm-title="الإعدادات" title="الإعدادات وتخصيص صورة المتجر">
                <i class="fa-solid fa-sliders text-secondary"></i>
            </a>

            <!-- 9. تحديث الشاشة -->
            <button type="button" class="toolbar-icon-box" title="تحديث البيانات (F5)" onclick="window.location.reload()">
                <i class="fa-solid fa-rotate text-info"></i>
            </button>
        </div>

        <!-- شريط معلومات المستخدم والوردية وبدايتها -->
        <div class="shift-status-strip">
            <span class="current-user-box">
                المستخدم الحالي: <strong id="current-user" class="text-primary">{{ $posSessionUser['full_name'] }}</strong>
            </span>
            <span>
                الوردية: <strong class="text-success">{{ $activeShiftNumber }} ({{ $activeShiftStartedBy }})</strong>
            </span>
            <span class="text-muted" style="font-size: 11.5px;">
                (البداية: {{ $activeShiftStartLabel }})
            </span>
        </div>
    </div>

    <div class="workspace">
        @yield('content')
    </div>
    @include('partials.dispatch-modal')

    <!-- ========================================================================= -->
    <!-- مودال 1: نافذة "فحص صلاحيات المدير" -->
    <!-- ========================================================================= -->
    <div class="modal fade ns-pass" id="managerAuthModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="manager-auth-form">
                <div class="modal-body">
                    <div class="ps-ico"><i class="fas fa-lock"></i></div>
                    <h6 class="ps-title">دخّل باسورد المدير</h6>
                    <div class="ps-sub" id="mgr-auth-permission-title"></div>
                    <input type="password" class="form-control" id="mgr-auth-password-input" required autocomplete="off">
                    <div id="shift-close-drawer-box" class="ps-drawer d-none">
                        <label class="d-block">المبلغ اللي في الدرج دلوقتي (ج.م)</label>
                        <input type="text" inputmode="decimal" class="form-control" id="shift-close-drawer-amount" value="0">
                    </div>
                    <div class="ps-err d-none" id="mgr-auth-error"></div>
                </div>
                <div class="ps-foot">
                    <button type="submit" class="btn ps-ok">تأكيد</button>
                    <button type="button" class="btn ps-no" data-bs-dismiss="modal">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- مودال 2: نافذة UI "صلاحيات المدير" (النسخ الاحتياطي / الاستعادة / تصفير النظام) -->
    <!-- ========================================================================= -->
    <div class="modal fade" id="managerSystemPowersModal" tabindex="-1" aria-hidden="true">
        
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg overflow-hidden">
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #17283d, #223d59); border-bottom: 3px solid #f59e0b;">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-user-shield text-warning me-2"></i> صلاحيات المدير وإدارة قاعدة البيانات
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light">
                    <div class="row g-3">
                        <!-- 1. عمل نسخة احتياطية -->
                        <div class="col-md-4">
                            <div class="mgr-power-card backup-card">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <i class="fas fa-download fs-4 text-success"></i>
                                        <h6 class="m-0 fw-bold text-dark">نسخة احتياطية للداتابيز</h6>
                                    </div>
                                    <p class="text-muted small fw-bold mb-3">
                                        تنزيل ملف نسخة احتياطية كاملة من قاعدة البيانات الحالية لحفظها على جهازك.
                                    </p>
                                </div>
                                <a href="/admin/backup/download" id="btnUiDownloadBackup" class="btn btn-success fw-bold w-100">
                                    <i class="fas fa-file-arrow-down me-1"></i> تحميل النسخة الآن
                                </a>
                            </div>
                        </div>

                        <!-- 2. استيراد نسخة احتياطية -->
                        <div class="col-md-4">
                            <div class="mgr-power-card restore-card">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <i class="fas fa-upload fs-4 text-primary"></i>
                                        <h6 class="m-0 fw-bold text-dark">استيراد النسخة الاحتياطية</h6>
                                    </div>
                                    <p class="text-muted small fw-bold mb-2">
                                        اختر ملف النسخة الاحتياطية السابق لاسترجاع كافة البيانات كما كانت.
                                    </p>
                                    <input type="file" id="backupRestoreFileInput" class="form-control form-control-sm mb-2" accept=".nsbak">

                                </div>
                                <button type="button" id="btnUiRestoreBackup" class="btn btn-primary fw-bold w-100">
                                    <i class="fas fa-rotate me-1"></i> استعادة النسخة
                                </button>
                            </div>
                        </div>

                        <!-- 3. تصفير النظام (Zero Reset) -->
                        <div class="col-md-4">
                            <div class="mgr-power-card reset-card">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <i class="fas fa-eraser fs-4 text-danger"></i>
                                        <h6 class="m-0 fw-bold text-danger">تصفير النظام بالكامل</h6>
                                    </div>
                                    <p class="text-muted small fw-bold mb-3">
                                        يبقي الأصناف والعملاء والموردين كما هم، ولكن يصفر جميع الأرصدة والفواتير والحركات كأنه برنامج جديد (زيرو).
                                    </p>
                                </div>
                                <button type="button" id="btnUiZeroResetSystem" class="btn btn-danger fw-bold w-100">
                                    <i class="fas fa-triangle-exclamation me-1"></i> تصفير الأرصدة والحركات
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-white justify-content-between">
                    <small class="text-muted fw-bold">
                        <i class="fas fa-lock text-warning me-1"></i> جميع العمليات في هذه النافذة محمية بصلاحيات المدير فقط.
                    </small>
                    <button type="button" class="btn btn-secondary fw-bold px-4" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <!-- نافذة مرتجع المبيعات -->
    <div class="modal fade" id="salesReturnModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title fw-bold"><i class="fas fa-undo ms-2 text-warning"></i> مرتجع مبيعات</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <label for="return-invoice-search" class="form-label fw-bold">ابحث واختر الفاتورة</label>
                    <input id="return-invoice-search" type="search" class="form-control form-control-lg mb-2" placeholder="رقم الفاتورة أو اسم العميل" autocomplete="off">
                    <div id="return-invoice-results" class="return-invoice-results border rounded-3 mb-4" style="max-height:240px; overflow-y:auto;"></div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <button type="button" id="full-sales-return" class="btn btn-outline-danger w-100 p-3 fw-bold" disabled>
                                <i class="fas fa-file-circle-xmark fs-3 d-block mb-1"></i> مرتجع كلي (إرجاع الفاتورة بالكامل)
                            </button>
                        </div>
                        <div class="col-md-6">
                            <button type="button" id="partial-sales-return" class="btn btn-outline-warning text-dark w-100 p-3 fw-bold" disabled>
                                <i class="fas fa-file-invoice fs-3 d-block mb-1"></i> مرتجع جزئي (اختيار أصناف وكميات)
                            </button>
                        </div>
                    </div>
                    <div id="return-invoice-status" class="small text-muted mt-3"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- نافذة ربط البرنامج بموقع إلكتروني (قريباً) -->
    <div class="modal fade" id="websiteSyncSoonModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #17283d, #0284c7);">
                    <h5 class="modal-title fw-bold"><i class="fas fa-globe me-2 text-warning"></i> ربط الكاشير بالموقع الإلكتروني</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <span class="badge bg-warning text-dark fs-6 px-3 py-2 rounded-pill fw-bold mb-3">قريباً في التحديث السحابي</span>
                    <h5 class="fw-bold text-dark mb-2">مزامنة تلقائية فورية بين الكاشير ومتجرك الإلكتروني</h5>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade ns-pass" id="cloudProModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:420px">
            <div class="modal-content">
                <div class="modal-body">
                    <div class="ps-ico" style="color:{{ $cloudPro ? '#d4a017' : '#94a3b8' }}"><i class="fas fa-star"></i></div>
                    <h6 class="ps-title">Cloud Pro {{ $cloudPro ? 'مفعّل' : 'مش مفعّل' }}</h6>
                    @if ($cloudPro)
                    <div class="ps-sub">داتا المحل بتترفع للسحابة كل دقيقتين، وصاحب المحل بيتابع من موبايله.</div>
                    <table class="table table-sm text-end mb-0" style="font-size:13px">
                        <tr><td class="text-muted">كود المتجر</td><td class="en-digit fw-bold" style="font-size:11px">{{ $cloudPro['store_uuid'] ?? '-' }}</td></tr>
                        <tr><td class="text-muted">آخر رفع</td><td class="en-digit fw-bold">{{ \App\Support\SystemSettings::get('cloud_last_sync') ?: 'لسه' }}</td></tr>
                        <tr><td class="text-muted">صفحة صاحب المحل</td><td class="en-digit fw-bold" style="font-size:11px">{{ rtrim((string) config('license.server'), '/') }}/cloud</td></tr>
                    </table>
                    @else
                    <div class="ps-sub" style="min-height:0">تابع محلك وفروعك من موبايلك: المبيعات والأرباح والمخزن والمصروفات وحساب كل كاشير، وتحصيل من العملاء عن بُعد. كلّم الدعم عشان تشترك.</div>
                    @endif
                </div>
                <div class="ps-foot"><button type="button" class="btn ps-no" data-bs-dismiss="modal">إغلاق</button></div>
            </div>
        </div>
    </div>

    <script src="/vendor/jquery/jquery-3.6.0.min.js"></script>
    <script src="/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script>
        (() => {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const currentPosUser = @json($posSessionUser);

            function toEnglishDigits(str) {
                return String(str ?? '')
                    .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                    .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
            }

            document.querySelectorAll('.has-submenu > .custom-dropdown-item').forEach(trigger => {
                trigger.addEventListener('click', function (e) {
                    const parentLi = this.parentElement;
                    if (!parentLi.classList.contains('submenu-open')) {
                        e.preventDefault();
                        document.querySelectorAll('.has-submenu.submenu-open').forEach(el => {
                            if (el !== parentLi) el.classList.remove('submenu-open');
                        });
                        parentLi.classList.add('submenu-open');
                    }
                });
            });

            document.addEventListener('click', (e) => {
                if (!e.target.closest('.has-submenu')) {
                    document.querySelectorAll('.has-submenu.submenu-open').forEach(el => el.classList.remove('submenu-open'));
                }
            });

            // محرك فحص صلاحيات المدير وتقفيل الوردية
            const mgrModalEl = document.getElementById('managerAuthModal');
            const mgrModal = bootstrap.Modal.getOrCreateInstance(mgrModalEl);
            const mgrPowersModalEl = document.getElementById('managerSystemPowersModal');
            const mgrPowersModal = bootstrap.Modal.getOrCreateInstance(mgrPowersModalEl);

            const mgrForm = document.getElementById('manager-auth-form');
            const mgrPassInput = document.getElementById('mgr-auth-password-input');
            const mgrTitle = document.getElementById('mgr-auth-permission-title');
            const mgrErr = document.getElementById('mgr-auth-error');
            const drawerBox = document.getElementById('shift-close-drawer-box');

            let pendingAuthMode = 'url';
            let pendingTargetUrl = '';
            let pendingActionTitle = '';
            let pendingCallback = null;
            let pendingPermissionKey = '';

            function userHasPermission(permKey) {
                if (!permKey) return true;
                if (['admin', 'branch_manager', 'system_admin', 'branch_admin'].includes(currentPosUser.role)) return true;
                const perms = Array.isArray(currentPosUser.permissions) ? currentPosUser.permissions : [];
                return perms.includes('*') || perms.includes(permKey);
            }

            function openManagerAuthDialog(mode, titleText, targetUrl = '', callback = null, permissionKey = '') {
                pendingAuthMode = mode;
                pendingActionTitle = titleText;
                pendingTargetUrl = targetUrl;
                pendingCallback = callback;
                pendingPermissionKey = permissionKey;

                mgrTitle.textContent = titleText || '';
                mgrPassInput.value = '';
                mgrErr.classList.add('d-none');
                drawerBox.classList.add('d-none');

                mgrModal.show();
                setTimeout(() => mgrPassInput.focus(), 200);
            }

            document.querySelectorAll('a[data-perm], a[data-require-manager]').forEach(link => {
                link.addEventListener('click', function (e) {
                    if (this.parentElement.classList.contains('has-submenu') && !this.parentElement.classList.contains('submenu-open')) {
                        return;
                    }

                    const requireMgrAlways = this.getAttribute('data-require-manager') === '1';
                    const permKey = this.getAttribute('data-perm');
                    const permTitle = this.getAttribute('data-perm-title') || this.textContent.trim();
                    const href = this.getAttribute('href');
                    const uiAction = this.getAttribute('data-ui-action');

                    if (requireMgrAlways || !userHasPermission(permKey)) {
                        e.preventDefault();
                        e.stopPropagation();

                        if (uiAction) {
                            openManagerAuthDialog('callback', `صلاحية ${permTitle}`, '', () => {
                                mgrPowersModal.show();
                            }, 'settings.manage');
                        } else if (href === '#' && this.id === 'open-sales-return') {
                            openManagerAuthDialog('callback', `صلاحية ${permTitle}`, '', () => {
                                openSalesReturnModalAfterAuth();
                            });
                        } else {
                            openManagerAuthDialog('url', `صلاحية الدخول إلى: ${permTitle}`, href, null, requireMgrAlways ? 'admin.users' : permKey);
                        }
                    }
                });
            });

            // أزرار الـ UI داخل نافذة صلاحيات المدير (نسخ احتياطي / استعادة / تصفير النظام)
            // document.getElementById('btnUiDownloadBackup')?.addEventListener('click', function (e) {
            //     e.preventDefault();
            //     Swal.fire({
            //         icon: 'success',
            //         title: 'تجهيز النسخة الاحتياطية',
            //         text: 'جاري تجهيز وتنزيل ملف النسخة الاحتياطية لقاعدة البيانات...',
            //         confirmButtonColor: '#119744',
            //         confirmButtonText: 'حسناً'
            //     }).then(() => {
            //         window.location.href = '/admin/backup/download';
            //     });
            // });

            // 1. تحميل النسخة الاحتياطية المشفرة (.nsbak)
            document.getElementById('btnUiDownloadBackup')?.addEventListener('click', function (e) {
                e.preventDefault();
                Swal.fire({
                    icon: 'info',
                    title: 'جاري تشفير وتنزيل النسخة الاحتياطية...',
                    text: 'سيتم الآن تنزيل ملف (.nsbak) مشفر بالكامل لحماية بياناتك.',
                    timer: 2000,
                    showConfirmButton: false
                });
                window.location.href = '/admin/backup/download';
            });

            // 2. رفع واستعادة النسخة الاحتياطية المشفرة (.nsbak)
            document.getElementById('btnUiRestoreBackup')?.addEventListener('click', function () {
                const fileInp = document.getElementById('backupRestoreFileInput');
                if (!fileInp.files || !fileInp.files.length) {
                    Swal.fire('تنبيه', 'يرجى اختيار ملف النسخة الاحتياطية المشفرة (.nsbak) أولاً', 'warning');
                    return;
                }

                const file = fileInp.files[0];
                Swal.fire({
                    icon: 'question',
                    title: 'تأكيد استعادة النسخة الاحتياطية',
                    html: `هيتم استبدال <b>كل</b> بيانات البرنامج الحالية (الفواتير والأصناف والعملاء والإعدادات واللوجو) بالنسخة <b>${file.name}</b>، وأي حاجة اتعملت بعدها هتتشال.<br><small>البيانات الحالية هتتحفظ تلقائياً قبل الاستعادة.</small><br>متأكد؟`,
                    showCancelButton: true,
                    confirmButtonColor: '#0284c7',
                    confirmButtonText: 'نعم، استرجاع البيانات الآن',
                    cancelButtonText: 'إلغاء'
                }).then(async (result) => {
                    if (!result.isConfirmed) return;

                    const formData = new FormData();
                    formData.append('backup_file', file);

                    Swal.fire({
                        title: 'جاري فك التشفير واستعادة الداتابيز...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    try {
                        const res = await fetch('/admin/backup/restore', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: formData
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data.ok) {
                            throw new Error(data.message || 'فشل استرجاع النسخة الاحتياطية');
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'تمت الاستعادة بنجاح!',
                            text: data.message,
                            confirmButtonColor: '#119744',
                            confirmButtonText: 'تحديث النظام'
                        }).then(() => {
                            window.location.href = data.relogin ? '/login' : window.location.href; // الجلسة اتمسحت: دخول من جديد
                        });
                    } catch (err) {
                        Swal.fire('خطأ', err.message, 'error');
                    }
                });
            });

            // تنبيهات SweetAlert اللي بتتفتح من جوه مودال بوتستراب: مصيدة الفوكس بتاعته كانت بتسحب الفوكس من خانة الباسورد
            if (window.Swal && window.bootstrap && !Swal.__nsTrap) {
                Swal.__nsTrap = true;
                const trap = on => document.querySelectorAll('.modal.show').forEach(m => { const t = bootstrap.Modal.getInstance(m)?._focustrap; if (t) on ? t.activate() : t.deactivate(); });
                const fire = Swal.fire.bind(Swal);
                Swal.fire = (...a) => { trap(false); const p = fire(...a); p.finally(() => setTimeout(() => { if (!Swal.isVisible()) trap(true); }, 0)); return p; };
            }

            // 3. تصفير النظام بالكامل (Zero Reset)
            document.getElementById('btnUiZeroResetSystem')?.addEventListener('click', async function () {
                // 1) نوع التصفير + تحذير + باسورد المدير، 2) تأكيد أخير بالباسورد تاني
                const r1 = await Swal.fire({
                    icon: 'warning', title: 'تصفير البرنامج',
                    html: `<div class="text-end small fw-bold">
                        <label class="d-flex gap-2 align-items-start mb-2"><input type="radio" name="zmode" value="zero" checked> <span>تصفير الحركات: مسح الفواتير والمشتريات والمرتجعات والمصروفات وتصفير الأرصدة، والأصناف والعملاء والموردين بيفضلوا.</span></label>
                        <label class="d-flex gap-2 align-items-start mb-2 text-danger"><input type="radio" name="zmode" value="full"> <span>مسح كل حاجة: الأصناف والعملاء والموردين والعروض والموظفين كمان، والبرنامج يرجع جديد (المستخدمين والإعدادات بس اللي بيفضلوا).</span></label>
                        <p class="text-dark mb-1">خد نسخة احتياطية الأول. العملية دي ما ينفعش ترجع فيها.</p></div>`,
                    input: 'password', inputPlaceholder: 'باسورد المدير', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'متابعة', cancelButtonText: 'إلغاء',
                    preConfirm: v => v ? { pass: v, mode: document.querySelector('[name=zmode]:checked').value } : Swal.showValidationMessage('دخّل باسورد المدير')
                });
                if (!r1.isConfirmed) return;
                const full = r1.value.mode === 'full';
                const r2 = await Swal.fire({ icon: 'error', title: full ? 'متأكد؟ كل الداتا هتتمسح' : 'متأكد من تصفير الحركات والأرصدة؟', text: 'دخّل باسورد المدير تاني للتأكيد',
                    input: 'password', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: full ? 'امسح كل حاجة' : 'صفّر الآن', cancelButtonText: 'إلغاء',
                    preConfirm: v => v || Swal.showValidationMessage('دخّل الباسورد تاني') });
                if (!r2.isConfirmed) return;
                const resetBody = JSON.stringify({ password: r1.value.pass, password2: r2.value, mode: r1.value.mode });
                {
                    Swal.fire({
                        title: 'جاري تصفير الأرصدة والحركات...',
                        allowOutsideClick: false,
                        didOpen: () => Swal.showLoading()
                    });

                    try {
                        const res = await fetch('/admin/system/factory-reset', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: resetBody
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data.ok) {
                            throw new Error(data.message || 'فشل تصفير النظام');
                        }
                        // مسح النسخ المخزنة في المتصفح (عملاء/فواتير/مرتجعات/درج) حتى لا تظهر الأرصدة القديمة بعد التصفير
                        const keepKeys = /whatsapp|custom_banner|custom_store_title|inventory_categories|inventory\.units|delivery-zones/;
                        Object.keys(localStorage).filter(k => /^nex(t)?store/.test(k) && !keepKeys.test(k)).forEach(k => localStorage.removeItem(k));
                        sessionStorage.clear();

                        Swal.fire({
                            icon: 'success',
                            title: 'تم تصفير النظام (Zero Reset)!',
                            text: data.message,
                            confirmButtonColor: '#119744',
                            confirmButtonText: 'إعادة تحميل النظام'
                        }).then(() => {
                            window.location.href = data.relogin ? '/login' : window.location.href; // الجلسة اتمسحت: دخول من جديد
                        });
                    } catch (err) {
                        Swal.fire('خطأ', err.message, 'error');
                    }
                }
            });

            // زر تقفيل وتغيير الوردية
            document.getElementById('btn-open-close-shift-modal').addEventListener('click', () => {
                openManagerAuthDialog('close_shift', 'صلاحية تغيير وتقفيل الوردية');
            });

            mgrForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                mgrErr.classList.add('d-none');
                const password = toEnglishDigits(mgrPassInput.value).trim();

                try {
                    const res = await fetch('/api/auth/authorize-manager', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            password: password,
                            action_name: pendingActionTitle,
                            permission: pendingPermissionKey
                        })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        mgrErr.textContent = data.message || 'باسورد المدير غلط';
                        mgrErr.classList.remove('d-none');
                        return;
                    }

                    mgrModal.hide();

                    if (pendingAuthMode === 'close_shift') {
                        promptDrawerCashAndCloseShift(password);
                        return;
                    }

                    if (pendingAuthMode === 'callback' && typeof pendingCallback === 'function') {
                        pendingCallback();
                    } else if (pendingTargetUrl) {
                        window.location.href = pendingTargetUrl;
                    }
                } catch (err) {
                    mgrErr.textContent = 'خطأ في الاتصال بالسيرفر';
                    mgrErr.classList.remove('d-none');
                }
            });

            function promptDrawerCashAndCloseShift(verifiedPassword) {
                Swal.fire({
                    title: 'تقفيل الوردية وتسليم الدرج',
                    width: '440px',
                    html: `
                        <div style="text-align:right; font-size:14px;">
                            <p class="fw-bold text-secondary mb-2">أدخل إجمالي النقدية الفعلية الموجودة في الدرج الآن (ج.م):</p>
                            <input type="text" inputmode="decimal" id="swalDrawerCountInput" class="form-control form-control-lg text-center fw-bold text-success" style="font-size:22px; border:2px solid #119744;" value="0">
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonColor: '#119744',
                    confirmButtonText: 'تأكيد إغلاق الوردية',
                    cancelButtonText: 'إلغاء',
                    didOpen: () => {
                        const inp = document.getElementById('swalDrawerCountInput');
                        inp.focus();
                        inp.select();
                    },
                    preConfirm: () => {
                        const val = parseFloat(toEnglishDigits(document.getElementById('swalDrawerCountInput').value));
                        if (isNaN(val) || val < 0) {
                            Swal.showValidationMessage('أدخل مبلغاً صحيحاً');
                            return false;
                        }
                        return val;
                    }
                }).then(async result => {
                    if (!result.isConfirmed || result.value === undefined) return;
                    const r = await fetch('/api/auth/close-shift', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            manager_password: verifiedPassword,
                            drawer_cash: result.value
                        })
                    });
                    const out = await r.json().catch(() => ({}));
                    if (r.ok) {
                        window.location.href = out.redirect || '/login';
                    } else {
                        Swal.fire('تعذر قفل الوردية', out.message || 'حاول مرة أخرى.', 'error');
                    }
                });
            }

            // نافذة مرتجع المبيعات
            const returnModalElement = document.getElementById('salesReturnModal');
            if (!returnModalElement) return;
            const returnModal = bootstrap.Modal.getOrCreateInstance(returnModalElement);
            const searchInput = document.getElementById('return-invoice-search');
            const resultsElement = document.getElementById('return-invoice-results');
            const statusElement = document.getElementById('return-invoice-status');
            const fullReturnButton = document.getElementById('full-sales-return');
            const partialReturnButton = document.getElementById('partial-sales-return');

            let invoices = [];
            let selectedInvoice = null;

            async function fetchInvoicesFromDatabase() {
                try {
                    const res = await fetch('/api/orders/archive?shift_scope=current', { headers: { 'Accept': 'application/json' } });
                    if (res.ok) {
                        const data = await res.json();
                        const list = Array.isArray(data.orders) ? data.orders : [];
                        return list.filter(o => !o.isDeleted).map(o => ({
                            number: String(o.orderNo || o.id),
                            customerName: o.customerName || 'عميل نقدي',
                            total: Number(o.netValue || o.total || 0),
                            returnStatus: o.returnStatus || null
                        }));
                    }
                } catch (e) {}
                return [];
            }

            function setSelectedInvoice(invoice) {
                selectedInvoice = invoice;
                fullReturnButton.disabled = !invoice || invoice.returnStatus === 'full';
                partialReturnButton.disabled = !invoice || invoice.returnStatus === 'full';
                statusElement.textContent = invoice
                    ? `الفاتورة المحددة: #${invoice.number} — ${invoice.customerName}`
                    : 'اختر فاتورة لتحديد نوع المرتجع.';
                renderInvoiceResults(searchInput.value);
            }

            function renderInvoiceResults(query = '') {
                const normalizedQuery = query.trim().toLocaleLowerCase();
                const matchingInvoices = invoices.filter(invoice =>
                    `${invoice.number} ${invoice.customerName}`.toLocaleLowerCase().includes(normalizedQuery)
                );

                resultsElement.replaceChildren();
                if (!matchingInvoices.length) {
                    resultsElement.innerHTML = '<div class="p-3 text-center text-muted">لا توجد فواتير مطابقة.</div>';
                    return;
                }

                matchingInvoices.forEach(invoice => {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.className = `btn btn-light w-100 text-end d-flex justify-content-between align-items-center p-2 border-bottom ${selectedInvoice && selectedInvoice.number === invoice.number ? 'bg-success-subtle' : ''}`;
                    option.innerHTML = `<span><strong>فاتورة #${invoice.number}</strong><small class="d-block text-muted">${invoice.customerName}</small></span><strong class="text-success">${invoice.total.toFixed(2)} ج.م</strong>`;
                    option.addEventListener('click', () => setSelectedInvoice(invoice));
                    resultsElement.append(option);
                });
            }

            async function openSalesReturnModalAfterAuth() {
                resultsElement.innerHTML = '<div class="p-3 text-center text-muted">جاري تحميل الفواتير...</div>';
                returnModal.show();
                invoices = await fetchInvoicesFromDatabase();
                setSelectedInvoice(null);
                searchInput.value = '';
                renderInvoiceResults();
            }

            document.getElementById('open-sales-return').addEventListener('click', async event => {
                if (!userHasPermission('pos.returns')) return;
                event.preventDefault();
                openSalesReturnModalAfterAuth();
            });

            searchInput.addEventListener('input', () => renderInvoiceResults(searchInput.value));
            partialReturnButton.addEventListener('click', () => {
                if (selectedInvoice) window.location.href = `/pos/returns/partial?invoice=${encodeURIComponent(selectedInvoice.number)}&return_id=new`;
            });
            fullReturnButton.addEventListener('click', () => {
                if (selectedInvoice) window.location.href = `/pos/returns/partial?invoice=${encodeURIComponent(selectedInvoice.number)}&return_id=new&mode=full`;
            });
        })();
    </script>
    <script src="/js/nextstore-datepicker.js"></script>
    <script src="/js/nextstore-nav.js"></script>
    <script src="/js/nextstore-alerts.js"></script>
    <script src="/js/nextstore-wa-app.js"></script>
    @include('partials.about')
    <script src="/js/nextstore-drafts.js"></script>
    <script>try { if (!sessionStorage.getItem('ns.draftsSeen')) { sessionStorage.setItem('ns.draftsSeen', 1); setTimeout(() => NSDrafts.prompt(), 600); } } catch (e) { }</script>
</body>
</html>