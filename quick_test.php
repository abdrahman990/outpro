<?php

/**
 * اختبار سريع وبسيط لجميع الـ Routes الأساسية
 * للتحقق السريع من عمل النظام
 */

class QuickApiTest
{
    private $baseUrl;
    private $token;
    private $testResults = [];
    private $createdData = [];
    
    public function __construct($baseUrl = 'http://localhost:8000')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        echo "🚀 اختبار سريع لنظام إدارة المخزون\n";
        echo "الرابط: {$this->baseUrl}\n";
        echo str_repeat("-", 50) . "\n";
    }
    
    public function runQuickTest()
    {
        try {
            // 1. اختبار الاتصال
            $this->testConnection();
            
            // 2. تسجيل مستخدم والدخول
            $this->testAuth();
            
            // 3. اختبار العمليات الأساسية
            $this->testBasicOperations();
            
            // 4. تنظيف البيانات
            $this->cleanup();
            
            // 5. عرض النتائج
            $this->showResults();
            
        } catch (Exception $e) {
            echo "❌ خطأ: " . $e->getMessage() . "\n";
        }
    }
    
    private function testConnection()
    {
        echo "\n🔗 اختبار الاتصال...\n";
        
        $response = $this->request('GET', '/api/check', null, false);
        
        if ($response['http_code'] === 401) {
            $this->pass('الاتصال بالخادم');
        } else {
            $this->fail('الاتصال بالخادم', 'لا يمكن الوصول للخادم');
            throw new Exception('فشل الاتصال بالخادم');
        }
    }
    
    private function testAuth()
    {
        echo "\n🔐 اختبار المصادقة...\n";
        
        // تسجيل مستخدم جديد
        $userData = [
            'name' => 'مستخدم اختبار ' . time(),
            'email' => 'test_' . time() . '@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ];
        
        $response = $this->request('POST', '/api/register', $userData);
        
        if ($response['success'] && isset($response['data']['token'])) {
            $this->token = $response['data']['token'];
            $this->pass('تسجيل مستخدم جديد');
        } else {
            $this->fail('تسجيل مستخدم جديد', $response['data']['message'] ?? 'خطأ غير معروف');
            return;
        }
        
        // تسجيل دخول
        $loginData = [
            'email' => $userData['email'],
            'password' => $userData['password']
        ];
        
        $response = $this->request('POST', '/api/login', $loginData);
        
        if ($response['success'] && isset($response['data']['token'])) {
            $this->token = $response['data']['token'];
            $this->pass('تسجيل الدخول');
        } else {
            $this->fail('تسجيل الدخول', $response['data']['message'] ?? 'خطأ في تسجيل الدخول');
        }
        
        // التحقق من المصادقة
        $response = $this->request('GET', '/api/check');
        
        if ($response['success']) {
            $this->pass('التحقق من المصادقة');
        } else {
            $this->fail('التحقق من المصادقة', 'فشل في التحقق');
        }
    }
    
    private function testBasicOperations()
    {
        echo "\n⚙️ اختبار العمليات الأساسية...\n";
        
        // اختبار الأصناف
        $this->testItems();
        
        // اختبار الموردين
        $this->testSuppliers();
        
        // اختبار الفواتير
        $this->testInvoices();
        
        // اختبار الإحصائيات
        $this->testStatistics();
    }
    
    private function testItems()
    {
        // عرض الأصناف
        $response = $this->request('GET', '/api/items');
        if ($response['success']) {
            $this->pass('عرض الأصناف');
        } else {
            $this->fail('عرض الأصناف', 'فشل في عرض الأصناف');
        }
        
        // إضافة صنف
        $itemData = [
            'name' => 'منتج اختبار',
            'company' => 'شركة الاختبار',
            'wholesale_price' => 100.00,
            'profit_margin' => 20.00,
            'selling_price' => 120.00,
            'barcode' => '1234567890',
            'expiry_date' => '2024-12-31',
            'quantity' => 50
        ];
        
        $response = $this->request('POST', '/api/items', $itemData);
        if ($response['success']) {
            $this->createdData['items'][] = $response['data'];
            $this->pass('إضافة صنف');
            
            // تحديث الصنف
            $itemId = $response['data']['id'];
            $updateData = $itemData;
            $updateData['name'] = 'منتج اختبار محدث';
            
            $response = $this->request('PUT', "/api/items/{$itemId}", $updateData);
            if ($response['success']) {
                $this->pass('تحديث صنف');
            } else {
                $this->fail('تحديث صنف', 'فشل في التحديث');
            }
            
            // البحث في الأصناف
            $response = $this->request('GET', '/api/items/search?query=اختبار');
            if ($response['success']) {
                $this->pass('البحث في الأصناف');
            } else {
                $this->fail('البحث في الأصناف', 'فشل في البحث');
            }
            
        } else {
            $this->fail('إضافة صنف', $response['data']['message'] ?? 'فشل في الإضافة');
        }
    }
    
    private function testSuppliers()
    {
        // عرض الموردين
        $response = $this->request('GET', '/api/suppliers');
        if ($response['success']) {
            $this->pass('عرض الموردين');
        } else {
            $this->fail('عرض الموردين', 'فشل في عرض الموردين');
        }
        
        // إضافة مورد
        $supplierData = [
            'name' => 'مورد اختبار',
            'contact_details' => 'تفاصيل الاتصال التجريبية'
        ];
        
        $response = $this->request('POST', '/api/suppliers', $supplierData);
        if ($response['success']) {
            $this->createdData['suppliers'][] = $response['data'];
            $this->pass('إضافة مورد');
            
            // تحديث المورد
            $supplierId = $response['data']['id'];
            $updateData = [
                'name' => 'مورد اختبار محدث',
                'contact_details' => 'تفاصيل محدثة'
            ];
            
            $response = $this->request('PUT', "/api/suppliers/{$supplierId}", $updateData);
            if ($response['success']) {
                $this->pass('تحديث مورد');
            } else {
                $this->fail('تحديث مورد', 'فشل في التحديث');
            }
            
        } else {
            $this->fail('إضافة مورد', $response['data']['message'] ?? 'فشل في الإضافة');
        }
    }
    
    private function testInvoices()
    {
        if (empty($this->createdData['items']) || empty($this->createdData['suppliers'])) {
            $this->fail('اختبار الفواتير', 'لا توجد أصناف أو موردين للاختبار');
            return;
        }
        
        $item = $this->createdData['items'][0];
        $supplier = $this->createdData['suppliers'][0];
        
        // إنشاء فاتورة شراء
        $purchaseData = [
            'supplier_id' => $supplier['id'],
            'warehouse_owner_name' => 'مدير المستودع',
            'total_price' => 500.00,
            'payment_status' => 'paid',
            'paid_amount' => 500.00,
            'invoice_date' => date('Y-m-d'),
            'items' => [
                [
                    'item_id' => $item['id'],
                    'quantity' => 5
                ]
            ]
        ];
        
        $response = $this->request('POST', '/api/purchase-invoices', $purchaseData);
        if ($response['success']) {
            $this->createdData['purchase_invoices'][] = $response['data'];
            $this->pass('إنشاء فاتورة شراء');
        } else {
            $this->fail('إنشاء فاتورة شراء', $response['data']['message'] ?? 'فشل في الإنشاء');
        }
        
        // إنشاء فاتورة بيع
        $saleData = [
            'buyer_name' => 'عميل اختبار',
            'total_price' => 240.00,
            'invoice_date' => date('Y-m-d'),
            'warehouse_owner_name' => 'مدير المستودع',
            'items' => [
                [
                    'item_id' => $item['id'],
                    'quantity' => 2,
                    'selling_price' => 120.00
                ]
            ]
        ];
        
        $response = $this->request('POST', '/api/sale-invoices', $saleData);
        if ($response['success']) {
            $this->createdData['sale_invoices'][] = $response['data'];
            $this->pass('إنشاء فاتورة بيع');
        } else {
            $this->fail('إنشاء فاتورة بيع', $response['data']['message'] ?? 'فشل في الإنشاء');
        }
        
        // بيع صنف فردي
        $sellData = [
            'item_id' => $item['id'],
            'quantity' => 1,
            'selling_price' => 120.00,
            'reason' => 'بيع تجريبي'
        ];
        
        $response = $this->request('POST', '/api/items/sell-single', $sellData);
        if ($response['success']) {
            $this->pass('بيع صنف فردي');
        } else {
            $this->fail('بيع صنف فردي', $response['data']['message'] ?? 'فشل في البيع');
        }
    }
    
    private function testStatistics()
    {
        // الإحصائيات العامة
        $response = $this->request('GET', '/api/statistics');
        if ($response['success']) {
            $this->pass('الإحصائيات العامة');
        } else {
            $this->fail('الإحصائيات العامة', 'فشل في الحصول على الإحصائيات');
        }
        
        // حركات المخزون
        $response = $this->request('GET', '/api/inventory-movements');
        if ($response['success']) {
            $this->pass('حركات المخزون');
        } else {
            $this->fail('حركات المخزون', 'فشل في عرض الحركات');
        }
        
        // التقارير
        $params = [
            'period' => 'monthly',
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-d')
        ];
        
        $queryString = http_build_query($params);
        $response = $this->request('GET', "/api/reports/sales?{$queryString}");
        if ($response['success']) {
            $this->pass('تقرير المبيعات');
        } else {
            $this->fail('تقرير المبيعات', 'فشل في إنشاء التقرير');
        }
    }
    
    private function cleanup()
    {
        echo "\n🧹 تنظيف البيانات...\n";
        
        // حذف فواتير البيع
        if (isset($this->createdData['sale_invoices'])) {
            foreach ($this->createdData['sale_invoices'] as $invoice) {
                $this->request('DELETE', "/api/sale-invoices/{$invoice['id']}");
            }
        }
        
        // حذف فواتير الشراء
        if (isset($this->createdData['purchase_invoices'])) {
            foreach ($this->createdData['purchase_invoices'] as $invoice) {
                $this->request('DELETE', "/api/purchase-invoices/{$invoice['id']}");
            }
        }
        
        // حذف الأصناف
        if (isset($this->createdData['items'])) {
            foreach ($this->createdData['items'] as $item) {
                $this->request('DELETE', "/api/items/{$item['id']}");
            }
        }
        
        // حذف الموردين
        if (isset($this->createdData['suppliers'])) {
            foreach ($this->createdData['suppliers'] as $supplier) {
                $this->request('DELETE', "/api/suppliers/{$supplier['id']}");
            }
        }
        
        // تسجيل الخروج
        $this->request('POST', '/api/logout');
        
        echo "✅ تم تنظيف البيانات\n";
    }
    
    private function request($method, $endpoint, $data = null, $requireAuth = true)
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
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        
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
    
    private function pass($test)
    {
        $this->testResults[] = ['test' => $test, 'result' => 'pass'];
        echo "✅ {$test}\n";
    }
    
    private function fail($test, $reason = '')
    {
        $this->testResults[] = ['test' => $test, 'result' => 'fail', 'reason' => $reason];
        echo "❌ {$test}";
        if ($reason) {
            echo " - {$reason}";
        }
        echo "\n";
    }
    
    private function showResults()
    {
        echo "\n" . str_repeat("=", 50) . "\n";
        echo "📊 نتائج الاختبار السريع\n";
        echo str_repeat("=", 50) . "\n";
        
        $total = count($this->testResults);
        $passed = count(array_filter($this->testResults, function($r) { return $r['result'] === 'pass'; }));
        $failed = $total - $passed;
        $successRate = round(($passed / $total) * 100, 2);
        
        echo "إجمالي الاختبارات: {$total}\n";
        echo "نجح: {$passed} ✅\n";
        echo "فشل: {$failed} ❌\n";
        echo "نسبة النجاح: {$successRate}%\n";
        
        if ($failed > 0) {
            echo "\n❌ الاختبارات الفاشلة:\n";
            foreach ($this->testResults as $result) {
                if ($result['result'] === 'fail') {
                    echo "   • {$result['test']}";
                    if (isset($result['reason'])) {
                        echo " - {$result['reason']}";
                    }
                    echo "\n";
                }
            }
        }
        
        echo "\n";
        if ($successRate >= 90) {
            echo "🎉 ممتاز! النظام يعمل بشكل ممتاز\n";
        } elseif ($successRate >= 75) {
            echo "👍 جيد! النظام يعمل بشكل جيد\n";
        } elseif ($successRate >= 50) {
            echo "⚠️ متوسط! النظام يحتاج إلى تحسينات\n";
        } else {
            echo "❌ ضعيف! النظام يحتاج إلى مراجعة\n";
        }
        
        echo str_repeat("=", 50) . "\n";
    }
}

// تشغيل الاختبار
if (php_sapi_name() === 'cli') {
    $baseUrl = $argv[1] ?? 'http://localhost:8000';
    
    $tester = new QuickApiTest($baseUrl);
    $tester->runQuickTest();
    
} else {
    echo "يجب تشغيل هذا الملف من سطر الأوامر\n";
    echo "الاستخدام: php quick_test.php [base_url]\n";
    echo "مثال: php quick_test.php http://localhost:8000\n";
}

?>