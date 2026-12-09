<?php

namespace App\Support;

class ProductLookup
{
    // Looks up name + GST rate for a set of product ids, keyed by id - used wherever
    // a document (estimate, sales order) needs to price line items without going
    // through a sale.
    public static function gstRateMap(array $productIds): array
    {
        $ids = array_values(array_unique($productIds));
        if ($ids === []) return [];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = Db::all("SELECT id, name, gst_rate FROM products WHERE id IN ($placeholders)", $ids);
        $map = [];
        foreach ($rows as $row) $map[$row['id']] = $row;
        return $map;
    }
}
