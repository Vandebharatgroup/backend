<?php

namespace Tests\Support;

use App\Config\Database;

class DbReset
{
    private const TABLES = [
        'sale_items', 'sales', 'purchase_items', 'purchases', 'repair_status_history',
        'repair_parts', 'repairs', 'estimate_items', 'estimates', 'sales_order_items',
        'sales_orders', 'delivery_challans', 'ledger_entries', 'payments', 'product_imeis',
        'products', 'customers', 'suppliers', 'categories', 'expenses', 'other_income',
        'cash_bank_accounts', 'email_templates', 'email_logs', 'catalog_products',
        'catalog_sections', 'catalog_admins', 'catalog_login_attempts',
    ];

    // Wipes every table except the structural singletons (settings, catalog_settings,
    // counters, schema_migrations), which stay seeded between tests.
    public static function truncateAll(): void
    {
        $pdo = Database::connection();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (self::TABLES as $table) {
            $pdo->exec("TRUNCATE TABLE $table");
        }
        $pdo->exec("UPDATE counters SET next_value = CASE `key`
            WHEN 'invoice' THEN 1001 WHEN 'purchase' THEN 501 WHEN 'repair' THEN 2001
            WHEN 'estimate' THEN 1 WHEN 'sales_order' THEN 1 WHEN 'challan' THEN 1 END");
        $pdo->exec("UPDATE settings SET business_name = 'My Mobile Shop', invoice_prefix = 'INV' WHERE id = 1");
        $pdo->exec("UPDATE catalog_settings SET shop_name = '', tagline = '', about_text = '' WHERE id = 1");
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
