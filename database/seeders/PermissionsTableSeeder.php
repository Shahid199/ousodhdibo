<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionsTableSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            [
                'id'    => 1,
                'title' => 'user_management_access',
            ],
            [
                'id'    => 2,
                'title' => 'permission_create',
            ],
            [
                'id'    => 3,
                'title' => 'permission_edit',
            ],
            [
                'id'    => 4,
                'title' => 'permission_show',
            ],
            [
                'id'    => 5,
                'title' => 'permission_delete',
            ],
            [
                'id'    => 6,
                'title' => 'permission_access',
            ],
            [
                'id'    => 7,
                'title' => 'role_create',
            ],
            [
                'id'    => 8,
                'title' => 'role_edit',
            ],
            [
                'id'    => 9,
                'title' => 'role_show',
            ],
            [
                'id'    => 10,
                'title' => 'role_delete',
            ],
            [
                'id'    => 11,
                'title' => 'role_access',
            ],
            [
                'id'    => 12,
                'title' => 'user_create',
            ],
            [
                'id'    => 13,
                'title' => 'user_edit',
            ],
            [
                'id'    => 14,
                'title' => 'user_show',
            ],
            [
                'id'    => 15,
                'title' => 'user_delete',
            ],
            [
                'id'    => 16,
                'title' => 'user_access',
            ],
            [
                'id'    => 17,
                'title' => 'product_create',
            ],
            [
                'id'    => 18,
                'title' => 'product_edit',
            ],
            [
                'id'    => 19,
                'title' => 'product_show',
            ],
            [
                'id'    => 20,
                'title' => 'product_delete',
            ],
            [
                'id'    => 21,
                'title' => 'product_access',
            ],
            [
                'id'    => 22,
                'title' => 'manufacturing_company_create',
            ],
            [
                'id'    => 23,
                'title' => 'manufacturing_company_edit',
            ],
            [
                'id'    => 24,
                'title' => 'manufacturing_company_show',
            ],
            [
                'id'    => 25,
                'title' => 'manufacturing_company_delete',
            ],
            [
                'id'    => 26,
                'title' => 'manufacturing_company_access',
            ],
            [
                'id'    => 27,
                'title' => 'product_form_create',
            ],
            [
                'id'    => 28,
                'title' => 'product_form_edit',
            ],
            [
                'id'    => 29,
                'title' => 'product_form_show',
            ],
            [
                'id'    => 30,
                'title' => 'product_form_delete',
            ],
            [
                'id'    => 31,
                'title' => 'product_form_access',
            ],
            [
                'id'    => 32,
                'title' => 'product_generic_create',
            ],
            [
                'id'    => 33,
                'title' => 'product_generic_edit',
            ],
            [
                'id'    => 34,
                'title' => 'product_generic_show',
            ],
            [
                'id'    => 35,
                'title' => 'product_generic_delete',
            ],
            [
                'id'    => 36,
                'title' => 'product_generic_access',
            ],
            [
                'id'    => 37,
                'title' => 'area_create',
            ],
            [
                'id'    => 38,
                'title' => 'area_edit',
            ],
            [
                'id'    => 39,
                'title' => 'area_show',
            ],
            [
                'id'    => 40,
                'title' => 'area_delete',
            ],
            [
                'id'    => 41,
                'title' => 'area_access',
            ],
            [
                'id'    => 42,
                'title' => 'zone_create',
            ],
            [
                'id'    => 43,
                'title' => 'zone_edit',
            ],
            [
                'id'    => 44,
                'title' => 'zone_show',
            ],
            [
                'id'    => 45,
                'title' => 'zone_delete',
            ],
            [
                'id'    => 46,
                'title' => 'zone_access',
            ],
            [
                'id'    => 47,
                'title' => 'delivery_man_create',
            ],
            [
                'id'    => 48,
                'title' => 'delivery_man_edit',
            ],
            [
                'id'    => 49,
                'title' => 'delivery_man_show',
            ],
            [
                'id'    => 50,
                'title' => 'delivery_man_delete',
            ],
            [
                'id'    => 51,
                'title' => 'delivery_man_access',
            ],
            [
                'id'    => 52,
                'title' => 'order_product_create',
            ],
            [
                'id'    => 53,
                'title' => 'order_product_edit',
            ],
            [
                'id'    => 54,
                'title' => 'order_product_show',
            ],
            [
                'id'    => 55,
                'title' => 'order_product_delete',
            ],
            [
                'id'    => 56,
                'title' => 'order_product_access',
            ],
            [
                'id'    => 57,
                'title' => 'order_create',
            ],
            [
                'id'    => 58,
                'title' => 'order_edit',
            ],
            [
                'id'    => 59,
                'title' => 'order_show',
            ],
            [
                'id'    => 60,
                'title' => 'order_delete',
            ],
            [
                'id'    => 61,
                'title' => 'order_access',
            ],
            [
                'id'    => 62,
                'title' => 'customer_create',
            ],
            [
                'id'    => 63,
                'title' => 'customer_edit',
            ],
            [
                'id'    => 64,
                'title' => 'customer_show',
            ],
            [
                'id'    => 65,
                'title' => 'customer_delete',
            ],
            [
                'id'    => 66,
                'title' => 'customer_access',
            ],
            [
                'id'    => 67,
                'title' => 'banner_create',
            ],
            [
                'id'    => 68,
                'title' => 'banner_edit',
            ],
            [
                'id'    => 69,
                'title' => 'banner_show',
            ],
            [
                'id'    => 70,
                'title' => 'banner_delete',
            ],
            [
                'id'    => 71,
                'title' => 'banner_access',
            ],
            [
                'id'    => 72,
                'title' => 'notification_create',
            ],
            [
                'id'    => 73,
                'title' => 'notification_edit',
            ],
            [
                'id'    => 74,
                'title' => 'notification_show',
            ],
            [
                'id'    => 75,
                'title' => 'notification_delete',
            ],
            [
                'id'    => 76,
                'title' => 'notification_access',
            ],
            [
                'id'    => 77,
                'title' => 'supplier_create',
            ],
            [
                'id'    => 78,
                'title' => 'supplier_edit',
            ],
            [
                'id'    => 79,
                'title' => 'supplier_show',
            ],
            [
                'id'    => 80,
                'title' => 'supplier_delete',
            ],
            [
                'id'    => 81,
                'title' => 'supplier_access',
            ],
            [
                'id'    => 82,
                'title' => 'purchase_create',
            ],
            [
                'id'    => 83,
                'title' => 'purchase_edit',
            ],
            [
                'id'    => 84,
                'title' => 'purchase_show',
            ],
            [
                'id'    => 85,
                'title' => 'purchase_delete',
            ],
            [
                'id'    => 86,
                'title' => 'purchase_access',
            ],
            [
                'id'    => 87,
                'title' => 'notificationtype_create',
            ],
            [
                'id'    => 88,
                'title' => 'notificationtype_edit',
            ],
            [
                'id'    => 89,
                'title' => 'notificationtype_show',
            ],
            [
                'id'    => 90,
                'title' => 'notificationtype_delete',
            ],
            [
                'id'    => 91,
                'title' => 'notificationtype_access',
            ],
            [
                'id'    => 92,
                'title' => 'requisition_create',
            ],
            [
                'id'    => 93,
                'title' => 'requisition_edit',
            ],
            [
                'id'    => 94,
                'title' => 'requisition_show',
            ],
            [
                'id'    => 95,
                'title' => 'requisition_delete',
            ],
            [
                'id'    => 96,
                'title' => 'requisition_access',
            ],
            [
                'id'    => 97,
                'title' => 'profile_password_edit',
            ],
        ];

        Permission::insert($permissions);
    }
}
