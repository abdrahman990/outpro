# دليل الراوتات الجديدة والمحدثة

## الراوتات الجديدة

### 1. دفع ديون المورد
**POST** `/api/suppliers/{id}/pay-debt`

#### Request Body:
```json
{
    "amount": 500.00,
    "payment_method": "cash",
    "notes": "دفعة جزئية من الدين"
}
```

#### Response (Success):
```json
{
    "message": "تم دفع الدين بنجاح",
    "data": {
        "supplier_id": 1,
        "supplier_name": "مورد الأدوية الأساسية",
        "amount_paid": 500.00,
        "remaining_debt": 700.00,
        "invoices_updated": 2,
        "payment_method": "cash",
        "notes": "دفعة جزئية من الدين",
        "payment_date": "2024-01-15T10:30:00.000000Z"
    }
}
```

#### Response (Error - Amount exceeds debt):
```json
{
    "message": "المبلغ المدفوع أكبر من إجمالي الديون",
    "current_debt": 300.00
}
```

#### Validation Rules:
- `amount`: مطلوب، رقم، أكبر من 0.01
- `payment_method`: اختياري، نص، أقصى 255 حرف
- `notes`: اختياري، نص، أقصى 500 حرف

---

### 2. استرجاع حالة رصيد المورد
**GET** `/api/suppliers/{id}/balance-status`

#### Response:
```json
{
    "message": "تم استرجاع حالة الرصيد بنجاح",
    "data": {
        "supplier_id": 1,
        "supplier_name": "مورد الأدوية الأساسية",
        "balance": 200.00,
        "total_debt": 1200.00,
        "net_balance": -1000.00,
        "balance_status": "debt",
        "last_transaction_date": "2024-01-15T10:30:00.000000Z",
        "last_updated": "2024-01-15T10:30:00.000000Z"
    }
}
```

#### Balance Status Values:
- `"credit"`: المورد له رصيد إيجابي
- `"debt"`: المورد عليه دين
- `"balanced"`: الرصيد متوازن (لا دين ولا ائتمان)

---

## الراوتات المحدثة

### 1. عرض مورد محدد
**GET** `/api/suppliers/{id}`

#### Response (Updated):
```json
{
    "message": "تم استرجاع المورد بنجاح",
    "data": {
        "id": 1,
        "user_id": 1,
        "name": "مورد الأدوية الأساسية",
        "contact_details": "01234567890",
        "balance": 200.00,
        "total_debt": 1200.00,
        "net_balance": -1000.00,
        "balance_status": "debt",
        "has_debt": true,
        "has_credit": false,
        "last_transaction_date": "2024-01-15T10:30:00.000000Z",
        "created_at": "2024-01-01T00:00:00.000000Z",
        "updated_at": "2024-01-15T10:30:00.000000Z"
    }
}
```

#### الحقول الجديدة:
- `balance`: رصيد المورد الحالي
- `total_debt`: إجمالي الديون المستحقة
- `net_balance`: الرصيد الصافي (الرصيد - الديون)
- `balance_status`: حالة الرصيد
- `has_debt`: هل يوجد دين؟
- `has_credit`: هل يوجد ائتمان؟
- `last_transaction_date`: تاريخ آخر معاملة

---

### 2. إنشاء مورد جديد
**POST** `/api/suppliers`

#### Request Body:
```json
{
    "name": "مورد جديد",
    "contact_details": "01234567890"
}
```

#### Response (Updated):
```json
{
    "message": "تم إنشاء المورد بنجاح",
    "data": {
        "id": 2,
        "user_id": 1,
        "name": "مورد جديد",
        "contact_details": "01234567890",
        "balance": 0.00,
        "last_transaction_date": null,
        "created_at": "2024-01-15T10:30:00.000000Z",
        "updated_at": "2024-01-15T10:30:00.000000Z"
    }
}
```

#### التحديث:
- يتم تهيئة `balance` بقيمة 0.00 تلقائياً

---

### 3. الإحصائيات
**GET** `/api/statistics`

#### Response (Updated):
```json
{
    "message": "تم استرجاع الإحصائيات بنجاح",
    "data": {
        "totalItems": 150,
        "totalSuppliers": 25,
        "totalSaleInvoices": 45,
        "totalPurchaseInvoices": 38,
        "totalSales": 125000.00,
        "totalPurchases": 95000.00,
        "supplierDebts": 15000.00,
        "lowStockItems": 8,
        "expiredItems": 3,
        "supplier_balance_stats": {
            "total_suppliers_count": 25,
            "total_suppliers_balance": 5000.00,
            "suppliers_with_credit": 8,
            "suppliers_with_debt": 12,
            "total_net_balance": -10000.00
        }
    }
}
```

#### الإحصائيات الجديدة:
- `supplier_balance_stats`: إحصائيات أرصدة الموردين
  - `total_suppliers_count`: إجمالي عدد الموردين
  - `total_suppliers_balance`: إجمالي أرصدة الموردين
  - `suppliers_with_credit`: عدد الموردين الذين لديهم ائتمان
  - `suppliers_with_debt`: عدد الموردين الذين عليهم ديون
  - `total_net_balance`: إجمالي الرصيد الصافي

---

## ملاحظات مهمة

### Authentication
جميع الراوتات تتطلب authentication باستخدام Sanctum token:
```
Authorization: Bearer {your_token_here}
```

### Error Responses
```json
{
    "message": "رسالة الخطأ",
    "errors": {
        "field_name": ["رسالة التحقق"]
    }
}
```

### Status Codes
- `200`: نجح الطلب
- `201`: تم الإنشاء بنجاح
- `422`: خطأ في التحقق من البيانات
- `404`: العنصر غير موجود
- `500`: خطأ في الخادم

### تحديث تاريخ آخر معاملة
يتم تحديث `last_transaction_date` تلقائياً عند:
- إنشاء فاتورة شراء جديدة
- تحديث فاتورة شراء موجودة
- دفع دين المورد
- تحديث رصيد المورد