<?php

/**
 * ملف اختبار شامل لجميع الـ Routes في نظام إدارة المخزون
 * يقوم بإختبار جميع الـ endpoints بشكل تسلسلي ومنظم
 * 
 * تشغيل الملف: php test_all_routes.php
 */

class InventorySystemTester
{
    private $baseUrl;
    private $token;
    private $testResults = [];
    private $createdItems = [];
    private $createdSuppliers = [];
    private $createdPurchaseInvoices = [];
    private $createdSaleInvoices = [];
    
    public function __construct($baseUrl = 'http://localhost:8000')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        echo "\n=== بدء اختبار نظام إدارة المخزون ===\n";
        echo "الرابط الأساسي: {$this->baseUrl}\n\n";
    }
    
    /**
     * تشغيل جميع الاختبارات
     */
    public function runAllTests()
    {
        try {
            // 1. اختبار المصادقة
            $this->testAuthentication();
            
            // 2. اختبار إدارة الأصناف
            $this->testItemsManagement();
            
            // 3. اختبار إدارة الموردين
            $this->testSuppliersManagement();
            
            // 4. اختبار فواتير الشراء
            $this->testPurchaseInvoices();
            
            // 5. اختبار فواتير البيع
            $this->testSaleInvoices();
            
            // 6. اختبار حركات المخزون
            $this->testInventoryMovements();
            
            // 7. اختبار الإحصائيات
            $this->testStatistics();
            
            // 8. اختبار التقارير
            $this->testReports();
            
            // 9. اختبار الإشعارات
            $this->testNotifications();
            
            // 10. تنظيف البيانات المؤقتة
            $this->cleanup();
            
            // عرض النتائج النهائية
            $this->displayResults();
            
        } catch (Exception $e) {
            echo "خطأ في الاختبار: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * اختبار المصادقة
     */
    private function testAuthentication()
    {
        echo "\n--- اختبار المصادقة ---\n";
        
        // تسجيل مستخدم جديد
        $registerData = [
            'name' => 'مستخدم تجريبي',
            'email' => 'test_' . time() . '@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ];
        
        $response = $this->makeRequest('POST', '/api/register', $registerData);
        $this->recordTest('تسجيل مستخدم جديد', $response['success'], $response);
        
        if ($response['success'] && isset($response['data']['token'])) {
            $this->token = $response['data']['token'];
            echo "تم الحصول على Token بنجاح\n";
        }
        
        // تسجيل الدخول
        $loginData = [
            'email' => $registerData['email'],
            'password' => $registerData['password']
        ];
        
        $response = $this->makeRequest('POST', '/api/login', $loginData);
        $this->recordTest('تسجيل الدخول', $response['success'], $response);
        
        if ($response['success'] && isset($response['data']['token'])) {
            $this->token = $response['data']['token'];
        }
        
        // التحقق من حالة المصادقة
        $response = $this->makeRequest('GET', '/api/check');
        $this->recordTest('التحقق من حالة المصادقة', $response['success'], $response);
    }
    
    /**
     * اختبار إدارة الأصناف
     */
    private function testItemsManagement()
    {
        echo "\n--- اختبار إدارة الأصناف ---\n";
        
        // عرض جميع الأصناف (قائمة فارغة في البداية)
        $response = $this->makeRequest('GET', '/api/items');
        $this->recordTest('عرض جميع الأصناف', $response['success'], $response);
        
        // إضافة صنف جديد
        $itemData = [
            'name' => 'صنف تجريبي 1',
            'company' => 'شركة تجريبية',
            'wholesale_price' => 10.00,
            'profit_margin' => 20.00,
            'selling_price' => 12.00,
            'barcode' => '1234567890',
            'expiry_date' => '2024-12-31',
            'quantity' => 100
        ];
        
        $response = $this->makeRequest('POST', '/api/items', $itemData);
        $this->recordTest('إضافة صنف جديد', $response['success'], $response);
        
        if ($response['success'] && isset($response['data']['id'])) {
            $this->createdItems[] = $response['data']['id'];
            $itemId = $response['data']['id'];
            
            // عرض صنف محدد
            $response = $this->makeRequest('GET', "/api/items/{$itemId}");
            $this->recordTest('عرض صنف محدد', $response['success'], $response);
            
            // تحديث الصنف
            $updateData = $itemData;
            $updateData['name'] = 'صنف تجريبي محدث';
            $updateData['quantity'] = 150;
            
            $response = $this->makeRequest('PUT', "/api/items/{$itemId}", $updateData);
            $this->recordTest('تحديث صنف', $response['success'], $response);
        }
        
        // إضافة صنف آخر للاختبارات اللاحقة
        $itemData2 = [
            'name' => 'صنف تجريبي 2',
            'company' => 'شركة أخرى',
            'wholesale_price' => 15.00,
            'profit_margin' => 25.00,
            'selling_price' => 18.75,
            'barcode' => '0987654321',
            'expiry_date' => '2024-11-30',
            'quantity' => 50
        ];
        
        $response = $this->makeRequest('POST', '/api/items', $itemData2);
        if ($response['success'] && isset($response['data']['id'])) {
            $this->createdItems[] = $response['data']['id'];
        }
        
        // البحث في الأصناف
        $response = $this->makeRequest('GET', '/api/items/search?query=تجريبي');
        $this->recordTest('البحث في الأصناف', $response['success'], $response);
        
        // بيع صنف فردي
        if (!empty($this->createdItems)) {
            $sellData = [
                'item_id' => $this->createdItems[0],
                'quantity' => 5,
                'selling_price' => 12.00,
                'reason' => 'بيع تجريبي',
                'notes' => 'اختبار البيع الفردي'
            ];
            
            $response = $this->makeRequest('POST', '/api/items/sell-single', $sellData);
            $this->recordTest('بيع صنف فردي', $response['success'], $response);
        }
    }
    
    /**
     * اختبار إدارة الموردين
     */
    private function testSuppliersManagement()
    {
        echo "\n--- اختبار إدارة الموردين ---\n";
        
        // عرض جميع الموردين
        $response = $this->makeRequest('GET', '/api/suppliers');
        $this->recordTest('عرض جميع الموردين', $response['success'], $response);
        
        // إضافة مورد جديد
        $supplierData = [
            'name' => 'مورد تجريبي 1',
            'contact_details' => 'هاتف: 123456789، عنوان: شارع التجارة'
        ];
        
        $response = $this->makeRequest('POST', '/api/suppliers', $supplierData);
        $this->recordTest('إضافة مورد جديد', $response['success'], $response);
        
        if ($response['success'] && isset($response['data']['id'])) {
            $this->createdSuppliers[] = $response['data']['id'];
            $supplierId = $response['data']['id'];
            
            // عرض مورد محدد
            $response = $this->makeRequest('GET', "/api/suppliers/{$supplierId}");
            $this->recordTest('عرض مورد محدد', $response['success'], $response);
            
            // تحديث المورد
            $updateData = [
                'name' => 'مورد تجريبي محدث',
                'contact_details' => 'هاتف: 987654321، عنوان: شارع الصناعة'
            ];
            
            $response = $this->makeRequest('PUT', "/api/suppliers/{$supplierId}", $updateData);
            $this->recordTest('تحديث مورد', $response['success'], $response);
            
            // عرض حالة رصيد المورد
            $response = $this->makeRequest('GET', "/api/suppliers/{$supplierId}/balance-status");
            $this->recordTest('عرض حالة رصيد المورد', $response['success'], $response);
        }
        
        // إضافة مورد آخر للاختبارات اللاحقة
        $supplierData2 = [
            'name' => 'مورد تجريبي 2',
            'contact_details' => 'هاتف: 555666777'
        ];
        
        $response = $this->makeRequest('POST', '/api/suppliers', $supplierData2);
        if ($response['success'] && isset($response['data']['id'])) {
            $this->createdSuppliers[] = $response['data']['id'];
        }
    }
    
    /**
     * اختبار فواتير الشراء
     */
    private function testPurchaseInvoices()
    {
        echo "\n--- اختبار فواتير الشراء ---\n";
        
        // عرض جميع فواتير الشراء
        $response = $this->makeRequest('GET', '/api/purchase-invoices');
        $this->recordTest('عرض جميع فواتير الشراء', $response['success'], $response);
        
        // إنشاء فاتورة شراء جديدة
        if (!empty($this->createdSuppliers) && !empty($this->createdItems)) {
            $invoiceData = [
                'supplier_id' => $this->createdSuppliers[0],
                'warehouse_owner_name' => 'صاحب المستودع التجريبي',
                'total_price' => 200.00,
                'payment_status' => 'paid',
                'paid_amount' => 200.00,
                'invoice_date' => date('Y-m-d'),
                'items' => [
                    [
                        'item_id' => $this->createdItems[0],
                        'quantity' => 20
                    ]
                ]
            ];
            
            $response = $this->makeRequest('POST', '/api/purchase-invoices', $invoiceData);
            $this->recordTest('إنشاء فاتورة شراء جديدة', $response['success'], $response);
            
            if ($response['success'] && isset($response['data']['id'])) {
                $this->createdPurchaseInvoices[] = $response['data']['id'];
                $invoiceId = $response['data']['id'];
                
                // عرض فاتورة شراء محددة
                $response = $this->makeRequest('GET', "/api/purchase-invoices/{$invoiceId}");
                $this->recordTest('عرض فاتورة شراء محددة', $response['success'], $response);
                
                // تحديث فاتورة الشراء
                $updateData = $invoiceData;
                $updateData['warehouse_owner_name'] = 'صاحب المستودع المحدث';
                $updateData['total_price'] = 250.00;
                $updateData['paid_amount'] = 250.00;
                
                $response = $this->makeRequest('PUT', "/api/purchase-invoices/{$invoiceId}", $updateData);
                $this->recordTest('تحديث فاتورة شراء', $response['success'], $response);
            }
        }
    }
    
    /**
     * اختبار فواتير البيع
     */
    private function testSaleInvoices()
    {
        echo "\n--- اختبار فواتير البيع ---\n";
        
        // عرض جميع فواتير البيع
        $response = $this->makeRequest('GET', '/api/sale-invoices');
        $this->recordTest('عرض جميع فواتير البيع', $response['success'], $response);
        
        // إنشاء فاتورة بيع جديدة
        if (!empty($this->createdItems)) {
            $invoiceData = [
                'buyer_name' => 'مشتري تجريبي',
                'total_price' => 60.00,
                'invoice_date' => date('Y-m-d'),
                'warehouse_owner_name' => 'صاحب المستودع',
                'items' => [
                    [
                        'item_id' => $this->createdItems[0],
                        'quantity' => 5,
                        'selling_price' => 12.00
                    ]
                ]
            ];
            
            $response = $this->makeRequest('POST', '/api/sale-invoices', $invoiceData);
            $this->recordTest('إنشاء فاتورة بيع جديدة', $response['success'], $response);
            
            if ($response['success'] && isset($response['data']['id'])) {
                $this->createdSaleInvoices[] = $response['data']['id'];
                $invoiceId = $response['data']['id'];
                
                // عرض فاتورة بيع محددة
                $response = $this->makeRequest('GET', "/api/sale-invoices/{$invoiceId}");
                $this->recordTest('عرض فاتورة بيع محددة', $response['success'], $response);
                
                // تحديث فاتورة البيع
                $updateData = $invoiceData;
                $updateData['buyer_name'] = 'مشتري محدث';
                $updateData['total_price'] = 72.00;
                $updateData['items'][0]['quantity'] = 6;
                
                $response = $this->makeRequest('PUT', "/api/sale-invoices/{$invoiceId}", $updateData);
                $this->recordTest('تحديث فاتورة بيع', $response['success'], $response);
            }
        }
    }
    
    /**
     * اختبار حركات المخزون
     */
    private function testInventoryMovements()
    {
        echo "\n--- اختبار حركات المخزون ---\n";
        
        // عرض جميع حركات المخزون
        $response = $this->makeRequest('GET', '/api/inventory-movements');
        $this->recordTest('عرض جميع حركات المخزون', $response['success'], $response);
        
        // عرض حركات المخزون لصنف محدد
        if (!empty($this->createdItems)) {
            $response = $this->makeRequest('GET', "/api/inventory-movements/item/{$this->createdItems[0]}");
            $this->recordTest('عرض حركات المخزون لصنف محدد', $response['success'], $response);
        }
        
        // إحصائيات حركات المخزون
        $response = $this->makeRequest('GET', '/api/inventory-movements/statistics');
        $this->recordTest('إحصائيات حركات المخزون', $response['success'], $response);
        
        // إضافة تعديل يدوي للمخزون
        if (!empty($this->createdItems)) {
            $adjustmentData = [
                'item_id' => $this->createdItems[0],
                'quantity_change' => -3,
                'reason' => 'تلف في البضاعة',
                'notes' => 'اختبار التعديل اليدوي'
            ];
            
            $response = $this->makeRequest('POST', '/api/inventory-movements/manual-adjustment', $adjustmentData);
            $this->recordTest('إضافة تعديل يدوي للمخزون', $response['success'], $response);
        }
        
        // تقرير حركات المخزون
        $reportData = [
            'date_from' => date('Y-m-d', strtotime('-30 days')),
            'date_to' => date('Y-m-d')
        ];
        
        $response = $this->makeRequest('POST', '/api/inventory-movements/report', $reportData);
        $this->recordTest('تقرير حركات المخزون', $response['success'], $response);
    }
    
    /**
     * اختبار الإحصائيات
     */
    private function testStatistics()
    {
        echo "\n--- اختبار الإحصائيات ---\n";
        
        // عرض الإحصائيات الشاملة
        $response = $this->makeRequest('GET', '/api/statistics');
        $this->recordTest('عرض الإحصائيات الشاملة', $response['success'], $response);
    }
    
    /**
     * اختبار التقارير
     */
    private function testReports()
    {
        echo "\n--- اختبار التقارير ---\n";
        
        // تقرير المبيعات
        $salesReportParams = [
            'period' => 'monthly',
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-d')
        ];
        
        $queryString = http_build_query($salesReportParams);
        $response = $this->makeRequest('GET', "/api/reports/sales?{$queryString}");
        $this->recordTest('تقرير المبيعات', $response['success'], $response);
        
        // تقرير المخزون
        $inventoryReportParams = [
            'period' => 'monthly',
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-d')
        ];
        
        $queryString = http_build_query($inventoryReportParams);
        $response = $this->makeRequest('GET', "/api/reports/inventory?{$queryString}");
        $this->recordTest('تقرير المخزون', $response['success'], $response);
    }
    
    /**
     * اختبار الإشعارات
     */
    private function testNotifications()
    {
        echo "\n--- اختبار الإشعارات ---\n";
        
        // عرض جميع الإشعارات
        $response = $this->makeRequest('GET', '/api/notifications');
        $this->recordTest('عرض جميع الإشعارات', $response['success'], $response);
        
        // إذا كان هناك إشعارات، جرب تعليم واحد كمقروء
        if ($response['success'] && isset($response['data']) && !empty($response['data'])) {
            $notificationId = $response['data'][0]['id'];
            $response = $this->makeRequest('PUT', "/api/notifications/{$notificationId}/mark-as-read");
            $this->recordTest('تعليم إشعار كمقروء', $response['success'], $response);
        }
    }
    
    /**
     * اختبار دفع دين للمورد
     */
    private function testSupplierPayment()
    {
        if (!empty($this->createdSuppliers)) {
            $paymentData = [
                'amount' => 50.00,
                'payment_method' => 'نقدي',
                'notes' => 'دفع تجريبي'
            ];
            
            $response = $this->makeRequest('POST', "/api/suppliers/{$this->createdSuppliers[0]}/pay-debt", $paymentData);
            $this->recordTest('دفع دين للمورد', $response['success'], $response);
        }
    }
    
    /**
     * تنظيف البيانات المؤقتة
     */
    private function cleanup()
    {
        echo "\n--- تنظيف البيانات المؤقتة ---\n";
        
        // حذف فواتير البيع
        foreach ($this->createdSaleInvoices as $invoiceId) {
            $response = $this->makeRequest('DELETE', "/api/sale-invoices/{$invoiceId}");
            $this->recordTest("حذف فاتورة بيع {$invoiceId}", $response['success'], $response);
        }
        
        // حذف فواتير الشراء
        foreach ($this->createdPurchaseInvoices as $invoiceId) {
            $response = $this->makeRequest('DELETE', "/api/purchase-invoices/{$invoiceId}");
            $this->recordTest("حذف فاتورة شراء {$invoiceId}", $response['success'], $response);
        }
        
        // حذف الأصناف
        foreach ($this->createdItems as $itemId) {
            $response = $this->makeRequest('DELETE', "/api/items/{$itemId}");
            $this->recordTest("حذف صنف {$itemId}", $response['success'], $response);
        }
        
        // حذف الموردين
        foreach ($this->createdSuppliers as $supplierId) {
            $response = $this->makeRequest('DELETE', "/api/suppliers/{$supplierId}");
            $this->recordTest("حذف مورد {$supplierId}", $response['success'], $response);
        }
        
        // تسجيل الخروج
        $response = $this->makeRequest('POST', '/api/logout');
        $this->recordTest('تسجيل الخروج', $response['success'], $response);
    }
    
    /**
     * إرسال طلب HTTP
     */
    private function makeRequest($method, $endpoint, $data = null)
    {
        $url = $this->baseUrl . $endpoint;
        $ch = curl_init();
        
        // إعدادات cURL الأساسية
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json'
            ]
        ]);
        
        // إضافة التوكن إذا كان متوفراً
        if ($this->token) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Bearer ' . $this->token
            ]);
        }
        
        // إضافة البيانات للطلبات التي تحتاج body
        if ($data && in_array($method, ['POST', 'PUT', 'PATCH'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return [
                'success' => false,
                'error' => $error,
                'http_code' => $httpCode
            ];
        }
        
        $decodedResponse = json_decode($response, true);
        
        return [
            'success' => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'data' => $decodedResponse,
            'raw_response' => $response
        ];
    }
    
    /**
     * تسجيل نتيجة الاختبار
     */
    private function recordTest($testName, $success, $response)
    {
        $this->testResults[] = [
            'name' => $testName,
            'success' => $success,
            'http_code' => $response['http_code'] ?? 'N/A',
            'response' => $response
        ];
        
        $status = $success ? '✅ نجح' : '❌ فشل';
        $httpCode = $response['http_code'] ?? 'N/A';
        echo "{$status} - {$testName} (HTTP: {$httpCode})\n";
        
        if (!$success) {
            echo "   خطأ: " . json_encode($response['data'] ?? $response['error'] ?? 'خطأ غير معروف') . "\n";
        }
    }
    
    /**
     * عرض النتائج النهائية
     */
    private function displayResults()
    {
        echo "\n\n=== النتائج النهائية ===\n";
        
        $totalTests = count($this->testResults);
        $passedTests = array_filter($this->testResults, function($test) {
            return $test['success'];
        });
        $passedCount = count($passedTests);
        $failedCount = $totalTests - $passedCount;
        
        echo "إجمالي الاختبارات: {$totalTests}\n";
        echo "نجح: {$passedCount}\n";
        echo "فشل: {$failedCount}\n";
        echo "نسبة النجاح: " . round(($passedCount / $totalTests) * 100, 2) . "%\n";
        
        if ($failedCount > 0) {
            echo "\n--- الاختبارات الفاشلة ---\n";
            foreach ($this->testResults as $test) {
                if (!$test['success']) {
                    echo "❌ {$test['name']} (HTTP: {$test['http_code']})\n";
                    if (isset($test['response']['data']['message'])) {
                        echo "   رسالة: {$test['response']['data']['message']}\n";
                    }
                    if (isset($test['response']['data']['errors'])) {
                        echo "   أخطاء: " . json_encode($test['response']['data']['errors'], JSON_UNESCAPED_UNICODE) . "\n";
                    }
                }
            }
        }
        
        echo "\n=== انتهى الاختبار ===\n";
    }
}

// تشغيل الاختبارات
if (php_sapi_name() === 'cli') {
    // التحقق من وجود معاملات سطر الأوامر
    $baseUrl = $argv[1] ?? 'http://localhost:8000';
    
    echo "تشغيل اختبار شامل لنظام إدارة المخزون\n";
    echo "الرابط الأساسي: {$baseUrl}\n";
    echo "للتغيير: php test_all_routes.php http://your-domain.com\n\n";
    
    $tester = new InventorySystemTester($baseUrl);
    $tester->runAllTests();
} else {
    echo "يجب تشغيل هذا الملف من سطر الأوامر: php test_all_routes.php\n";
}

?>