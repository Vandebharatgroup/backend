<?php

namespace App\Modules\Dashboard;

use App\Support\CaseConvert;
use App\Support\DateUtil;
use App\Support\Db;

class DashboardService
{
    // $from/$to (optional, inclusive) scope every figure that can honestly be
    // recomputed for a past period - sales, purchases, expenses, other income,
    // repair revenue, cash/bank movement, receivables/payables, pending/completed
    // repair counts, top products/categories. Stock value and the low-stock list
    // stay current-state-only: there's no daily stock-on-hand ledger in this
    // system, so "stock value as of last year" has no real answer to give.
    // "Today's Sales/Purchases" and the 14-day trend chart are likewise always
    // anchored to today, not the selected range.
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
        $expenses = Db::all('SELECT amount, date, payment_method FROM expenses');
        $otherIncome = Db::all('SELECT amount, date, payment_method FROM other_income');
        // Investment is capital the owner put in (or takes back) to fund
        // expenses/purchases - it moves cash/bank balances exactly like a
        // sale or expense does, but it is NOT revenue, so it must never touch
        // grossProfit/netProfit below, only the cash-position math.
        $investments = Db::all('SELECT amount, date, payment_method FROM investments');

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
        $paymentsAll = Db::all('SELECT type, method, amount, date FROM payments');

        // A return is stored as a second, negative mirror row (see
        // SalesService::returnSale) - its subtotal/total/remaining are already
        // negated at the row level, so it must stay IN this set for every sum
        // that reads those fields directly (totalSales, dailySales, today's
        // sales, receivables) in order to actually net the original sale back
        // out. Only sale_items-derived aggregates (COGS, top products,
        // category sales) need special handling below, since an item row's
        // own qty/rate/cost_price are never negated - just the parent sale's.
        $completedSales = $sales;
        $todaySales = array_filter($completedSales, fn($s) => $s['date'] === $t);
        $todayPurchases = array_filter($purchases, fn($p) => $p['date'] === $t);

        $hasRange = $from || $to;
        $rangedSales = $hasRange ? array_values(array_filter($completedSales, fn($s) => $inRange($s['date']))) : $completedSales;
        $rangedPurchases = $hasRange ? array_values(array_filter($purchases, fn($p) => $inRange($p['date']))) : $purchases;
        $rangedExpenses = $hasRange ? array_values(array_filter($expenses, fn($e) => $inRange($e['date']))) : $expenses;
        $rangedOtherIncome = $hasRange ? array_values(array_filter($otherIncome, fn($e) => $inRange($e['date']))) : $otherIncome;
        $rangedInvestments = $hasRange ? array_values(array_filter($investments, fn($i) => $inRange($i['date']))) : $investments;
        $rangedPayments = $hasRange ? array_values(array_filter($paymentsAll, fn($p) => $inRange($p['date']))) : $paymentsAll;

        $sum = fn(array $rows, string $field) => array_reduce($rows, fn($acc, $r) => $acc + (float) $r[$field], 0.0);

        // Revenue excludes GST - tax collected from a customer is money owed
        // to the government, not the shop's own income (see ReportsService::pnlReport()).
        $totalSales = $sum($rangedSales, 'subtotal');
        $totalPurchases = $sum($rangedPurchases, 'total');
        $cogs = array_reduce($rangedSales, function ($acc, $s) {
            $sign = $s['status'] === 'return' ? -1 : 1;
            return $acc + array_reduce($s['sale_items'], fn($a, $it) => $a + $sign * ((float) $it['qty'] * (float) $it['cost_price']), 0.0);
        }, 0.0);
        $grossProfit = $totalSales - $cogs;
        $totalExpenses = $sum($rangedExpenses, 'amount');
        $otherIncomeTotal = $sum($rangedOtherIncome, 'amount');
        $totalInvestment = $sum($rangedInvestments, 'amount');

        $deliveredRepairs = array_values(array_filter($repairs, fn($r) => $r['status'] === 'Delivered'));
        $rangedDeliveredRepairs = $hasRange
            ? array_values(array_filter($deliveredRepairs, fn($r) => $inRange($r['actual_delivery_date'])))
            : $deliveredRepairs;
        $repairRevenue = $sum($rangedDeliveredRepairs, 'subtotal');
        $repairPartsCost = array_reduce($rangedDeliveredRepairs, function ($acc, $r) {
            return $acc + array_reduce($r['repair_parts'], fn($a, $p) => $a + (float) $p['cost'], 0.0);
        }, 0.0);
        // Net Profit is a pure sales/service number - Expenses (and Investment,
        // which was never revenue) are shown only in the Investments & Expenses
        // section below, never subtracted here.
        $netProfit = $grossProfit + ($repairRevenue - $repairPartsCost) + $otherIncomeTotal;

        $stockValue = array_reduce($products, fn($acc, $p) => $acc + (float) $p['current_stock'] * (float) $p['purchase_price'], 0.0);
        // Receivables/Payables scoped to the range = what's still outstanding
        // from sales/purchases *dated within that period* - not "everything
        // anyone still owes right now" once a range is picked, so this moves
        // together with the other period figures above.
        $receivables = array_reduce($rangedSales, fn($acc, $s) => $acc + max((float) $s['remaining'], 0), 0.0);
        $payables = array_reduce($rangedPurchases, fn($acc, $p) => $acc + max((float) $p['remaining'], 0), 0.0);

        // Cash in Hand / Bank Balance (and the per-method breakdown below) are
        // a pure sales/repair cash position: any manually-entered opening
        // balance (cash_bank_accounts, usually unset/0) plus the net of every
        // `payments` ledger row (sale, sale return, repair) for that method.
        // Expenses, Other Income and Investment are deliberately kept OUT of
        // this figure - they're business capital/overhead movements, not
        // mobile-sale cash, and are reported separately below.
        $normalizeMethod = fn($m) => trim((string) $m) !== '' ? trim((string) $m) : 'Cash';
        $isCash = fn($method) => strcasecmp($normalizeMethod($method), 'Cash') === 0;
        // Seed the known methods at 0 so their cards always render, even with
        // no transactions yet on that method (matches Cash in Hand always showing).
        $methodDelta = ['Cash' => 0.0, 'UPI' => 0.0, 'Card' => 0.0, 'Bank Transfer' => 0.0];
        $bump = function (string $method, float $amount) use (&$methodDelta, $normalizeMethod) {
            $m = $normalizeMethod($method);
            $methodDelta[$m] = ($methodDelta[$m] ?? 0.0) + $amount;
        };
        foreach ($rangedPayments as $p) {
            $bump($p['method'], (float) $p['amount'] * ($p['type'] === 'payment_in' ? 1 : -1));
        }

        // Investments & Expenses: a separate cash picture (capital in/out,
        // not sales) with its own per-method net, so it never bleeds into the
        // sales-only methodDelta above.
        $bizMethodDelta = ['Cash' => 0.0, 'UPI' => 0.0, 'Card' => 0.0, 'Bank Transfer' => 0.0];
        $bumpBiz = function (string $method, float $amount) use (&$bizMethodDelta, $normalizeMethod) {
            $m = $normalizeMethod($method);
            $bizMethodDelta[$m] = ($bizMethodDelta[$m] ?? 0.0) + $amount;
        };
        foreach ($rangedExpenses as $e) {
            $bumpBiz($e['payment_method'], -(float) $e['amount']);
        }
        foreach ($rangedOtherIncome as $o) {
            $bumpBiz($o['payment_method'], (float) $o['amount']);
        }
        foreach ($rangedInvestments as $i) {
            $bumpBiz($i['payment_method'], (float) $i['amount']);
        }
        $knownMethodOrder = ['Cash', 'UPI', 'Card', 'Bank Transfer'];
        $investmentExpenseByMethod = [];
        foreach ($knownMethodOrder as $m) {
            $investmentExpenseByMethod[] = ['method' => $m, 'net' => $bizMethodDelta[$m] ?? 0.0];
        }

        $cashAccount = null;
        foreach ($cashBank as $a) if ($a['type'] === 'cash') { $cashAccount = $a; break; }
        $cashOpening = $hasRange ? 0.0 : (float) ($cashAccount['balance'] ?? 0);
        $bankOpening = $hasRange ? 0.0 : array_reduce($cashBank, fn($acc, $a) => $a['type'] !== 'cash' ? $acc + (float) $a['balance'] : $acc, 0.0);

        $cashInHand = $cashOpening + ($methodDelta['Cash'] ?? 0.0);
        // Bank Balance is the real-world reconciled figure - unlike the
        // sales-only methodBalances above, it includes Investment/Expense
        // movement too, since that's real money that actually moved through
        // the bank. Reported in the Investments & Expenses section, not
        // alongside the sales-only Cash/UPI/Card/Bank Transfer cards.
        $bankDelta = array_reduce(array_keys($methodDelta), function ($acc, $m) use ($methodDelta, $bizMethodDelta, $isCash) {
            if ($isCash($m)) return $acc;
            return $acc + $methodDelta[$m] + ($bizMethodDelta[$m] ?? 0.0);
        }, 0.0);
        $bankBalance = $bankOpening + $bankDelta;

        // Every method actually seen in the data, in a stable display order
        // (the 3 known non-cash methods first, then anything unexpected).
        $knownOrder = ['UPI', 'Card', 'Bank Transfer'];
        $otherMethods = array_values(array_diff(array_keys($methodDelta), array_merge(['Cash'], $knownOrder)));
        sort($otherMethods);
        $methodBalances = [];
        foreach (array_merge($knownOrder, $otherMethods) as $m) {
            if (!array_key_exists($m, $methodDelta)) continue;
            $methodBalances[] = ['method' => $m, 'balance' => $methodDelta[$m]];
        }

        $lowStock = array_values(array_filter($products, fn($p) => (float) $p['current_stock'] <= (float) $p['min_stock_alert']));
        $rangedRepairs = $hasRange ? array_values(array_filter($repairs, fn($r) => $inRange($r['received_date']))) : $repairs;
        $pendingRepairs = count(array_filter($rangedRepairs, fn($r) => !in_array($r['status'], ['Delivered', 'Cancelled'], true)));
        $completedRepairsCount = count($rangedDeliveredRepairs);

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
            $sign = $s['status'] === 'return' ? -1 : 1;
            foreach ($s['sale_items'] as $it) {
                $prod = $productsById[$it['product_id']] ?? null;
                $cat = $prod ? ($categoriesById[$prod['category_id']] ?? null) : null;
                $cname = $cat ? $cat['name'] : 'Other';
                $value = $sign * (float) $it['qty'] * (float) $it['rate'];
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
            'bankBalance' => $bankBalance, 'methodBalances' => $methodBalances, 'receivables' => $receivables, 'payables' => $payables,
            'totalExpenses' => $totalExpenses, 'otherIncome' => $otherIncomeTotal, 'totalInvestment' => $totalInvestment,
            'investmentExpenseByMethod' => $investmentExpenseByMethod, 'lowStockCount' => count($lowStock),
            'lowStock' => CaseConvert::camelize(array_slice($lowStock, 0, 10)), 'pendingRepairs' => $pendingRepairs,
            'completedRepairs' => $completedRepairsCount, 'repairRevenue' => $repairRevenue, 'dailySales' => $dailySales,
            'categorySales' => $categorySales, 'topProducts' => $topProducts,
        ];
    }
}
