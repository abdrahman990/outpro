<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\Notification;
use App\Models\PurchaseInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::with('user')->get();
        return response()->json([
            'message' => 'تم استرجاع الموردين بنجاح',
            'data' => $suppliers,
        ], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'contact_details' => ['nullable', 'string'],
        ], [
            'name.required' => 'اسم المورد مطلوب',
            'name.max' => 'اسم المورد يجب ألا يتجاوز 255 حرفًا',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $supplier = Supplier::create([
            'user_id' => auth()->id(),
            'name' => $request->name,
            'contact_details' => $request->contact_details,
            'balance' => 0,
        ]);

        Notification::create([
            'user_id' => auth()->id(),
            'message' => "تم إضافة مورد: {$request->name}",
            'type' => 'action',
        ]);

        return response()->json([
            'message' => 'تم إنشاء المورد بنجاح',
            'data' => $supplier,
        ], 201);
    }

    public function show($id)
    {
        $supplier = Supplier::with(['user', 'purchaseInvoices.items'])->findOrFail($id);

        return response()->json([
            'message' => 'تم استرجاع تفاصيل المورد بنجاح',
            'data' => [
                'supplier' => $supplier,
                'balance' => $supplier->balance,
                'total_debt' => $supplier->total_debt,
                'net_balance' => $supplier->net_balance,
                'balance_status' => $supplier->balance_status,
                'has_debt' => $supplier->hasDebt(),
                'has_credit' => $supplier->hasCredit(),
                'last_transaction_date' => $supplier->last_transaction_date,
                'created_at' => $supplier->created_at,
            ],
        ], 200);
    }

    public function update(Request $request, $id)
    {
        $supplier = Supplier::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'contact_details' => ['nullable', 'string'],
        ], [
            'name.required' => 'اسم المورد مطلوب',
            'name.max' => 'اسم المورد يجب ألا يتجاوز 255 حرفًا',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $supplier->update([
            'name' => $request->name,
            'contact_details' => $request->contact_details,
        ]);

        Notification::create([
            'user_id' => auth()->id(),
            'message' => "تم تعديل المورد: {$request->name}",
            'type' => 'action',
        ]);

        return response()->json([
            'message' => 'تم تعديل المورد بنجاح',
            'data' => $supplier,
        ], 200);
    }

    public function destroy($id)
    {
        $supplier = Supplier::findOrFail($id);

        if ($supplier->hasDebt()) {
            return response()->json([
                'message' => 'لا يمكن حذف المورد لوجود ديون',
                'total_debt' => $supplier->total_debt,
            ], 422);
        }

        $supplier->delete();

        Notification::create([
            'user_id' => auth()->id(),
            'message' => "تم حذف المورد: {$supplier->name}",
            'type' => 'action',
        ]);

        return response()->json([
            'message' => 'تم حذف المورد بنجاح',
        ], 200);
    }

    /**
     * Pay supplier debt
     */
    public function payDebt(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'المبلغ مطلوب',
            'amount.numeric' => 'المبلغ يجب أن يكون رقمًا',
            'amount.min' => 'المبلغ يجب أن يكون أكبر من صفر',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $supplier = Supplier::findOrFail($id);
        $amount = $request->amount;

        // Calculate current debt
        $currentDebt = $supplier->purchaseInvoices->sum(function ($invoice) {
            return $invoice->total_price - $invoice->paid_amount;
        });

        if ($amount > $currentDebt) {
            return response()->json([
                'message' => 'المبلغ المدفوع أكبر من إجمالي الديون',
                'current_debt' => $currentDebt,
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Update supplier balance and last transaction date
            $supplier->updateBalance($amount, 'add');

            // Pay invoices starting from oldest
            $unpaidInvoices = $supplier->purchaseInvoices()
                ->where('payment_status', '!=', 'paid')
                ->orderBy('invoice_date', 'asc')
                ->get();

            $remainingAmount = $amount;

            foreach ($unpaidInvoices as $invoice) {
                if ($remainingAmount <= 0) break;

                $invoiceDebt = $invoice->total_price - $invoice->paid_amount;

                if ($remainingAmount >= $invoiceDebt) {
                    // Pay full invoice
                    $invoice->paid_amount = $invoice->total_price;
                    $invoice->payment_status = 'paid';
                    $remainingAmount -= $invoiceDebt;
                } else {
                    // Partial payment
                    $invoice->paid_amount += $remainingAmount;
                    $invoice->payment_status = 'partial';
                    $remainingAmount = 0;
                }

                $invoice->save();
            }

            // Create notification
            Notification::create([
                'user_id' => auth()->id(),
                'message' => "تم دفع {$amount}  للمورد: {$supplier->name}",
                'type' => 'payment',
            ]);

            DB::commit();

            // Recalculate debt after payment - reload the relationship to get fresh data
            $supplier->load('purchaseInvoices');
            $newDebt = $supplier->purchaseInvoices->sum(function ($invoice) {
                return $invoice->total_price - $invoice->paid_amount;
            });

            return response()->json([
                'message' => 'تم دفع المبلغ بنجاح',
                'data' => [
                    'supplier' => $supplier->fresh(),
                    'amount_paid' => $amount,
                    'remaining_debt' => $newDebt,
                    'payment_method' => $request->payment_method,
                    'notes' => $request->notes,
                ],
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'فشل في دفع المبلغ',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get supplier balance status
     */
    public function getBalanceStatus($id)
    {
        $supplier = Supplier::with('purchaseInvoices')->findOrFail($id);

        $totalDebt = $supplier->purchaseInvoices->sum(function ($invoice) {
            return $invoice->total_price - $invoice->paid_amount;
        });

        $balanceStatus = 'balanced';
        if ($supplier->balance > 0) {
            $balanceStatus = 'credit';
        } elseif ($totalDebt > 0) {
            $balanceStatus = 'debt';
        }

        return response()->json([
            'message' => 'تم استرجاع حالة الرصيد بنجاح',
            'data' => [
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'balance' => $supplier->balance,
                'total_debt' => $totalDebt,
                'net_balance' => $supplier->balance - $totalDebt,
                'balance_status' => $balanceStatus,
                'last_transaction_date' => $supplier->last_transaction_date,
                'last_updated' => $supplier->updated_at,
            ],
        ], 200);
    }
}
