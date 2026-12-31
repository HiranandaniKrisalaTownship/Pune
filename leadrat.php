<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data || empty($data['phone'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Mobile number is required.']);
    exit;
}

// Replace with your exact API-Key from the Leadrat Excel sheet (Header row)
$apiKey = 'YjI5NzI1YmItNjdmYy00NWVmLWE4NDgtZmRhZTUxYTk5YTM1';
$endpoint = 'https://connect.leadrat.com/api/v1/integration/Website';

// Format current IST date & time matching Leadrat Website API: dd-mm-yy & hh:mm:ss
date_default_timezone_set('Asia/Kolkata');
$submittedDate = date('d-m-y');
$submittedTime = date('H:i:s');

// Clean mobile & country code (Leadrat expects countryCode without '+')
$countryCode = preg_replace('/\D/', '', (string)($data['country_code'] ?? '91'));
if (empty($countryCode)) $countryCode = '91';
$mobile = substr(preg_replace('/\D/', '', (string)$data['phone']), -10);

// Free Site Visit form doesn't have a name input, so provide a clean fallback
$name = !empty(trim($data['name'] ?? '')) ? trim($data['name']) : 'Site Visit Enquiry';
$email = trim($data['email'] ?? '');
$subject = trim($data['subject'] ?? 'Website Enquiry');

// Build notes including Site Visit details when submitted from #siteVisitModal
$noteParts = ["Form: $subject"];
if (!empty($data['pickup_location'])) $noteParts[] = "Pickup: " . $data['pickup_location'];
if (!empty($data['visit_date']))      $noteParts[] = "Date: " . $data['visit_date'];
if (!empty($data['visit_time']))      $noteParts[] = "Time: " . $data['visit_time'];
$notes = implode(' | ', $noteParts);

// Make sure this matches the exact Project name saved in your Leadrat CRM dropdown
$projectName = 'Hiranandani Krisala Township';

// Leadrat Website API requires a JSON array [ { ... } ]
$payload = [
    [
        'name' => $name,
        'state' => 'Maharashtra',
        'city' => 'Pune',
        'location' => 'Hinjewadi',
        'budget' => '8299000',
        'notes' => $notes,
        'email' => $email,
        'countryCode' => $countryCode,
        'mobile' => $mobile,
        'project' => $projectName,
        'property' => 'Apartment',
        'leadExpectedBudget' => '8299000',
        'propertyType' => 'Flat',
        'submittedDate' => $submittedDate,
        'submittedTime' => $submittedTime,
        'source' => $projectName,
        'subSource' => !empty($data['utmSource']) ? $data['utmSource'] : $subject,
        'CampaignName' => !empty($data['utmCampaign']) ? $data['utmCampaign'] : $projectName,
        'additionalProperties' => [
            'EnquiredFor' => 'Buy',
            'BHKType' => 'Others',
            'NoOfBHK' => '0',
            'RequestType' => $subject,
            'PickupLocation' => $data['pickup_location'] ?? '',
            'VisitDate' => $data['visit_date'] ?? '',
            'VisitTime' => $data['visit_time'] ?? '',
            'SourceUrl' => $data['sourceUrl'] ?? ''
        ]
    ]
];

$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'API-Key: ' . $apiKey
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 15
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $curlError]);
    exit;
}

http_response_code($httpCode >= 200 && $httpCode < 300 ? 200 : $httpCode);
echo json_encode([
    'success' => ($httpCode >= 200 && $httpCode < 300),
    'status' => $httpCode,
    'response' => $response
]);
