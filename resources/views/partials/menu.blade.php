{{-- resources/views/partials/menu.blade.php  (replace the old sidebar file) --}}
@php
    /*
    |--------------------------------------------------------------------------
    | Sidebar menu: add or remove items here, the HTML below never changes.
    | Item format: [label, route name or full URL, permission(s)]
    |   permission: null = everyone, 'name' = one permission, ['a','b'] = all required
    | ['#', 'Heading'] adds a small heading inside a submenu.
    |--------------------------------------------------------------------------
    */
    $user  = auth()->user();
    $allow = fn ($c) => collect((array) $c)->every(fn ($p) => $user && $user->can($p));
    $path  = fn ($r) => ltrim(parse_url(route($r), PHP_URL_PATH), '/');
    $isOn  = fn ($i) => ! empty($i['route']) && request()->is($path($i['route']), $path($i['route']) . '/*');
    $norm  = function ($row) {
        if ($row[0] === '#') {
            return ['heading' => $row[1]];
        }
        $isUrl = strpos($row[1], 'http') === 0;
        return [
            'label' => $row[0],
            'url'   => $isUrl ? $row[1] : null,
            'route' => $isUrl ? null : $row[1],
            'can'   => $row[2] ?? null,
        ];
    };

    $passwordItem = file_exists(app_path('Http/Controllers/Auth/ChangePasswordController.php'))
        ? [['Change password', 'profile.password.edit', 'profile_password_edit']]
        : [];

    $menu = [
        ['sec' => 'Operations', 'title' => 'Products', 'icon' => 'fa-pills', 'items' => [
            ['Products',        'admin.products.index',               'product_access'],
            ['Companies',       'admin.manufacturing-companies.index', 'product_access'],
            ['Forms',           'admin.product-forms.index',          'product_access'],
            ['Generics',        'admin.product-generics.index',       'product_access'],
            ['#', 'Offers'],
            ['Customer offer',  'admin.offer.index',                  'offer_access'],
            ['Product offer',   'admin.offer_product.index',          'offer_access'],
        ]],
        ['sec' => 'Operations', 'title' => 'Sales', 'icon' => 'fa-shopping-cart', 'items' => [
            ['Orders',          'admin.orders.index',          'order_access'],
            ['Invoices',        'admin.invoice.index',         'invoice_show'],
            ['Sales return',    'admin.sales_return.index',    ['invoice_show', 'sales_return_access']],
            ['Short invoice',   'admin.short_invoice.index',   ['invoice_show', 'short_invoice_access']],
            ['Customers',       'admin.customers.index',       'customer_access'],
            ['Toplist',         'admin.toplist.index',         'toplist_access'],
        ]],
        ['sec' => 'Operations', 'title' => 'Purchase', 'icon' => 'fa-truck-loading', 'items' => [
            ['Suppliers',       'admin.supplier.index',                'supplier_access'],
            ['Requisition',     'admin.requisition.index',             'requisition_access'],
            ['Purchase order',  'admin.reports.purchase_suggestion',   'purchase_suggestion'],
            ['Purchases',       'admin.purchase.index',                'purchase_access'],
            ['Purchase return', 'admin.purchase_return.index',         'purchase_return_access'],
        ]],
        ['sec' => 'Operations', 'title' => 'Inventory', 'icon' => 'fa-boxes', 'items' => [
            ['Real stock',      'admin.real_stock.index',      'stock_access'],
            ['Daily stock',     'admin.reports.daily_stock',   'stock_access'],
            ['Stock',           'admin.stock.index',           'stock_access'],
            ['Stock adjust',    'admin.stock-adjust.index',    'stock_adjust_access'],
            ['Product ledger',  'admin.reports.product_ledger', 'ledger_report'],
        ]],

        ['sec' => 'Finance and reports', 'title' => 'Accounts', 'icon' => 'fa-calculator', 'can' => 'account_access', 'items' => [
            ['Accounts panel',          'https://account.sashealth.ltd',        null],
            ['Trial balance',           'admin.reports.trial_balance',          null],
            ['Income statement',        'admin.reports.income_statement',       null],
            ['Balance sheet',           'admin.reports.balance_sheet',          null],
            ['Cash and bank settlement', 'admin.delivery-man-collections.index', null],
        ]],
        ['sec' => 'Finance and reports', 'title' => 'Reports', 'icon' => 'fa-chart-bar', 'items' => [
            ['#', 'Sales'],
            ['Customer sales',          'admin.reports.customer_sales',            'reports'],
            ['Delivery man sales',      'admin.reports.deliveryman_profit_summary', 'reports'],
            ['Invoice / shop sales',    'admin.reports.invoice_sales',             'reports'],
            ['Product sales',           'admin.reports.product_sales',             'reports'],
            ['#', 'Products'],
            ['Product purchase',        'admin.reports.purchase_product_report_view', 'reports'],
            ['Product invoice',         'admin.reports.invoice_product_report_view',  'reports'],
            ['Product short',           'admin.reports.short_supply',              'reports'],
            ['Product return',          'admin.reports.return_supply',             'reports'],
            ['Product profit / loss',   'admin.reports.product_profit',            'reports'],
            ['#', 'Other'],
            ['Pending requisition',     'admin.reports.pending_product_view',      'reports'],
            ['Slow moving stock',       'admin.reports.product_last_sale_view',    'reports'],
            ['Order activity',          'admin.reports.order_activity',            'reports'],
            ['Drop shop list',          'admin.reports.drop_shop_list',            'reports'],
            ['Purchase comparison',     'admin.reports.purchase_comparison_report_view', 'reports'],
            ['Prediction',              'admin.prediction_view',                   'prediction'],
        ]],

        ['sec' => 'Setup', 'title' => 'Master data', 'icon' => 'fa-database', 'items' => [
            ['Areas',        'admin.areas.index',         'area_access'],
            ['Zones',        'admin.zones.index',         'zone_access'],
            ['Delivery men', 'admin.delivery-men.index',  'delivery_man_access'],
            ['Holidays',     'admin.holiday.index',       'holiday'],
        ]],
        ['sec' => 'Setup', 'title' => 'Marketing', 'icon' => 'fa-bullhorn', 'items' => [
            ['Banners',            'admin.banner.index',           'banner_access'],
            ['Notifications',      'admin.notification.index',     'notification_access'],
            ['Notification types', 'admin.notificationtype.index', 'notificationtype_access'],
        ]],
        ['sec' => 'Setup', 'title' => 'User management', 'icon' => 'fa-user-shield', 'can' => 'user_management_access', 'items' => [
            ['Permissions', 'admin.permissions.index', 'permission_access'],
            ['Roles',       'admin.roles.index',       'role_access'],
            ['Users',       'admin.users.index',       'user_access'],
        ]],
        ['sec' => 'Setup', 'title' => 'Settings', 'icon' => 'fa-cog', 'items' => array_merge([
            ['Pre-order settings', 'admin.settings.preorder', 'settings_all'],
        ], $passwordItem)],
    ];

    // Keep only what this user may see, mark the active item, open the group that holds it.
    $groups = collect($menu)->map(function ($g) use ($allow, $norm, $isOn) {
        if (! $allow($g['can'] ?? null)) {
            return null;
        }
        $rows = collect($g['items'])->map($norm)->filter(function ($i) use ($allow) {
            return isset($i['heading'])
                || ($allow($i['can']) && ($i['url'] || \Route::has($i['route'])));
        })->values();

        $clean = collect();
        foreach ($rows as $k => $r) {
            if (isset($r['heading'])) {
                $next = $rows[$k + 1] ?? null;
                if (! $next || isset($next['heading'])) {
                    continue;
                }
            }
            if (! isset($r['heading'])) {
                $r['href'] = $r['url'] ?: route($r['route']);
                $r['on']   = $isOn($r);
            }
            $clean->push($r);
        }

        $leaves = $clean->reject(fn ($i) => isset($i['heading']));
        if ($leaves->isEmpty()) {
            return null;
        }
        $g['rows']   = $clean;
        $g['leaves'] = $leaves;
        $g['open']   = $leaves->contains(fn ($i) => ! empty($i['on']));
        return $g;
    })->filter()->values();

    $prevSec = null;
@endphp

<style>
    .left-side-menu { background: linear-gradient(180deg, #0f6f55 0%, #1f9470 55%, #3aae86 100%); }

    .left-side-menu .sb {
        --sb-text: rgba(255, 255, 255, .92);
        --sb-strong: #ffffff;
        --sb-muted: rgba(255, 255, 255, .78);
        --sb-line: rgba(255, 255, 255, .26);
        --sb-hover: rgba(255, 255, 255, .14);
        --sb-accent: #ffffff;
        --sb-accent-bg: rgba(255, 255, 255, .22);
        padding: 14px 12px 28px;
        font-size: 14px;
        text-shadow: 0 1px 1px rgba(0, 0, 0, .14);
    }
    .left-side-menu .sb [hidden] { display: none !important; }
    .left-side-menu .sb ul { list-style: none; margin: 0; padding: 0; }

    /* search */
    .left-side-menu .sb-search { position: relative; margin-bottom: 8px; }
    .left-side-menu .sb-search i {
        position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
        font-size: 12px; color: var(--sb-muted); pointer-events: none;
    }
    .left-side-menu .sb-search input {
        width: 100%; height: 38px; padding: 0 12px 0 34px;
        background: rgba(255, 255, 255, .16); color: var(--sb-strong);
        border: 1px solid var(--sb-line); border-radius: 8px; outline: none;
    }
    .left-side-menu .sb-search input::placeholder { color: var(--sb-muted); }
    .left-side-menu .sb-search input:focus { border-color: var(--sb-accent); }

    /* section label */
    .left-side-menu .sb-sec {
        margin: 16px 10px 6px; font-size: 12px; font-weight: 600; color: var(--sb-muted);
        letter-spacing: .02em;
    }

    /* top-level row (group button or single link) */
    .left-side-menu .sb-row {
        display: flex; align-items: center; gap: 11px; width: 100%;
        min-height: 40px; padding: 5px 10px 5px 8px; margin: 1px 0;
        background: none; border: 0; border-radius: 9px; text-align: left;
        color: var(--sb-text); font: inherit; font-weight: 500; cursor: pointer;
        text-decoration: none; transition: background .15s, color .15s;
    }
    .left-side-menu .sb-row:hover { background: var(--sb-hover); color: var(--sb-strong); text-decoration: none; }
    .left-side-menu .sb-row:focus-visible,
    .left-side-menu .sb-sub a:focus-visible { outline: 2px solid var(--sb-accent); outline-offset: 1px; }
    .left-side-menu .sb-ico {
        flex: 0 0 28px; height: 28px; display: grid; place-items: center;
        border-radius: 8px; background: rgba(255, 255, 255, .18); font-size: 13px; color: #fff;
    }
    .left-side-menu .sb-name { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .left-side-menu .sb-chev { font-size: 10px; color: var(--sb-muted); transition: transform .2s; }

    .left-side-menu .sb-group.open > .sb-row { color: var(--sb-strong); }
    .left-side-menu .sb-group.open > .sb-row .sb-ico { background: #fff; color: #0f6f55; text-shadow: none; }
    .left-side-menu .sb-group.open > .sb-row .sb-chev { transform: rotate(90deg); }
    .left-side-menu .sb-row.active { background: var(--sb-accent-bg); color: var(--sb-strong); }
    .left-side-menu .sb-row.active .sb-ico { background: #fff; color: #0f6f55; text-shadow: none; }

    /* submenu: a thin rail on the left, a tick on the active page */
    .left-side-menu .sb-wrap { display: grid; grid-template-rows: 0fr; transition: grid-template-rows .22s ease; }
    .left-side-menu .sb-group.open > .sb-wrap { grid-template-rows: 1fr; }
    .left-side-menu .sb-sub {
        min-height: 0; overflow: hidden; margin: 0 0 4px 22px !important;
        border-left: 1px solid var(--sb-line);
    }
    .left-side-menu .sb-sub a {
        position: relative; display: block; padding: 7px 10px 7px 18px; margin: 1px 0 1px 0;
        border-radius: 0 8px 8px 0; color: var(--sb-text); text-decoration: none;
        transition: background .15s, color .15s;
    }
    .left-side-menu .sb-sub a:hover { background: var(--sb-hover); color: var(--sb-strong); }
    .left-side-menu .sb-sub a.active { color: var(--sb-accent); background: var(--sb-accent-bg); font-weight: 600; }
    .left-side-menu .sb-sub a.active::before {
        content: ""; position: absolute; left: -1px; top: 6px; bottom: 6px; width: 2px;
        background: var(--sb-accent); border-radius: 2px;
    }
    .left-side-menu .sb-h { padding: 10px 10px 4px 18px; font-size: 12px; color: var(--sb-muted); }

    .left-side-menu .sb-empty { display: none; padding: 14px 10px; color: var(--sb-muted); }

    @media (prefers-reduced-motion: reduce) {
        .left-side-menu .sb *, .left-side-menu .sb *::before { transition: none !important; }
    }
</style>

<div class="left-side-menu">
    <div class="h-100" data-simplebar>
        <nav class="sb" id="sb-menu" aria-label="Main menu">

            <div class="sb-search">
                <i class="fas fa-search"></i>
                <input type="search" id="sb-q" placeholder="Search menu" autocomplete="off" aria-label="Search menu">
            </div>

            <ul>
                @foreach ($groups as $g)
                    @if (($g['sec'] ?? null) !== $prevSec)
                        <li class="sb-sec" data-sec>{{ $g['sec'] }}</li>
                        @php $prevSec = $g['sec']; @endphp
                    @endif

                    @if ($g['leaves']->count() === 1)
                        @php $one = $g['leaves']->first(); @endphp
                        <li class="sb-flat" data-t="{{ strtolower($g['title'] . ' ' . $one['label']) }}">
                            <a class="sb-row {{ $one['on'] ? 'active' : '' }}" href="{{ $one['href'] }}">
                                <span class="sb-ico"><i class="fas fa-fw {{ $g['icon'] }}"></i></span>
                                <span class="sb-name">{{ $one['label'] }}</span>
                            </a>
                        </li>
                    @else
                        <li class="sb-group {{ $g['open'] ? 'open' : '' }}" data-t="{{ strtolower($g['title']) }}">
                            <button type="button" class="sb-row sb-toggle" aria-expanded="{{ $g['open'] ? 'true' : 'false' }}">
                                <span class="sb-ico"><i class="fas fa-fw {{ $g['icon'] }}"></i></span>
                                <span class="sb-name">{{ $g['title'] }}</span>
                                <i class="fas fa-chevron-right sb-chev"></i>
                            </button>
                            <div class="sb-wrap">
                                <ul class="sb-sub">
                                    @foreach ($g['rows'] as $i)
                                        @if (isset($i['heading']))
                                            <li class="sb-h">{{ $i['heading'] }}</li>
                                        @else
                                            <li data-t="{{ strtolower($i['label']) }}">
                                                <a href="{{ $i['href'] }}" class="{{ $i['on'] ? 'active' : '' }}">{{ $i['label'] }}</a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        </li>
                    @endif
                @endforeach
            </ul>

            <div class="sb-empty" id="sb-empty">Nothing matches your search.</div>
        </nav>
    </div>
</div>

<script>
    (function () {
        var root = document.getElementById('sb-menu');
        if (!root) { return; }
        var groups = [].slice.call(root.querySelectorAll('.sb-group'));
        var flats  = [].slice.call(root.querySelectorAll('.sb-flat'));
        var secs   = [].slice.call(root.querySelectorAll('[data-sec]'));
        var q = document.getElementById('sb-q');
        var empty = document.getElementById('sb-empty');
        var saved = null;

        // One group open at a time
        root.addEventListener('click', function (e) {
            var btn = e.target.closest('.sb-toggle');
            if (!btn) { return; }
            var li = btn.parentNode, was = li.classList.contains('open');
            groups.forEach(function (g) {
                g.classList.remove('open');
                g.querySelector('.sb-toggle').setAttribute('aria-expanded', 'false');
            });
            if (!was) {
                li.classList.add('open');
                btn.setAttribute('aria-expanded', 'true');
            }
        });

        // Filter
        q.addEventListener('input', function () {
            var s = q.value.trim().toLowerCase(), shown = 0;
            if (saved === null) {
                saved = groups.map(function (g) { return g.classList.contains('open'); });
            }
            groups.forEach(function (g, n) {
                var titleHit = !s || g.dataset.t.indexOf(s) > -1, any = false;
                [].forEach.call(g.querySelectorAll('li[data-t]'), function (li) {
                    var hit = titleHit || li.dataset.t.indexOf(s) > -1;
                    li.hidden = !hit;
                    any = any || hit;
                });
                [].forEach.call(g.querySelectorAll('.sb-h'), function (h) { h.hidden = !!s; });
                g.hidden = !any;
                g.classList.toggle('open', s ? any : saved[n]);
                if (any) { shown++; }
            });
            flats.forEach(function (f) {
                var hit = !s || f.dataset.t.indexOf(s) > -1;
                f.hidden = !hit;
                if (hit) { shown++; }
            });
            secs.forEach(function (el) { el.hidden = !!s; });
            empty.style.display = shown ? 'none' : 'block';
            if (!s) { saved = null; }
        });
    })();
</script>