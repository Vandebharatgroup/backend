<?php

namespace App\Modules\Reports;

use App\Support\CaseConvert;
use App\Support\Db;

class ReportsService
{
    private static function dateFilter(?string $from, ?string $to): array
    {
        $clauses = [];
        $params = [];
        if ($from) { $clauses[] = 'date >= :from'; $params['from'] = $from; }
        if ($to) { $clauses[] = 'date <= :to'; $params['to'] = $to; }
        return [$clauses === [] ? '' : ('AND ' . implode(' AND ', $clauses)), $params];
    }

    public static function salesReport(?string $from, ?string $to): array
    {
        [$where, $params] = self::dateFilter($from, $to);
        // Includes return rows (negative mirror sales, see SalesService::
        // returnSale) rather than hiding them, so the report reconciles with
        // what actually happened instead of silently overstating revenue.
        $rows = Db::all(
            "SELECT s.*, c.name AS customer_name FROM sales s JOIN customers c ON c.id = s.customer_id WHERE 1=1 $where",
            $params
        );
        return array_map(function ($row) {
            $customerName = $row['customer_name'];
            unset($row['customer_name']);
            $c = CaseConvert::camelize($row);
            $c['customerName'] = $customerName;
            return $c;
        }, $rows);
    }

    public static function purchasesReport(?string $from, ?string $to): array
    {
        [$where, $params] = self::dateFilter($from, $to);
        $where = $where === '' ? '' : substr($where, 4); // drop the leading "AND "
        $sql = 'SELECT p.*, s.name AS supplier_name FROM purchases p JOIN suppliers s ON s.id = p.supplier_id' . ($where ? " WHERE $where" : '');
        $rows = Db::all($sql, $params);
        return array_map(function ($row) {
            $supplierName = $row['supplier_name'];
            unset($row['supplier_name']);
            $c = CaseConvert::camelize($row);
            $c['supplierName'] = $supplierName;
            return $c;
        }, $rows);
    }

    public static function stockReport(): array
    {
        $rows = Db::all('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id');
        return array_map(fn($p) => [
            'id' => $p['id'], 'name' => $p['name'], 'sku' => $p['sku'], 'category' => $p['category_name'],
            'stock' => (float) $p['current_stock'], 'purchasePrice' => (float) $p['purchase_price'],
            'sellingPrice' => (float) $p['selling_price'], 'stockValue' => (float) $p['current_stock'] * (float) $p['purchase_price'],
        ], $rows);
    }

    public static function gstReport(?string $from, ?string $to): array
    {
        [$where, $params] = self::dateFilter($from, $to);
        // Return rows stay in: their subtotal/gst/cgst/sgst/igst are already
        // negated at the row level (see SalesService::returnSale), so
        // excluding them here would overstate both taxable value and GST
        // collected. sale_items are NOT negated on a return though - only the
        // parent row is - so the HSN-wise breakdown below sign-flips per item
        // based on its parent sale's status instead.
        $sales = Db::all("SELECT * FROM sales WHERE 1=1 $where", $params);
        $statusBySale = array_column($sales, 'status', 'id');
        $saleIds = array_column($sales, 'id');
        $items = $saleIds === [] ? [] : Db::all(
            'SELECT * FROM sale_items WHERE sale_id IN (' . implode(',', array_fill(0, count($saleIds), '?')) . ')',
            $saleIds
        );

        // Repair jobs are billed (and their GST fixed) at intake, not at
        // delivery, so they're counted here by received_date regardless of
        // status - unlike pnlReport(), which only recognises repair revenue
        // once a job is "Delivered".
        $repairClauses = [];
        $repairParams = [];
        if ($from) { $repairClauses[] = 'received_date >= :rfrom'; $repairParams['rfrom'] = $from; }
        if ($to) { $repairClauses[] = 'received_date <= :rto'; $repairParams['rto'] = $to; }
        $repairWhere = $repairClauses === [] ? '' : ('WHERE ' . implode(' AND ', $repairClauses));
        $repairs = Db::all("SELECT * FROM repairs $repairWhere", $repairParams);

        $productIds = array_values(array_unique(array_column($items, 'product_id')));
        $hsnOf = [];
        if ($productIds !== []) {
            $products = Db::all(
                'SELECT id, hsn_code FROM products WHERE id IN (' . implode(',', array_fill(0, count($productIds), '?')) . ')',
                $productIds
            );
            foreach ($products as $p) $hsnOf[$p['id']] = $p['hsn_code'] ?: 'NA';
        }

        $hsnMap = [];
        foreach ($items as $it) {
            $sign = ($statusBySale[$it['sale_id']] ?? null) === 'return' ? -1 : 1;
            $hsn = $hsnOf[$it['product_id']] ?? 'NA';
            if (!isset($hsnMap[$hsn])) $hsnMap[$hsn] = ['hsn' => $hsn, 'taxableValue' => 0.0, 'gst' => 0.0];
            $hsnMap[$hsn]['taxableValue'] += $sign * (float) $it['qty'] * (float) $it['rate'];
            $hsnMap[$hsn]['gst'] += $sign * round((float) $it['qty'] * (float) $it['rate'] * (float) $it['gst_rate'] / 100);
        }

        $totalTaxable = array_reduce($sales, fn($a, $s) => $a + (float) $s['subtotal'], 0.0)
            + array_reduce($repairs, fn($a, $r) => $a + (float) $r['subtotal'], 0.0);
        $totalGst = array_reduce($sales, fn($a, $s) => $a + (float) $s['gst'], 0.0)
            + array_reduce($repairs, fn($a, $r) => $a + (float) $r['gst'], 0.0);
        // Sum each sale's/repair's own real split (set at sale/intake time
        // based on customer vs business state) rather than blindly halving
        // the total - an inter-state transaction is 100% IGST, not half
        // CGST + half SGST.
        $cgst = array_reduce($sales, fn($a, $s) => $a + (float) $s['cgst'], 0.0)
            + array_reduce($repairs, fn($a, $r) => $a + (float) $r['cgst'], 0.0);
        $sgst = array_reduce($sales, fn($a, $s) => $a + (float) $s['sgst'], 0.0)
            + array_reduce($repairs, fn($a, $r) => $a + (float) $r['sgst'], 0.0);
        $igst = array_reduce($sales, fn($a, $s) => $a + (float) $s['igst'], 0.0)
            + array_reduce($repairs, fn($a, $r) => $a + (float) $r['igst'], 0.0);

        return [
            'totalTaxable' => $totalTaxable, 'totalGst' => $totalGst,
            'cgst' => round($cgst), 'sgst' => round($sgst), 'igst' => round($igst),
            'hsnWise' => array_values($hsnMap),
        ];
    }

    public static function pnlReport(?string $from, ?string $to): array
    {
        [$where, $params] = self::dateFilter($from, $to);
        // See gstReport() above: a return's own row is already negated, but
        // its sale_items are not, so item-derived figures (COGS) below
        // sign-flip per item's parent sale status instead of excluding
        // returns outright.
        $sales = Db::all("SELECT * FROM sales WHERE 1=1 $where", $params);
        $statusBySale = array_column($sales, 'status', 'id');
        $saleIds = array_column($sales, 'id');
        $saleItems = $saleIds === [] ? [] : Db::all(
            'SELECT * FROM sale_items WHERE sale_id IN (' . implode(',', array_fill(0, count($saleIds), '?')) . ')',
            $saleIds
        );
        $itemsBySale = [];
        foreach ($saleItems as $it) $itemsBySale[$it['sale_id']][] = $it;

        $expenses = Db::all("SELECT amount FROM expenses WHERE 1=1 $where", $params);
        $otherIncome = Db::all('SELECT amount FROM other_income');
        $repairs = Db::all(
            "SELECT subtotal, r.id FROM repairs r WHERE status = 'Delivered' " .
            ($from ? 'AND actual_delivery_date >= :from ' : '') . ($to ? 'AND actual_delivery_date <= :to ' : ''),
            $params
        );
        $repairIds = array_column($repairs, 'id');
        $repairParts = $repairIds === [] ? [] : Db::all(
            'SELECT * FROM repair_parts WHERE repair_id IN (' . implode(',', array_fill(0, count($repairIds), '?')) . ')',
            $repairIds
        );
        $partsByRepair = [];
        foreach ($repairParts as $p) $partsByRepair[$p['repair_id']][] = $p;

        // Revenue excludes GST - tax collected from a customer is money owed
        // to the government, not the shop's own income, so profit must be
        // measured against the taxable (subtotal) value, not the GST-inclusive total.
        $totalSales = array_reduce($sales, fn($a, $s) => $a + (float) $s['subtotal'], 0.0);
        $cogs = array_reduce($sales, function ($a, $s) use ($itemsBySale) {
            $sign = $s['status'] === 'return' ? -1 : 1;
            return $a + $sign * array_reduce($itemsBySale[$s['id']] ?? [], fn($b, $it) => $b + (float) $it['qty'] * (float) $it['cost_price'], 0.0);
        }, 0.0);
        $grossProfit = $totalSales - $cogs;
        $totalExpenses = array_reduce($expenses, fn($a, $e) => $a + (float) $e['amount'], 0.0);
        $otherIncomeTotal = array_reduce($otherIncome, fn($a, $e) => $a + (float) $e['amount'], 0.0);
        $repairRevenue = array_reduce($repairs, fn($a, $r) => $a + (float) $r['subtotal'], 0.0);
        $repairPartsCost = array_reduce($repairs, fn($a, $r) => $a + array_reduce($partsByRepair[$r['id']] ?? [], fn($b, $p) => $b + (float) $p['cost'], 0.0), 0.0);
        $netProfit = $grossProfit + ($repairRevenue - $repairPartsCost) + $otherIncomeTotal - $totalExpenses;

        return [
            'totalSales' => $totalSales, 'cogs' => $cogs, 'grossProfit' => $grossProfit, 'totalExpenses' => $totalExpenses,
            'otherIncome' => $otherIncomeTotal, 'repairRevenue' => $repairRevenue, 'repairPartsCost' => $repairPartsCost, 'netProfit' => $netProfit,
        ];
    }

    private static function periodMetrics(string $from, string $to): array
    {
        // See pnlReport() above: a return's row is already negated but its
        // items are not, so COGS/top-products/top-categories below sign-flip
        // per item's parent sale status instead of excluding returns outright.
        $sales = Db::all("SELECT * FROM sales WHERE date >= :from AND date <= :to", ['from' => $from, 'to' => $to]);
        $saleIds = array_column($sales, 'id');
        $saleItems = $saleIds === [] ? [] : Db::all(
            'SELECT * FROM sale_items WHERE sale_id IN (' . implode(',', array_fill(0, count($saleIds), '?')) . ')',
            $saleIds
        );
        $itemsBySale = [];
        foreach ($saleItems as $it) $itemsBySale[$it['sale_id']][] = $it;

        $purchases = Db::all('SELECT total FROM purchases WHERE date >= :from AND date <= :to', ['from' => $from, 'to' => $to]);
        $expenses = Db::all('SELECT amount FROM expenses WHERE date >= :from AND date <= :to', ['from' => $from, 'to' => $to]);
        $repairs = Db::all(
            "SELECT id, subtotal FROM repairs WHERE status = 'Delivered' AND actual_delivery_date >= :from AND actual_delivery_date <= :to",
            ['from' => $from, 'to' => $to]
        );
        $repairIds = array_column($repairs, 'id');
        $repairParts = $repairIds === [] ? [] : Db::all(
            'SELECT * FROM repair_parts WHERE repair_id IN (' . implode(',', array_fill(0, count($repairIds), '?')) . ')',
            $repairIds
        );
        $partsByRepair = [];
        foreach ($repairParts as $p) $partsByRepair[$p['repair_id']][] = $p;

        $products = Db::all('SELECT id, category_id, purchase_price FROM products');
        $productsById = [];
        foreach ($products as $p) $productsById[$p['id']] = $p;
        $categories = Db::all('SELECT id, name FROM categories');
        $categoriesById = [];
        foreach ($categories as $c) $categoriesById[$c['id']] = $c;

        // Revenue excludes GST - see pnlReport() above for why.
        $totalSales = array_reduce($sales, fn($a, $s) => $a + (float) $s['subtotal'], 0.0);
        $totalPurchases = array_reduce($purchases, fn($a, $p) => $a + (float) $p['total'], 0.0);
        $cogs = array_reduce($sales, function ($a, $s) use ($itemsBySale) {
            $sign = $s['status'] === 'return' ? -1 : 1;
            return $a + $sign * array_reduce($itemsBySale[$s['id']] ?? [], fn($b, $it) => $b + (float) $it['qty'] * (float) $it['cost_price'], 0.0);
        }, 0.0);
        $grossProfit = $totalSales - $cogs;
        $totalExpenses = array_reduce($expenses, fn($a, $e) => $a + (float) $e['amount'], 0.0);
        $repairRevenue = array_reduce($repairs, fn($a, $r) => $a + (float) $r['subtotal'], 0.0);
        $repairPartsCost = array_reduce($repairs, fn($a, $r) => $a + array_reduce($partsByRepair[$r['id']] ?? [], fn($b, $p) => $b + (float) $p['cost'], 0.0), 0.0);
        $netProfit = $grossProfit + ($repairRevenue - $repairPartsCost) - $totalExpenses;

        $prodSales = [];
        $catSales = [];
        foreach ($sales as $s) {
            $sign = $s['status'] === 'return' ? -1 : 1;
            foreach ($itemsBySale[$s['id']] ?? [] as $it) {
                $value = $sign * (float) $it['qty'] * (float) $it['rate'];
                $prodSales[$it['product_name']] = ($prodSales[$it['product_name']] ?? 0) + $value;
                $prod = $productsById[$it['product_id']] ?? null;
                $cat = $prod ? ($categoriesById[$prod['category_id']] ?? null) : null;
                $cname = $cat ? $cat['name'] : 'Other';
                $catSales[$cname] = ($catSales[$cname] ?? 0) + $value;
            }
        }
        arsort($prodSales);
        arsort($catSales);
        $topProducts = [];
        foreach (array_slice($prodSales, 0, 5, true) as $name => $value) $topProducts[] = ['name' => $name, 'value' => $value];
        $topCategories = [];
        foreach (array_slice($catSales, 0, 5, true) as $name => $value) $topCategories[] = ['name' => $name, 'value' => $value];

        return [
            'totalSales' => $totalSales, 'totalPurchases' => $totalPurchases, 'grossProfit' => $grossProfit,
            'netProfit' => $netProfit, 'totalExpenses' => $totalExpenses, 'repairRevenue' => $repairRevenue,
            'topProducts' => $topProducts, 'topCategories' => $topCategories,
        ];
    }

    private static function pct(float $cur, float $prev): float
    {
        if ($prev === 0.0) return $cur > 0 ? 100.0 : 0.0;
        return round((($cur - $prev) / abs($prev)) * 1000) / 10;
    }

    private static function growth(array $cur, array $prev): array
    {
        return [
            'salesGrowth' => self::pct($cur['totalSales'], $prev['totalSales']),
            'purchaseGrowth' => self::pct($cur['totalPurchases'], $prev['totalPurchases']),
            'grossProfitGrowth' => self::pct($cur['grossProfit'], $prev['grossProfit']),
            'netProfitGrowth' => self::pct($cur['netProfit'], $prev['netProfit']),
            'expenseGrowth' => self::pct($cur['totalExpenses'], $prev['totalExpenses']),
            'repairRevenueGrowth' => self::pct($cur['repairRevenue'], $prev['repairRevenue']),
        ];
    }

    public static function comparisonReport(): array
    {
        $now = new \DateTime('now');
        $y = (int) $now->format('Y');
        $m = (int) $now->format('n');
        $prevM = $m === 1 ? 12 : $m - 1;
        $prevMY = $m === 1 ? $y - 1 : $y;

        $ymd = fn($y, $m, $d) => sprintf('%04d-%02d-%02d', $y, $m, $d);
        $lastDay = fn($y, $m) => (int) (new \DateTime())->setDate($y, $m, 1)->modify('last day of this month')->format('j');

        $curMonthFrom = $ymd($y, $m, 1);
        $curMonthTo = $ymd($y, $m, $lastDay($y, $m));
        $prevMonthFrom = $ymd($prevMY, $prevM, 1);
        $prevMonthTo = $ymd($prevMY, $prevM, $lastDay($prevMY, $prevM));
        $curYearFrom = $ymd($y, 1, 1);
        $curYearTo = $ymd($y, 12, 31);
        $prevYearFrom = $ymd($y - 1, 1, 1);
        $prevYearTo = $ymd($y - 1, 12, 31);

        $curMonth = self::periodMetrics($curMonthFrom, $curMonthTo);
        $prevMonth = self::periodMetrics($prevMonthFrom, $prevMonthTo);
        $curYear = self::periodMetrics($curYearFrom, $curYearTo);
        $prevYear = self::periodMetrics($prevYearFrom, $prevYearTo);

        $products = Db::all('SELECT current_stock, purchase_price FROM products');
        $stockValue = array_reduce($products, fn($a, $p) => $a + (float) $p['current_stock'] * (float) $p['purchase_price'], 0.0);

        return [
            'month' => ['current' => $curMonth, 'previous' => $prevMonth, 'growth' => self::growth($curMonth, $prevMonth)],
            'year' => ['current' => $curYear, 'previous' => $prevYear, 'growth' => self::growth($curYear, $prevYear)],
            'stockValue' => $stockValue,
        ];
    }
}
