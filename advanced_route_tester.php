<?php

/**
 * اختبار متقدم ومفصل لجميع الـ Routes في نظام إدارة المخزون
 * يتضمن اختبارات شاملة مع تحليل مفصل للنتائج
 * 
 * الاستخدام:
 * php advanced_route_tester.php                    # تشغيل جميع الاختبارات
 * php advanced_route_tester.php --test=auth        # اختبار المصادقة فقط
 * php advanced_route_tester.php --test=items       # اختبار الأصناف فقط
 * php advanced_route_tester.php --url=http://localhost:8001  # تغيير الرابط
 */

class AdvancedRouteTester
{
    private $baseUrl;
    private $token;
    private $testResults = [];
    private $testData = [];
    private $config = [
        'timeout' => 30,
        'verbose' => true,
        'save_responses' => true
    ];
    
    // بيانات الاختبار
    private $testUsers = [];
    private $testItems = [];
    private $testSuppliers = [];
    private $testPurchaseInvoices = [];
    private $testSaleInvoices = [];
    
    public function __construct($baseUrl = 'http://localhost:8000', $config = [])
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->config = array_merge($this->config, $config);
        
        echo "\n" . str_repeat("=", 60) . "\n";
        echo "    اختبار متقدم لنظام إدارة المخزون\n";
        echo "" . str_repeat("=", 60) . "\n";
        echo "الرابط الأساسي: {$this->baseUrl}\n";
        echo "وقت انتظار الطلبات: {$this->config['timeout']} ثانية\n";
        echo "" . str_repeat("-", 60) . "\n\n";
    }
    
    /**
     * تشغيل اختبار محدد أو جميع الاختبارات
     */
    public function runTests($testType = 'all')
    {
        $startTime = microtime(true);
        
        try {
            switch ($testType) {
                case 'auth':
                    $this->testAuthentication();
                    break;
                case 'items':
                    $this->setupAuth();
                    $this->testItemsManagement();
                    break;
                case 'suppliers':
                    $this->setupAuth();
                    $this->testSuppliersManagement();
                    break;
                case 'purchase':
                    $this->setupAuth();
                    $this->setupTestData();
                    $this->testPurchaseInvoices();
                    break;
                case 'sale':
                    $this->setupAuth();
                    $this->setupTestData();
                    $this->testSaleInvoices();
                    break;
                case 'inventory':
                    $this->setupAuth();
                    $this->setupTestData();
                    $this->testInventoryMovements();
                    break;
                case 'statistics':
                    $this->setupAuth();
                    $this->setupTestData();
                    $this->testStatistics();
                    break;
                case 'reports':
                    $this->setupAuth();
                    $this->setupTestData();
                    $this->testReports();
                    break;
                case 'notifications':
                    $this->setupAuth();
                    $this->testNotifications();
                    break;
                case 'all':
                default:
                    $this->runAllTests();
                    break;
            }
            
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);
            
            $this->displayDetailedResults($duration);
            
        } catch (Exception $e) {
            echo "خطأ في تشغيل الاختبارات: " . $e->getMessage() . "\n";
            echo "Stack trace: " . $e->getTraceAsString() . "\n";
        }
    }
    
    /**
     * تشغيل جميع الاختبارات
     */
    private function runAllTests()
    {
        $this->printSection("بدء الاختبارات الشاملة");
        
        // 1. اختبار المصادقة
        $this->testAuthentication();
        
        // 2. إعداد البيانات التجريبية
        $this->setupTestData();
        
        // 3. اختبار إدارة الأصناف
        $this->testItemsManagement();
        
        // 4. اختبار إدارة الموردين
        $this->testSuppliersManagement();
        
        // 5. اختبار فواتير الشراء
        $this->testPurchaseInvoices();
        
        // 6. اختبار فواتير البيع
        $this->testSaleInvoices();
        
        // 7. اختبار حركات المخزون
        $this->testInventoryMovements();
        
        // 8. اختبار الإحصائيات
        $this->testStatistics();
        
        // 9. اختبار التقارير
        $this->testReports();
        
        // 10. اختبار الإشعارات
        $this->testNotifications();
        
        // 11. اختبارات الحالات الحدية
        $this->testEdgeCases();
        
        // 12. اختبارات الأمان
        $this->testSecurity();
        
        // 13. تنظيف البيانات
        $this->cleanup();
    }
    
    /**
     * إعداد المصادقة
     */
    private function setupAuth()
    {
        if (!$this->token) {
            $this->testAuthentication();
        }
    }
    
    /**
     * اختبار المصادقة
     */
    private function testAuthentication()
    {
        $this->printSection("اختبار المصادقة");
        
        // تسجيل مستخدم جديد
        $userData = [
            'name' => 'مستخدم اختبار ' . time(),
            'email' => 'test_' . time() . '@example.com',
            'password' => 'TestPassword123!',
            'password_confirmation' => 'TestPassword123!'
        ];
        
        $response = $this->makeRequest('POST', '/api/register', $userData);
        $this->recordTest('تسجيل مستخدم جديد', $response, [
            'expected_status' => [200, 201],
            'required_fields' => ['user', 'token']
        ]);
        
        if ($response['success'] && isset($response['data']['token'])) {
            $this->token = $response['data']['token'];
            $this->testUsers[] = $response['data']['user'];
        }
        
        // اختبار تسجيل دخول بكلمة مرور خاطئة
        $wrongLoginData = [
            'email' => $userData['email'],
            'password' => 'wrong_password'
        ];
        
        $response = $this->makeRequest('POST', '/api/login', $wrongLoginData);
        $this->recordTest('تسجيل دخول بكلمة مرور خاطئة', $response, [
            'expected_status' => [401, 422],
            'should_fail' => true
        ]);
        
        // تسجيل دخول صحيح
        $loginData = [
            'email' => $userData['email'],
            'password' => $userData['password']
        ];
        
        $response = $this->makeRequest('POST', '/api/login', $loginData);
        $this->recordTest('تسجيل دخول صحيح', $response, [
            'expected_status' => [200],
            'required_fields' => ['user', 'token']
        ]);
        
        if ($response['success'] && isset($response['data']['token'])) {
            $this->token = $response['data']['token'];
        }
        
        // التحقق من حالة المصادقة
        $response = $this->makeRequest('GET', '/api/check');
        $this->recordTest('التحقق من حالة المصادقة', $response, [
            'expected_status' => [200],
            'required_fields' => ['user']
        ]);
        
        // اختبار الوصول بدون توكن
        $tempToken = $this->token;
        $this->token = null;
        $response = $this->makeRequest('GET', '/api/check');
        $this->recordTest('الوصول بدون توكن', $response, [
            'expected_status' => [401],
            'should_fail' => true
        ]);
        $this->token = $tempToken;
    }
    
    /**
     * إعداد البيانات التجريبية
     */
    private function setupTestData()
    {
        $this->printSection("إعداد البيانات التجريبية");
        
        // إنشاء أصناف تجريبية
        $items = [
            [
                'name' => 'منتج إلكتروني',
                'company' => 'شركة التكنولوجيا',
                'wholesale_price' => 100.00,
                'profit_margin' => 25.00,
                'selling_price' => 125.00,
                'barcode' => '1111111111',
                'expiry_date' => '2025-12-31',
                'quantity' => 50
            ],
            [
                'name' => 'منتج غذائي',
                'company' => 'شركة الأغذية',
                'wholesale_price' => 5.00,
                'profit_margin' => 40.00,
                'selling_price' => 7.00,
                'barcode' => '2222222222',
                'expiry_date' => '2024-06-30',
                'quantity' => 200
            ],
            [
                'name' => 'منتج طبي',
                'company' => 'شركة الأدوية',
                'wholesale_price' => 50.00,
                'profit_margin' => 30.00,
                'selling_price' => 65.00,
                'barcode' => '3333333333',
                'expiry_date' => '2024-03-15',
                'quantity' => 30
            ]
        ];
        
        foreach ($items as $itemData) {
            $response = $this->makeRequest('POST', '/api/items', $itemData);
            if ($response['success'] && isset($response['data']['id'])) {
                $this->testItems[] = $response['data'];
            }
        }
        
        // إنشاء موردين تجريبيين
        $suppliers = [
            [
                'name' => 'مورد الإلكترونيات',
                'contact_details' => 'هاتف: 01234567890، عنوان: شارع التكنولوجيا'
            ],
            [
                'name' => 'مورد الأغذية',
                'contact_details' => 'هاتف: 09876543210، عنوان: منطقة الأغذية'
            ]
        ];
        
        foreach ($suppliers as $supplierData) {
            $response = $this->makeRequest('POST', '/api/suppliers', $supplierData);
            if ($response['success'] && isset($response['data']['id'])) {
                $this->testSuppliers[] = $response['data'];
            }
        }
        
        echo "تم إنشاء " . count($this->testItems) . " أصناف و " . count($this->testSuppliers) . " موردين\n";
    }
    
    /**
     * اختبار إدارة الأصناف
     */
    private function testItemsManagement()
    {
        $this->printSection("اختبار إدارة الأصناف");
        
        // عرض جميع الأصناف
        $response = $this->makeRequest('GET', '/api/items');
        $this->recordTest('عرض جميع الأصناف', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        // اختبار إضافة صنف ببيانات ناقصة
        $incompleteData = [
            'name' => 'صنف ناقص'
            // باقي الحقول مفقودة
        ];
        
        $response = $this->makeRequest('POST', '/api/items', $incompleteData);
        $this->recordTest('إضافة صنف ببيانات ناقصة', $response, [
            'expected_status' => [422],
            'should_fail' => true
        ]);
        
        // اختبار إضافة صنف بباركود مكرر
        if (!empty($this->testItems)) {
            $duplicateData = [
                'name' => 'صنف مكرر',
                'company' => 'شركة',
                'wholesale_price' => 10.00,
                'profit_margin' => 20.00,
                'selling_price' => 12.00,
                'barcode' => $this->testItems[0]['barcode'], // باركود مكرر
                'expiry_date' => '2024-12-31',
                'quantity' => 10
            ];
            
            $response = $this->makeRequest('POST', '/api/items', $duplicateData);
            $this->recordTest('إضافة صنف بباركود مكرر', $response, [
                'expected_status' => [422],
                'should_fail' => true
            ]);
        }
        
        // اختبار البحث
        $response = $this->makeRequest('GET', '/api/items/search?query=منتج');
        $this->recordTest('البحث في الأصناف', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        // اختبار البحث بنص غير موجود
        $response = $this->makeRequest('GET', '/api/items/search?query=غير_موجود_12345');
        $this->recordTest('البحث بنص غير موجود', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        if (!empty($this->testItems)) {
            $itemId = $this->testItems[0]['id'];
            
            // عرض صنف محدد
            $response = $this->makeRequest('GET', "/api/items/{$itemId}");
            $this->recordTest('عرض صنف محدد', $response, [
                'expected_status' => [200],
                'required_fields' => ['data']
            ]);
            
            // اختبار عرض صنف غير موجود
            $response = $this->makeRequest('GET', '/api/items/99999');
            $this->recordTest('عرض صنف غير موجود', $response, [
                'expected_status' => [404],
                'should_fail' => true
            ]);
            
            // تحديث الصنف
            $updateData = [
                'name' => 'منتج محدث',
                'company' => $this->testItems[0]['company'],
                'wholesale_price' => 110.00,
                'profit_margin' => 30.00,
                'selling_price' => 143.00,
                'barcode' => $this->testItems[0]['barcode'],
                'expiry_date' => $this->testItems[0]['expiry_date'],
                'quantity' => 75
            ];
            
            $response = $this->makeRequest('PUT', "/api/items/{$itemId}", $updateData);
            $this->recordTest('تحديث صنف', $response, [
                'expected_status' => [200],
                'required_fields' => ['data']
            ]);
            
            // بيع صنف فردي
            $sellData = [
                'item_id' => $itemId,
                'quantity' => 5,
                'selling_price' => 143.00,
                'reason' => 'بيع تجريبي',
                'notes' => 'اختبار البيع الفردي'
            ];
            
            $response = $this->makeRequest('POST', '/api/items/sell-single', $sellData);
            $this->recordTest('بيع صنف فردي', $response, [
                'expected_status' => [200],
                'required_fields' => ['data']
            ]);
            
            // اختبار بيع كمية أكبر من المتوفر
            $oversellData = [
                'item_id' => $itemId,
                'quantity' => 1000, // كمية كبيرة
                'selling_price' => 143.00,
                'reason' => 'اختبار بيع زائد'
            ];
            
            $response = $this->makeRequest('POST', '/api/items/sell-single', $oversellData);
            $this->recordTest('بيع كمية أكبر من المتوفر', $response, [
                'expected_status' => [422],
                'should_fail' => true
            ]);
        }
    }
    
    /**
     * اختبار إدارة الموردين
     */
    private function testSuppliersManagement()
    {
        $this->printSection("اختبار إدارة الموردين");
        
        // عرض جميع الموردين
        $response = $this->makeRequest('GET', '/api/suppliers');
        $this->recordTest('عرض جميع الموردين', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        if (!empty($this->testSuppliers)) {
            $supplierId = $this->testSuppliers[0]['id'];
            
            // عرض مورد محدد
            $response = $this->makeRequest('GET', "/api/suppliers/{$supplierId}");
            $this->recordTest('عرض مورد محدد', $response, [
                'expected_status' => [200],
                'required_fields' => ['data']
            ]);
            
            // تحديث المورد
            $updateData = [
                'name' => 'مورد محدث',
                'contact_details' => 'تفاصيل اتصال محدثة'
            ];
            
            $response = $this->makeRequest('PUT', "/api/suppliers/{$supplierId}", $updateData);
            $this->recordTest('تحديث مورد', $response, [
                'expected_status' => [200],
                'required_fields' => ['data']
            ]);
            
            // عرض حالة رصيد المورد
            $response = $this->makeRequest('GET', "/api/suppliers/{$supplierId}/balance-status");
            $this->recordTest('عرض حالة رصيد المورد', $response, [
                'expected_status' => [200],
                'required_fields' => ['data']
            ]);
            
            // دفع دين للمورد
            $paymentData = [
                'amount' => 100.00,
                'payment_method' => 'نقدي',
                'notes' => 'دفع تجريبي'
            ];
            
            $response = $this->makeRequest('POST', "/api/suppliers/{$supplierId}/pay-debt", $paymentData);
            $this->recordTest('دفع دين للمورد', $response, [
                'expected_status' => [200],
                'required_fields' => ['data']
            ]);
        }
        
        // اختبار إضافة مورد ببيانات ناقصة
        $incompleteData = [
            'name' => '' // اسم فارغ
        ];
        
        $response = $this->makeRequest('POST', '/api/suppliers', $incompleteData);
        $this->recordTest('إضافة مورد ببيانات ناقصة', $response, [
            'expected_status' => [422],
            'should_fail' => true
        ]);
    }
    
    /**
     * اختبار فواتير الشراء
     */
    private function testPurchaseInvoices()
    {
        $this->printSection("اختبار فواتير الشراء");
        
        // عرض جميع فواتير الشراء
        $response = $this->makeRequest('GET', '/api/purchase-invoices');
        $this->recordTest('عرض جميع فواتير الشراء', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        if (!empty($this->testSuppliers) && !empty($this->testItems)) {
            // إنشاء فاتورة شراء
            $invoiceData = [
                'supplier_id' => $this->testSuppliers[0]['id'],
                'warehouse_owner_name' => 'صاحب المستودع',
                'total_price' => 500.00,
                'payment_status' => 'paid',
                'paid_amount' => 500.00,
                'invoice_date' => date('Y-m-d'),
                'items' => [
                    [
                        'item_id' => $this->testItems[0]['id'],
                        'quantity' => 10
                    ]
                ]
            ];
            
            $response = $this->makeRequest('POST', '/api/purchase-invoices', $invoiceData);
            $this->recordTest('إنشاء فاتورة شراء', $response, [
                'expected_status' => [200, 201],
                'required_fields' => ['data']
            ]);
            
            if ($response['success'] && isset($response['data']['id'])) {
                $this->testPurchaseInvoices[] = $response['data'];
                $invoiceId = $response['data']['id'];
                
                // عرض فاتورة شراء محددة
                $response = $this->makeRequest('GET', "/api/purchase-invoices/{$invoiceId}");
                $this->recordTest('عرض فاتورة شراء محددة', $response, [
                    'expected_status' => [200],
                    'required_fields' => ['data']
                ]);
                
                // تحديث فاتورة الشراء
                $updateData = $invoiceData;
                $updateData['warehouse_owner_name'] = 'صاحب مستودع محدث';
                
                $response = $this->makeRequest('PUT', "/api/purchase-invoices/{$invoiceId}", $updateData);
                $this->recordTest('تحديث فاتورة شراء', $response, [
                    'expected_status' => [200],
                    'required_fields' => ['data']
                ]);
            }
            
            // اختبار إنشاء فاتورة بمورد غير موجود
            $invalidInvoiceData = $invoiceData;
            $invalidInvoiceData['supplier_id'] = 99999;
            
            $response = $this->makeRequest('POST', '/api/purchase-invoices', $invalidInvoiceData);
            $this->recordTest('إنشاء فاتورة بمورد غير موجود', $response, [
                'expected_status' => [422],
                'should_fail' => true
            ]);
        }
    }
    
    /**
     * اختبار فواتير البيع
     */
    private function testSaleInvoices()
    {
        $this->printSection("اختبار فواتير البيع");
        
        // عرض جميع فواتير البيع
        $response = $this->makeRequest('GET', '/api/sale-invoices');
        $this->recordTest('عرض جميع فواتير البيع', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        if (!empty($this->testItems)) {
            // إنشاء فاتورة بيع
            $invoiceData = [
                'buyer_name' => 'مشتري تجريبي',
                'total_price' => 286.00,
                'invoice_date' => date('Y-m-d'),
                'warehouse_owner_name' => 'صاحب المستودع',
                'items' => [
                    [
                        'item_id' => $this->testItems[0]['id'],
                        'quantity' => 2,
                        'selling_price' => 143.00
                    ]
                ]
            ];
            
            $response = $this->makeRequest('POST', '/api/sale-invoices', $invoiceData);
            $this->recordTest('إنشاء فاتورة بيع', $response, [
                'expected_status' => [200, 201],
                'required_fields' => ['data']
            ]);
            
            if ($response['success'] && isset($response['data']['id'])) {
                $this->testSaleInvoices[] = $response['data'];
                $invoiceId = $response['data']['id'];
                
                // عرض فاتورة بيع محددة
                $response = $this->makeRequest('GET', "/api/sale-invoices/{$invoiceId}");
                $this->recordTest('عرض فاتورة بيع محددة', $response, [
                    'expected_status' => [200],
                    'required_fields' => ['data']
                ]);
                
                // تحديث فاتورة البيع
                $updateData = $invoiceData;
                $updateData['buyer_name'] = 'مشتري محدث';
                
                $response = $this->makeRequest('PUT', "/api/sale-invoices/{$invoiceId}", $updateData);
                $this->recordTest('تحديث فاتورة بيع', $response, [
                    'expected_status' => [200],
                    'required_fields' => ['data']
                ]);
            }
        }
    }
    
    /**
     * اختبار حركات المخزون
     */
    private function testInventoryMovements()
    {
        $this->printSection("اختبار حركات المخزون");
        
        // عرض جميع حركات المخزون
        $response = $this->makeRequest('GET', '/api/inventory-movements');
        $this->recordTest('عرض جميع حركات المخزون', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        // إحصائيات حركات المخزون
        $response = $this->makeRequest('GET', '/api/inventory-movements/statistics');
        $this->recordTest('إحصائيات حركات المخزون', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        if (!empty($this->testItems)) {
            $itemId = $this->testItems[0]['id'];
            
            // عرض حركات المخزون لصنف محدد
            $response = $this->makeRequest('GET', "/api/inventory-movements/item/{$itemId}");
            $this->recordTest('عرض حركات المخزون لصنف محدد', $response, [
                'expected_status' => [200],
                'required_fields' => ['data', 'item']
            ]);
            
            // إضافة تعديل يدوي
            $adjustmentData = [
                'item_id' => $itemId,
                'quantity_change' => -5,
                'reason' => 'تلف في البضاعة',
                'notes' => 'اختبار التعديل اليدوي'
            ];
            
            $response = $this->makeRequest('POST', '/api/inventory-movements/manual-adjustment', $adjustmentData);
            $this->recordTest('إضافة تعديل يدوي للمخزون', $response, [
                'expected_status' => [200],
                'required_fields' => ['item']
            ]);
        }
        
        // تقرير حركات المخزون
        $reportData = [
            'date_from' => date('Y-m-d', strtotime('-30 days')),
            'date_to' => date('Y-m-d')
        ];
        
        $response = $this->makeRequest('POST', '/api/inventory-movements/report', $reportData);
        $this->recordTest('تقرير حركات المخزون', $response, [
            'expected_status' => [200],
            'required_fields' => ['summary', 'movements']
        ]);
    }
    
    /**
     * اختبار الإحصائيات
     */
    private function testStatistics()
    {
        $this->printSection("اختبار الإحصائيات");
        
        $response = $this->makeRequest('GET', '/api/statistics');
        $this->recordTest('عرض الإحصائيات الشاملة', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
    }
    
    /**
     * اختبار التقارير
     */
    private function testReports()
    {
        $this->printSection("اختبار التقارير");
        
        // تقرير المبيعات
        $params = [
            'period' => 'monthly',
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-d')
        ];
        
        $queryString = http_build_query($params);
        $response = $this->makeRequest('GET', "/api/reports/sales?{$queryString}");
        $this->recordTest('تقرير المبيعات', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        // تقرير المخزون
        $response = $this->makeRequest('GET', "/api/reports/inventory?{$queryString}");
        $this->recordTest('تقرير المخزون', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        // اختبار تقرير بفترة غير صحيحة
        $invalidParams = [
            'period' => 'invalid_period',
            'start_date' => 'invalid_date',
            'end_date' => 'invalid_date'
        ];
        
        $queryString = http_build_query($invalidParams);
        $response = $this->makeRequest('GET', "/api/reports/sales?{$queryString}");
        $this->recordTest('تقرير بفترة غير صحيحة', $response, [
            'expected_status' => [422],
            'should_fail' => true
        ]);
    }
    
    /**
     * اختبار الإشعارات
     */
    private function testNotifications()
    {
        $this->printSection("اختبار الإشعارات");
        
        // عرض جميع الإشعارات
        $response = $this->makeRequest('GET', '/api/notifications');
        $this->recordTest('عرض جميع الإشعارات', $response, [
            'expected_status' => [200],
            'required_fields' => ['data']
        ]);
        
        // إذا كان هناك إشعارات، جرب تعليم واحد كمقروء
        if ($response['success'] && isset($response['data']) && !empty($response['data'])) {
            $notificationId = $response['data'][0]['id'];
            $response = $this->makeRequest('PUT', "/api/notifications/{$notificationId}/mark-as-read");
            $this->recordTest('تعليم إشعار كمقروء', $response, [
                'expected_status' => [200],
                'required_fields' => ['data']
            ]);
        }
    }
    
    /**
     * اختبار الحالات الحدية
     */
    private function testEdgeCases()
    {
        $this->printSection("اختبار الحالات الحدية");
        
        // اختبار طلبات بمعاملات غير صحيحة
        $response = $this->makeRequest('GET', '/api/items?page=-1');
        $this->recordTest('طلب بصفحة سالبة', $response, [
            'expected_status' => [200, 422]
        ]);
        
        // اختبار طلب بحجم كبير جداً
        $largeData = [
            'name' => str_repeat('A', 1000), // اسم طويل جداً
            'company' => 'شركة',
            'wholesale_price' => 10.00,
            'profit_margin' => 20.00,
            'selling_price' => 12.00,
            'barcode' => '9999999999',
            'expiry_date' => '2024-12-31',
            'quantity' => 10
        ];
        
        $response = $this->makeRequest('POST', '/api/items', $largeData);
        $this->recordTest('إضافة صنف باسم طويل جداً', $response, [
            'expected_status' => [422],
            'should_fail' => true
        ]);
    }
    
    /**
     * اختبار الأمان
     */
    private function testSecurity()
    {
        $this->printSection("اختبار الأمان");
        
        // اختبار SQL Injection
        $maliciousData = [
            'name' => "'; DROP TABLE items; --",
            'company' => 'شركة',
            'wholesale_price' => 10.00,
            'profit_margin' => 20.00,
            'selling_price' => 12.00,
            'barcode' => '8888888888',
            'expiry_date' => '2024-12-31',
            'quantity' => 10
        ];
        
        $response = $this->makeRequest('POST', '/api/items', $maliciousData);
        $this->recordTest('اختبار SQL Injection', $response, [
            'expected_status' => [200, 422]
        ]);
        
        // اختبار XSS
        $xssData = [
            'name' => '<script>alert("XSS")</script>',
            'company' => 'شركة',
            'wholesale_price' => 10.00,
            'profit_margin' => 20.00,
            'selling_price' => 12.00,
            'barcode' => '7777777777',
            'expiry_date' => '2024-12-31',
            'quantity' => 10
        ];
        
        $response = $this->makeRequest('POST', '/api/items', $xssData);
        $this->recordTest('اختبار XSS', $response, [
            'expected_status' => [200, 422]
        ]);
    }
    
    /**
     * تنظيف البيانات
     */
    private function cleanup()
    {
        $this->printSection("تنظيف البيانات المؤقتة");
        
        // حذف فواتير البيع
        foreach ($this->testSaleInvoices as $invoice) {
            $response = $this->makeRequest('DELETE', "/api/sale-invoices/{$invoice['id']}");
            $this->recordTest("حذف فاتورة بيع {$invoice['id']}", $response, [
                'expected_status' => [200, 404]
            ]);
        }
        
        // حذف فواتير الشراء
        foreach ($this->testPurchaseInvoices as $invoice) {
            $response = $this->makeRequest('DELETE', "/api/purchase-invoices/{$invoice['id']}");
            $this->recordTest("حذف فاتورة شراء {$invoice['id']}", $response, [
                'expected_status' => [200, 404]
            ]);
        }
        
        // حذف الأصناف
        foreach ($this->testItems as $item) {
            $response = $this->makeRequest('DELETE', "/api/items/{$item['id']}");
            $this->recordTest("حذف صنف {$item['id']}", $response, [
                'expected_status' => [200, 404]
            ]);
        }
        
        // حذف الموردين
        foreach ($this->testSuppliers as $supplier) {
            $response = $this->makeRequest('DELETE', "/api/suppliers/{$supplier['id']}");
            $this->recordTest("حذف مورد {$supplier['id']}", $response, [
                'expected_status' => [200, 404]
            ]);
        }
        
        // تسجيل الخروج
        $response = $this->makeRequest('POST', '/api/logout');
        $this->recordTest('تسجيل الخروج', $response, [
            'expected_status' => [200]
        ]);
    }
    
    /**
     * إرسال طلب HTTP
     */
    private function makeRequest($method, $endpoint, $data = null)
    {
        $url = $this->baseUrl . $endpoint;
        $ch = curl_init();
        
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];
        
        if ($this->token) {
            $headers[] = 'Authorization: Bearer ' . $this->token;
        }
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->config['timeout'],
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        
        if ($data && in_array($method, ['POST', 'PUT', 'PATCH'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $startTime = microtime(true);
        $response = curl_exec($ch);
        $endTime = microtime(true);
        $responseTime = round(($endTime - $startTime) * 1000, 2); // بالميلي ثانية
        
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return [
                'success' => false,
                'error' => $error,
                'http_code' => $httpCode,
                'response_time' => $responseTime
            ];
        }
        
        $decodedResponse = json_decode($response, true);
        
        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'data' => $decodedResponse,
            'raw_response' => $response,
            'response_time' => $responseTime,
            'url' => $url,
            'method' => $method
        ];
    }
    
    /**
     * تسجيل نتيجة الاختبار
     */
    private function recordTest($testName, $response, $criteria = [])
    {
        $success = $this->evaluateTest($response, $criteria);
        
        $this->testResults[] = [
            'name' => $testName,
            'success' => $success,
            'http_code' => $response['http_code'] ?? 'N/A',
            'response_time' => $response['response_time'] ?? 0,
            'response' => $response,
            'criteria' => $criteria
        ];
        
        $status = $success ? '✅' : '❌';
        $httpCode = $response['http_code'] ?? 'N/A';
        $responseTime = $response['response_time'] ?? 0;
        
        if ($this->config['verbose']) {
            echo "{$status} {$testName} (HTTP: {$httpCode}, {$responseTime}ms)\n";
            
            if (!$success) {
                if (isset($response['data']['message'])) {
                    echo "   رسالة: {$response['data']['message']}\n";
                }
                if (isset($response['error'])) {
                    echo "   خطأ: {$response['error']}\n";
                }
            }
        }
    }
    
    /**
     * تقييم نتيجة الاختبار
     */
    private function evaluateTest($response, $criteria)
    {
        // إذا كان الاختبار متوقع أن يفشل
        if (isset($criteria['should_fail']) && $criteria['should_fail']) {
            return !$response['success'];
        }
        
        // التحقق من حالة HTTP
        if (isset($criteria['expected_status'])) {
            if (!in_array($response['http_code'], $criteria['expected_status'])) {
                return false;
            }
        }
        
        // التحقق من وجود الحقول المطلوبة
        if (isset($criteria['required_fields']) && $response['success']) {
            foreach ($criteria['required_fields'] as $field) {
                if (!isset($response['data'][$field])) {
                    return false;
                }
            }
        }
        
        return $response['success'];
    }
    
    /**
     * طباعة قسم
     */
    private function printSection($title)
    {
        echo "\n" . str_repeat("-", 50) . "\n";
        echo "📋 {$title}\n";
        echo str_repeat("-", 50) . "\n";
    }
    
    /**
     * عرض النتائج المفصلة
     */
    private function displayDetailedResults($duration)
    {
        echo "\n\n" . str_repeat("=", 60) . "\n";
        echo "📊 النتائج المفصلة\n";
        echo str_repeat("=", 60) . "\n";
        
        $totalTests = count($this->testResults);
        $passedTests = array_filter($this->testResults, function($test) {
            return $test['success'];
        });
        $passedCount = count($passedTests);
        $failedCount = $totalTests - $passedCount;
        
        // إحصائيات عامة
        echo "📈 الإحصائيات العامة:\n";
        echo "   إجمالي الاختبارات: {$totalTests}\n";
        echo "   نجح: {$passedCount} ✅\n";
        echo "   فشل: {$failedCount} ❌\n";
        echo "   نسبة النجاح: " . round(($passedCount / $totalTests) * 100, 2) . "%\n";
        echo "   وقت التشغيل: {$duration} ثانية\n";
        
        // إحصائيات الأداء
        $responseTimes = array_column($this->testResults, 'response_time');
        $avgResponseTime = round(array_sum($responseTimes) / count($responseTimes), 2);
        $maxResponseTime = max($responseTimes);
        $minResponseTime = min($responseTimes);
        
        echo "\n⚡ إحصائيات الأداء:\n";
        echo "   متوسط وقت الاستجابة: {$avgResponseTime}ms\n";
        echo "   أسرع استجابة: {$minResponseTime}ms\n";
        echo "   أبطأ استجابة: {$maxResponseTime}ms\n";
        
        // الاختبارات الفاشلة
        if ($failedCount > 0) {
            echo "\n❌ الاختبارات الفاشلة:\n";
            foreach ($this->testResults as $test) {
                if (!$test['success']) {
                    echo "   • {$test['name']} (HTTP: {$test['http_code']})\n";
                    if (isset($test['response']['data']['message'])) {
                        echo "     رسالة: {$test['response']['data']['message']}\n";
                    }
                }
            }
        }
        
        // أبطأ الاختبارات
        usort($this->testResults, function($a, $b) {
            return $b['response_time'] <=> $a['response_time'];
        });
        
        echo "\n🐌 أبطأ 5 اختبارات:\n";
        for ($i = 0; $i < min(5, count($this->testResults)); $i++) {
            $test = $this->testResults[$i];
            echo "   • {$test['name']}: {$test['response_time']}ms\n";
        }
        
        echo "\n" . str_repeat("=", 60) . "\n";
        echo "🎉 انتهى الاختبار بنجاح!\n";
        echo str_repeat("=", 60) . "\n";
    }
}

// معالجة معاملات سطر الأوامر
function parseArguments($argv)
{
    $args = [
        'url' => 'http://localhost:8000',
        'test' => 'all',
        'verbose' => true
    ];
    
    for ($i = 1; $i < count($argv); $i++) {
        if (strpos($argv[$i], '--') === 0) {
            $parts = explode('=', $argv[$i], 2);
            $key = substr($parts[0], 2);
            $value = isset($parts[1]) ? $parts[1] : true;
            $args[$key] = $value;
        }
    }
    
    return $args;
}

// تشغيل الاختبارات
if (php_sapi_name() === 'cli') {
    $args = parseArguments($argv);
    
    echo "🚀 اختبار متقدم لنظام إدارة المخزون\n";
    echo "الرابط: {$args['url']}\n";
    echo "نوع الاختبار: {$args['test']}\n\n";
    
    $config = [
        'verbose' => $args['verbose']
    ];
    
    $tester = new AdvancedRouteTester($args['url'], $config);
    $tester->runTests($args['test']);
} else {
    echo "يجب تشغيل هذا الملف من سطر الأوامر\n";
    echo "أمثلة:\n";
    echo "php advanced_route_tester.php\n";
    echo "php advanced_route_tester.php --test=auth\n";
    echo "php advanced_route_tester.php --url=http://localhost:8001\n";
}

?>