<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class InventoryMovementController extends Controller
{
    /**
     * عرض جميع حركات المخزون للمستخدم الحالي
     */
    public function index(Request $request)
    {
        $query = InventoryMovement::with(['item', 'user'])
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc');

        // فلترة حسب نوع الحركة
        if ($request->has('type') && $request->type) {
            $query->where('type', $request->type);
        }

        // فلترة حسب العنصر
        if ($request->has('item_id') && $request->item_id) {
            $query->where('item_id', $request->item_id);
        }

        // فلترة حسب التاريخ
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $movements = $query->paginate(20);

        return response()->json([
            'message' => 'تم جلب حركات المخزون بنجاح',
            'data' => $movements,
        ]);
    }

    /**
     * عرض حركات المخزون لعنصر معين
     */
    public function getItemMovements($itemId)
    {
        $item = Item::where('user_id', auth()->id())->findOrFail($itemId);
        
        $movements = InventoryMovement::with(['user'])
            ->where('item_id', $itemId)
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'message' => 'تم جلب حركات المخزون للعنصر بنجاح',
            'item' => $item,
            'data' => $movements,
        ]);
    }

    /**
     * إحصائيات حركات المخزون
     */
    public function statistics(Request $request)
    {
        $query = InventoryMovement::where('user_id', auth()->id());

        // فلترة حسب التاريخ
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // إحصائيات حسب النوع
        $movementsByType = $query->select('type', 
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(ABS(quantity_change)) as total_quantity'),
            DB::raw('SUM(total_value) as total_value')
        )
        ->groupBy('type')
        ->get();

        // أكثر العناصر حركة
        $mostActiveItems = InventoryMovement::with('item')
            ->where('user_id', auth()->id())
            ->select('item_id',
                DB::raw('COUNT(*) as movement_count'),
                DB::raw('SUM(ABS(quantity_change)) as total_quantity_moved')
            )
            ->groupBy('item_id')
            ->orderBy('movement_count', 'desc')
            ->limit(10)
            ->get();

        // إجمالي القيم - تصحيح الحسابات
        $baseQuery = InventoryMovement::where('user_id', auth()->id());
        
        // تطبيق نفس فلاتر التاريخ إذا وجدت
        if ($request->has('date_from') && $request->date_from) {
            $baseQuery->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $baseQuery->whereDate('created_at', '<=', $request->date_to);
        }
        
        $totalStats = [
            'total_movements' => $baseQuery->count(),
            'total_in_value' => $baseQuery->where('quantity_change', '>', 0)->sum('total_value'),
            'total_out_value' => abs($baseQuery->where('quantity_change', '<', 0)->sum('total_value')),
        ];

        return response()->json([
            'message' => 'تم جلب إحصائيات حركات المخزون بنجاح',
            'data' => [
                'movements_by_type' => $movementsByType,
                'most_active_items' => $mostActiveItems,
                'total_stats' => $totalStats,
            ],
        ]);
    }

    /**
     * إضافة حركة مخزون يدوية (تعديل يدوي)
     */
    public function addManualAdjustment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_id' => ['required', 'exists:items,id'],
            'quantity_change' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ], [
            'item_id.required' => 'معرف العنصر مطلوب',
            'item_id.exists' => 'العنصر غير موجود',
            'quantity_change.required' => 'تغيير الكمية مطلوب',
            'quantity_change.not_in' => 'تغيير الكمية يجب أن يكون أكبر أو أقل من صفر',
            'reason.required' => 'سبب التعديل مطلوب',
            'reason.max' => 'سبب التعديل يجب ألا يتجاوز 255 حرف',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors(),
            ], 422);
        }

        $item = Item::where('user_id', auth()->id())->findOrFail($request->item_id);

        // التحقق من أن الكمية لن تصبح سالبة
        if ($item->quantity + $request->quantity_change < 0) {
            return response()->json([
                'message' => 'لا يمكن أن تصبح الكمية سالبة',
                'current_quantity' => $item->quantity,
                'requested_change' => $request->quantity_change,
            ], 422);
        }

        try {
            DB::beginTransaction();

            // استخدام النظام الجديد لتتبع حركات المخزون
            $item->updateQuantityWithMovement(
                $request->quantity_change,
                'manual_adjustment',
                0, // لا يوجد سعر للتعديل اليدوي
                $request->reason,
                $request->notes
            );

            DB::commit();

            return response()->json([
                'message' => 'تم إضافة التعديل اليدوي بنجاح',
                'item' => $item->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'فشل في إضافة التعديل اليدوي',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * تقرير حركات المخزون لفترة معينة
     */
    public function report(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ], [
            'date_from.required' => 'تاريخ البداية مطلوب',
            'date_to.required' => 'تاريخ النهاية مطلوب',
            'date_to.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد أو يساوي تاريخ البداية',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors(),
            ], 422);
        }

        $movements = InventoryMovement::with(['item', 'user'])
            ->where('user_id', auth()->id())
            ->whereBetween('created_at', [$request->date_from, $request->date_to . ' 23:59:59'])
            ->orderBy('created_at', 'desc')
            ->get();

        // تجميع البيانات للتقرير
        $summary = [
            'total_movements' => $movements->count(),
            'purchases' => $movements->where('type', 'purchase')->sum('quantity_change'),
            'sales' => abs($movements->where('type', 'sale')->sum('quantity_change')),
            'manual_out' => abs($movements->where('type', 'manual_out')->sum('quantity_change')),
            'manual_adjustments' => $movements->where('type', 'manual_adjustment')->count(),
            'total_value_in' => $movements->where('quantity_change', '>', 0)->sum('total_value'),
            'total_value_out' => abs($movements->where('quantity_change', '<', 0)->sum('total_value')),
        ];

        return response()->json([
            'message' => 'تم إنشاء التقرير بنجاح',
            'period' => [
                'from' => $request->date_from,
                'to' => $request->date_to,
            ],
            'summary' => $summary,
            'movements' => $movements,
        ]);
    }
}