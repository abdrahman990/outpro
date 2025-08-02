<?php

namespace App\Http\Controllers\API;

use App\Models\Item;
use App\Models\SaleInvoice;
use App\Models\Notification;
use Illuminate\Http\Request;
use App\Models\InventoryMovement;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ItemController extends Controller
{
    public function index()
    {
        $items = Item::all();
        return response()->json([
            'message' => 'تم استرجاع العناصر بنجاح',
            'data' => $items,
        ], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'wholesale_price' => ['required', 'numeric', 'min:0'],
            'profit_margin' => ['required', 'numeric', 'min:0', 'max:100'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'barcode' => ['required', 'string', 'unique:items,barcode'],
            'expiry_date' => ['required', 'date', 'after:today'],
            'quantity' => ['required', 'integer', 'min:0'],
        ], [
            'name.required' => 'اسم العنصر مطلوب',
            'company.required' => 'اسم الشركة مطلوب',
            'wholesale_price.required' => 'سعر الجملة مطلوب',
            'profit_margin.required' => 'نسبة الربح مطلوبة',
            'selling_price.required' => 'سعر المبيع مطلوب',
            'barcode.required' => 'الباركود مطلوب',
            'barcode.unique' => 'الباركود مستخدم بالفعل',
            'expiry_date.required' => 'تاريخ الصلاحية مطلوب',
            'expiry_date.after' => 'تاريخ الصلاحية يجب أن يكون في المستقبل',
            'quantity.required' => 'الكمية مطلوبة',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $item = Item::create([
            'name' => $request->name,
            'company' => $request->company,
            'wholesale_price' => $request->wholesale_price,
            'profit_margin' => $request->profit_margin,
            'selling_price' => $request->selling_price,
            'barcode' => $request->barcode,
            'expiry_date' => $request->expiry_date,
            'quantity' => $request->quantity,
            'user_id'=>Auth::user()->id
        ]);

        Notification::create([
            'user_id' => auth()->id(),
            'message' => "تم إضافة العنصر: {$item->name}",
            'type' => 'action',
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

        return response()->json([
            'message' => 'تم إنشاء العنصر بنجاح',
            'data' => $item,
        ], 201);
    }

    public function show($id)
    {
        $item = Item::findOrFail($id);
        return response()->json([
            'message' => 'تم استرجاع العنصر بنجاح',
            'data' => $item,
        ], 200);
    }

    public function update(Request $request, $id)
    {
        $item = Item::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'wholesale_price' => ['required', 'numeric', 'min:0'],
            'profit_margin' => ['required', 'numeric', 'min:0', 'max:100'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'barcode' => ['required', 'string', 'unique:items,barcode,' . $item->id],
            'expiry_date' => ['required', 'date', 'after:today'],
            'quantity' => ['required', 'integer', 'min:0'],
        ], [
            'name.required' => 'اسم العنصر مطلوب',
            'company.required' => 'اسم الشركة مطلوب',
            'wholesale_price.required' => 'سعر الجملة مطلوب',
            'profit_margin.required' => 'نسبة الربح مطلوبة',
            'selling_price.required' => 'سعر المبيع مطلوب',
            'barcode.required' => 'الباركود مطلوب',
            'barcode.unique' => 'الباركود مستخدم بالفعل',
            'expiry_date.required' => 'تاريخ الصلاحية مطلوب',
            'expiry_date.after' => 'تاريخ الصلاحية يجب أن يكون في المستقبل',
            'quantity.required' => 'الكمية مطلوبة',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $item->update([
            'name' => $request->name,
            'company' => $request->company,
            'wholesale_price' => $request->wholesale_price,
            'profit_margin' => $request->profit_margin,
            'selling_price' => $request->selling_price,
            'barcode' => $request->barcode,
            'expiry_date' => $request->expiry_date,
            'quantity' => $request->quantity,
        ]);

        Notification::create([
            'user_id' => auth()->id(),
            'message' => "تم تعديل العنصر: {$item->name}",
            'type' => 'action',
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

        return response()->json([
            'message' => 'تم تعديل العنصر بنجاح',
            'data' => $item,
        ], 200);
    }

    public function destroy($id)
    {
        $item = Item::findOrFail($id);

        if ($item->purchaseInvoices()->exists() || $item->saleInvoices()->exists()) {
            return response()->json([
                'message' => 'لا يمكن حذف العنصر لأنه مرتبط بفواتير',
            ], 422);
        }

        $item->delete();

        Notification::create([
            'user_id' => auth()->id(),
            'message' => "تم حذف العنصر: {$item->name}",
            'type' => 'action',
        ]);

        return response()->json([
            'message' => 'تم حذف العنصر بنجاح',
        ], 200);
    }

    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => ['required', 'string'],
        ], [
            'query.required' => 'حقل البحث مطلوب',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = $request->query('query');
        $items = Item::where('name', 'LIKE', "%{$query}%")
            ->orWhere('company', 'LIKE', "%{$query}%")
            ->orWhere('barcode', $query)
            ->get();

        if ($items->isEmpty()) {
            return response()->json([
                'message' => 'لا توجد نتائج مطابقة',
                'data' => [],
            ], 200);
        }

        return response()->json([
            'message' => 'تم استرجاع نتائج البحث بنجاح',
            'data' => $items,
        ], 200);
    }

    public function sellSingle(Request $request)
    {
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
                'buyer_name' =>'تخريج بشكل فردي',
                'total_price' => $request->total_price,
                'invoice_date' => $request->invoice_date,
                'user_id' => auth()->id(),
                'warehouse_owner_name' => 'نقدي',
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

}
