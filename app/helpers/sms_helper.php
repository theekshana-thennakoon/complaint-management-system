<?php
/**
 * Dialog eSMS SDK & Helper for Complaint Notifications
 *
 * Implements TokenBody, SendTextBody, TransactionBody, and SendSMSImpl
 * compatible with the Dialog eSMS API v2 flow.
 */

if (!class_exists('TokenBody')) {
    class TokenBody {
        private string $username = 'GOVOFFNCPAPI';
        private string $password = 'GOVOFFncp@9845';

        public function setUsername(string $username): void {
            $this->username = $username;
        }

        public function getUsername(): string {
            return $this->username;
        }

        public function setPassword(string $password): void {
            $this->password = $password;
        }

        public function getPassword(): string {
            return $this->password;
        }
    }
}

if (!class_exists('SendTextBody')) {
    class SendTextBody {
        private array $msisdn = [];
        private string $transactionId = '';
        private string $message = '';
        private string $sourceAddress = '';

        public function setMsisdn(array $msisdn): void {
            $this->msisdn = $msisdn;
        }

        public function getMsisdn(): array {
            return $this->msisdn;
        }

        public function setTransactionId(string $transactionId): void {
            $this->transactionId = $transactionId;
        }

        public function getTransactionId(): string {
            return $this->transactionId;
        }

        public function setMessage(string $message): void {
            $this->message = $message;
        }

        public function getMessage(): string {
            return $this->message;
        }

        public function setSourceAddress(string $sourceAddress): void {
            $this->sourceAddress = $sourceAddress;
        }

        public function getSourceAddress(): string {
            return $this->sourceAddress;
        }
    }
}

if (!class_exists('TransactionBody')) {
    class TransactionBody {
        private string $transactionId = '';

        public function setTransactionId(string $transactionId): void {
            $this->transactionId = $transactionId;
        }

        public function getTransactionId(): string {
            return $this->transactionId;
        }
    }
}

if (!class_exists('SmsTokenResponse')) {
    class SmsTokenResponse {
        private string $token;

        public function __construct(string $token = '') {
            $this->token = $token;
        }

        public function getToken(): string {
            return $this->token;
        }
    }
}

if (!class_exists('SmsSendData')) {
    class SmsSendData {
        private $userId;

        public function __construct($userId = null) {
            $this->userId = $userId;
        }

        public function getUserId() {
            return $this->userId;
        }
    }
}

if (!class_exists('SmsSendResponse')) {
    class SmsSendResponse {
        private SmsSendData $data;

        public function __construct($userId = null) {
            $this->data = new SmsSendData($userId);
        }

        public function getData(): SmsSendData {
            return $this->data;
        }
    }
}

if (!class_exists('SendSMSImpl')) {
    class SendSMSImpl {
        private string $baseUrl = 'https://esms.dialog.lk/api/v2';

        public function setMsisdns(array $numbers): array {
            $msisdns = [];
            foreach ($numbers as $num) {
                $msisdns[] = ['mobile' => (string)$num];
            }
            return $msisdns;
        }

        public function getToken(TokenBody $tokenBody): SmsTokenResponse {
            $payload = json_encode([
                'username' => $tokenBody->getUsername(),
                'password' => $tokenBody->getPassword(),
            ]);

            $res = $this->postJson($this->baseUrl . '/user/login', $payload);
            if (($res['status'] ?? '') !== 'success') {
                error_log('Dialog eSMS login failed: ' . json_encode($res, JSON_UNESCAPED_UNICODE));
            }
            $token = $res['token'] ?? '';
            return new SmsTokenResponse((string)$token);
        }

        public function sendText(SendTextBody $sendTextBody, string $token): SmsSendResponse {
            if ($token === '') {
                return new SmsSendResponse(null);
            }

            $body = [
                'msisdn'         => $sendTextBody->getMsisdn(),
                'message'        => $sendTextBody->getMessage(),
                'transaction_id' => $sendTextBody->getTransactionId(),
            ];
            if ($sendTextBody->getSourceAddress() !== '') {
                $body['sourceAddress'] = $sendTextBody->getSourceAddress();
            }

            $res = $this->postJson($this->baseUrl . '/sms', json_encode($body, JSON_UNESCAPED_UNICODE), [
                'Authorization: Bearer ' . $token,
            ]);

            if (($res['status'] ?? '') !== 'success') {
                error_log('Dialog eSMS sendText failed: ' . json_encode($res, JSON_UNESCAPED_UNICODE));
            }

            $userId = $res['data']['userId'] ?? ($res['data']['campaignId'] ?? (($res['status'] ?? '') === 'success' ? 'ok' : null));
            return new SmsSendResponse($userId);
        }

        private function postJson(string $url, string $jsonPayload, array $extraHeaders = []): array {
            if (!function_exists('curl_init')) {
                return [];
            }

            $ch = curl_init($url);
            $headers = array_merge([
                'Content-Type: application/json; charset=UTF-8',
                'Accept: application/json',
            ], $extraHeaders);

            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $jsonPayload,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);

            $response = curl_exec($ch);
            if ($response === false) {
                error_log('Dialog eSMS cURL error: ' . curl_error($ch));
                curl_close($ch);
                return [];
            }
            curl_close($ch);

            $decoded = json_decode($response, true);
            return is_array($decoded) ? $decoded : [];
        }
    }
}

/**
 * Normalize a Sri Lankan mobile number using the exact 9/10/11-digit rules.
 * Returns the 9-digit mobile string on success, or null if invalid.
 */
function formatUserMobileForSms(?string $rawMobile): ?string {
    $rawMobile = preg_replace('/\D+/', '', trim((string)$rawMobile));

    if (strlen($rawMobile) > 11 || strlen($rawMobile) < 9) {
        return null;
    }

    if (strlen($rawMobile) === 11) {
        $fnum2 = $rawMobile[0] . $rawMobile[1];
        if ($fnum2 === '94') {
            $mobile = '';
            for ($noi = 2; $noi < strlen($rawMobile); $noi++) {
                $mobile .= $rawMobile[$noi];
            }
            return $mobile;
        }
        return null;
    }

    if (strlen($rawMobile) === 10) {
        $mobile = '';
        for ($noi = 1; $noi < strlen($rawMobile); $noi++) {
            $mobile .= $rawMobile[$noi];
        }
        return $mobile;
    }

    if (strlen($rawMobile) === 9) {
        return $rawMobile;
    }

    return null;
}

/**
 * Convert ASCII letters and digits to Unicode Mathematical Bold Sans-Serif
 * so complaint numbers appear bold in plain-text SMS messages.
 */
function formatBoldSmsText(string $text): string {
    $out = '';
    $len = strlen($text);
    for ($i = 0; $i < $len; $i++) {
        $ord = ord($text[$i]);
        if ($ord >= 65 && $ord <= 90) {
            $out .= mb_chr(0x1D5D4 + ($ord - 65), 'UTF-8');
        } elseif ($ord >= 97 && $ord <= 122) {
            $out .= mb_chr(0x1D5EE + ($ord - 97), 'UTF-8');
        } elseif ($ord >= 48 && $ord <= 57) {
            $out .= mb_chr(0x1D7EC + ($ord - 48), 'UTF-8');
        } else {
            $out .= $text[$i];
        }
    }
    return $out;
}

/**
 * Build the complaint registration SMS message with the given complaint number.
 */
function buildComplaintRegistrationSms(string $complaintNo): string {
    $boldComplaintNo = formatBoldSmsText($complaintNo);
    return "උතුරු මැද පළාත් ආණ්ඩුකාර කාර්යාලය වෙත ඔබ සාදරයෙන් පිළිගනිමු.\n\n"
         . "ඔබගේ පැමිණිලි අංකය: {$boldComplaintNo}\n"
         . "පැමිණිල්ල සම්බන්ධ ඉදිරි කටයුතු සහ විමසීම් සඳහා ඉහත පැමිණිලි අංකය භාවිත කරන මෙන් කාරුණිකව දන්වා සිටිමු.\n\n"
         . "ස්තූතියි!";
}

/**
 * Send an SMS to a user's mobile number via Dialog eSMS.
 * Failures are logged and never interrupt the complaint workflow.
 */
function sendComplaintSms(?string $userMobile, string $message): bool {
    $mobile = formatUserMobileForSms($userMobile);
    if ($mobile === null) {
        return false;
    }

    try {
        $rand1 = rand(100, 999);
        $trId = $mobile . $rand1;

        $sendSmsImpl = new SendSMSImpl();
        $sendTextBody = new SendTextBody();
        $tokenBody = new TokenBody();
        $tokenBody->setUsername("GOVOFFNCPAPI");
        $tokenBody->setPassword("GOVOFFncp@9845");
        $sendTextBody->setMsisdn($sendSmsImpl->setMsisdns(["{$mobile}"]));
        $sendTextBody->setTransactionId("{$trId}");
        $sendTextBody->setMessage($message);
        $transactionBody = new TransactionBody();
        $transactionBody->setTransactionId("{$trId}");

        $token = $sendSmsImpl->getToken($tokenBody)->getToken();
        $response = $sendSmsImpl->sendText($sendTextBody, $token)->getData()->getUserId();

        return $response !== null;
    } catch (\Throwable $e) {
        error_log('sendComplaintSms failed: ' . $e->getMessage());
        return false;
    }
}
