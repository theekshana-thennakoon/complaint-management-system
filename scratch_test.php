<?php
// Dialog eSMS parameters:
// esmsqk, list, source_address, message
$url = 'https://esms.dialog.lk/api/v1/message-via-url/create/url-campaign';

$tests = [
    // Test 1: esmsqk with API PW
    [
        'esmsqk' => 'GOVOFFncp@9845',
        'list' => '94771234567',
        'source_address' => 'GOVOFFNCP',
        'message' => 'Test message'
    ],
    // Test 2: username and password as params
    [
        'username' => 'GOVOFFNCPAPI',
        'password' => 'GOVOFFncp@9845',
        'list' => '94771234567',
        'source_address' => 'GOVOFFNCP',
        'message' => 'Test message'
    ],
    // Test 3: user and pwd
    [
        'user' => 'GOVOFFNCPAPI',
        'pwd' => 'GOVOFFncp@9845',
        'list' => '94771234567',
        'source_address' => 'GOVOFFNCP',
        'message' => 'Test message'
    ],
    // Test 4: esmsqk with API UN
    [
        'esmsqk' => 'GOVOFFNCPAPI',
        'list' => '94771234567',
        'source_address' => 'GOVOFFNCP',
        'message' => 'Test message'
    ]
];

foreach ($tests as $i => $params) {
    $fullUrl = $url . '?' . http_build_query($params);
    $ch = curl_init($fullUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    echo "Test $i: HTTP $code => $res\n";
    curl_close($ch);
}
