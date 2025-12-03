x<div class="left-side-menu">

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
                @can('purchase_temp_access')
                    <li class="{{ request()->is('admin/purchase_temp*') ? 'menu-open menuitem-active' : '' }} ">
                        <a href="{{ route('admin.purchase_temp.GetPurchaseTemp') }}"
                            class="{{ request()->is('admin/purchase_temp') || request()->is('admin/purchase_temp/*') ? 'active' : '' }}">
                            <i class="fa-fw nav-icon fa fa-gift">

                            </i>
                            <span>
                                purchase_temp
                            </span>
                        </a>
                    </li>
                @endcan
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
                
                    <!--<li class="{{ request()->is('admin/invoice*') ? 'menu-open menuitem-active' : '' }} ">-->
                    <!--    <a href="{{ route('admin.invoice.index') }}"-->
                    <!--        class="nav-link {{ request()->is('admin/invoice') || request()->is('admin/invoice/*') ? 'active' : '' }}">-->
                    <!--        <i class="fa-fw nav-icon fas fa-receipt"></i>-->
                    <!--        <span>-->
                    <!--            Invoice-->
                    <!--        </span>-->
                    <!--    </a>-->
                    <!--</li>-->
                    <!--@can('sales_return_access')-->
                    <!--    <li class="{{ request()->is('admin/sales_return') ? 'menu-open menuitem-active' : '' }} ">-->
                    <!--        <a href="{{ route('admin.sales_return.index') }}"-->
                    <!--            class="{{ request()->is('admin/sales_return') || request()->is('admin/sales_return/') ? 'active' : '' }}">-->
                    <!--            <i class="fa-fw nav-icon fa fa-gift">-->
    
                    <!--            </i>-->
                    <!--            <span>-->
                    <!--                Sales Return-->
                    <!--            </span>-->
                    <!--        </a>-->
                    <!--    </li>-->
                    <!--@endcan-->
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
                {{-- Reports Begin --}}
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
                                <!--@can('stock_access')-->
                                <!--    <li>-->
                                <!--        <a href="{{ route('admin.reports.stock') }}"-->
                                <!--            class="{{ request()->is('admin/reports/stock') ? 'active' : '' }}">-->
                                <!--            <span>-->
                                <!--                {{ trans('cruds.reports.stock') }}-->
                                <!--            </span>-->
                                <!--        </a>-->
                                <!--    </li>-->
                                <!--@endcan-->
                                
                                <!--<li>-->
                                <!--    <a href="{{ route('admin.reports.order_sales') }}"-->
                                <!--        class="{{ request()->is('admin/reports/order_sales') ? 'active' : '' }}">-->
                                <!--        <span>-->
                                <!--            {{ trans('cruds.reports.order_sales') }} Report-->
                                <!--        </span>-->
                                <!--    </a>-->
                                <!--</li>-->
                                {{-- @endcan --}}
                                {{-- @can('role_access') --}}
                        <li class="nav-item">
                                    <a href="{{ route('admin.reports.product_ledger') }}"
                                        class="nav-link {{ request()->is('admin/reports/product_ledger') ? 'active' : '' }}">
                                        <span>
                                          product_ledger
                                        </span>
                                    </a>
                        </li>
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
                                        <a href="{{ route('admin.reports.deliveryman_profit') }}"
                                            class="nav-link {{ request()->is('admin/reports/deliveryman_profit') ? 'active' : '' }}">
                                            <span>
                                                <!--{{__('cruds.reports.report')}}-->
                                                Toplist Sales Report 
                                            </span>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('admin.reports.deliveryman_profit_summary') }}"
                                            class="nav-link {{ request()->is('admin/reports/deliveryman_profit_summary') ? 'active' : '' }}">
                                            <span>
                                                <!--{{__('cruds.reports.report')}}-->
                                                Delv. Man Sales Report 
                                            </span>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('admin.reports.deliveryman_profit_summary_db') }}"
                                            class="nav-link {{ request()->is('admin/reports/deliveryman_profit_summary_db') ? 'active' : '' }}">
                                            <span>
                                                <!--{{__('cruds.reports.report')}}-->
                                                Delv. Man Sales Report(DB) 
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
                                        <li class="nav-item">
                                    <a href="{{ route('admin.reports.check_invoice') }}"
                                        class="nav-link {{ request()->is('admin/reports/check_invoice') ? 'active' : '' }}">
                                        <span>
                                            Check Invoice Report
                                        </span>
                                    </a>
                                </li>
                                </ul>
                            </li>
                                <li class="nav-item">
                                    <a href="{{ route('admin.reports.full_short_return') }}"
                                        class="nav-link {{ request()->is('admin/reports/full_short_return') ? 'active' : '' }}">
                                        <span>
                                            Inv. Full S/R Report
                                        </span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('admin.reports.addtional_discount') }}"
                                        class="nav-link {{ request()->is('admin/reports/addtional_discount') ? 'active' : '' }}">
                                        <span>
                                           Add. Disc. Report
                                        </span>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('admin.reports.toplist_due') }}"
                                        class="nav-link {{ request()->is('admin/reports/toplist_due') ? 'active' : '' }}">
                                        <span>
                                            <!--{{__('cruds.reports.report')}}-->
                                            Toplist Due Report 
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
                                <!--<li class="nav-item">-->
                                <!--    <a href="{{ route('admin.reports.toplist') }}"-->
                                <!--        class="nav-link {{ request()->is('admin/reports/toplist') ? 'active' : '' }}">-->
                                <!--        <span>-->
                                <!--            {{ trans('cruds.reports.toplist') }} Sales Report-->
                                <!--        </span>-->
                                <!--    </a>-->
                                <!--</li>-->
                                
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
                                        <a href="{{ route('admin.reports.products_short_return') }}"
                                            class="nav-link {{ request()->is('admin/reports/products_short_return') ? 'active' : '' }}">
                                            <span>
                                                product Short Report
                                            </span>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('admin.reports.products_return') }}"
                                            class="nav-link {{ request()->is('admin/reports/products_return') ? 'active' : '' }}">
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
                                    <li class="nav-item">
                                        <a href="{{ route('admin.reports.prod_in_out') }}"
                                            class="nav-link {{ request()->is('admin/reports/prod_in_out') ? 'active' : '' }}">
                                            <span>
                                                <!--{{__('cruds.reports.report')}}-->
                                                Product In/Out Report 
                                            </span>
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </li>
                                <!--<li class="nav-item">-->
                                <!--    <a href="{{ route('admin.reports.shop') }}"-->
                                <!--        class="nav-link {{ request()->is('admin/reports/shop') ? 'active' : '' }}">-->
                                <!--        <span>-->
                                <!--            {{ trans('cruds.reports.shop') }} Report-->
                                <!--        </span>-->
                                <!--    </a>-->
                                <!--</li>-->
                                <!--{{-- <li class="nav-item">-->
                                <!--    <a href="{{ route('admin.reports.short_return') }}"-->
                                <!--        class="nav-link {{ request()->is('admin/reports/short_return') ? 'active' : '' }}">-->
                                <!--        <span>-->
                                <!--            Order {{ trans('cruds.reports.short_return') }} Report-->
                                <!--        </span>-->
                                <!--    </a>-->
                                <!--</li> --}}-->
                                <!--<li class="nav-item">-->
                                <!--    <a href="{{ route('admin.reports.product_short_return') }}"-->
                                <!--        class="nav-link {{ request()->is('admin/reports/product_short_return') ? 'active' : '' }}">-->
                                <!--        <span>-->
                                <!--            Shop Full {{ trans('cruds.reports.short_return') }} Report-->
                                <!--        </span>-->
                                <!--    </a>-->
                                <!--</li>-->
                                <!--<li class="nav-item">-->
                                <!--    <a href="{{ route('admin.reports.product_full_short_return') }}"-->
                                <!--        class="nav-link {{ request()->is('admin/reports/product_full_short_return') ? 'active' : '' }}">-->
                                <!--        <span>-->
                                <!--            Product Full {{ trans('cruds.reports.short_return') }} Report-->
                                <!--        </span>-->
                                <!--    </a>-->
                                <!--</li>-->
                        <li>
                            <a href="#trx_report" data-toggle="collapse">
                                <span>
                                    Trx. Report
                                </span>
                                <span class="menu-arrow"></span>
                            </a>
                            <div class="collapse" id="trx_report">
                                <ul class="nav-second-level">
                                    <li class="nav-item">
                                        <a href="{{ route('admin.reports.balance') }}"
                                            class="nav-link {{ request()->is('admin/reports/balance') ? 'active' : '' }}">
                                            <span>
                                                Balance Report
                                            </span>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('admin.reports.trial_balance') }}"
                                            class="nav-link {{ request()->is('admin/reports/trial_balance') ? 'active' : '' }}">
                                            <span>
                                                Trial Balance  Report
                                            </span>
                                        </a>
                                    </li>
                            </ul>
                        </li>
                                <!--<li class="nav-item">-->
                                <!--    <a href="{{ route('admin.reports.deliveryman_profit') }}"-->
                                <!--        class="nav-link {{ request()->is('admin/reports/deliveryman_profit') ? 'active' : '' }}">-->
                                <!--        <span>-->
                                <!--            {{ __('cruds.deliveryMan.title') . ' ' . __('global.wise') . ' ' . __('global.profit') }}-->
                                <!--        </span>-->
                                <!--    </a>-->
                                <!--</li>-->
                                <!--<li class="nav-item">-->
                                <!--    <a href="{{ route('admin.reports.total_sales_summary') }}"-->
                                <!--        class="nav-link {{ request()->is('admin/reports/total_sales_summary') ? 'active' : '' }}">-->
                                <!--        <span>-->
                                            <!--{{__('cruds.reports.report')}}-->
                                <!--            Total Sales Summary Report-->
                                <!--        </span>-->
                                <!--    </a>-->
                                <!--</li>-->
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
                @can('order_product_access')
                    {{--                    <li class="nav-item"> --}}
                    {{--                        <a href="{{ route("admin.order-products.index") }}" --}}
                    {{--                           class="nav-link {{ request()->is("admin/order-products") || request()->is("admin/order-products/*") ? "active" : "" }}"> --}}
                    {{--                            <i class="fa-fw nav-icon fas fa-cogs"> --}}

                    {{--                            </i> --}}
                    {{--                            <span> --}}
                    {{--                                    {{ trans('cruds.orderProduct.title') }} --}}
                    {{--                                </span> --}}
                    {{--                        </a> --}}
                    {{--                    </li> --}}
                @endcan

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
