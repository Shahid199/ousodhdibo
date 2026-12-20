<style>
/* ===============================
   SIDEBAR BACKGROUND
=============================== */
.left-side-menu {
    background: linear-gradient(180deg, #0f172a 0%, #54beaf 100%);
}

/* ===============================
   BASE MENU ITEM (BOX STYLE)
=============================== */
#sidebar-menu ul li a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    margin: 6px 10px;
    border-radius: 12px;

    color: #ffffff;
    font-size: 15px;
    font-weight: 500;

    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.08);

    transition: all 0.25s ease;
    position: relative;
    backdrop-filter: blur(6px);
}

/* ===============================
   HOVER (BOX LIFT + DARK NAVY)
=============================== */
#sidebar-menu ul li a:hover {
    background-color: #0b1f3a;
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.25);
    border-color: rgba(96, 165, 250, 0.4);
    color: #ffffff !important;
}

/* ICON ON HOVER */
#sidebar-menu ul li a:hover i {
    color: #60a5fa !important;
}

/* ===============================
   ACTIVE STATE (GLOW BOX)
=============================== */
#sidebar-menu ul li a.active {
    background: rgba(59, 130, 246, 0.25);
    border: 1px solid rgba(59, 130, 246, 0.5);
    box-shadow: 0 0 0 1px rgba(59,130,246,0.2),
                0 8px 18px rgba(0,0,0,0.25);
}

/* ACTIVE LEFT GLOW BAR */
#sidebar-menu ul li a.active::before {
    content: "";
    position: absolute;
    left: 6px;
    top: 20%;
    height: 60%;
    width: 4px;
    background: #60a5fa;
    border-radius: 10px;
}

/* ===============================
   SUBMENU (INDENTED BOXES)
=============================== */
#sidebar-menu .nav-second-level li a {
    margin: 4px 20px;
    padding: 10px 12px;
    font-size: 14px;
    border-radius: 10px;
    background: rgba(255,255,255,0.04);
}

/* SUBMENU HOVER */
#sidebar-menu .nav-second-level li a:hover {
    background-color: #0b1f3a;
    transform: translateX(4px);
}

/* ===============================
   PARENT OPEN STATE
=============================== */
#sidebar-menu ul li.menu-open > a,
#sidebar-menu ul li.menuitem-active > a {
    background: rgba(255,255,255,0.10);
}

/* ===============================
   ICONS
=============================== */
#sidebar-menu ul li a i {
    font-size: 16px;
    width: 22px;
    text-align: center;
}

/* ===============================
   SPACING
=============================== */
#sidebar-menu ul li {
    margin: 2px 0;
}

/* ===============================
   ARROW ANIMATION
=============================== */
.menu-arrow {
    transition: transform 0.3s ease;
}

li.menu-open > a .menu-arrow {
    transform: rotate(90deg);
}

/* ===============================
   SCROLLBAR (CLEAN DARK)
=============================== */
[data-simplebar]::-webkit-scrollbar {
    width: 6px;
}

[data-simplebar]::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,0.15);
    border-radius: 10px;
}

[data-simplebar]::-webkit-scrollbar-thumb:hover {
    background: rgba(255,255,255,0.3);
}
</style>
<div class="left-side-menu">

    <div class="h-100" data-simplebar>
        <!--- Sidemenu -->
        <div id="sidebar-menu">
            <ul id="side-menu">
                @can('user_management_access')
                    <li
                        class="{{ request()->is('admin/permissions*') ? 'menu-open' : '' }} {{ request()->is('admin/roles*') ? 'menu-open' : '' }} {{ request()->is('admin/users*') ? 'menu-open' : '' }}">
                        <a href="#user" data-toggle="collapse">
                            <i class="fa-fw nav-icon fas fa-user-shield"></i>
                            <span>
                                {{ trans('cruds.userManagement.title') }}
                            </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="user">
                            <ul class="nav-second-level">
                                @can('permission_access')
                                    <li>
                                        <a href="{{ route('admin.permissions.index') }}"
                                            class="{{ request()->is('admin/permissions') || request()->is('admin/permissions/*') ? 'active' : '' }}">
                                            <span>
                                                {{ trans('cruds.permission.title') }}
                                            </span>
                                        </a>
                                    </li>
                                @endcan
                                @can('role_access')
                                    <li class="nav-item">
                                        <a href="{{ route('admin.roles.index') }}"
                                            class="nav-link {{ request()->is('admin/roles') || request()->is('admin/roles/*') ? 'active' : '' }}">
                                            <span>
                                                {{ trans('cruds.role.title') }}
                                            </span>
                                        </a>
                                    </li>
                                @endcan
                                @can('user_access')
                                    <li class="nav-item">
                                        <a href="{{ route('admin.users.index') }}"
                                            class="nav-link {{ request()->is('admin/users') || request()->is('admin/users/*') ? 'active' : '' }}">
                                            <span>
                                                {{ trans('cruds.user.title') }}
                                            </span>
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </div>

                    </li>
                @endcan
                
                @can('product_access')
                    <li
                        class="{{ request()->is('admin/products*') ? 'menuitem-active' : '' }} {{ request()->is('admin/manufacturing-companies*') ? 'menuitem-active' : '' }} {{ request()->is('admin/product-forms*') ? 'menuitem-active' : '' }}">
                        <a href="#products" data-toggle="collapse">
                            <i class="fa-fw nav-icon fa fa-box"></i>
                            <span>
                                Products
                            </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse {{ request()->is('admin/products*') ? 'show' : '' }} {{ request()->is('admin/manufacturing-companies*') ? 'show' : '' }} {{ request()->is('admin/product-forms*') ? 'show' : '' }}"
                            id="products">
                            <ul class="nav-second-level">
                                <li>
                                    <a href="{{ route('admin.products.index') }}"
                                        class="nav-link {{ request()->is('admin/products') || request()->is('admin/products/*') ? 'active' : '' }}">
                                        <span> {{ trans('cruds.product.title') }}</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.manufacturing-companies.index') }}"
                                        class="nav-link {{ request()->is('admin/manufacturing-companies') || request()->is('admin/manufacturing-companies/*') ? 'active' : '' }}">
                                        <span>
                                            {{ trans('cruds.manufacturingCompany.title') }}
                                        </span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.product-forms.index') }}"
                                        class="nav-link {{ request()->is('admin/product-forms') || request()->is('admin/product-forms/*') ? 'active' : '' }}">
                                        <span>
                                            {{ trans('cruds.productForm.title') }}
                                        </span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.product-generics.index') }}"
                                        class="nav-link {{ request()->is('admin/product-generics') || request()->is('admin/product-generics/*') ? 'active' : '' }}">
                                        <span>
                                            {{ trans('cruds.productGeneric.title') }}
                                        </span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                @endcan
@can('account_access')
    <li
        class="{{ request()->is('admin/reports/trial_balance*') ? 'menuitem-active' : '' }}">

        <a href="#accounts" data-toggle="collapse">
            <i class="fa-fw nav-icon fas fa-calculator"></i>
            <span>
                Accounts
            </span>
            <span class="menu-arrow"></span>
        </a>

        <div class="collapse {{ request()->is('admin/reports/trial_balance*') ? 'show' : '' }}"
            id="accounts">

            <ul class="nav-second-level">

                {{-- Accounts Panel --}}
                <li>
                    <a href="https://account.sashealth.ltd"
                        target="_self"
                        class="nav-link">
                        <span>
                            Accounts Panel
                        </span>
                    </a>
                </li>

                {{-- Trial Balance --}}
                <li>
                    <a href="{{ route('admin.reports.trial_balance') }}"
                        class="nav-link {{ request()->is('admin/reports/trial_balance') || request()->is('admin/reports/trial_balance/*') ? 'active' : '' }}">
                        <span>
                            Trial Balance
                        </span>
                    </a>
                </li>
                
                <li>
                    <a href="{{ route('admin.reports.income_statement') }}"
                        class="nav-link {{ request()->is('admin/reports/income_statement') || request()->is('admin/reports/income_statement/*') ? 'active' : '' }}">
                        <span>
                           Income Statement
                        </span>
                    </a>
                </li>
                
                <li>
                    <a href="{{ route('admin.reports.balance_sheet') }}"
                        class="nav-link {{ request()->is('admin/reports/balance_sheet') || request()->is('admin/reports/balance_sheet/*') ? 'active' : '' }}">
                        <span>
                           Balance Sheet
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.delivery-man-collections.index') }}"
                        class="nav-link {{ request()->is('admin/delivery-man-collections') || request()->is('admin/delivery-man-collections*') ? 'active' : '' }}">
                        <span>
                           Cash & Bank Settlement
                        </span>
                    </a>
                </li>

            </ul>
        </div>
    </li>
@endcan
                
                
                @can('offer_access')
                    <li
                        class="{{ request()->is('admin/offer*') ? 'menuitem-active' : '' }} {{ request()->is('admin/offer_product*') ? 'menuitem-active' : '' }} }}">
                        <a href="#offers" data-toggle="collapse">
                            <i class="fa-fw nav-icon fa fa-gift"></i>
                            <span>
                                Offers
                            </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse {{ request()->is('admin/offer*') ? 'show' : '' }} {{ request()->is('admin/offer_product*') ? 'show' : '' }}"
                            id="offers">
                            <ul class="nav-second-level">
                                <li>
                                    <a href="{{ route('admin.offer.index') }}"
                                        class="nav-link {{ request()->is('admin/offer') || request()->is('admin/offer/*') ? 'active' : '' }}">
                                        <span>Customer Offer</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('admin.offer_product.index') }}"
                                        class="nav-link {{ request()->is('admin/offer_product') || request()->is('admin/offer_product/*') ? 'active' : '' }}">
                                        <span>
                                            Product Offer
                                        </span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                @endcan

                @can('customer_access')
                    <li class="{{ request()->is('admin/customers*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.customers.index') }}"
                            class="{{ request()->is('admin/customers') || request()->is('admin/customers/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fas fa-user">

                            </i>
                            <span>
                                {{ trans('cruds.customer.title') }}s
                            </span>
                        </a>
                    </li>
                @endcan

                @can('supplier_access')
                    <li class="{{ request()->is('admin/supplier*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.supplier.index') }}"
                            class="{{ request()->is('admin/supplier') || request()->is('admin/supplier/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-users">

                            </i>
                            <span>
                                {{ trans('cruds.supplier.title') }}s
                            </span>
                        </a>
                    </li>
                @endcan
                @can('requisition_access')
                    <li class="{{ request()->is('admin/requisition*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.requisition.index') }}"
                            class="{{ request()->is('admin/requisition') || request()->is('admin/requisition/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-shopping-basket">

                            </i>
                            <span>
                                Requisition
                            </span>
                        </a>
                    </li>
                @endcan
                
                @can('holiday')
                    <li class="{{ request()->is('admin/holiday*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.holiday.index') }}"
                            class="{{ request()->is('admin/holiday') || request()->is('admin/holiday/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-shopping-basket">

                            </i>
                            <span>
                                Holiday
                            </span>
                        </a>
                    </li>
                @endcan
                @can('purchase_access')
                    <li class="{{ request()->is('admin/purchase') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.purchase.index') }}"
                            class="{{ request()->is('admin/purchase') || request()->is('admin/purchase/') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-gift">

                            </i>
                            <span>
                                {{ trans('cruds.purchase.title') }}s
                            </span>
                        </a>
                    </li>
                @endcan
                @can('purchase_return_access')
                    <li class="{{ request()->is('admin/purchase_return') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.purchase_return.index') }}"
                            class="{{ request()->is('admin/purchase_return') || request()->is('admin/purchase_return/') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-gift">

                            </i>
                            <span>
                                Purchase Return
                            </span>
                        </a>
                    </li>
                @endcan
                <!--@can('purchase_temp_access')-->
                <!--    <li class="{{ request()->is('admin/purchase_temp*') ? 'menu-open menuitem-active' : '' }} ">-->
                <!--        <a href="{{ route('admin.purchase_temp.GetPurchaseTemp') }}"-->
                <!--            class="{{ request()->is('admin/purchase_temp') || request()->is('admin/purchase_temp/*') ? 'active' : '' }}">-->
                <!--            <i class="fa-fw nav-icon fa fa-gift">-->

                <!--            </i>-->
                <!--            <span>-->
                <!--                purchase_temp-->
                <!--            </span>-->
                <!--        </a>-->
                <!--    </li>-->
                <!--@endcan-->
                @can('stock_access')
                    <li class="{{ request()->is('admin/real_stock') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.real_stock.index') }}"
                            class="{{ request()->is('admin/real_stock') || request()->is('admin/real_stock/*') ? 'active' : 'text-danger' }}">
                            <i class="fa-fw nav-icon fa fa-boxes">

                            </i>
                            <span>
                                Real Stock
                            </span>
                        </a>
                    </li>
                @endcan
                @can('stock_access')
                <li class="{{ request()->is('admin/report/daily_stock') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.reports.daily_stock') }}"
                            class="{{ request()->is('admin/report/daily_stock') || request()->is('admin/report/daily_stock*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-capsules"></i>
                            <span>
                                Daily Stock
                            </span>
                        </a>
                    </li>
                @endcan
                @can('stock_access')
                    <li class="{{ request()->is('admin/stock') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.stock.index') }}"
                            class="{{ request()->is('admin/stock') || request()->is('admin/stock/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-boxes">

                            </i>
                            <span>
                                Stock
                            </span>
                        </a>
                    </li>
                @endcan
                @can('stock_adjust_access')
                    <li class="{{ request()->is('admin/stock-adjust*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.stock-adjust.index') }}"
                            class="{{ request()->is('admin/stock-adjust') || request()->is('admin/stock-adjust/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-gift"></i>
                            <span>Stock Adjust</span>
                        </a>
                    </li>
                @endcan

                <!--@can('transaction_access')-->
                <!--    <li class="{{ request()->is('admin/transaction*') ? 'menuitem-active' : '' }}">-->
                <!--        <a href="#transactions" data-toggle="collapse">-->
                <!--            <i class="fa-fw nav-icon fas fa-file-invoice-dollar"></i>-->
                <!--            <span>-->
                <!--                {{ trans('cruds.transactions.title') }}-->
                <!--            </span>-->
                <!--            <span class="menu-arrow"></span>-->
                <!--        </a>-->
                <!--        <div class="collapse {{ request()->is('admin/transaction*') ? 'show' : '' }}" id="transactions">-->
                <!--            <ul class="nav-second-level">-->
                <!--                <li>-->
                <!--                    <a href="{{ route('admin.transaction.index') }}"-->
                <!--                        class="{{ !request()->is('admin/transaction/heads') && (request()->is('admin/transaction') || request()->is('admin/transaction/*')) ? 'active' : '' }}">-->
                <!--                        <span>-->
                <!--                            {{ trans('cruds.transactions.title') }}-->
                <!--                        </span>-->
                <!--                    </a>-->
                <!--                </li>-->
                <!--                <li>-->
                <!--                    <a href="{{ route('admin.transaction.head.show') }}"-->
                <!--                        class="{{ request()->is('admin/transaction/heads') || request()->is('admin/transaction/heads') ? 'active' : '' }}">-->
                <!--                        <span>-->
                <!--                            {{ trans('cruds.transactions.trxhead') }}-->
                <!--                        </span>-->
                <!--                    </a>-->
                <!--                </li>-->
                <!--                <li>-->
                <!--                    <a href="{{ route('admin.reports.user_transac_history') }}"-->
                <!--                        class="{{ request()->is('admin/transaction/heads') || request()->is('admin/transaction/heads') ? 'active' : '' }}">-->
                <!--                        <span>-->
                <!--                            User Trx.-->
                <!--                        </span>-->
                <!--                    </a>-->
                <!--                </li>-->
                <!--                    <li class="nav-item">-->
                <!--                        <a href="{{ route('admin.reports.balance_per_day') }}"-->
                <!--                            class="nav-link {{ request()->is('admin/reports/balance_today') ? 'active' : '' }}">-->
                <!--                            <span>-->
                <!--                                Todays Balance Report-->
                <!--                            </span>-->
                <!--                        </a>-->
                <!--                    </li>-->
                                
                <!--            </ul>-->
                <!--        </div>-->

                <!--    </li>-->
                <!--@endcan-->
                @can('order_access')
                    <li class="{{ request()->is('admin/orders*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.orders.index') }}"
                            class="nav-link {{ request()->is('admin/orders') || request()->is('admin/orders/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fas fa-shopping-cart"></i>
                            <span>
                                {{ trans('cruds.order.title') }}
                            </span>
                        </a>
                    </li>
                @endcan
                @can('invoice_show')
                    <li class="{{ request()->is('admin/products*') ? 'menuitem-active' : '' }} {{ request()->is('admin/manufacturing-companies*') ? 'menuitem-active' : '' }} {{ request()->is('admin/product-forms*') ? 'menuitem-active' : '' }}">
                        <a href="#products" data-toggle="collapse">
                            <i class="fa-fw nav-icon fa fa-box"></i>
                            <span>
                                Invoice Module
                            </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse {{ request()->is('admin/invoice*') ? 'show' : '' }} {{ request()->is('admin/sales_return*') ? 'show' : '' }} {{ request()->is('admin/short_invoice*') ? 'show' : '' }}"
                            id="products">
                            <ul class="nav-second-level">
                                <li>
                                    <a href="{{ route('admin.invoice.index') }}"
                                        class="nav-link {{ request()->is('admin/invoice') || request()->is('admin/invoice/*') ? 'active' : '' }}">
                                        <i class="fa-fw nav-icon fas fa-receipt"></i>
                                        <span>
                                            Invoices
                                        </span>
                                    </a>
                                </li>
                                @can('sales_return_access')
                                <li>
                                    <a href="{{ route('admin.sales_return.index') }}"
                                        class="{{ request()->is('admin/sales_return') || request()->is('admin/sales_return/') ? 'active' : '' }}">
                                        <i class="fa-fw nav-icon fa fa-gift">
            
                                        </i>
                                        <span>
                                            Sales Return
                                        </span>
                                    </a>
                                </li>
                                @endcan
                                @can('short_invoice_access')
                                <li>
                                    <a href="{{ route('admin.short_invoice.index') }}"
                                        class="{{ request()->is('admin/short_invoice') || request()->is('admin/short_invoice/') ? 'active' : '' }}">
                                        <i class="fa-fw nav-icon fa fa-gift">
            
                                        </i>
                                        <span>
                                            Short Invoice
                                        </span>
                                    </a>
                                </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                @endcan
                @can('toplist_access')
                    <li class="{{ request()->is('admin/toplist*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.toplist.index') }}"
                            class="nav-link {{ request()->is('admin/toplist') || request()->is('admin/toplist/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fas fa-stopwatch-20"></i>
                            <span>
                                Toplist
                            </span>
                        </a>
                    </li>
                @endcan
                @can('purchase_suggestion')
                    <li class="nav-item">
                        <a href="{{ route('admin.reports.purchase_suggestion') }}"
                            class="nav-link {{ request()->is('admin/reports/purchase_suggestion') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fas fa-industry"></i>
                            <span>
                                Purchase Order
                            </span>
                        </a>
                    </li>
                @endcan
                @can('prediction')
                    <li class="nav-item">
                        <a href="{{ route('admin.prediction_view') }}"
                            class="nav-link {{ request()->is('admin/prediction_view') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fas fa-chart-bar"></i>
                            <span>
                                Prediction
                            </span>
                        </a>
                    </li>
                @endcan
                {{-- Reports Begin --}}
                @can('ledger_report')
                    <li class="nav-item">
                        <a href="{{ route('admin.reports.product_ledger') }}"
                            class="nav-link {{ request()->is('admin/reports/product_ledger') ? 'active' : '' }}">
                            <span>
                              product_ledger
                            </span>
                        </a>
                    </li>
                @endcan
                
                
                @can('reports')
                    <li class="{{ request()->is('admin/reports*') ? 'menu-open' : '' }}">
                        <a href="#reports" data-toggle="collapse">
                            <i class="fa-fw nav-icon fas fa-file-csv"></i>
                            <span>
                                {{ trans('cruds.reports.title') }}
                            </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="reports">
                            <ul class="nav-second-level">
                                <li>
                                    <a href="#sales_report" data-toggle="collapse">
                                        <span>
                                            Sales Report
                                        </span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <div class="collapse" id="sales_report">
                                        <ul class="nav-second-level">
                                            <li class="nav-item">
                                                <a href="{{ route('admin.reports.customer_sales') }}"
                                                    class="nav-link {{ request()->is('admin/reports/customer_sales') ? 'active' : '' }}">
                                                    <span>
                                                      Customer Sales
                                                    </span>
                                                </a>
                                            </li>
                                            <li class="nav-item">
                                                <a href="{{ route('admin.reports.deliveryman_profit_summary') }}"
                                                    class="nav-link {{ request()->is('admin/reports/deliveryman_profit_summary') ? 'active' : '' }}">
                                                    <span>
                                                        Delv. Man Sales Report 
                                                    </span>
                                                </a>
                                            </li>
                                            <li class="nav-item">
                                                <a href="{{ route('admin.reports.invoice_sales') }}"
                                                    class="nav-link {{ request()->is('admin/reports/invoice_sales') ? 'active' : '' }}">
                                                    <span>
                                                        Invoice/Shop Sales Report
                                                    </span>
                                                </a>
                                            </li>
                                            <li class="nav-item">
                                                <a href="{{ route('admin.reports.product_sales') }}"
                                                    class="nav-link {{ request()->is('admin/reports/product_sales') ? 'active' : '' }}">
                                                    <span>
                                                        Product Sales Report
                                                    </span>
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </li>
                                <li>
                                    <a href="#product_report" data-toggle="collapse">
                                        <span>
                                            Product Report
                                        </span>
                                        <span class="menu-arrow"></span>
                                    </a>
                                    <div class="collapse" id="product_report">
                                        <ul class="nav-second-level">
                                            <li class="nav-item">
                                                <a href="{{ route('admin.reports.purchase_product_report_view') }}"
                                                    class="nav-link {{ request()->is('admin/reports/purchase_product_report_view') ? 'active' : '' }}">
                                                    <span>
                                                        Product Purchase Report
                                                    </span>
                                                </a>
                                            </li>
                                            <li class="nav-item">
                                                <a href="{{ route('admin.reports.invoice_product_report_view') }}"
                                                    class="nav-link {{ request()->is('admin/reports/invoice_product_report_view') ? 'active' : '' }}">
                                                    <span>
                                                        Product Invoice Report
                                                    </span>
                                                </a>
                                            </li>
                                            <li class="nav-item">
                                                <a href="{{ route('admin.reports.short_supply') }}"
                                                    class="nav-link {{ request()->is('admin/reports/short_supply') ? 'active' : '' }}">
                                                    <span>
                                                        product Short Report
                                                    </span>
                                                </a>
                                            </li>
                                            <li class="nav-item">
                                                <a href="{{ route('admin.reports.return_supply') }}"
                                                    class="nav-link {{ request()->is('admin/reports/return_supply') ? 'active' : '' }}">
                                                    <span>
                                                        product Return Report
                                                    </span>
                                                </a>
                                            </li>
                                            <li class="nav-item">
                                                <a href="{{ route('admin.reports.product_profit') }}"
                                                    class="nav-link {{ request()->is('admin/reports/product_profit') ? 'active' : '' }}">
                                                    <span>
                                                        <!--{{__('cruds.reports.report')}}-->
                                                        Product_Profit/Loss Report 
                                                    </span>
                                                </a>
                                            </li>
                                            
                                        </ul>
                                    </div>
                                </li>
                                
                                
                                <li class="nav-item">
                                    <a href="{{ route('admin.reports.pending_product_view') }}"
                                        class="nav-link {{ request()->is('admin/reports/pending_product_view') ? 'active' : '' }}">
                                        <span>
                                           Pending Product Requisition
                                        </span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('admin.reports.product_last_sale_view') }}"
                                        class="nav-link {{ request()->is('admin/reports/product_last_sale_view') ? 'active' : '' }}">
                                        <span>
                                           Slow Moving Stock Report
                                        </span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('admin.reports.order_activity') }}"
                                        class="nav-link {{ request()->is('admin/reports/order-activity') ? 'active' : '' }}">
                                        <span>
                                           Order Activity Report
                                        </span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('admin.reports.drop_shop_list') }}"
                                        class="nav-link {{ request()->is('admin/reports/drop_shop_list') ? 'active' : '' }}">
                                        <span>
                                            Drop Shop List Report
                                        </span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('admin.reports.purchase_comparison_report_view') }}"
                                        class="nav-link {{ request()->is('admin/reports/purchase_comparison_report_view') ? 'active' : '' }}">
                                        <span>
                                            Purchase Comparison Report
                                        </span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                @endcan
                {{-- Reports End --}}
                @can('area_access')
                    <li class="{{ request()->is('admin/areas*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.areas.index') }}"
                            class="nav-link {{ request()->is('admin/areas') || request()->is('admin/areas/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fas fa-search-location">

                            </i>
                            <span>
                                {{ trans('cruds.area.title') }}
                            </span>
                        </a>
                    </li>
                @endcan
                @can('zone_access')
                    <li class="{{ request()->is('admin/zone*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.zones.index') }}"
                            class="nav-link {{ request()->is('admin/zones') || request()->is('admin/zones/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fas fa-map">

                            </i>
                            <span>
                                {{ trans('cruds.zone.title') }}
                            </span>
                        </a>
                    </li>
                @endcan
                @can('delivery_man_access')
                    <li class="{{ request()->is('admin/delivery-men*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.delivery-men.index') }}"
                            class="nav-link {{ request()->is('admin/delivery-men') || request()->is('admin/delivery-men/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fas fa-users-cog">

                            </i>
                            <span>
                                {{ trans('cruds.deliveryMan.title') }}
                            </span>
                        </a>
                    </li>
                @endcan
                @can('banner_access')
                    <li class="nav-item">
                        <a href="{{ route('admin.banner.index') }}"
                            class="nav-link {{ request()->is('admin/banner') || request()->is('admin/banner/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fas fa-images">

                            </i>
                            <span>
                                {{ trans('cruds.banner.title') }}
                            </span>
                        </a>
                    </li>
                @endcan
                @can('notification_access')
                    <li class="nav-item">
                        <a href="{{ route('admin.notification.index') }}"
                            class="nav-link {{ request()->is('admin/notification') || request()->is('admin/notification/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-bell">

                            </i>
                            <span>
                                {{ trans('cruds.notification.title') }}
                            </span>
                        </a>
                    </li>
                @endcan
                @can('notificationtype_access')
                    <li class="nav-item">
                        <a href="{{ route('admin.notificationtype.index') }}"
                            class="nav-link {{ request()->is('admin/notificationtype') || request()->is('admin/notificationtype/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-bell">

                            </i>
                            <span>
                                {{ trans('cruds.notificationtype.title') }}
                            </span>
                        </a>
                    </li>
                @endcan
                {{-- @can('requisition_access')
                    <li class="nav-item">
                        <a href="{{ route('admin.requisition.index') }}"
                            class="nav-link {{ request()->is('admin/requisition') || request()->is('admin/requisition/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-bell">

                            </i>
                            <span>
                                {{ trans('cruds.requisition.title') }}
                            </span>
                        </a>
                    </li>
                @endcan --}}
                {{-- Settings Begin --}}
                @can('settings_all')
                    <li class="{{ request()->is('admin/settings*') ? 'menu-open' : '' }}">
                        <a href="#settings" data-toggle="collapse">
                            <i class="fa-fw nav-icon fas fa-file-csv"></i>
                            <span>
                                {{ trans('cruds.settings.title') }}
                            </span>
                            <span class="menu-arrow"></span>
                        </a>
                        <div class="collapse" id="settings">
                            <ul class="nav-second-level">
                                {{-- @can('permission_access') --}}
                                <li>
                                    <a href="{{ route('admin.settings.preorder') }}"
                                        class="{{ request()->is('admin/settings/preorder') ? 'active' : '' }}">
                                        <span>
                                            {{ trans('cruds.settings.preorder') }}
                                        </span>
                                    </a>
                                </li>
                                {{-- @endcan --}}
                            </ul>
                        </div>

                    </li>
                @endcan

                @if (file_exists(app_path('Http/Controllers/Auth/ChangePasswordController.php')))
                    @can('profile_password_edit')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->is('profile/password') || request()->is('profile/password/*') ? 'active' : '' }}"
                                href="{{ route('profile.password.edit') }}">
                                <i class="fa-fw fas fa-key nav-icon">
                                </i>
                                <span>
                                    {{ trans('global.change_password') }}
                                </span>
                            </a>
                        </li>
                    @endcan
                @endif
                {{-- <li class="nav-item">
                    <a href="#" class="nav-link"
                        onclick="event.preventDefault(); document.getElementById('logoutform').submit();">
                        <i class="fas fa-fw fa-sign-out-alt nav-icon">

                        </i>
                        <span>{{ trans('global.logout') }}</span>
                    </a>
                </li> --}}

            </ul>
        </div>
        <!-- End Sidebar -->
    </div>
    <!-- Sidebar -left -->
</div>
