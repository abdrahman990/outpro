<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\SaleInvoice;
use App\Models\PurchaseInvoice;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class ReportsController extends Controller
{
    public function sales(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'period' => ['required', 'in:weekly,monthly,yearly'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'period.required' => 'الفترة مطلوبة',
            'period.in' => 'الفترة يجب أن تكون أسبوعية، شهرية، أو سنوية',
            'start_date.required' => 'تاريخ البداية مطلوب',
            'end_date.required' => 'تاريخ النهاية مطلوب',
            'end_date.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية أو يساويه',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);

        $sales = SaleInvoice::where('user_id', auth()->id())
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->with(['items'])
            ->get();

        $totalSales = $sales->sum('total_price');
        $totalProfit = $sales->sum(function ($invoice) {
            return $invoice->items->sum(function ($item) {
                return $item->pivot->quantity * ($item->pivot->selling_price - $item->wholesale_price);
            });
        });

        return response()->json([
            'message' => 'تم استرجاع تقرير المبيعات بنجاح',
            'data' => [
                'sales' => $sales,
                'total_sales' => $totalSales,
                'total_profit' => $totalProfit,
            ],
        ], 200);
    }

    public function inventory(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'period' => ['required', 'in:weekly,monthly,yearly'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ], [
            'period.required' => 'الفترة مطلوبة',
            'period.in' => 'الفترة يجب أن تكون أسبوعية، شهرية، أو سنوية',
            'start_date.required' => 'تاريخ البداية مطلوب',
            'end_date.required' => 'تاريخ النهاية مطلوب',
            'end_date.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد تاريخ البداية أو يساويه',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);

        $items = Item::all();
        $totalQuantity = $items->sum('quantity');
        $totalSellingPrice = $items->sum(function ($item) {
            return $item->quantity * $item->selling_price;
        });
        $totalProfit = $items->sum(function ($item) {
            return $item->quantity * ($item->selling_price - $item->wholesale_price);
        });

        return response()->json([
            'message' => 'تم استرجاع تقرير المخزون بنجاح',
            'data' => [
                'items' => $items,
                'total_quantity' => $totalQuantity,
                'total_selling_price' => $totalSellingPrice,
                'total_profit' => $totalProfit,
            ],
        ], 200);
    }
}
