<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Notification;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class PurchaseInvoiceController extends Controller
{
    public function index()
    {
        $invoices = PurchaseInvoice::where('user_id', auth()->id())
            ->whereNull('deleted_at')
            ->with(['supplier', 'items'])
            ->get();
        return response()->json([
            'message' => 'تم استرجاع فواتير الشراء بنجاح',
            'data' => $invoices,
        ], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'warehouse_owner_name' => ['required', 'string', 'max:255'],
            'total_price' => ['required', 'numeric', 'min:0'],
            'payment_status' => ['required', 'in:paid,pending,partial'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'invoice_date' => ['required', 'date'],
            'items' => ['required', 'array'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ], [
            'supplier_id.required' => 'معرف المورد مطلوب',
            'supplier_id.exists' => 'المورد غير موجود',
            'warehouse_owner_name.required' => 'اسم صاحب المستودع مطلوب',
            'total_price.required' => 'السعر الإجمالي مطلوب',
            'payment_status.required' => 'حالة التسديد مطلوبة',
            'paid_amount.required' => 'المبلغ المسدد مطلوب',
            'invoice_date.required' => 'تاريخ الفاتورة مطلوب',
            'items.required' => 'العناصر مطلوبة',
            'items.*.item_id.required' => 'معرف العنصر مطلوب',
            'items.*.item_id.exists' => 'العنصر غير موجود',
            'items.*.quantity.required' => 'الكمية مطلوبة',
            'items.*.quantity.min' => 'الكمية يجب أن تكون أكبر من صفر',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $invoice = PurchaseInvoice::create([
                'supplier_id' => $request->supplier_id,
                'user_id' => auth()->id(),
                'warehouse_owner_name' => $request->warehouse_owner_name,
                'total_price' => $request->total_price,
                'payment_status' => $request->payment_status,
                'paid_amount' => $request->paid_amount,
                'invoice_date' => $request->invoice_date,
            ]);

            foreach ($request->items as $itemData) {
                $item = Item::findOrFail($itemData['item_id']);
                
                // استخدام النظام الجديد لتتبع حركات المخزون
                $item->updateQuantityWithMovement(
                    $itemData['quantity'], // كمية موجبة للإدخال
                    'purchase',
                    $item->wholesale_price,
                    'شراء من المورد',
                    "فاتورة شراء رقم: {$invoice->id}",
                    $invoice
                );

                $invoice->items()->attach($item->id, [
                    'quantity' => $itemData['quantity'],
                ]);

                if ($item->quantity <= 10) {
                    Notification::create([
                        'user_id' => auth()->id(),
                        'message' => "المخزون للعنصر {$item->name} منخفض ({$item->quantity})",
                        'type' => 'low_stock',
                    ]);
                }
            }

            // Update supplier's last transaction date
            $supplier = Supplier::find($request->supplier_id);
            $supplier->updateLastTransactionDate();
            $supplier->save();

            Notification::create([
                'user_id' => auth()->id(),
                'message' => 'تم إنشاء فاتورة شراء جديدة',
                'type' => 'action',
            ]);

            DB::commit();
            return response()->json([
                'message' => 'تم إنشاء فاتورة الشراء بنجاح',
                'data' => $invoice->load(['supplier', 'items']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'فشل في إنشاء فاتورة الشراء',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        $invoice = PurchaseInvoice::where('user_id', auth()->id())
            ->with(['supplier', 'items'])
            ->findOrFail($id);
        return response()->json([
            'message' => 'تم استرجاع فاتورة الشراء بنجاح',
            'data' => $invoice,
        ], 200);
    }

    public function update(Request $request, $id)
    {
        $invoice = PurchaseInvoice::where('user_id', auth()->id())->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'warehouse_owner_name' => ['required', 'string', 'max:255'],
            'total_price' => ['required', 'numeric', 'min:0'],
            'payment_status' => ['required', 'in:paid,pending,partial'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'invoice_date' => ['required', 'date'],
            'items' => ['required', 'array'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ], [
            'supplier_id.required' => 'معرف المورد مطلوب',
            'supplier_id.exists' => 'المورد غير موجود',
            'warehouse_owner_name.required' => 'اسم صاحب المستودع مطلوب',
            'total_price.required' => 'السعر الإجمالي مطلوب',
            'payment_status.required' => 'حالة التسديد مطلوبة',
            'paid_amount.required' => 'المبلغ المسدد مطلوب',
            'invoice_date.required' => 'تاريخ الفاتورة مطلوب',
            'items.required' => 'العناصر مطلوبة',
            'items.*.item_id.required' => 'معرف العنصر مطلوب',
            'items.*.item_id.exists' => 'العنصر غير موجود',
            'items.*.quantity.required' => 'الكمية مطلوبة',
            'items.*.quantity.min' => 'الكمية يجب أن تكون أكبر من صفر',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $oldItems = $invoice->items()->get();
            foreach ($oldItems as $oldItem) {
                $oldItem->quantity -= $invoice->items()->where('item_id', $oldItem->id)->first()->pivot->quantity;
                $oldItem->save();
            }
            $invoice->items()->detach();

            $invoice->update([
                'supplier_id' => $request->supplier_id,
                'warehouse_owner_name' => $request->warehouse_owner_name,
                'total_price' => $request->total_price,
                'payment_status' => $request->payment_status,
                'paid_amount' => $request->paid_amount,
                'invoice_date' => $request->invoice_date,
            ]);

            foreach ($request->items as $itemData) {
                $item = Item::findOrFail($itemData['item_id']);
                $item->quantity += $itemData['quantity'];
                $item->save();

                $invoice->items()->attach($item->id, [
                    'quantity' => $itemData['quantity'],
                ]);

                if ($item->quantity <= 10) {
                    Notification::create([
                        'user_id' => auth()->id(),
                        'message' => "المخزون للعنصر {$item->name} منخفض ({$item->quantity})",
                        'type' => 'low_stock',
                    ]);
                }
            }

            // Update supplier's last transaction date
            $supplier = Supplier::find($request->supplier_id);
            $supplier->updateLastTransactionDate();
            $supplier->save();

            Notification::create([
                'user_id' => auth()->id(),
                'message' => 'تم تعديل فاتورة شراء',
                'type' => 'action',
            ]);

            DB::commit();
            return response()->json([
                'message' => 'تم تعديل فاتورة الشراء بنجاح',
                'data' => $invoice->load(['supplier', 'items']),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'فشل في تعديل فاتورة الشراء',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy($id)
    {
        $invoice = PurchaseInvoice::where('user_id', auth()->id())->findOrFail($id);

        DB::beginTransaction();
        try {
            foreach ($invoice->items as $item) {
                $item->quantity -= $invoice->items()->where('item_id', $item->id)->first()->pivot->quantity;
                $item->save();
            }

            // استخدام soft delete بدلاً من الحذف الفعلي
            $invoice->delete(); // هذا سيقوم بـ soft delete الآن
            
            // حذف العلاقات مع العناصر
            $invoice->items()->detach();

            Notification::create([
                'user_id' => auth()->id(),
                'message' => 'تم حذف فاتورة شراء',
                'type' => 'action',
            ]);

            DB::commit();
            return response()->json([
                'message' => 'تم حذف فاتورة الشراء بنجاح',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'فشل في حذف فاتورة الشراء',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
