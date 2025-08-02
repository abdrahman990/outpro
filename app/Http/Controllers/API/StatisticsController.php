<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\PurchaseInvoice;
use App\Models\SaleInvoice;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class StatisticsController extends Controller
{
    public function index()
    {

        $userId = Auth::user()->id;

        // إنشاء استعلام أساسي لعناصر المستخدم الحالي لتجنب التكرار
        $userItemsQuery = Item::where('user_id', $userId);


        // التحقق مما إذا كان المستخدم يمتلك أي عناصر
        if (!$userItemsQuery->exists()) {
            return response()->json([
                'message' => 'لا توجد عناصر متاحة لهذا المستخدم لعرض الإحصائيات',
                'data' => null,
            ], 200);
        }

        // --- 1. إحصائيات المخزون الحالية (للمستخدم الحالي فقط) ---
        // **تحسين**: استخدام DB aggregates لأداء أفضل
        $totalItems = (clone $userItemsQuery)->count();
        $totalQuantity = (clone $userItemsQuery)->sum('quantity');


        // رأس المال (قيمة المخزون بسعر الجملة)
        $capitalValue = (clone $userItemsQuery)->sum(DB::raw('quantity * wholesale_price'));

        // القيمة الإجمالية للمخزون (بسعر البيع)
        $totalSellingValue = (clone $userItemsQuery)->sum(DB::raw('quantity * selling_price'));

        // الربح المحتمل (الربح المتوقع من بيع كل المخزون الحالي)
        $totalPotentialProfit = (clone $userItemsQuery)->sum(DB::raw('quantity * (selling_price - wholesale_price)'));


        // --- 2. إحصائيات المبيعات والأرباح الفعلية ---
        // حساب الربح المحقق من فواتير المبيعات باستخدام الأسعار الفعلية في الفواتير
        $realizedProfit = DB::table('sale_invoices')
            ->join('sale_invoice_items', 'sale_invoices.id', '=', 'sale_invoice_items.sale_invoice_id')
            ->join('items', 'sale_invoice_items.item_id', '=', 'items.id')
            ->where('sale_invoices.user_id', $userId)
            ->sum(DB::raw('sale_invoice_items.quantity * (sale_invoice_items.selling_price - items.wholesale_price)'));
            
        // إضافة الربح من المبيعات الفردية (حركات المخزون نوع 'sale')
        $individualSalesProfit = DB::table('inventory_movements')
            ->join('items', 'inventory_movements.item_id', '=', 'items.id')
            ->where('inventory_movements.user_id', $userId)
            ->where('inventory_movements.type', 'sale')
            ->sum(DB::raw('ABS(inventory_movements.quantity_change) * (inventory_movements.unit_price - items.wholesale_price)'));
            
        $realizedProfit += $individualSalesProfit;
        
        // حساب إجمالي المبيعات
        $totalSales = DB::table('sale_invoices')
            ->join('sale_invoice_items', 'sale_invoices.id', '=', 'sale_invoice_items.sale_invoice_id')
            ->where('sale_invoices.user_id', $userId)
            ->sum(DB::raw('sale_invoice_items.quantity * sale_invoice_items.selling_price'));
            
        // إضافة المبيعات الفردية
        $individualSales = DB::table('inventory_movements')
            ->where('user_id', $userId)
            ->where('type', 'sale')
            ->sum(DB::raw('ABS(quantity_change) * unit_price'));
            
        $totalSales += $individualSales;
        
        // حساب إجمالي المشتريات
        $totalPurchases = DB::table('inventory_movements')
            ->where('user_id', $userId)
            ->where('type', 'purchase')
            ->sum(DB::raw('quantity_change * unit_price'));
            
        // حساب الكميات
        $totalSoldQuantity = DB::table('sale_invoices')
            ->join('sale_invoice_items', 'sale_invoices.id', '=', 'sale_invoice_items.sale_invoice_id')
            ->where('sale_invoices.user_id', $userId)
            ->sum('sale_invoice_items.quantity');
            
        $individualSoldQuantity = DB::table('inventory_movements')
            ->where('user_id', $userId)
            ->where('type', 'sale')
            ->sum(DB::raw('ABS(quantity_change)'));
            
        $totalSoldQuantity += $individualSoldQuantity;
            
        $totalPurchasedQuantity = DB::table('inventory_movements')
            ->where('user_id', $userId)
            ->where('type', 'purchase')
            ->sum(DB::raw('quantity_change'));
            
        $averageCostPerUnit = $totalPurchasedQuantity > 0 ? $totalPurchases / $totalPurchasedQuantity : 0;

            // إجمالي الديون للموردين (المبالغ غير المدفوعة في فواتير الشراء)
        $supplierDebts = PurchaseInvoice::where('user_id', $userId)
            ->sum(DB::raw('total_price - paid_amount'));

        // إحصائيات أرصدة الموردين الجديدة
        $suppliers = Supplier::where('user_id', $userId)->with('purchaseInvoices')->get();
        $totalSuppliersBalance = $suppliers->sum('balance');
        $suppliersWithCredit = $suppliers->filter(function($supplier) {
            return $supplier->hasCredit();
        })->count();
        $suppliersWithDebt = $suppliers->filter(function($supplier) {
            return $supplier->hasDebt();
        })->count();
        $totalNetBalance = $suppliers->sum('net_balance');

        // الربح الصافي بعد خصم الديون
        $realizedProfitAfterDebts = $realizedProfit - $supplierDebts;

        // **إضافة**: عدد فواتير المبيعات ومتوسط الربح
        $salesInvoicesCount = SaleInvoice::where('user_id', $userId)->count();
        $averageProfitPerInvoice = $salesInvoicesCount > 0 ? $realizedProfit / $salesInvoicesCount : 0;

// --- 3. تحليل أداء العناصر الأكثر والأقل مبيعًا ---
// **تحسين**: استعلام أساسي لتجنب التكرار مع حساب الربح الصحيح
$baseSoldItemsQuery = Item::query()
    ->join('sale_invoice_items', 'items.id', '=', 'sale_invoice_items.item_id')
    ->join('sale_invoices', 'sale_invoice_items.sale_invoice_id', '=', 'sale_invoices.id')
    ->where('sale_invoices.user_id', $userId)
    ->where('items.user_id', $userId)
    ->select(
        'items.id',
        'items.name',
        'items.company',
        'items.barcode',
        'items.expiry_date',
        'items.quantity',
        'items.wholesale_price',
        'items.selling_price',
        'items.user_id',
        'items.created_at',
        'items.updated_at',
        DB::raw('SUM(sale_invoice_items.quantity) as total_quantity_sold'),
        DB::raw('SUM(sale_invoice_items.quantity * (sale_invoice_items.selling_price - items.wholesale_price)) as total_profit_generated')
    )
    ->groupBy(
        'items.id',
        'items.name',
        'items.company',
        'items.barcode',
        'items.expiry_date',
        'items.quantity',
        'items.wholesale_price',
        'items.selling_price',
        'items.user_id',
        'items.created_at',
        'items.updated_at'
    );

// إضافة المبيعات الفردية للعناصر (من حركات المخزون)
$individualSalesStats = DB::table('inventory_movements')
    ->join('items', 'inventory_movements.item_id', '=', 'items.id')
    ->where('inventory_movements.user_id', $userId)
    ->where('inventory_movements.type', 'sale')
    ->select(
        'items.id',
        'items.name',
        'items.company',
        'items.barcode',
        'items.expiry_date',
        'items.quantity',
        'items.wholesale_price',
        'items.selling_price',
        'items.user_id',
        'items.created_at',
        'items.updated_at',
        DB::raw('SUM(ABS(inventory_movements.quantity_change)) as total_quantity_sold'),
        DB::raw('SUM(ABS(inventory_movements.quantity_change) * (inventory_movements.unit_price - items.wholesale_price)) as total_profit_generated')
    )
    ->groupBy(
        'items.id',
        'items.name',
        'items.company',
        'items.barcode',
        'items.expiry_date',
        'items.quantity',
        'items.wholesale_price',
        'items.selling_price',
        'items.user_id',
        'items.created_at',
        'items.updated_at'
    )
    ->get();

// جلب كل النتائج مرة واحدة وتحليلها في PHP لتجنب 4 استعلامات منفصلة
$soldItemsStats = $baseSoldItemsQuery->get();

// دمج إحصائيات المبيعات الفردية مع إحصائيات الفواتير
$combinedStats = collect();

// إضافة إحصائيات الفواتير
foreach ($soldItemsStats as $item) {
    $combinedStats->put($item->id, $item);
}

// دمج إحصائيات المبيعات الفردية
foreach ($individualSalesStats as $item) {
    if ($combinedStats->has($item->id)) {
        // دمج البيانات إذا كان العنصر موجود
        $existing = $combinedStats->get($item->id);
        $existing->total_quantity_sold += $item->total_quantity_sold;
        $existing->total_profit_generated += $item->total_profit_generated;
    } else {
        // إضافة العنصر إذا لم يكن موجود
        $combinedStats->put($item->id, $item);
    }
}

// تحويل إلى مجموعة للمعالجة
$finalStats = $combinedStats->values();

        $mostSoldByQuantity = $finalStats->sortByDesc('total_quantity_sold')->first();
        $mostSoldByProfit = $finalStats->sortByDesc('total_profit_generated')->first();
        $leastSoldByQuantity = $finalStats->sortBy('total_quantity_sold')->first();
        $leastSoldByProfit = $finalStats->sortBy('total_profit_generated')->first();


        // --- 4. حالة المخزون وتنبيهات ---
        $outOfStockItems = (clone $userItemsQuery)->where('quantity', 0)->get();
        $lowStockItems = (clone $userItemsQuery)->where('quantity', '>', 0)->where('quantity', '<', 10)->get();

        // **إضافة**: العناصر التي تقترب من تاريخ الانتهاء (في الـ 30 يومًا القادمة)
        $expiringSoonItems = (clone $userItemsQuery)
            ->where('expiry_date', '!=', null)
            ->where('expiry_date', '<=', Carbon::now()->addDays(30))
            ->where('expiry_date', '>', Carbon::now())
            ->get();

        return response()->json([
            'message' => 'تم استرجاع الإحصائيات بنجاح',
            'data' => [
                'inventory_stats' => [
                    'total_items_types' => $totalItems,
                    'total_items_quantity' => (int) $totalQuantity,
                    'capital_value' => (float) $capitalValue,
                    'total_selling_value' => (float) $totalSellingValue,
                    'total_potential_profit' => (float) $totalPotentialProfit,
                ],
                'profit_and_debt_stats' => [
                    'realized_profit' => (float) $realizedProfit,
                    'supplier_debts' => (float) $supplierDebts,
                    'realized_profit_after_debts' => (float) $realizedProfitAfterDebts,
                    'total_sales_invoices' => $salesInvoicesCount,
                    'average_profit_per_invoice' => (float) $averageProfitPerInvoice,
                ],
                'supplier_balance_stats' => [
                    'total_suppliers_count' => $suppliers->count(),
                    'total_suppliers_balance' => (float) $totalSuppliersBalance,
                    'suppliers_with_credit' => $suppliersWithCredit,
                    'suppliers_with_debt' => $suppliersWithDebt,
                    'total_net_balance' => (float) $totalNetBalance,
                ],
                'top_performing_items' => [
                    'most_sold_by_quantity' => $mostSoldByQuantity,
                    'most_profitable' => $mostSoldByProfit,
                ],
                'low_performing_items' => [
                    'least_sold_by_quantity' => $leastSoldByQuantity,
                    'least_profitable' => $leastSoldByProfit,
                ],
                'stock_alerts' => [
                    'out_of_stock_items' => $outOfStockItems,
                    'low_stock_items' => $lowStockItems,
                    'expiring_soon_items' => $expiringSoonItems,
                ],
            ],
        ], 200);
    }
}
