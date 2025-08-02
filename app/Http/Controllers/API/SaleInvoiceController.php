<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Notification;
use App\Models\SaleInvoice;
use App\Models\SaleInvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class SaleInvoiceController extends Controller
{
    public function index()
    {
        $invoices = SaleInvoice::where('user_id', auth()->id())
            ->whereNull('deleted_at')
            ->with(['items'])
            ->get();
        return response()->json([
            'message' => 'تم استرجاع فواتير المبيعات بنجاح',
            'data' => $invoices,
        ], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'buyer_name' => ['required', 'string', 'max:255'],
            'total_price' => ['required', 'numeric', 'min:0'],
            'invoice_date' => ['required', 'date'],
            'warehouse_owner_name' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.selling_price' => ['required', 'numeric', 'min:0'],
        ], [
            'buyer_name.required' => 'اسم المشتري مطلوب',
            'total_price.required' => 'السعر الإجمالي مطلوب',
            'invoice_date.required' => 'تاريخ الفاتورة مطلوب',
            'warehouse_owner_name.required' => 'اسم صاحب المستودع مطلوب',
            'items.required' => 'العناصر مطلوبة',
            'items.*.item_id.required' => 'معرف العنصر مطلوب',
            'items.*.item_id.exists' => 'العنصر غير موجود',
            'items.*.quantity.required' => 'الكمية مطلوبة',
            'items.*.quantity.min' => 'الكمية يجب أن تكون أكبر من صفر',
            'items.*.selling_price.required' => 'سعر المبيع مطلوب',
        ]);


        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }


        // Ensure invoice is fully paid
        $totalItemsPrice = array_sum(array_map(function ($item) {
            return $item['quantity'] * $item['selling_price'];
        }, $request->items));

        if ($request->total_price != $totalItemsPrice) {
            return response()->json([
                'message' => 'السعر الإجمالي يجب أن يساوي مجموع أسعار العناصر',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $invoice = SaleInvoice::create([
                'buyer_name' => $request->buyer_name,
                'total_price' => $request->total_price,
                'invoice_date' => $request->invoice_date,
                'user_id' => auth()->id(),
                'warehouse_owner_name' => $request->warehouse_owner_name,
            ]);

            foreach ($request->items as $itemData) {
                $item = Item::findOrFail($itemData['item_id']);

                if ($item->quantity < $itemData['quantity']) {
                    throw new \Exception("الكمية غير كافية للعنصر {$item->name}. المتوفر: {$item->quantity}، المطلوب: {$itemData['quantity']}");
                }

                if ($item->expiry_date->isPast()) {
                    throw new \Exception("العنصر {$item->name} منتهي الصلاحية بتاريخ {$item->expiry_date->toDateString()}");
                }
                if ($itemData['selling_price'] < $item->wholesale_price) {
                    throw new \Exception("سعر البيع ({$itemData['selling_price']}) أقل من سعر الجملة ({$item->wholesale_price}) للعنصر {$item->name}");
                }
                // استخدام النظام الجديد لتتبع حركات المخزون
                $item->updateQuantityWithMovement(
                    -$itemData['quantity'], // كمية سالبة للإخراج
                    'sale',
                    $itemData['selling_price'],
                    'بيع للعميل',
                    "فاتورة بيع رقم: {$invoice->id} - العميل: {$request->buyer_name}",
                    $invoice
                );

                $invoice->items()->attach($item->id, [
                    'quantity' => $itemData['quantity'],
                    'selling_price' => $itemData['selling_price'],
                ]);

                if ($item->quantity <= 10) {
                    Notification::create([
                        'user_id' => auth()->id(),
                        'message' => "المخزون للعنصر {$item->name} منخفض ({$item->quantity})",
                        'type' => 'low_stock',
                    ]);
                }

                if ($item->quantity == 0) {
                    Notification::create([
                        'user_id' => auth()->id(),
                        'message' => "نفد العنصر: {$item->name}",
                        'type' => 'out_of_stock',
                    ]);
                }
            }

            Notification::create([
                'user_id' => auth()->id(),
                'message' => 'تم إضافة فاتورة مبيعات',
                'type' => 'action',
            ]);

            DB::commit();
            return response()->json([
                'message' => 'تم إنشاء فاتورة المبيعات بنجاح',
                'data' => $invoice->load(['items']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'فشل في إنشاء فاتورة المبيعات',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    public function show($id)
    {
        $invoice = SaleInvoice::where('user_id', auth()->id())
            ->with(['items'])
            ->findOrFail($id);
        return response()->json([
            'message' => 'تم استرجاع فاتورة المبيعات بنجاح',
            'data' => $invoice,
        ], 200);
    }

    public function update(Request $request, $id)
    {
        $invoice = SaleInvoice::where('user_id', auth()->id())->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'buyer_name' => ['nullable', 'string', 'max:255'],
            'total_price' => ['required', 'numeric', 'min:0'],
            'invoice_date' => ['required', 'date'],
            'warehouse_owner_name' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.selling_price' => ['required', 'numeric', 'min:0'],
        ], [
            'buyer_name.required' => 'اسم المشتري مطلوب',
            'total_price.required' => 'السعر الإجمالي مطلوب',
            'invoice_date.required' => 'تاريخ الفاتورة مطلوب',
            'warehouse_owner_name.required' => 'اسم صاحب المستودع مطلوب',
            'items.required' => 'العناصر مطلوبة',
            'items.*.item_id.required' => 'معرف العنصر مطلوب',
            'items.*.item_id.exists' => 'العنصر غير موجود',
            'items.*.quantity.required' => 'الكمية مطلوبة',
            'items.*.quantity.min' => 'الكمية يجب أن تكون أكبر من صفر',
            'items.*.selling_price.required' => 'سعر المبيع مطلوب',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $totalItemsPrice = array_sum(array_map(function ($item) {
            return $item['quantity'] * $item['selling_price'];
        }, $request->items));

        if ($request->total_price != $totalItemsPrice) {
            return response()->json([
                'message' => 'السعر الإجمالي يجب أن يساوي مجموع أسعار العناصر',
            ], 422);
        }

        DB::beginTransaction();
        try {
            foreach ($invoice->items as $oldItem) {
                $oldItem->quantity += $invoice->items()->where('item_id', $oldItem->id)->first()->pivot->quantity;
                $oldItem->save();
            }
            $invoice->items()->detach();

            $invoice->update([
                'buyer_name' => $request->buyer_name,
                'total_price' => $request->total_price,
                'invoice_date' => $request->invoice_date,
                'warehouse_owner_name' => $request->warehouse_owner_name,
            ]);

            foreach ($request->items as $itemData) {
                $item = Item::findOrFail($itemData['item_id']);

                if ($item->quantity < $itemData['quantity']) {
                    throw new \Exception("الكمية غير كافية للعنصر {$item->name}. المتوفر: {$item->quantity}، المطلوب: {$itemData['quantity']}");
                }

                if ($item->expiry_date->isPast()) {
                    throw new \Exception("العنصر {$item->name} منتهي الصلاحية بتاريخ {$item->expiry_date->toDateString()}");
                }
                if ($itemData['selling_price'] < $item->wholesale_price) {
                    throw new \Exception("سعر البيع ({$itemData['selling_price']}) أقل من سعر الجملة ({$item->wholesale_price}) للعنصر {$item->name}");
                }

                $item->quantity -= $itemData['quantity'];
                $item->save();

                $invoice->items()->attach($item->id, [
                    'quantity' => $itemData['quantity'],
                    'selling_price' => $itemData['selling_price'],
                ]);

                if ($item->quantity <= 10) {
                    Notification::create([
                        'user_id' => auth()->id(),
                        'message' => "المخزون للعنصر {$item->name} منخفض ({$item->quantity})",
                        'type' => 'low_stock',
                    ]);
                }

                if ($item->quantity == 0) {
                    Notification::create([
                        'user_id' => auth()->id(),
                        'message' => "نفد العنصر: {$item->name}",
                        'type' => 'out_of_stock',
                    ]);
                }
            }

            Notification::create([
                'user_id' => auth()->id(),
                'message' => 'تم تعديل فاتورة مبيعات',
                'type' => 'action',
            ]);

            DB::commit();
            return response()->json([
                'message' => 'تم تعديل فاتورة المبيعات بنجاح',
                'data' => $invoice->load(['items']),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'فشل في تعديل فاتورة المبيعات',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    public function destroy($id)
    {
        $invoice = SaleInvoice::where('user_id', auth()->id())->findOrFail($id);

        DB::beginTransaction();
        try {
            foreach ($invoice->items as $item) {
                $item->quantity += $invoice->items()->where('item_id', $item->id)->first()->pivot->quantity;
                $item->save();
            }

            // استخدام soft delete بدلاً من الحذف الفعلي
            $invoice->delete(); // هذا سيقوم بـ soft delete الآن
            
            // حذف العلاقات مع العناصر
            $invoice->items()->detach();

            Notification::create([
                'user_id' => auth()->id(),
                'message' => 'تم حذف فاتورة مبيعات',
                'type' => 'action',
            ]);

            DB::commit();
            return response()->json([
                'message' => 'تم حذف فاتورة المبيعات بنجاح',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'فشل في حذف فاتورة المبيعات',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
