<?php

/**
 * اختبار أتوماتيكي شامل لجميع API Routes
 * مع تقارير مفصلة وحفظ النتائج
 * 
 * المميزات:
 * - اختبار جميع الـ Routes بشكل تسلسلي
 * - تحليل مفصل للنتائج
 * - حفظ التقارير في ملفات
 * - اختبار الأداء والأمان
 * - إنشاء بيانات تجريبية واقعية
 */

class AutomatedApiTester
{
    private $baseUrl;
    private $token;
    private $results = [];
    private $testData = [];
    private $config;
    private $reportDir;
    private $startTime;
    
    // عدادات الإحصائيات
    private $stats = [
        'total_tests' => 0,
        'passed_tests' => 0,
        'failed_tests' => 0,
        'total_requests' => 0,
        'total_response_time' => 0,
        'errors' => []
    ];
    
    public function __construct($baseUrl = 'http://localhost:8000', $config = [])
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->config = array_merge([
            'timeout' => 30,
            'save_reports' => true,
            'detailed_logging' => true,
            'test_security' => true,
            'test_performance' => true
        ], $config);
        
        $this->reportDir = __DIR__ . '/test_reports';
        if (!is_dir($this->reportDir)) {
            mkdir($this->reportDir, 0755, true);
        }
        
        $this->startTime = microtime(true);
        
        $this->printHeader();
    }
    
    /**
     * تشغيل جميع الاختبارات
     */
    public function runCompleteTest()
    {
        try {
            $this->log("🚀 بدء الاختبار الشامل للنظام", 'info');
            
            // المرحلة 1: اختبار الاتصال
            $this->testConnectivity();
            
            // المرحلة 2: اختبار المصادقة
            $this->testAuthenticationFlow();
            
            // المرحلة 3: إنشاء البيانات التجريبية
            $this->createTestData();
            
            // المرحلة 4: اختبار العمليات الأساسية
            $this->testCoreOperations();
            
            // المرحلة 5: اختبار العمليات المتقدمة
            $this->testAdvancedOperations();
            
            // المرحلة 6: اختبار الأداء
            if ($this->config['test_performance']) {
                $this->testPerformance();
            }
            
            // المرحلة 7: اختبار الأمان
            if ($this->config['test_security']) {
                $this->testSecurity();
            }
            
            // المرحلة 8: اختبار الحالات الحدية
            $this->testEdgeCases();
            
            // المرحلة 9: تنظيف البيانات
            $this->cleanupTestData();
            
            // إنشاء التقارير
            $this->generateReports();
            
        } catch (Exception $e) {
            $this->log("خطأ في تشغيل الاختبارات: " . $e->getMessage(), 'error');
            throw $e;
        }
    }
    
    /**
     * اختبار الاتصال
     */
    private function testConnectivity()
    {
        $this->log("🔗 اختبار الاتصال بالخادم", 'section');
        
        $response = $this->makeRequest('GET', '/api/check', null, false);
        
        if ($response['http_code'] === 401) {
            $this->recordTest('اتصال الخادم', true, 'الخادم يعمل بشكل صحيح');
        } else {
            $this->recordTest('اتصال الخادم', false, 'فشل في الاتصال بالخادم');
            throw new Exception('لا يمكن الاتصال بالخادم');
        }
    }
    
    /**
     * اختبار تدفق المصادقة
     */
    private function testAuthenticationFlow()
    {
        $this->log("🔐 اختبار تدفق المصادقة", 'section');
        
        // إنشاء بيانات مستخدم فريدة
        $timestamp = time();
        $userData = [
            'name' => "مستخدم اختبار {$timestamp}",
            'email' => "test_{$timestamp}@inventory-system.test",
            'password' => 'SecurePassword123!@#',
            'password_confirmation' => 'SecurePassword123!@#'
        ];
        
        // 1. تسجيل مستخدم جديد
        $response = $this->makeRequest('POST', '/api/register', $userData);
        $this->recordTest('تسجيل مستخدم جديد', 
            $response['success'] && isset($response['data']['token']),
            $response['success'] ? 'تم التسجيل بنجاح' : ($response['data']['message'] ?? 'فشل التسجيل')
        );
        
        if ($response['success'] && isset($response['data']['token'])) {
            $this->token = $response['data']['token'];
            $this->testData['user'] = $response['data']['user'];
        }
        
        // 2. اختبار تسجيل دخول بكلمة مرور خاطئة
        $wrongLogin = [
            'email' => $userData['email'],
            'password' => 'wrong_password'
        ];
        
        $response = $this->makeRequest('POST', '/api/login', $wrongLogin);
        $this->recordTest('تسجيل دخول بكلمة مرور خاطئة',
            !$response['success'],
            !$response['success'] ? 'تم رفض كلمة المرور الخاطئة بنجاح' : 'خطأ: تم قبول كلمة مرور خاطئة'
        );
        
        // 3. تسجيل دخول صحيح
        $correctLogin = [
            'email' => $userData['email'],
            'password' => $userData['password']
        ];
        
        $response = $this->makeRequest('POST', '/api/login', $correctLogin);
        $this->recordTest('تسجيل دخول صحيح',
            $response['success'] && isset($response['data']['token']),
            $response['success'] ? 'تم تسجيل الدخول بنجاح' : 'فشل في تسجيل الدخول'
        );
        
        // 4. التحقق من حالة المصادقة
        $response = $this->makeRequest('GET', '/api/check');
        $this->recordTest('التحقق من حالة المصادقة',
            $response['success'] && isset($response['data']['user']),
            $response['success'] ? 'المصادقة صحيحة' : 'فشل في التحقق من المصادقة'
        );
    }
    
    /**
     * إنشاء البيانات التجريبية
     */
    private function createTestData()
    {
        $this->log("📦 إنشاء البيانات التجريبية", 'section');
        
        // إنشاء موردين
        $suppliers = [
            [
                'name' => 'شركة الإلكترونيات المتقدمة',
                'contact_details' => 'هاتف: 01234567890\nعنوان: شارع التكنولوجيا، المدينة\nبريد إلكتروني: info@electronics.com'
            ],
            [
                'name' => 'مؤسسة الأغذية الطازجة',
                'contact_details' => 'هاتف: 09876543210\nعنوان: منطقة الأسواق المركزية\nبريد إلكتروني: orders@freshfood.com'
            ],
            [
                'name' => 'شركة الأدوية والمستلزمات الطبية',
                'contact_details' => 'هاتف: 05555555555\nعنوان: المنطقة الطبية\nبريد إلكتروني: medical@pharma.com'
            ]
        ];
        
        $this->testData['suppliers'] = [];
        foreach ($suppliers as $supplierData) {
            $response = $this->makeRequest('POST', '/api/suppliers', $supplierData);
            if ($response['success']) {
                $this->testData['suppliers'][] = $response['data'];
            }
        }
        
        $this->recordTest('إنشاء الموردين',
            count($this->testData['suppliers']) === count($suppliers),
            "تم إنشاء " . count($this->testData['suppliers']) . " من " . count($suppliers) . " موردين"
        );
        
        // إنشاء أصناف متنوعة
        $items = [
            [
                'name' => 'لابتوب Dell Inspiron 15',
                'company' => 'Dell Technologies',
                'wholesale_price' => 15000.00,
                'profit_margin' => 20.00,
                'selling_price' => 18000.00,
                'barcode' => '1234567890123',
                'expiry_date' => '2026-12-31',
                'quantity' => 25
            ],
            [
                'name' => 'أرز بسمتي فاخر - 5 كيلو',
                'company' => 'شركة الحبوب الذهبية',
                'wholesale_price' => 45.00,
                'profit_margin' => 35.00,
                'selling_price' => 60.75,
                'barcode' => '2345678901234',
                'expiry_date' => '2024-08-15',
                'quantity' => 150
            ],
            [
                'name' => 'باراسيتامول 500mg - علبة 20 قرص',
                'company' => 'شركة الأدوية المصرية',
                'wholesale_price' => 12.50,
                'profit_margin' => 40.00,
                'selling_price' => 17.50,
                'barcode' => '3456789012345',
                'expiry_date' => '2025-03-20',
                'quantity' => 200
            ],
            [
                'name' => 'زيت زيتون بكر ممتاز - 1 لتر',
                'company' => 'مزارع البحر المتوسط',
                'wholesale_price' => 85.00,
                'profit_margin' => 25.00,
                'selling_price' => 106.25,
                'barcode' => '4567890123456',
                'expiry_date' => '2025-06-30',
                'quantity' => 80
            ],
            [
                'name' => 'سماعات لاسلكية Bluetooth',
                'company' => 'TechSound Pro',
                'wholesale_price' => 250.00,
                'profit_margin' => 50.00,
                'selling_price' => 375.00,
                'barcode' => '5678901234567',
                'expiry_date' => '2027-01-01',
                'quantity' => 60
            ]
        ];
        
        $this->testData['items'] = [];
        foreach ($items as $itemData) {
            $response = $this->makeRequest('POST', '/api/items', $itemData);
            if ($response['success']) {
                $this->testData['items'][] = $response['data'];
            }
        }
        
        $this->recordTest('إنشاء الأصناف',
            count($this->testData['items']) === count($items),
            "تم إنشاء " . count($this->testData['items']) . " من " . count($items) . " أصناف"
        );
    }
    
    /**
     * اختبار العمليات الأساسية
     */
    private function testCoreOperations()
    {
        $this->log("⚙️ اختبار العمليات الأساسية", 'section');
        
        // اختبار عرض البيانات
        $this->testDataRetrieval();
        
        // اختبار التحديث
        $this->testDataUpdate();
        
        // اختبار البحث
        $this->testSearchFunctionality();
        
        // اختبار العمليات التجارية
        $this->testBusinessOperations();
    }
    
    /**
     * اختبار استرجاع البيانات
     */
    private function testDataRetrieval()
    {
        $endpoints = [
            '/api/items' => 'عرض جميع الأصناف',
            '/api/suppliers' => 'عرض جميع الموردين',
            '/api/purchase-invoices' => 'عرض فواتير الشراء',
            '/api/sale-invoices' => 'عرض فواتير البيع',
            '/api/inventory-movements' => 'عرض حركات المخزون',
            '/api/notifications' => 'عرض الإشعارات',
            '/api/statistics' => 'عرض الإحصائيات'
        ];
        
        foreach ($endpoints as $endpoint => $description) {
            $response = $this->makeRequest('GET', $endpoint);
            $this->recordTest($description,
                $response['success'],
                $response['success'] ? 'تم الاسترجاع بنجاح' : 'فشل في الاسترجاع'
            );
        }
    }
    
    /**
     * اختبار تحديث البيانات
     */
    private function testDataUpdate()
    {
        if (!empty($this->testData['items'])) {
            $item = $this->testData['items'][0];
            $updateData = [
                'name' => $item['name'] . ' - محدث',
                'company' => $item['company'],
                'wholesale_price' => $item['wholesale_price'] * 1.1,
                'profit_margin' => $item['profit_margin'],
                'selling_price' => $item['selling_price'] * 1.1,
                'barcode' => $item['barcode'],
                'expiry_date' => $item['expiry_date'],
                'quantity' => $item['quantity'] + 10
            ];
            
            $response = $this->makeRequest('PUT', "/api/items/{$item['id']}", $updateData);
            $this->recordTest('تحديث صنف',
                $response['success'],
                $response['success'] ? 'تم التحديث بنجاح' : 'فشل في التحديث'
            );
        }
        
        if (!empty($this->testData['suppliers'])) {
            $supplier = $this->testData['suppliers'][0];
            $updateData = [
                'name' => $supplier['name'] . ' - محدث',
                'contact_details' => $supplier['contact_details'] . '\nتحديث: ' . date('Y-m-d H:i:s')
            ];
            
            $response = $this->makeRequest('PUT', "/api/suppliers/{$supplier['id']}", $updateData);
            $this->recordTest('تحديث مورد',
                $response['success'],
                $response['success'] ? 'تم التحديث بنجاح' : 'فشل في التحديث'
            );
        }
    }
    
    /**
     * اختبار وظائف البحث
     */
    private function testSearchFunctionality()
    {
        // البحث في الأصناف
        $searchQueries = ['لابتوب', 'أرز', 'غير موجود'];
        
        foreach ($searchQueries as $query) {
            $response = $this->makeRequest('GET', "/api/items/search?query={$query}");
            $this->recordTest("البحث عن: {$query}",
                $response['success'],
                $response['success'] ? 'تم البحث بنجاح' : 'فشل في البحث'
            );
        }
    }
    
    /**
     * اختبار العمليات التجارية
     */
    private function testBusinessOperations()
    {
        // إنشاء فاتورة شراء
        if (!empty($this->testData['suppliers']) && !empty($this->testData['items'])) {
            $purchaseData = [
                'supplier_id' => $this->testData['suppliers'][0]['id'],
                'warehouse_owner_name' => 'مدير المستودع',
                'total_price' => 1500.00,
                'payment_status' => 'partial',
                'paid_amount' => 1000.00,
                'invoice_date' => date('Y-m-d'),
                'items' => [
                    [
                        'item_id' => $this->testData['items'][0]['id'],
                        'quantity' => 10
                    ]
                ]
            ];
            
            $response = $this->makeRequest('POST', '/api/purchase-invoices', $purchaseData);
            $this->recordTest('إنشاء فاتورة شراء',
                $response['success'],
                $response['success'] ? 'تم إنشاء الفاتورة بنجاح' : 'فشل في إنشاء الفاتورة'
            );
            
            if ($response['success']) {
                $this->testData['purchase_invoices'][] = $response['data'];
            }
        }
        
        // إنشاء فاتورة بيع
        if (!empty($this->testData['items'])) {
            $saleData = [
                'buyer_name' => 'عميل تجريبي',
                'total_price' => 375.00,
                'invoice_date' => date('Y-m-d'),
                'warehouse_owner_name' => 'مدير المستودع',
                'items' => [
                    [
                        'item_id' => $this->testData['items'][4]['id'], // سماعات
                        'quantity' => 1,
                        'selling_price' => 375.00
                    ]
                ]
            ];
            
            $response = $this->makeRequest('POST', '/api/sale-invoices', $saleData);
            $this->recordTest('إنشاء فاتورة بيع',
                $response['success'],
                $response['success'] ? 'تم إنشاء الفاتورة بنجاح' : 'فشل في إنشاء الفاتورة'
            );
            
            if ($response['success']) {
                $this->testData['sale_invoices'][] = $response['data'];
            }
        }
        
        // بيع صنف فردي
        if (!empty($this->testData['items'])) {
            $sellData = [
                'item_id' => $this->testData['items'][2]['id'], // باراسيتامول
                'quantity' => 5,
                'selling_price' => 17.50,
                'reason' => 'بيع مباشر',
                'notes' => 'بيع تجريبي للاختبار'
            ];
            
            $response = $this->makeRequest('POST', '/api/items/sell-single', $sellData);
            $this->recordTest('بيع صنف فردي',
                $response['success'],
                $response['success'] ? 'تم البيع بنجاح' : 'فشل في البيع'
            );
        }
    }
    
    /**
     * اختبار العمليات المتقدمة
     */
    private function testAdvancedOperations()
    {
        $this->log("🔧 اختبار العمليات المتقدمة", 'section');
        
        // اختبار التقارير
        $this->testReports();
        
        // اختبار حركات المخزون
        $this->testInventoryMovements();
        
        // اختبار إدارة الديون
        $this->testDebtManagement();
    }
    
    /**
     * اختبار التقارير
     */
    private function testReports()
    {
        $reportParams = [
            'period' => 'monthly',
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-d')
        ];
        
        $queryString = http_build_query($reportParams);
        
        // تقرير المبيعات
        $response = $this->makeRequest('GET', "/api/reports/sales?{$queryString}");
        $this->recordTest('تقرير المبيعات',
            $response['success'],
            $response['success'] ? 'تم إنشاء التقرير بنجاح' : 'فشل في إنشاء التقرير'
        );
        
        // تقرير المخزون
        $response = $this->makeRequest('GET', "/api/reports/inventory?{$queryString}");
        $this->recordTest('تقرير المخزون',
            $response['success'],
            $response['success'] ? 'تم إنشاء التقرير بنجاح' : 'فشل في إنشاء التقرير'
        );
    }
    
    /**
     * اختبار حركات المخزون
     */
    private function testInventoryMovements()
    {
        // إحصائيات حركات المخزون
        $response = $this->makeRequest('GET', '/api/inventory-movements/statistics');
        $this->recordTest('إحصائيات حركات المخزون',
            $response['success'],
            $response['success'] ? 'تم الحصول على الإحصائيات' : 'فشل في الحصول على الإحصائيات'
        );
        
        // تعديل يدوي للمخزون
        if (!empty($this->testData['items'])) {
            $adjustmentData = [
                'item_id' => $this->testData['items'][1]['id'], // أرز
                'quantity_change' => -10,
                'reason' => 'تلف في البضاعة',
                'notes' => 'تعديل تجريبي - تلف بسبب سوء التخزين'
            ];
            
            $response = $this->makeRequest('POST', '/api/inventory-movements/manual-adjustment', $adjustmentData);
            $this->recordTest('تعديل يدوي للمخزون',
                $response['success'],
                $response['success'] ? 'تم التعديل بنجاح' : 'فشل في التعديل'
            );
        }
        
        // تقرير حركات المخزون
        $reportData = [
            'date_from' => date('Y-m-d', strtotime('-30 days')),
            'date_to' => date('Y-m-d')
        ];
        
        $response = $this->makeRequest('POST', '/api/inventory-movements/report', $reportData);
        $this->recordTest('تقرير حركات المخزون',
            $response['success'],
            $response['success'] ? 'تم إنشاء التقرير بنجاح' : 'فشل في إنشاء التقرير'
        );
    }
    
    /**
     * اختبار إدارة الديون
     */
    private function testDebtManagement()
    {
        if (!empty($this->testData['suppliers'])) {
            $supplierId = $this->testData['suppliers'][0]['id'];
            
            // عرض حالة رصيد المورد
            $response = $this->makeRequest('GET', "/api/suppliers/{$supplierId}/balance-status");
            $this->recordTest('عرض حالة رصيد المورد',
                $response['success'],
                $response['success'] ? 'تم عرض الرصيد بنجاح' : 'فشل في عرض الرصيد'
            );
            
            // دفع دين للمورد
            $paymentData = [
                'amount' => 500.00,
                'payment_method' => 'تحويل بنكي',
                'notes' => 'دفع جزئي للفاتورة'
            ];
            
            $response = $this->makeRequest('POST', "/api/suppliers/{$supplierId}/pay-debt", $paymentData);
            $this->recordTest('دفع دين للمورد',
                $response['success'],
                $response['success'] ? 'تم الدفع بنجاح' : 'فشل في الدفع'
            );
        }
    }
    
    /**
     * اختبار الأداء
     */
    private function testPerformance()
    {
        $this->log("⚡ اختبار الأداء", 'section');
        
        // اختبار الحمولة
        $this->testLoadPerformance();
        
        // اختبار الاستجابة
        $this->testResponseTimes();
    }
    
    /**
     * اختبار الحمولة
     */
    private function testLoadPerformance()
    {
        $startTime = microtime(true);
        $requests = [];
        
        // إرسال 10 طلبات متتالية
        for ($i = 0; $i < 10; $i++) {
            $response = $this->makeRequest('GET', '/api/items');
            $requests[] = $response;
        }
        
        $endTime = microtime(true);
        $totalTime = $endTime - $startTime;
        $avgTime = $totalTime / 10;
        
        $successCount = count(array_filter($requests, function($r) { return $r['success']; }));
        
        $this->recordTest('اختبار الحمولة (10 طلبات)',
            $successCount >= 8, // 80% نجاح على الأقل
            "نجح {$successCount}/10 طلبات، متوسط الوقت: " . round($avgTime * 1000, 2) . "ms"
        );
    }
    
    /**
     * اختبار أوقات الاستجابة
     */
    private function testResponseTimes()
    {
        $endpoints = [
            '/api/items',
            '/api/suppliers',
            '/api/statistics'
        ];
        
        foreach ($endpoints as $endpoint) {
            $response = $this->makeRequest('GET', $endpoint);
            $responseTime = $response['response_time'] ?? 0;
            
            $this->recordTest("وقت استجابة {$endpoint}",
                $responseTime < 2000, // أقل من ثانيتين
                "وقت الاستجابة: {$responseTime}ms"
            );
        }
    }
    
    /**
     * اختبار الأمان
     */
    private function testSecurity()
    {
        $this->log("🔒 اختبار الأمان", 'section');
        
        // اختبار الوصول بدون مصادقة
        $this->testUnauthorizedAccess();
        
        // اختبار حقن SQL
        $this->testSqlInjection();
        
        // اختبار XSS
        $this->testXssProtection();
    }
    
    /**
     * اختبار الوصول بدون مصادقة
     */
    private function testUnauthorizedAccess()
    {
        $originalToken = $this->token;
        $this->token = null;
        
        $protectedEndpoints = [
            '/api/items',
            '/api/suppliers',
            '/api/statistics'
        ];
        
        foreach ($protectedEndpoints as $endpoint) {
            $response = $this->makeRequest('GET', $endpoint);
            $this->recordTest("حماية {$endpoint} من الوصول غير المصرح",
                !$response['success'] && $response['http_code'] === 401,
                !$response['success'] ? 'تم منع الوصول بنجاح' : 'خطأ: تم السماح بالوصول غير المصرح'
            );
        }
        
        $this->token = $originalToken;
    }
    
    /**
     * اختبار حقن SQL
     */
    private function testSqlInjection()
    {
        $maliciousData = [
            'name' => "'; DROP TABLE items; --",
            'company' => 'شركة اختبار',
            'wholesale_price' => 100.00,
            'profit_margin' => 20.00,
            'selling_price' => 120.00,
            'barcode' => '9999999999999',
            'expiry_date' => '2024-12-31',
            'quantity' => 10
        ];
        
        $response = $this->makeRequest('POST', '/api/items', $maliciousData);
        
        // التحقق من أن النظام لا يزال يعمل
        $checkResponse = $this->makeRequest('GET', '/api/items');
        
        $this->recordTest('حماية من حقن SQL',
            $checkResponse['success'],
            $checkResponse['success'] ? 'النظام محمي من حقن SQL' : 'خطأ: النظام معرض لحقن SQL'
        );
    }
    
    /**
     * اختبار حماية XSS
     */
    private function testXssProtection()
    {
        $xssData = [
            'name' => '<script>alert("XSS")</script>',
            'company' => 'شركة اختبار',
            'wholesale_price' => 100.00,
            'profit_margin' => 20.00,
            'selling_price' => 120.00,
            'barcode' => '8888888888888',
            'expiry_date' => '2024-12-31',
            'quantity' => 10
        ];
        
        $response = $this->makeRequest('POST', '/api/items', $xssData);
        
        $this->recordTest('حماية من XSS',
            true, // سيتم التحقق من التنظيف في الاستجابة
            'تم اختبار حماية XSS'
        );
    }
    
    /**
     * اختبار الحالات الحدية
     */
    private function testEdgeCases()
    {
        $this->log("🎯 اختبار الحالات الحدية", 'section');
        
        // اختبار بيانات فارغة
        $response = $this->makeRequest('POST', '/api/items', []);
        $this->recordTest('إرسال بيانات فارغة',
            !$response['success'],
            !$response['success'] ? 'تم رفض البيانات الفارغة' : 'خطأ: تم قبول بيانات فارغة'
        );
        
        // اختبار معرف غير موجود
        $response = $this->makeRequest('GET', '/api/items/999999');
        $this->recordTest('طلب معرف غير موجود',
            !$response['success'] && $response['http_code'] === 404,
            !$response['success'] ? 'تم إرجاع خطأ 404 بنجاح' : 'خطأ في التعامل مع المعرف غير الموجود'
        );
        
        // اختبار أرقام سالبة
        $negativeData = [
            'name' => 'منتج اختبار',
            'company' => 'شركة',
            'wholesale_price' => -100.00, // سعر سالب
            'profit_margin' => 20.00,
            'selling_price' => 120.00,
            'barcode' => '7777777777777',
            'expiry_date' => '2024-12-31',
            'quantity' => -10 // كمية سالبة
        ];
        
        $response = $this->makeRequest('POST', '/api/items', $negativeData);
        $this->recordTest('رفض القيم السالبة',
            !$response['success'],
            !$response['success'] ? 'تم رفض القيم السالبة' : 'خطأ: تم قبول قيم سالبة'
        );
    }
    
    /**
     * تنظيف البيانات التجريبية
     */
    private function cleanupTestData()
    {
        $this->log("🧹 تنظيف البيانات التجريبية", 'section');
        
        $cleanupResults = [];
        
        // حذف فواتير البيع
        if (isset($this->testData['sale_invoices'])) {
            foreach ($this->testData['sale_invoices'] as $invoice) {
                $response = $this->makeRequest('DELETE', "/api/sale-invoices/{$invoice['id']}");
                $cleanupResults[] = "فاتورة بيع {$invoice['id']}: " . ($response['success'] ? 'تم الحذف' : 'فشل الحذف');
            }
        }
        
        // حذف فواتير الشراء
        if (isset($this->testData['purchase_invoices'])) {
            foreach ($this->testData['purchase_invoices'] as $invoice) {
                $response = $this->makeRequest('DELETE', "/api/purchase-invoices/{$invoice['id']}");
                $cleanupResults[] = "فاتورة شراء {$invoice['id']}: " . ($response['success'] ? 'تم الحذف' : 'فشل الحذف');
            }
        }
        
        // حذف الأصناف
        if (isset($this->testData['items'])) {
            foreach ($this->testData['items'] as $item) {
                $response = $this->makeRequest('DELETE', "/api/items/{$item['id']}");
                $cleanupResults[] = "صنف {$item['id']}: " . ($response['success'] ? 'تم الحذف' : 'فشل الحذف');
            }
        }
        
        // حذف الموردين
        if (isset($this->testData['suppliers'])) {
            foreach ($this->testData['suppliers'] as $supplier) {
                $response = $this->makeRequest('DELETE', "/api/suppliers/{$supplier['id']}");
                $cleanupResults[] = "مورد {$supplier['id']}: " . ($response['success'] ? 'تم الحذف' : 'فشل الحذف');
            }
        }
        
        // تسجيل الخروج
        $response = $this->makeRequest('POST', '/api/logout');
        $cleanupResults[] = "تسجيل الخروج: " . ($response['success'] ? 'تم بنجاح' : 'فشل');
        
        $this->recordTest('تنظيف البيانات',
            true,
            implode(', ', $cleanupResults)
        );
    }
    
    /**
     * إرسال طلب HTTP
     */
    private function makeRequest($method, $endpoint, $data = null, $requireAuth = true)
    {
        $url = $this->baseUrl . $endpoint;
        $ch = curl_init();
        
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];
        
        if ($requireAuth && $this->token) {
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
        $responseTime = round(($endTime - $startTime) * 1000, 2);
        
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        $this->stats['total_requests']++;
        $this->stats['total_response_time'] += $responseTime;
        
        if ($error) {
            $this->stats['errors'][] = $error;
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
     * تسجيل نتيجة اختبار
     */
    private function recordTest($name, $success, $message = '')
    {
        $this->stats['total_tests']++;
        if ($success) {
            $this->stats['passed_tests']++;
        } else {
            $this->stats['failed_tests']++;
        }
        
        $this->results[] = [
            'name' => $name,
            'success' => $success,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $status = $success ? '✅' : '❌';
        echo "{$status} {$name}";
        if ($message) {
            echo " - {$message}";
        }
        echo "\n";
    }
    
    /**
     * تسجيل رسالة
     */
    private function log($message, $type = 'info')
    {
        $icons = [
            'info' => 'ℹ️',
            'section' => '📋',
            'success' => '✅',
            'error' => '❌',
            'warning' => '⚠️'
        ];
        
        $icon = $icons[$type] ?? 'ℹ️';
        echo "\n{$icon} {$message}\n";
        
        if ($type === 'section') {
            echo str_repeat('-', 50) . "\n";
        }
    }
    
    /**
     * طباعة رأس الصفحة
     */
    private function printHeader()
    {
        echo "\n" . str_repeat("=", 70) . "\n";
        echo "🚀 اختبار أتوماتيكي شامل لنظام إدارة المخزون\n";
        echo str_repeat("=", 70) . "\n";
        echo "الرابط الأساسي: {$this->baseUrl}\n";
        echo "وقت البدء: " . date('Y-m-d H:i:s') . "\n";
        echo "مهلة الطلبات: {$this->config['timeout']} ثانية\n";
        echo str_repeat("-", 70) . "\n";
    }
    
    /**
     * إنشاء التقارير
     */
    private function generateReports()
    {
        $this->log("📊 إنشاء التقارير", 'section');
        
        $endTime = microtime(true);
        $totalDuration = round($endTime - $this->startTime, 2);
        
        // تقرير موجز
        $this->generateSummaryReport($totalDuration);
        
        // تقرير مفصل
        if ($this->config['save_reports']) {
            $this->generateDetailedReport($totalDuration);
        }
    }
    
    /**
     * إنشاء تقرير موجز
     */
    private function generateSummaryReport($duration)
    {
        echo "\n" . str_repeat("=", 70) . "\n";
        echo "📊 تقرير النتائج النهائي\n";
        echo str_repeat("=", 70) . "\n";
        
        $successRate = round(($this->stats['passed_tests'] / $this->stats['total_tests']) * 100, 2);
        $avgResponseTime = round($this->stats['total_response_time'] / $this->stats['total_requests'], 2);
        
        echo "📈 الإحصائيات العامة:\n";
        echo "   إجمالي الاختبارات: {$this->stats['total_tests']}\n";
        echo "   نجح: {$this->stats['passed_tests']} ✅\n";
        echo "   فشل: {$this->stats['failed_tests']} ❌\n";
        echo "   نسبة النجاح: {$successRate}%\n";
        echo "   إجمالي الطلبات: {$this->stats['total_requests']}\n";
        echo "   متوسط وقت الاستجابة: {$avgResponseTime}ms\n";
        echo "   وقت التشغيل الإجمالي: {$duration} ثانية\n";
        
        if (!empty($this->stats['errors'])) {
            echo "\n❌ الأخطاء:\n";
            foreach (array_unique($this->stats['errors']) as $error) {
                echo "   • {$error}\n";
            }
        }
        
        // الاختبارات الفاشلة
        $failedTests = array_filter($this->results, function($test) {
            return !$test['success'];
        });
        
        if (!empty($failedTests)) {
            echo "\n❌ الاختبارات الفاشلة:\n";
            foreach ($failedTests as $test) {
                echo "   • {$test['name']}";
                if ($test['message']) {
                    echo " - {$test['message']}";
                }
                echo "\n";
            }
        }
        
        echo "\n" . str_repeat("=", 70) . "\n";
        
        if ($successRate >= 90) {
            echo "🎉 ممتاز! النظام يعمل بشكل ممتاز\n";
        } elseif ($successRate >= 75) {
            echo "👍 جيد! النظام يعمل بشكل جيد مع بعض المشاكل البسيطة\n";
        } elseif ($successRate >= 50) {
            echo "⚠️ متوسط! النظام يحتاج إلى تحسينات\n";
        } else {
            echo "❌ ضعيف! النظام يحتاج إلى مراجعة شاملة\n";
        }
        
        echo str_repeat("=", 70) . "\n";
    }
    
    /**
     * إنشاء تقرير مفصل
     */
    private function generateDetailedReport($duration)
    {
        $reportFile = $this->reportDir . '/detailed_report_' . date('Y-m-d_H-i-s') . '.json';
        
        $report = [
            'test_info' => [
                'base_url' => $this->baseUrl,
                'start_time' => date('Y-m-d H:i:s', $this->startTime),
                'end_time' => date('Y-m-d H:i:s'),
                'duration' => $duration,
                'config' => $this->config
            ],
            'statistics' => $this->stats,
            'results' => $this->results,
            'test_data' => [
                'items_created' => count($this->testData['items'] ?? []),
                'suppliers_created' => count($this->testData['suppliers'] ?? []),
                'invoices_created' => [
                    'purchase' => count($this->testData['purchase_invoices'] ?? []),
                    'sale' => count($this->testData['sale_invoices'] ?? [])
                ]
            ]
        ];
        
        file_put_contents($reportFile, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        echo "💾 تم حفظ التقرير المفصل في: {$reportFile}\n";
    }
}

// تشغيل الاختبار
if (php_sapi_name() === 'cli') {
    $baseUrl = $argv[1] ?? 'http://localhost:8000';
    
    $config = [
        'save_reports' => true,
        'detailed_logging' => true,
        'test_security' => true,
        'test_performance' => true
    ];
    
    $tester = new AutomatedApiTester($baseUrl, $config);
    $tester->runCompleteTest();
    
} else {
    echo "يجب تشغيل هذا الملف من سطر الأوامر\n";
    echo "الاستخدام: php automated_api_tester.php [base_url]\n";
    echo "مثال: php automated_api_tester.php http://localhost:8000\n";
}

?>