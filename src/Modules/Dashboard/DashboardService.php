<?php

namespace App\Modules\Dashboard;

use App\Support\CaseConvert;
use App\Support\DateUtil;
use App\Support\Db;

class DashboardService
{
    // $from/$to (optional, inclusive) scope the period-flow figures - sales,
    // purchases, expenses, other income, repair revenue, top products/categories
    // - to that date range. Point-in-time figures (stock value, cash/bank
    // balances, receivables/payables, low-stock list, pending/completed repair
    // counts) always reflect the current state regardless of the range, since
    // "stock on hand as of last month" isn't a meaningful question the same way
    // "sales during last month" is. "Today's Sales/Purchases" and the 14-day
    // trend chart are likewise always anchored to today, not the selected range.
    public static function getDashboardData(?string $from = null, ?string $to = null): array
    {
        $t = DateUtil::today();
        $inRange = function (?string $date) use ($from, $to) {
            if ($date === null) return false;
            if ($from && $date < $from) return false;
            if ($to && $date > $to) return false;
            return true;
        };

        $sales = Db::all('SELECT * FROM sales');
        $saleIds = array_column($sales, 'id');
        $saleItemsFlat = $saleIds === [] ? [] : Db::all(
            'SELECT * FROM sale_items WHERE sale_id IN (' . implode(',', array_fill(0, count($saleIds), '?')) . ')',
            $saleIds
        );
        $saleItemsBySale = [];
        foreach ($saleItemsFlat as $it) $saleItemsBySale[$it['sale_id']][] = $it;
        foreach ($sales as &$s) $s['sale_items'] = $saleItemsBySale[$s['id']] ?? [];
        unset($s);

        $purchases = Db::all('SELECT * FROM purchases');
        $expenses = Db::all('SELECT amount, date FROM expenses');
        $otherIncome = Db::all('SELECT amount, date FROM other_income');

        $repairs = Db::all('SELECT * FROM repairs');
        $repairIds = array_column($repairs, 'id');
        $repairPartsFlat = $repairIds === [] ? [] : Db::all(
            'SELECT * FROM repair_parts WHERE repair_id IN (' . implode(',', array_fill(0, count($repairIds), '?')) . ')',
            $repairIds
        );
        $partsByRepair = [];
        foreach ($repairPartsFlat as $p) $partsByRepair[$p['repair_id']][] = $p;
        foreach ($repairs as &$r) $r['repair_parts'] = $partsByRepair[$r['id']] ?? [];
        unset($r);

        $products = Db::all('SELECT * FROM products');
        $categories = Db::all('SELECT * FROM categories');
        $cashBank = Db::all('SELECT * FROM cash_bank_accounts');

        $completedSales = array_values(array_filter($sales, fn($s) => $s['status'] !== 'return'));
        $todaySales = array_filter($completedSales, fn($s) => $s['date'] === $t);
        $todayPurchases = array_filter($purchases, fn($p) => $p['date'] === $t);

        $hasRange = $from || $to;
        $rangedSales = $hasRange ? array_values(array_filter($completedSales, fn($s) => $inRange($s['date']))) : $completedSales;
        $rangedPurchases = $hasRange ? array_values(array_filter($purchases, fn($p) => $inRange($p['date']))) : $purchases;
        $rangedExpenses = $hasRange ? array_values(array_filter($expenses, fn($e) => $inRange($e['date']))) : $expenses;
        $rangedOtherIncome = $hasRange ? array_values(array_filter($otherIncome, fn($e) => $inRange($e['date']))) : $otherIncome;

        $sum = fn(array $rows, string $field) => array_reduce($rows, fn($acc, $r) => $acc + (float) $r[$field], 0.0);

        // Revenue excludes GST - tax collected from a customer is money owed
        // to the government, not the shop's own income (see ReportsService::pnlReport()).
        $totalSales = $sum($rangedSales, 'subtotal');
        $totalPurchases = $sum($rangedPurchases, 'total');
        $cogs = array_reduce($rangedSales, function ($acc, $s) {
            return $acc + array_reduce($s['sale_items'], fn($a, $it) => $a + ((float) $it['qty'] * (float) $it['cost_price']), 0.0);
        }, 0.0);
        $grossProfit = $totalSales - $cogs;
        $totalExpenses = $sum($rangedExpenses, 'amount');
        $otherIncomeTotal = $sum($rangedOtherIncome, 'amount');

        $deliveredRepairs = array_values(array_filter($repairs, fn($r) => $r['status'] === 'Delivered'));
        $rangedDeliveredRepairs = $hasRange
            ? array_values(array_filter($deliveredRepairs, fn($r) => $inRange($r['actual_delivery_date'])))
            : $deliveredRepairs;
        $repairRevenue = $sum($rangedDeliveredRepairs, 'subtotal');
        $repairPartsCost = array_reduce($rangedDeliveredRepairs, function ($acc, $r) {
            return $acc + array_reduce($r['repair_parts'], fn($a, $p) => $a + (float) $p['cost'], 0.0);
        }, 0.0);
        $netProfit = $grossProfit + ($repairRevenue - $repairPartsCost) + $otherIncomeTotal - $totalExpenses;

        $stockValue = array_reduce($products, fn($acc, $p) => $acc + (float) $p['current_stock'] * (float) $p['purchase_price'], 0.0);
        $receivables = array_reduce($completedSales, fn($acc, $s) => $acc + max((float) $s['remaining'], 0), 0.0);
        $payables = array_reduce($purchases, fn($acc, $p) => $acc + max((float) $p['remaining'], 0), 0.0);

        $cashAccount = null;
        foreach ($cashBank as $a) if ($a['type'] === 'cash') { $cashAccount = $a; break; }
        $cashInHand = $cashAccount['balance'] ?? 0;
        $bankBalance = array_reduce($cashBank, fn($acc, $a) => $a['type'] !== 'cash' ? $acc + (float) $a['balance'] : $acc, 0.0);

        $lowStock = array_values(array_filter($products, fn($p) => (float) $p['current_stock'] <= (float) $p['min_stock_alert']));
        $pendingRepairs = count(array_filter($repairs, fn($r) => !in_array($r['status'], ['Delivered', 'Cancelled'], true)));
        $completedRepairsCount = count($deliveredRepairs);

        $dailySales = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = (new \DateTime('now'))->modify("-$i days")->format('Y-m-d');
            $total = $sum(array_filter($completedSales, fn($s) => $s['date'] === $d), 'total');
            $dailySales[] = ['date' => substr($d, 5), 'total' => $total];
        }

        $catSales = [];
        $prodSales = [];
        $productsById = [];
        foreach ($products as $p) $productsById[$p['id']] = $p;
        $categoriesById = [];
        foreach ($categories as $c) $categoriesById[$c['id']] = $c;

        foreach ($rangedSales as $s) {
            foreach ($s['sale_items'] as $it) {
                $prod = $productsById[$it['product_id']] ?? null;
                $cat = $prod ? ($categoriesById[$prod['category_id']] ?? null) : null;
                $cname = $cat ? $cat['name'] : 'Other';
                $value = (float) $it['qty'] * (float) $it['rate'];
                $catSales[$cname] = ($catSales[$cname] ?? 0) + $value;
                $prodSales[$it['product_name']] = ($prodSales[$it['product_name']] ?? 0) + $value;
            }
        }
        arsort($prodSales);
        $topProducts = [];
        foreach (array_slice($prodSales, 0, 5, true) as $name => $value) $topProducts[] = ['name' => $name, 'value' => $value];

        $categorySales = [];
        foreach ($catSales as $name => $value) $categorySales[] = ['name' => $name, 'value' => $value];

        return [
            'todaySales' => $sum($todaySales, 'total'),
            'todayPurchases' => $sum($todayPurchases, 'total'),
            'totalSales' => $totalSales, 'totalPurchases' => $totalPurchases, 'grossProfit' => $grossProfit,
            'netProfit' => $netProfit, 'stockValue' => $stockValue, 'cashInHand' => (float) $cashInHand,
            'bankBalance' => $bankBalance, 'receivables' => $receivables, 'payables' => $payables,
            'totalExpenses' => $totalExpenses, 'otherIncome' => $otherIncomeTotal, 'lowStockCount' => count($lowStock),
            'lowStock' => CaseConvert::camelize(array_slice($lowStock, 0, 10)), 'pendingRepairs' => $pendingRepairs,
            'completedRepairs' => $completedRepairsCount, 'dailySales' => $dailySales,
            'categorySales' => $categorySales, 'topProducts' => $topProducts,
        ];
    }
}
