# دليل التعامل مع نظام إدارة المخزون - API Documentation

## نظرة عامة على المشروع

هذا المشروع هو نظام إدارة مخزون شامل مبني بـ Laravel يتضمن:
- إدارة الأصناف والمخزون
- إدارة الموردين
- فواتير الشراء والبيع
- تتبع حركات المخزون
- الإحصائيات والتقارير
- نظام الإشعارات

## المصادقة (Authentication)

### تسجيل مستخدم جديد
```
POST /api/register
Content-Type: application/json

Body:
{
    "name": "اسم المستخدم",
    "email": "user@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}

Response:
{
    "message": "تم إنشاء المستخدم بنجاح",
    "user": {
        "id": 1,
        "name": "اسم المستخدم",
        "email": "user@example.com"
    },
    "token": "1|token_string_here"
}
```

### تسجيل الدخول
```
POST /api/login
Content-Type: application/json

Body:
{
    "email": "user@example.com",
    "password": "password123"
}

Response:
{
    "message": "تم تسجيل الدخول بنجاح",
    "user": {
        "id": 1,
        "name": "اسم المستخدم",
        "email": "user@example.com"
    },
    "token": "1|token_string_here"
}
```

### تسجيل الخروج
```
POST /api/logout
Authorization: Bearer {token}

Response:
{
    "message": "تم تسجيل الخروج بنجاح"
}
```

### التحقق من حالة المصادقة
```
GET /api/check
Authorization: Bearer {token}

Response:
{
    "message": "المستخدم مصادق عليه",
    "user": {
        "id": 1,
        "name": "اسم المستخدم",
        "email": "user@example.com"
    }
}
```

## إدارة الأصناف (Items)

### عرض جميع الأصناف
```
GET /api/items
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع العناصر بنجاح",
    "data": [
        {
            "id": 1,
            "name": "اسم الصنف",
            "company": "اسم الشركة",
            "wholesale_price": "10.00",
            "profit_margin": "20.00",
            "selling_price": "12.00",
            "barcode": "1234567890",
            "expiry_date": "2024-12-31",
            "quantity": 100,
            "user_id": 1,
            "created_at": "2024-01-01T00:00:00.000000Z",
            "updated_at": "2024-01-01T00:00:00.000000Z"
        }
    ]
}
```

### إضافة صنف جديد
```
POST /api/items
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "name": "اسم الصنف",
    "company": "اسم الشركة",
    "wholesale_price": 10.00,
    "profit_margin": 20.00,
    "selling_price": 12.00,
    "barcode": "1234567890",
    "expiry_date": "2024-12-31",
    "quantity": 100
}

Response:
{
    "message": "تم إنشاء العنصر بنجاح",
    "data": {
        "id": 1,
        "name": "اسم الصنف",
        // ... باقي البيانات
    }
}
```

### عرض صنف محدد
```
GET /api/items/{id}
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع العنصر بنجاح",
    "data": {
        "id": 1,
        "name": "اسم الصنف",
        // ... باقي البيانات
    }
}
```

### تحديث صنف
```
PUT /api/items/{id}
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "name": "اسم الصنف المحدث",
    "company": "اسم الشركة",
    "wholesale_price": 10.00,
    "profit_margin": 20.00,
    "selling_price": 12.00,
    "barcode": "1234567890",
    "expiry_date": "2024-12-31",
    "quantity": 100
}

Response:
{
    "message": "تم تعديل العنصر بنجاح",
    "data": {
        // البيانات المحدثة
    }
}
```

### حذف صنف
```
DELETE /api/items/{id}
Authorization: Bearer {token}

Response:
{
    "message": "تم حذف العنصر بنجاح"
}
```

### البحث في الأصناف
```
GET /api/items/search?query=search_term
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع نتائج البحث بنجاح",
    "data": [
        // نتائج البحث
    ]
}
```

### بيع صنف فردي
```
POST /api/items/sell-single
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "item_id": 1,
    "quantity": 2,
    "selling_price": 12.00,
    "reason": "بيع فردي",
    "notes": "ملاحظات إضافية"
}

Response:
{
    "message": "تم تخريج العنصر بنجاح",
    "data": {
        // بيانات الصنف المحدثة
    }
}
```

## إدارة الموردين (Suppliers)

### عرض جميع الموردين
```
GET /api/suppliers
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع الموردين بنجاح",
    "data": [
        {
            "id": 1,
            "name": "اسم المورد",
            "balance": "0.00",
            "contact_details": "تفاصيل الاتصال",
            "last_transaction_date": null,
            "user_id": 1,
            "created_at": "2024-01-01T00:00:00.000000Z",
            "updated_at": "2024-01-01T00:00:00.000000Z"
        }
    ]
}
```

### إضافة مورد جديد
```
POST /api/suppliers
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "name": "اسم المورد",
    "contact_details": "تفاصيل الاتصال"
}

Response:
{
    "message": "تم إنشاء المورد بنجاح",
    "data": {
        "id": 1,
        "name": "اسم المورد",
        // ... باقي البيانات
    }
}
```

### عرض مورد محدد
```
GET /api/suppliers/{id}
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع المورد بنجاح",
    "data": {
        "id": 1,
        "name": "اسم المورد",
        // ... باقي البيانات
    }
}
```

### تحديث مورد
```
PUT /api/suppliers/{id}
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "name": "اسم المورد المحدث",
    "contact_details": "تفاصيل الاتصال المحدثة"
}

Response:
{
    "message": "تم تعديل المورد بنجاح",
    "data": {
        // البيانات المحدثة
    }
}
```

### حذف مورد
```
DELETE /api/suppliers/{id}
Authorization: Bearer {token}

Response:
{
    "message": "تم حذف المورد بنجاح"
}
```

### دفع دين للمورد
```
POST /api/suppliers/{id}/pay-debt
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "amount": 100.00,
    "payment_method": "نقدي",
    "notes": "ملاحظات الدفع"
}

Response:
{
    "message": "تم دفع المبلغ بنجاح",
    "data": {
        "supplier": {
            // بيانات المورد المحدثة
        },
        "amount_paid": 100.00,
        "remaining_debt": 0.00,
        "payment_method": "نقدي",
        "notes": "ملاحظات الدفع"
    }
}
```

### عرض حالة رصيد المورد
```
GET /api/suppliers/{id}/balance-status
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع حالة الرصيد بنجاح",
    "data": {
        "supplier_id": 1,
        "supplier_name": "اسم المورد",
        "balance": "0.00",
        "total_debt": "0.00",
        "net_balance": "0.00",
        "balance_status": "balanced",
        "last_transaction_date": null,
        "last_updated": "2024-01-01T00:00:00.000000Z"
    }
}
```

## فواتير الشراء (Purchase Invoices)

### عرض جميع فواتير الشراء
```
GET /api/purchase-invoices
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع فواتير الشراء بنجاح",
    "data": [
        {
            "id": 1,
            "supplier_id": 1,
            "user_id": 1,
            "warehouse_owner_name": "اسم صاحب المستودع",
            "total_price": "100.00",
            "payment_status": "paid",
            "paid_amount": "100.00",
            "invoice_date": "2024-01-01",
            "created_at": "2024-01-01T00:00:00.000000Z",
            "updated_at": "2024-01-01T00:00:00.000000Z",
            "supplier": {
                // بيانات المورد
            },
            "items": [
                // الأصناف في الفاتورة
            ]
        }
    ]
}
```

### إنشاء فاتورة شراء جديدة
```
POST /api/purchase-invoices
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "supplier_id": 1,
    "warehouse_owner_name": "اسم صاحب المستودع",
    "total_price": 100.00,
    "payment_status": "paid",
    "paid_amount": 100.00,
    "invoice_date": "2024-01-01",
    "items": [
        {
            "item_id": 1,
            "quantity": 10
        }
    ]
}

Response:
{
    "message": "تم إنشاء فاتورة الشراء بنجاح",
    "data": {
        // بيانات الفاتورة الجديدة
    }
}
```

### عرض فاتورة شراء محددة
```
GET /api/purchase-invoices/{id}
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع فاتورة الشراء بنجاح",
    "data": {
        // بيانات الفاتورة
    }
}
```

### تحديث فاتورة شراء
```
PUT /api/purchase-invoices/{id}
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "supplier_id": 1,
    "warehouse_owner_name": "اسم صاحب المستودع",
    "total_price": 100.00,
    "payment_status": "paid",
    "paid_amount": 100.00,
    "invoice_date": "2024-01-01",
    "items": [
        {
            "item_id": 1,
            "quantity": 10
        }
    ]
}

Response:
{
    "message": "تم تعديل فاتورة الشراء بنجاح",
    "data": {
        // البيانات المحدثة
    }
}
```

### حذف فاتورة شراء
```
DELETE /api/purchase-invoices/{id}
Authorization: Bearer {token}

Response:
{
    "message": "تم حذف فاتورة الشراء بنجاح"
}
```

## فواتير البيع (Sale Invoices)

### عرض جميع فواتير البيع
```
GET /api/sale-invoices
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع فواتير المبيعات بنجاح",
    "data": [
        {
            "id": 1,
            "buyer_name": "اسم المشتري",
            "total_price": "120.00",
            "invoice_date": "2024-01-01",
            "user_id": 1,
            "warehouse_owner_name": "اسم صاحب المستودع",
            "created_at": "2024-01-01T00:00:00.000000Z",
            "updated_at": "2024-01-01T00:00:00.000000Z",
            "items": [
                {
                    "id": 1,
                    "name": "اسم الصنف",
                    "pivot": {
                        "quantity": 10,
                        "selling_price": "12.00"
                    }
                }
            ]
        }
    ]
}
```

### إنشاء فاتورة بيع جديدة
```
POST /api/sale-invoices
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "buyer_name": "اسم المشتري",
    "total_price": 120.00,
    "invoice_date": "2024-01-01",
    "warehouse_owner_name": "اسم صاحب المستودع",
    "items": [
        {
            "item_id": 1,
            "quantity": 10,
            "selling_price": 12.00
        }
    ]
}

Response:
{
    "message": "تم إنشاء فاتورة المبيعات بنجاح",
    "data": {
        // بيانات الفاتورة الجديدة
    }
}
```

### عرض فاتورة بيع محددة
```
GET /api/sale-invoices/{id}
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع فاتورة المبيعات بنجاح",
    "data": {
        // بيانات الفاتورة
    }
}
```

### تحديث فاتورة بيع
```
PUT /api/sale-invoices/{id}
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "buyer_name": "اسم المشتري المحدث",
    "total_price": 120.00,
    "invoice_date": "2024-01-01",
    "warehouse_owner_name": "اسم صاحب المستودع",
    "items": [
        {
            "item_id": 1,
            "quantity": 10,
            "selling_price": 12.00
        }
    ]
}

Response:
{
    "message": "تم تعديل فاتورة المبيعات بنجاح",
    "data": {
        // البيانات المحدثة
    }
}
```

### حذف فاتورة بيع
```
DELETE /api/sale-invoices/{id}
Authorization: Bearer {token}

Response:
{
    "message": "تم حذف فاتورة المبيعات بنجاح"
}
```

## حركات المخزون (Inventory Movements)

### عرض جميع حركات المخزون
```
GET /api/inventory-movements
Authorization: Bearer {token}

Query Parameters (اختيارية):
- type: نوع الحركة (purchase, sale, manual_out, manual_adjustment)
- item_id: معرف الصنف
- date_from: تاريخ البداية
- date_to: تاريخ النهاية

Response:
{
    "message": "تم جلب حركات المخزون بنجاح",
    "data": {
        "current_page": 1,
        "data": [
            {
                "id": 1,
                "user_id": 1,
                "item_id": 1,
                "type": "sale",
                "quantity_change": -2,
                "unit_price": "12.00",
                "total_value": "24.00",
                "reason": "بيع فردي",
                "notes": null,
                "reference_type": null,
                "reference_id": null,
                "quantity_before": 100,
                "quantity_after": 98,
                "created_at": "2024-01-01T00:00:00.000000Z",
                "updated_at": "2024-01-01T00:00:00.000000Z",
                "item": {
                    // بيانات الصنف
                },
                "user": {
                    // بيانات المستخدم
                }
            }
        ],
        "per_page": 20,
        "total": 1
    }
}
```

### عرض حركات المخزون لصنف محدد
```
GET /api/inventory-movements/item/{item_id}
Authorization: Bearer {token}

Response:
{
    "message": "تم جلب حركات المخزون للعنصر بنجاح",
    "item": {
        // بيانات الصنف
    },
    "data": {
        // حركات المخزون مع pagination
    }
}
```

### إحصائيات حركات المخزون
```
GET /api/inventory-movements/statistics
Authorization: Bearer {token}

Query Parameters (اختيارية):
- date_from: تاريخ البداية
- date_to: تاريخ النهاية

Response:
{
    "message": "تم جلب إحصائيات حركات المخزون بنجاح",
    "data": {
        "movements_by_type": [
            {
                "type": "sale",
                "count": 5,
                "total_quantity": 20,
                "total_value": "240.00"
            }
        ],
        "most_active_items": [
            {
                "item_id": 1,
                "movement_count": 5,
                "total_quantity_moved": 20,
                "item": {
                    // بيانات الصنف
                }
            }
        ],
        "total_stats": {
            "total_movements": 10,
            "total_in_value": "1000.00",
            "total_out_value": "240.00"
        }
    }
}
```

### إضافة تعديل يدوي للمخزون
```
POST /api/inventory-movements/manual-adjustment
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "item_id": 1,
    "quantity_change": -5,
    "reason": "تلف في البضاعة",
    "notes": "ملاحظات إضافية"
}

Response:
{
    "message": "تم إضافة التعديل اليدوي بنجاح",
    "item": {
        // بيانات الصنف المحدثة
    }
}
```

### تقرير حركات المخزون لفترة محددة
```
POST /api/inventory-movements/report
Authorization: Bearer {token}
Content-Type: application/json

Body:
{
    "date_from": "2024-01-01",
    "date_to": "2024-01-31"
}

Response:
{
    "message": "تم إنشاء التقرير بنجاح",
    "period": {
        "from": "2024-01-01",
        "to": "2024-01-31"
    },
    "summary": {
        "total_movements": 10,
        "purchases": 50,
        "sales": 20,
        "manual_out": 5,
        "manual_adjustments": 2,
        "total_value_in": "500.00",
        "total_value_out": "240.00"
    },
    "movements": [
        // جميع الحركات في الفترة المحددة
    ]
}
```

## الإحصائيات (Statistics)

### عرض الإحصائيات الشاملة
```
GET /api/statistics
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع الإحصائيات بنجاح",
    "data": {
        "inventory_stats": {
            "total_items_types": 10,
            "total_items_quantity": 500,
            "capital_value": 5000.00,
            "total_selling_value": 6000.00,
            "total_potential_profit": 1000.00
        },
        "profit_and_debt_stats": {
            "realized_profit": 120.00,
            "supplier_debts": 0.00,
            "realized_profit_after_debts": 120.00,
            "total_sales_invoices": 5,
            "average_profit_per_invoice": 24.00
        },
        "supplier_balance_stats": {
            "total_suppliers_count": 3,
            "total_suppliers_balance": 0.00,
            "suppliers_with_credit": 0,
            "suppliers_with_debt": 0,
            "total_net_balance": 0.00
        },
        "top_performing_items": {
            "most_sold_by_quantity": {
                // بيانات الصنف الأكثر مبيعاً بالكمية
            },
            "most_profitable": {
                // بيانات الصنف الأكثر ربحية
            }
        },
        "low_performing_items": {
            "least_sold_by_quantity": {
                // بيانات الصنف الأقل مبيعاً بالكمية
            },
            "least_profitable": {
                // بيانات الصنف الأقل ربحية
            }
        },
        "stock_alerts": {
            "out_of_stock_items": [
                // الأصناف المنتهية من المخزون
            ],
            "low_stock_items": [
                // الأصناف ذات المخزون المنخفض (أقل من 10)
            ],
            "expiring_soon_items": [
                // الأصناف التي تنتهي صلاحيتها خلال 30 يوم
            ]
        }
    }
}
```

## التقارير (Reports)

### تقرير المبيعات
```
GET /api/reports/sales
Authorization: Bearer {token}

Query Parameters:
- period: weekly|monthly|yearly (مطلوب)
- start_date: تاريخ البداية (مطلوب)
- end_date: تاريخ النهاية (مطلوب)

Response:
{
    "message": "تم استرجاع تقرير المبيعات بنجاح",
    "data": {
        "sales": [
            // فواتير البيع في الفترة المحددة
        ],
        "total_sales": 1200.00,
        "total_profit": 240.00
    }
}
```

### تقرير المخزون
```
GET /api/reports/inventory
Authorization: Bearer {token}

Query Parameters:
- period: weekly|monthly|yearly (مطلوب)
- start_date: تاريخ البداية (مطلوب)
- end_date: تاريخ النهاية (مطلوب)

Response:
{
    "message": "تم استرجاع تقرير المخزون بنجاح",
    "data": {
        "items": [
            // جميع الأصناف
        ],
        "total_quantity": 500,
        "total_selling_price": 6000.00,
        "total_profit": 1000.00
    }
}
```

## الإشعارات (Notifications)

### عرض جميع الإشعارات
```
GET /api/notifications
Authorization: Bearer {token}

Response:
{
    "message": "تم استرجاع الإشعارات بنجاح",
    "data": [
        {
            "id": 1,
            "user_id": 1,
            "title": null,
            "message": "تم إضافة العنصر: اسم الصنف",
            "type": "action",
            "read_at": null,
            "data": null,
            "created_at": "2024-01-01T00:00:00.000000Z",
            "updated_at": "2024-01-01T00:00:00.000000Z"
        }
    ]
}
```

### تعليم إشعار كمقروء
```
PUT /api/notifications/{id}/mark-as-read
Authorization: Bearer {token}

Response:
{
    "message": "تم تعليم الإشعار كمقروء",
    "data": {
        // بيانات الإشعار المحدثة
    }
}
```

## هيكل قاعدة البيانات

### جدول المستخدمين (users)
- id: معرف المستخدم
- name: اسم المستخدم
- email: البريد الإلكتروني
- password: كلمة المرور (مشفرة)
- created_at, updated_at: تواريخ الإنشاء والتحديث

### جدول الأصناف (items)
- id: معرف الصنف
- user_id: معرف المستخدم المالك
- name: اسم الصنف
- company: اسم الشركة المصنعة
- wholesale_price: سعر الجملة
- profit_margin: نسبة الربح
- selling_price: سعر البيع
- barcode: الباركود
- expiry_date: تاريخ انتهاء الصلاحية
- quantity: الكمية المتوفرة
- created_at, updated_at: تواريخ الإنشاء والتحديث

### جدول الموردين (suppliers)
- id: معرف المورد
- user_id: معرف المستخدم المالك
- name: اسم المورد
- balance: رصيد المورد
- contact_details: تفاصيل الاتصال
- last_transaction_date: تاريخ آخر معاملة
- created_at, updated_at: تواريخ الإنشاء والتحديث

### جدول فواتير الشراء (purchase_invoices)
- id: معرف الفاتورة
- supplier_id: معرف المورد
- user_id: معرف المستخدم
- warehouse_owner_name: اسم صاحب المستودع
- total_price: السعر الإجمالي
- payment_status: حالة الدفع (paid, pending, partial)
- paid_amount: المبلغ المدفوع
- invoice_date: تاريخ الفاتورة
- created_at, updated_at: تواريخ الإنشاء والتحديث

### جدول فواتير البيع (sale_invoices)
- id: معرف الفاتورة
- buyer_name: اسم المشتري
- total_price: السعر الإجمالي
- invoice_date: تاريخ الفاتورة
- user_id: معرف المستخدم
- warehouse_owner_name: اسم صاحب المستودع
- created_at, updated_at: تواريخ الإنشاء والتحديث

### جدول حركات المخزون (inventory_movements)
- id: معرف الحركة
- user_id: معرف المستخدم
- item_id: معرف الصنف
- type: نوع الحركة (purchase, sale, manual_out, manual_adjustment)
- quantity_change: تغيير الكمية (موجب للإدخال، سالب للإخراج)
- unit_price: سعر الوحدة وقت الحركة
- total_value: القيمة الإجمالية للحركة
- reason: سبب الحركة
- notes: ملاحظات إضافية
- reference_type, reference_id: مرجع الحركة (فاتورة شراء، فاتورة بيع، إلخ)
- quantity_before: الكمية قبل الحركة
- quantity_after: الكمية بعد الحركة
- created_at, updated_at: تواريخ الإنشاء والتحديث

### جدول الإشعارات (notifications)
- id: معرف الإشعار
- user_id: معرف المستخدم
- title: عنوان الإشعار
- message: نص الإشعار
- type: نوع الإشعار (action, low_stock, out_of_stock, payment)
- read_at: تاريخ القراءة
- data: بيانات إضافية (JSON)
- created_at, updated_at: تواريخ الإنشاء والتحديث

## أنواع الأخطاء الشائعة

### 401 Unauthorized
```json
{
    "message": "Unauthenticated."
}
```

### 422 Validation Error
```json
{
    "message": "The given data was invalid.",
    "errors": {
        "field_name": [
            "رسالة الخطأ"
        ]
    }
}
```

### 404 Not Found
```json
{
    "message": "No query results for model [ModelName] {id}"
}
```

### 500 Server Error
```json
{
    "message": "فشل في العملية",
    "error": "تفاصيل الخطأ"
}
```

## ملاحظات مهمة

1. **المصادقة**: جميع الطلبات (عدا التسجيل وتسجيل الدخول) تتطلب إرسال Bearer Token في header الـ Authorization

2. **التواريخ**: يجب إرسال التواريخ بصيغة YYYY-MM-DD

3. **الأرقام العشرية**: يتم إرجاع الأرقام العشرية كـ strings للحفاظ على الدقة

4. **Pagination**: بعض الـ endpoints تستخدم pagination مع 20 عنصر في الصفحة الواحدة

5. **الفلترة**: العديد من endpoints تدعم query parameters للفلترة والبحث

6. **حركات المخزون**: يتم تسجيل جميع التغييرات في المخزون تلقائياً في جدول inventory_movements

7. **الإشعارات**: يتم إنشاء إشعارات تلقائية للعمليات المهمة مثل المخزون المنخفض أو المنتهي

8. **أمان البيانات**: كل مستخدم يرى بياناته فقط، ولا يمكن الوصول لبيانات المستخدمين الآخرين

## أمثلة على الاستخدام

### مثال شامل: إنشاء صنف جديد وبيعه

```bash
# 1. تسجيل الدخول
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "user@example.com",
    "password": "password123"
  }'

# 2. إضافة صنف جديد
curl -X POST http://localhost:8000/api/items \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "name": "منتج تجريبي",
    "company": "شركة تجريبية",
    "wholesale_price": 10.00,
    "profit_margin": 20.00,
    "selling_price": 12.00,
    "barcode": "1234567890",
    "expiry_date": "2024-12-31",
    "quantity": 100
  }'

# 3. بيع كمية من الصنف
curl -X POST http://localhost:8000/api/items/sell-single \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "item_id": 1,
    "quantity": 5,
    "selling_price": 12.00,
    "reason": "بيع فردي"
  }'

# 4. عرض الإحصائيات
curl -X GET http://localhost:8000/api/statistics \
  -H "Authorization: Bearer YOUR_TOKEN"
```

هذا الدليل يغطي جميع جوانب التعامل مع API نظام إدارة المخزون. للمزيد من التفاصيل أو الاستفسارات، يرجى مراجعة الكود المصدري أو التواصل مع فريق التطوير.