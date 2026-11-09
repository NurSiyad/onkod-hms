<?php

$cookieFile = __DIR__ . '/cookie.txt';
$baseUrl = 'http://localhost/Hospital%20Management%202/hms-app/public';

function makeRequest($url, $postData = null, $cookieFile = null) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    if ($postData) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $httpCode, 'body' => $response];
}

echo "=== HMS GROUP 3: GENERATE NEW BILL WORKFLOW CLEANUP VERIFICATION ===\n\n";

// 1. Login
$loginPage = makeRequest("$baseUrl/login", null, $cookieFile);
preg_match('/<input[^>]*name="_token"[^>]*value="([^"]+)"/i', $loginPage['body'], $matches);
$token = $matches[1] ?? '';

$loginRes = makeRequest("$baseUrl/login", [
    '_token'   => $token,
    'email'    => 'admin@hospital.com',
    'password' => 'password'
], $cookieFile);

echo "1. Authentication status: " . ($loginRes['code'] === 200 ? "PASS" : "FAIL ({$loginRes['code']})") . "\n";

// 2. Test Generate New Bill page UI
$createPage = makeRequest("$baseUrl/bills/create", null, $cookieFile);
$body = $createPage['body'];

$hasLinkedApptLabel = strpos($body, 'Linked Appointment') !== false;
$hasLinkedApptDropdown = strpos($body, 'name="appointment_id"') !== false && strpos($body, '<select name="appointment_id"') !== false;
$hasPatientDropdown = strpos($body, 'name="patient_id"') !== false;
$hasBillableServicesSection = strpos($body, 'id="billable_services_section"') !== false;
$hasPatientCol12 = strpos($body, 'class="col-md-12"') !== false;

echo "\n2. UI Structure Verification on /bills/create:\n";
echo " - Page loads (HTTP {$createPage['code']}): " . ($createPage['code'] === 200 ? "PASS" : "FAIL") . "\n";
echo " - 'Linked Appointment' Label Removed: " . (!$hasLinkedApptLabel ? "PASS" : "FAIL (Still present!)") . "\n";
echo " - 'appointment_id' Select Dropdown Removed: " . (!$hasLinkedApptDropdown ? "PASS" : "FAIL (Still present!)") . "\n";
echo " - Patient Dropdown Present: " . ($hasPatientDropdown ? "PASS" : "FAIL") . "\n";
echo " - Billable Services Section Present: " . ($hasBillableServicesSection ? "PASS" : "FAIL") . "\n";

// 3. Test Service Retrieval API with Patient ID
$patientId = 15; // Sarah Jenkins from previous test or first patient
$svcRes = makeRequest("$baseUrl/bills/appointment-services?patient_id=$patientId", null, $cookieFile);
$svcData = json_decode($svcRes['body'], true);

echo "\n3. Service Retrieval Endpoint (/bills/appointment-services?patient_id=$patientId):\n";
echo " - Endpoint HTTP Status: {$svcRes['code']}\n";
echo " - Success Response: " . ($svcData['success'] ? "PASS" : "FAIL") . "\n";
echo " - Services Loaded Count: " . (isset($svcData['services']) ? count($svcData['services']) : 0) . "\n";
if (isset($svcData['services'])) {
    foreach ($svcData['services'] as $svc) {
        echo "   * [{$svc['type']}] {$svc['name']} - \${$svc['cost']} (default_checked: " . ($svc['default_checked'] ? 'true' : 'false') . ")\n";
    }
}

// 4. Test Bill Creation without Appointment Dropdown
preg_match('/<input[^>]*name="_token"[^>]*value="([^"]+)"/i', $body, $formMatches);
$formToken = $formMatches[1] ?? $token;

$billPostData = [
    '_token'         => $formToken,
    'patient_id'     => $patientId,
    'bill_date'      => date('Y-m-d'),
    'amount'         => 120.00,
    'discount'       => 10.00,
    'payment_status' => 'paid',
    'paid_amount'    => 110.00,
    'payment_method' => 'cash',
    'account_id'     => 1, // Main Cash Account
    'notes'          => 'Test bill after Linked Appointment dropdown removal',
    'redirect_to'    => 'show'
];

$storeRes = makeRequest("$baseUrl/bills", $billPostData, $cookieFile);
echo "\n4. Bill Creation Test (POST /bills):\n";
echo " - Store Request HTTP Status: {$storeRes['code']}\n";
$createdBillSuccess = strpos($storeRes['body'], 'Bill') !== false && $storeRes['code'] === 200;
echo " - Bill Generated Successfully: " . ($createdBillSuccess ? "PASS" : "FAIL") . "\n";

echo "\n=== GROUP 3 VERIFICATION COMPLETED ===\n";

