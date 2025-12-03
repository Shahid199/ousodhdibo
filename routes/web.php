<?php

use App\Http\Controllers\Admin\EmployeeDetailsController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\TransactionHeadController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

Route::redirect('/', '/login');
Route::get('/privacy', function () {
    return view('website.privacy');
});
//Route::get('/', 'WebsiteController@index')->name('home');
Route::get('/home', function () {
    if (session('status')) {
        return redirect()->route('admin.home')->with('status', session('status'));
    }
    return redirect()->route('admin.home');
});

Auth::routes(['register' => false]);


// All Ajax Query

Route::post('ajax/products', 'AjaxController@products')->name('ajax.products');
Route::post('ajax/get-sales-data', 'AjaxController@salesData')->name('ajax.salesData');
    // Route::post('ajax/get-order-data', 'AjaxController@orderData')->name('ajax.orderData');
Route::post('ajax/get-order-data', 'AjaxController@getOrderData')->name('ajax.getOrderData');
Route::post('ajax/purchase_products', 'AjaxController@purchase_product')->name('ajax.purchase_product');
Route::post('ajax/invoice_products', 'AjaxController@invoice_product')->name('ajax.invoice_product');
Route::post('ajax/short_invoice_products', 'AjaxController@short_invoice_product')->name('ajax.short_invoice_product');
Route::post('ajax/purchase_id', 'AjaxController@purchase_id')->name('ajax.purchase_id');
Route::post('ajax/sales_return_id', 'AjaxController@sales_return_id')->name('ajax.sales_return_id');
Route::post('ajax/short_invoice_id', 'AjaxController@short_invoice_id')->name('ajax.short_invoice_id');
Route::post('ajax/search_products', 'AjaxController@search_products')->name('ajax.search_products');
Route::post('ajax/manufacturingCompany', 'AjaxController@manufacturingCompany')->name('ajax.manufacturingCompany');
Route::post('ajax/productGenerics', 'AjaxController@productGenerics')->name('ajax.productGenerics');
Route::post('ajax/productForms', 'AjaxController@productForms')->name('ajax.productForms');
Route::post('ajax/shop', 'AjaxController@shop')->name('ajax.shop');
Route::post('ajax/order-status', 'AjaxController@orderStatus')->name('ajax.orderStatus');
Route::post('ajax/invoice-status', 'AjaxController@invoiceStatus')->name('ajax.invoiceStatus');
Route::post('ajax/product-status', 'AjaxController@productStatus')->name('ajax.productStatus');
Route::post('ajax/supplier-status', 'AjaxController@supplierStatus')->name('ajax.supplierStatus');
Route::post('ajax/supplier', 'AjaxController@supplier')->name('ajax.supplier');
Route::post('ajax/contact_person', 'AjaxController@contact_person')->name('ajax.contact_person');
Route::post('ajax/employee', 'AjaxController@employee')->name('ajax.employee');
Route::post('ajax/zone', 'AjaxController@zone')->name('ajax.zone');
Route::post('ajax/delivery', 'AjaxController@delivery')->name('ajax.delivery');
Route::post('ajax/activedelivery', 'AjaxController@activedelivery')->name('ajax.activedelivery');
Route::post('ajax/customer_status', 'AjaxController@customer_status')->name('ajax.customer_status');
Route::get('ajax/render_modal', 'AjaxController@render_modal')->name('ajax.render_modal');




Route::group(['prefix' => 'admin', 'as' => 'admin.', 'namespace' => 'Admin', 'middleware' => ['auth']], function () {
    Route::get('/', 'HomeController@index')->name('home');

    // Permissions
    Route::delete('permissions/destroy', 'PermissionsController@massDestroy')->name('permissions.massDestroy');
    Route::resource('permissions', 'PermissionsController');

    // Roles
    Route::delete('roles/destroy', 'RolesController@massDestroy')->name('roles.massDestroy');
    Route::resource('roles', 'RolesController');

    // Users
    Route::delete('users/destroy', 'UsersController@massDestroy')->name('users.massDestroy');
    Route::resource('users', 'UsersController');

    // Products
    Route::delete('products/destroy', 'ProductsController@massDestroy')->name('products.massDestroy');
    Route::post('products/media', 'ProductsController@storeMedia')->name('products.storeMedia');
    Route::post('products/ckmedia', 'ProductsController@storeCKEditorImages')->name('products.storeCKEditorImages');
    Route::post('products/status', 'ProductsController@status')->name('products.status');
    Route::get('products/import', 'ProductsController@import')->name('products.import');
    Route::get('products/title', 'ProductsController@title')->name('products.title');
    Route::get('products/marge', 'ProductsController@marge')->name('products.marge');
    Route::post('products/marge_product', 'ProductsController@marge_product')->name('products.marge_product');
    Route::get('products/stock_update', 'ProductsController@stock_update')->name('products.stock_update');
    Route::post('products/download', 'ProductsController@download')->name('products.download');



    Route::resource('products', 'ProductsController');

    // Manufacturing Company
    Route::delete('manufacturing-companies/destroy', 'ManufacturingCompanyController@massDestroy')->name('manufacturing-companies.massDestroy');
    Route::post('manufacturing-companies/status', 'ManufacturingCompanyController@status')->name('manufacturing-companies.status');
    Route::resource('manufacturing-companies', 'ManufacturingCompanyController');

    // Product Forms
    Route::delete('product-forms/destroy', 'ProductFormsController@massDestroy')->name('product-forms.massDestroy');
    Route::post('product-forms/status', 'ProductFormsController@status')->name('product-forms.status');
    Route::resource('product-forms', 'ProductFormsController');

    // Product Generics
    Route::delete('product-generics/destroy', 'ProductGenericsController@massDestroy')->name('product-generics.massDestroy');
    Route::post('product-generics/status', 'ProductGenericsController@status')->name('product-generics.status');
    Route::resource('product-generics', 'ProductGenericsController');

    //  Suppliers
    Route::delete('supplier/destroy', 'SupplierController@massDestroy')->name('supplier.massDestroy');
    Route::post('supplier/media', 'SupplierController@storeMedia')->name('supplier.storeMedia');
    Route::post('supplier/ckmedia', 'SupplierController@storeCKEditorImages')->name('supplier.storeCKEditorImages');
    Route::resource('supplier', 'SupplierController');

    //  Purchase
    Route::delete('purchase/destroy', 'PurchaseController@massDestroy')->name('purchase.massDestroy');
    Route::post('purchase/media', 'PurchaseController@storeMedia')->name('purchase.storeMedia');
    Route::post('purchase/ckmedia', 'PurchaseController@storeCKEditorImages')->name('purchase.storeCKEditorImages');
    Route::get('purchase/stockUpdate', 'PurchaseController@stockUpdate')->name('purchase.stockUpdate');
    Route::post('purchase/uploadCsv', 'PurchaseController@uploadCsv')->name('purchase.uploadCsv');
    Route::get('purchase/revert', 'PurchaseController@revertShow')->name('purchase.revertShow');
    Route::post('purchase/revert', 'PurchaseController@revertStore')->name('purchase.revertStore');
    Route::post('purchase/find', [\App\Http\Controllers\Api\AdminApiController::class, 'find_purchase'])->name('purchase.find');
    Route::resource('purchase', 'PurchaseController');
    //purchase product temp
    Route::post('purchase_temp/create','PurchaseTempController@store')->name('purchase_temp.create')->middleware('permissions:purchase_temp_store');
    Route::get('purchase_temp/create','PurchaseTempController@create')->name('purchase_temp.create')->middleware('permissions:purchase_temp_create');
    Route::get('purchase_temp','PurchaseTempController@index')->name('purchase_temp.GetPurchaseTemp')->middleware('permissions:purchase_temp_show');
    Route::get('purchase_temp/{purchase}','PurchaseTempController@show')->name('purchase_temp.show')->middleware('permissions:purchase_temp_details');
    Route::post('purchase_temp/{purchase}','PurchaseTempController@update')->name('purchase_temp.GetPurchaseTempProduct')->middleware('permissions:purchase_temp_update');
    Route::post('purchase_temp/purchase_qty_edit/{id}', 'PurchaseTempController@purchase_temp_qty_edit')->name('purchase_temp.qty');
    Route::post('purchase_temp/approve/{id}', 'PurchaseTempController@approve')->name('purchase_temp.approve');
    Route::get('purchase_temp/show/{purchase}','PurchaseTempController@edit')->name('purchase_temp.onlyShow');
    Route::post('purchase_temp/uploadCsv', 'PurchaseTempController@uploadCsv')->name('purchase_temp.uploadCsv');
    


    // PUrchased Product
    Route::post('purchase_qty_edit/{id}', 'PurchaseProductController@purchase_qty_edit')->name('purchase_product_qty.edit');
    // Stock
    Route::get('stock', 'StockController@index')->name('stock.index');
    Route::post('stock_backup', 'StockController@backup')->name('stock.backup');
    Route::post('stock_download', 'StockController@download')->name('stock.download');
    Route::post('stock_unit_price/{id}', 'StockAdjustController@stockUnitPrice')->name('stockUnitPrice.edit');
    Route::get('real_stock','StockController@real_stock')->middleware('permissions:stock_access')->name('real_stock.index');
    Route::post('real_stock_download','StockController@real_stock_download')->middleware('permissions:stock_access')->name('real_stock.download');
    
    //purchase return route
    Route::post('purchase_return/create','PurchaseReturnController@store')->name('purchase_return.create')->middleware('permissions:purchase_return_store');
    Route::get('purchase_return/create','PurchaseReturnController@create')->name('purchase_return.create')->middleware('permissions:purchase_return_create');
    Route::get('purchase_return/','PurchaseReturnController@index')->name('purchase_return.index')->middleware('permissions:purchase_return_show');
    Route::get('purchase_return/show/{purchase_return}','PurchaseReturnController@show')->name('purchase_return.show')->middleware('permissions:purchase_return_show_det');
    Route::post('purchase_return_approve/{id}','PurchaseReturnController@approve')->name('purchase_return.approve')->middleware('permissions:purchase_return_approve');
    
    //sales Return
    Route::post('sales_return/create','SalesReturnController@store')->name('sales_return.create')->middleware('permissions:sales_return_store');
    Route::get('sales_return/create','SalesReturnController@create')->name('sales_return.create')->middleware('permissions:sales_return_create');
    Route::get('sales_return/','SalesReturnController@index')->name('sales_return.index')->middleware('permissions:sales_return_show');
    Route::get('sales_return/show/{sales_return}','SalesReturnController@show')->name('sales_return.show')->middleware('permissions:sales_return_show_det');
    Route::post('sales_return_approve/{id}','SalesReturnController@approve')->name('sales_return.approve')->middleware('permissions:sales_return_approve');
    Route::post('sales_return_disapprove/{id}','SalesReturnController@disapprove')->name('sales_return.disapprove')->middleware('permissions:sales_return_disapprove');
    Route::post('sales_return_delete/{id}','SalesReturnController@delet')->name('sales_return.delete')->middleware('permissions:sales_return_delete');
    
    //short_invoice
    Route::post('short_invoice/create','ShortInvoiceController@store')->name('short_invoice.create')->middleware('permissions:short_invoice_store');
    Route::get('short_invoice/create','ShortInvoiceController@create')->name('short_invoice.create')->middleware('permissions:short_invoice_create');
    Route::get('short_invoice/','ShortInvoiceController@index')->name('short_invoice.index')->middleware('permissions:short_invoice_show');
    Route::get('short_invoice/show/{sales_return}','ShortInvoiceController@show')->name('short_invoice.show')->middleware('permissions:short_invoice_show_det');
    Route::post('short_invoice_approve/{id}','ShortInvoiceController@approve')->name('short_invoice.approve')->middleware('permissions:short_invoice_approve');
    Route::post('short_invoice_disapprove/{id}','ShortInvoiceController@disapprove')->name('short_invoice.disapprove')->middleware('permissions:short_invoice_disapprove');
    Route::post('short_invoice_delete/{id}','ShortInvoiceController@delet')->name('short_invoice.delete')->middleware('permissions:short_invoice_delete');
    
    // Stock Adjust
    Route::resource('stock-adjust', 'StockAdjustController');

    // Area
    Route::delete('areas/destroy', 'AreaController@massDestroy')->name('areas.massDestroy');
    Route::post('areas/status', 'AreaController@status')->name('areas.status')->middleware('permissions:area_edit');
    Route::resource('areas', 'AreaController');

    // Zone
    Route::delete('zones/destroy', 'ZoneController@massDestroy')->name('zones.massDestroy');
    Route::get('zones/status', 'ZoneController@status')->name('zones.status');
    Route::resource('zones', 'ZoneController');
    Route::get('/admin/areas/list', function (Request $request) {
            $query = $request['q'];
            $area = \App\Models\Area::where('area_name', 'LIKE', '%' . $query . '%')
                ->select('id', 'area_name')
                ->get();
            return response()->json($area);
        })->name('areas.list');
    Route::post('areas/customer_area_update',function(Request $request){
        $area_id = $request->area_id;
        $customer_id = $request->customer_id;
        $zone_id = DB::table('area_zone')
                        ->where('area_id', $area_id)
                        ->select('zone_id')
                        ->first();
        \App\Models\Customer::where('id', $customer_id)->update([
            'area_id' => $area_id,
            'zone_id' => $zone_id->zone_id,
        ]);
    })->name('areas.customer_update');
    // Delivery Man
    Route::delete('delivery-men/destroy', 'DeliveryManController@massDestroy')->name('delivery-men.massDestroy');
    Route::post('delivery-men/media', 'DeliveryManController@storeMedia')->name('delivery-men.storeMedia');
    Route::post('delivery-men/ckmedia', 'DeliveryManController@storeCKEditorImages')->name('delivery-men.storeCKEditorImages');
    Route::resource('delivery-men', 'DeliveryManController');

    // Order Product
    Route::delete('order-products/destroy', 'OrderProductController@massDestroy')->name('order-products.massDestroy');
    Route::resource('order-products', 'OrderProductController');

    // Orders
    Route::delete('orders/destroy', 'OrdersController@massDestroy')->name('orders.massDestroy');
    Route::post('orders/products', 'OrdersController@products')->name('orders.products');
    Route::post('orders/adjust', 'OrdersController@adjust')->name('orders.adjust');
    Route::get('orders/invoiceGenerate', 'OrdersController@invoiceGenerate')->name('orders.invoiceGenerate');
    Route::post('orders/status', 'OrdersController@status')->name('orders.status')->middleware('permissions:order_edit');
    Route::post('orders/mass_status_update', 'OrdersController@mass_status_update')->name('orders.mass_status_update')->middleware('permissions:order_edit');
    Route::get('orders/updatePrice', 'OrdersController@updatePrice')->name('orders.updatePrice');
    Route::post('orders/re-order/{id}', 'OrdersController@reOrder')->name('orders.reOrder');

    Route::resource('orders', 'OrdersController');

    // Invoice
    Route::get('invoice/data', 'InvoiceController@data')->name('invoice.data');
    Route::post('invoice/status', 'InvoiceController@status')->name('invoice.status');
    Route::post('invoice/generateInvoice', 'InvoiceController@generateInvoice')->name('invoice.generateInvoice');
    Route::post('invoice/assign_user', 'InvoiceController@assign_user')->name('invoice.assign_user');
    Route::post('invoice/remove_user', 'InvoiceController@remove_user')->name('invoice.remove_user');
    Route::post('invoice/update_discount', 'InvoiceController@update_discount')->name('invoice.update_discount');
    Route::post('invoice/mass_change_status', 'InvoiceController@mass_change_status')->name('invoice.mass_change_status');
    Route::post('invoice/re_change_status', 'InvoiceController@re_change_status')->name('invoice.re_change_status');

    Route::get('invoice/all','InvoiceController@all')->name('invoice.all');
    
    Route::resource('invoice', 'InvoiceController');

    // Banner
    Route::delete('banner/destroy', 'BannerController@massDestroy')->name('banner.massDestroy');
    Route::post('banner/media', 'BannerController@storeMedia')->name('banner.storeMedia');
    Route::post('banner/ckmedia', 'BannerController@storeCKEditorImages')->name('banner.storeCKEditorImages');
    Route::resource('banner', 'BannerController');

    // Notification
    Route::delete('notification/destroy', 'NotificationController@massDestroy')->name('notification.massDestroy');
    Route::post('notification/media', 'NotificationController@storeMedia')->name('notification.storeMedia');
    Route::post('notification/ckmedia', 'NotificationController@storeCKEditorImages')->name('notification.storeCKEditorImages');
    Route::resource('notification', 'NotificationController');

    // Notification Type
    Route::delete('notificationtype/destroy', 'NotificationTypeController@massDestroy')->name('notificationtype.massDestroy');
    Route::post('notificationtype/media', 'NotificationTypeController@storeMedia')->name('notificationtype.storeMedia');
    Route::post('notificationtype/ckmedia', 'NotificationTypeController@storeCKEditorImages')->name('notificationtype.storeCKEditorImages');
    Route::resource('notificationtype', 'NotificationTypeController');

    // Requisition

    //    Route::get('requisition/add', 'RequisitionController@add')->name('requisition.add');
    
    Route::get('/requisition/print-user/{user_id}/{requisition_id}', 'RequisitionController@printUser')->name('rquisition.printexe');
    Route::get('/requisition/print0-user/{user_id}/{requisition_id}', 'RequisitionController@print0User')->name('rquisition.print0exe');
    Route::get('/requisition/printdown/{user_id}/{requisition_id}', 'RequisitionController@printdown')->name('rquisition.printdown');
    
    Route::get('admin/requisition/{id}/purchase-executive', 'RequisitionController@purchaseExecutive')->name('requisition.purchase_executive');
    Route::post('requisition/export', 'RequisitionController@exportCsv')->name('requisition.exportCsv');
    Route::post('requisition/export_new', 'RequisitionController@exportCsvNew')->name('requisition.exportCsvNew');
    Route::get('requisition/print/{id}', 'RequisitionController@print')->name('requisition.print');
    Route::get('requisition/print_new/{id}', 'RequisitionController@printNew')->name('requisition.print_new');
    Route::get('requisition/printnew0/{id}', 'RequisitionController@printnew0')->name('requisition.printnew0');
    Route::get('requisition/print0/{id}', 'RequisitionController@print0')->name('requisition.print0');
    Route::post('requisition/generateRequisition', 'RequisitionController@generateRequisition')->name('requisition.generateRequisition');

    Route::post('requisition/save-database/{id}', 'RequisitionController@saveDatabase')->name('requisition.saveDatabase');

    Route::resource('requisition', 'RequisitionController', ['except' => 'store']);



    // Top list

    Route::resource('toplist', 'TopListController');

    // Reports
    Route::get('reports/stock', 'ReportsController@stock')->name('reports.stock')->middleware('permissions:stock_access');
    Route::post('reports/stock_regenerate', 'ReportsController@stock_regenerate')->name('reports.stock_regenerate')->middleware('permissions:stock_access');
    Route::get('reports/order_sales', 'ReportsController@order_sales')->name('reports.order_sales')->middleware('permissions:reports');
    Route::get('reports/order_sales_download', 'ReportsController@order_sales_download')->name('reports.order_sales_download')->middleware('permissions:reports');
    Route::get('reports/invoice_sales', 'ReportsController@invoice_sales')->name('reports.invoice_sales')->middleware('permissions:reports');
    Route::get('reports/invoice_sales_download', 'ReportsController@invoice_sales_download')->name('reports.invoice_sales_download')->middleware('permissions:reports');
     Route::get('reports/invoice_sales_download_sum', 'ReportsController@invoice_sales_download_sum')->name('reports.invoice_sales_download_sum')->middleware('permissions:reports');
    Route::get('reports/toplist', 'ReportsController@toplist')->name('reports.toplist')->middleware('permissions:reports');
    Route::get('reports/toplist_download', 'ReportsController@toplist_download')->name('reports.toplist_download')->middleware('permissions:reports');
    Route::get('reports/product_sales', 'ReportsController@product_sales')->name('reports.product_sales')->middleware('permissions:reports');
    Route::get('reports/product_sales_download', 'ReportsController@product_sales_download')->name('reports.product_sales_download')->middleware('permissions:reports');
    Route::get('reports/shop_sales', 'ReportsController@shop_sales')->name('reports.shop')->middleware('permissions:reports');
    Route::get('reports/shop_sales_download', 'ReportsController@shop_sales_download')->name('reports.shop_download')->middleware('permissions:reports');
    Route::get('reports/short_return', 'ReportsController@short_return')->name('reports.short_return')->middleware('permissions:reports');
    Route::get('reports/short_return_download', 'ReportsController@short_return_download')->name('reports.short_return_download')->middleware('permissions:reports');
    Route::get('reports/product_short_return', 'ReportsController@product_short_return')->name('reports.product_short_return')->middleware('permissions:reports');
    Route::get('reports/product_short_return_download', 'ReportsController@product_short_return_download')->name('reports.product_short_return_download')->middleware('permissions:reports');
    Route::get('reports/product_full_short_return', 'ReportsController@product_full_short_return')->name('reports.product_full_short_return')->middleware('permissions:reports');
    Route::get('reports/product_full_short_return_download', 'ReportsController@product_full_short_return_download')->name('reports.product_full_short_return_download')->middleware('permissions:reports');
    Route::get('reports/full_short_return', 'ReportsController@full_short_return')->name('reports.full_short_return')->middleware('permissions:reports');
    Route::get('reports/full_short_return_download', 'ReportsController@full_short_return_download')->name('reports.full_short_return_download')->middleware('permissions:reports');
    Route::get('reports/trial_balance', 'ReportsController@trial_balance')->name('reports.trial_balance')->middleware('permissions:reports');
    Route::get('reports/trial_balance_download', 'ReportsController@trial_balance_download')->name('reports.trial_balance_download')->middleware('permissions:reports');
    Route::get('reports/addtional_discount', 'ReportsController@addtional_discount')->name('reports.addtional_discount')->middleware('permissions:reports');
    Route::get('reports/addtional_discount_download', 'ReportsController@addtional_discount_download')->name('reports.addtional_discount_download')->middleware('permissions:reports');
    Route::get('reports/balance', 'ReportsController@balance')->name('reports.balance')->middleware('permissions:reports');
    Route::get('reports/balance_download', 'ReportsController@balance_download')->name('reports.balance_download')->middleware('permissions:reports');
    
    Route::get('reports/deliveryman_profit', 'ReportsController@deliveryman_profit')->name('reports.deliveryman_profit')->middleware('permissions:reports');
    Route::get('reports/deliveryman_profit_summary', 'ReportsController@deliveryman_profit_summary')->name('reports.deliveryman_profit_summary')->middleware('permissions:reports');
    
    Route::get('reports/deliveryman_profit_download', 'ReportsController@deliveryman_profit_download')->name('reports.deliveryman_profit_download')->middleware('permissions:reports');
    Route::get('reports/deliveryman_profit_summary_download', 'ReportsController@deliveryman_profit_summary_download')->name('reports.deliveryman_profit_summary_download')->middleware('permissions:reports');

    Route::get('reports/deliveryman_profit_db', 'ReportsController@deliveryman_profit_summary_db')->name('reports.deliveryman_profit_summary_db')->middleware('permissions:reports');
    Route::get('reports/deliveryman_profit_db_download', 'ReportsController@deliveryman_profit_summary_db_download')->name('reports.deliveryman_profit_summary_db_download')->middleware('permissions:reports');
    
    Route::get('reports/drop_shop_list', 'ReportsController@drop_shop_list')->name('reports.drop_shop_list')->middleware('permissions:reports');
    Route::get('reports/drop_shop_list_download', 'ReportsController@drop_shop_list_download')->name('reports.drop_shop_list_download')->middleware('permissions:reports');
    Route::get('reports/total_sales_summary', 'ReportsController@total_sales_summary')->name('reports.total_sales_summary')->middleware('permissions:reports');
    Route::get('reports/total_sales_summary_download', 'ReportsController@total_sales_summary_download')->name('reports.total_sales_summary_download')->middleware('permissions:reports');
    Route::get('reports/toplist_due', 'ReportsController@toplist_due')->name('reports.toplist_due')->middleware('permissions:reports');
    Route::get('reports/toplist_due_download', 'ReportsController@toplist_due_download')->name('reports.toplist_due_download')->middleware('permissions:reports');
    Route::get('reports/product_profit', 'ReportsController@product_profit')->name('reports.product_profit')->middleware('permissions:reports');
    Route::get('reports/product_profit_download', 'ReportsController@product_profit_download')->name('reports.product_profit_download')->middleware('permissions:reports');
    Route::get('reports/products_short_return', 'ReportsController@products_short_return')->name('reports.products_short_return')->middleware('permissions:reports');
    Route::get('reports/products_short_return_download', 'ReportsController@products_short_return_download')->name('reports.products_short_return_download')->middleware('permissions:reports');
    Route::get('reports/products_return', 'ReportsController@products_return')->name('reports.products_return')->middleware('permissions:reports');
    Route::get('reports/products_return_download', 'ReportsController@products_return_download')->name('reports.products_return_download')->middleware('permissions:reports');
    Route::get('reports/prod_in_out', 'ReportsController@prod_in_out')->name('reports.prod_in_out')->middleware('permissions:reports');
    
    Route::get('reports/product_ledger', 'ReportsController@product_ledger')->name('reports.product_ledger')->middleware('permissions:reports');
    Route::get('reports/product_ledger_download', 'ReportsController@product_ledger_download')->name('reports.product_ledger_download')->middleware('permissions:reports');
    
    Route::get('reports/balance_per_day', 'ReportsController@balance_per_day')->name('reports.balance_per_day')->middleware('permissions:reports');
    Route::get('reports/prediction', 'ReportsController@prediction')->name('reports.prediction')->middleware('permissions:reports');
    Route::get('reports/check_invoice', 'ReportsController@check_invoice')->name('reports.check_invoice')->middleware('permissions:reports');
    // Settings
    Route::get('/settings/preorder', 'SiteSettingController@preOrder')->name('settings.preorder')->middleware('permissions:settings_all');
    Route::post('/settings/preorder', 'SiteSettingController@storePreOrder')->name('settings.preorder.post')->middleware('permissions:settings_all');
    Route::get('reports/user_transac_history', 'ReportsController@user_transac_history')->name('reports.user_transac_history')->middleware('permissions:transaction_access');

    // Customer
    Route::delete('customers/destroy', 'CustomerController@massDestroy')->name('customers.massDestroy');
    Route::post('customers/media', 'CustomerController@storeMedia')->name('customers.storeMedia');
    Route::post('customers/ckmedia', 'CustomerController@storeCKEditorImages')->name('customers.storeCKEditorImages');
    Route::post('customers/zone', 'CustomerController@zone')->name('customers.zone');
    Route::post('customers/area', 'CustomerController@area')->name('customers.area');
    Route::post('customers/status', 'CustomerController@status')->name('customers.status');
    Route::get('customers/product_show',
         function () {
                 $status = DB::table('product_show')
                 ->first();
                $status = $status->status;
                // Pass the result to the view
                return view('admin.customers.product_show', compact('status'));
          }
        )->name('customers.product_show')->middleware('permissions:product_show_permission');
    Route::post('customers/product_show_save', 'CustomerController@product_show_save')->name('customers.product_show_save')->middleware('permissions:product_show_permission');
    Route::post('customers/updatemacstatus', 'CustomerController@updatemacstatus')->name('customers.updatemacstatus');
    Route::resource('customers', 'CustomerController');

    // profile

    Route::get('/profile',[EmployeeDetailsController::class,'show'])->name('get.profile');
    Route::post('/profile',[EmployeeDetailsController::class,'update'])->name('update.profile');

    // transactions
    Route::prefix('transaction')->group(function () {
        // transactions
        Route::get('/',[TransactionController::class,'index'])->name('transaction.index')->middleware('permissions:transaction_access');
        Route::get('show/{transaction}',[TransactionController::class,'show'])->name('transaction.show')->middleware('permissions:transaction_view');
        Route::get('create',[TransactionController::class,'create'])->name('transaction.create')->middleware('permissions:transaction_create');
        Route::post('store',[TransactionController::class,'store'])->name('transaction.store')->middleware('permissions:transaction_create');

        //other form api routes
        Route::get('fetch_ref_details',[TransactionController::class,'fetch_ref_details'])->middleware('permissions:transaction_create');
        Route::get('getdata',[TransactionController::class,'getdata'])->middleware('permissions:transaction_create');
        Route::get('get_salary_loan_data',[TransactionController::class,'get_salary_loan_data'])->middleware('permissions:transaction_create');
        Route::get('reference_data',[TransactionController::class,'reference_data'])->middleware('permissions:transaction_create');
        
        //trx head
        Route::get('heads',[TransactionHeadController::class,'show'])->name('transaction.head.show')->middleware('permissions:transaction_head_view');
        Route::get('heads/create',[TransactionHeadController::class,'create'])->name('transaction.head.create')->middleware('permissions:transaction_head_create');
        Route::post('heads/store',[TransactionHeadController::class,'store'])->name('transaction.head.store')->middleware('permissions:transaction_head_create');
        Route::post('heads/toggle_status/{transaction}',[TransactionHeadController::class,'toggle_head_status'])->name('transaction.toggle_head_status.post')->middleware('permissions:transaction_head_create');
    });
});
Route::group(['prefix' => 'profile', 'as' => 'profile.', 'namespace' => 'Auth', 'middleware' => ['auth']], function () {
    // Change password
    if (file_exists(app_path('Http/Controllers/Auth/ChangePasswordController.php'))) {
        Route::get('password', 'ChangePasswordController@edit')->name('password.edit');
        Route::post('password', 'ChangePasswordController@update')->name('password.update');
        Route::post('profile', 'ChangePasswordController@updateProfile')->name('password.updateProfile');
        Route::post('profile/destroy', 'ChangePasswordController@destroy')->name('password.destroyProfile');
    }
});


