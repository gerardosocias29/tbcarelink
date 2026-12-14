<?php

/**
 * Firebase Cloud Messaging (HTTP v1) helper for TB CareLink.
 */

function fcmBase64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Load and validate the Firebase service account JSON.
 */
function fcmGetServiceAccount(): ?array
{
    static $cached = false;

    if ($cached !== false) {
        return $cached;
    }

    $path = __DIR__ . '/firebase-service-account.json';
    if (!is_file($path)) {
        error_log('FCM: Service account JSON not found at ' . $path);
        $cached = null;
        return null;
    }

    $raw = file_get_contents($path);
    $json = $raw !== false ? json_decode($raw, true) : null;

    if (
        !is_array($json) ||
        empty($json['project_id']) ||
        empty($json['client_email']) ||
        empty($json['private_key'])
    ) {
        error_log('FCM: Invalid service account JSON.');
        $cached = null;
        return null;
    }

    $cached = $json;
    return $cached;
}

/**
 * Obtain and cache an OAuth2 access token for FCM v1 within the current request.
 */
function fcmGetAccessToken(): ?string
{
    static $accessToken = null;
    static $expiresAt = 0;

    if ($accessToken !== null && time() < ($expiresAt - 60)) {
        return $accessToken;
    }

    $sa = fcmGetServiceAccount();
    if ($sa === null) {
        return null;
    }

    $now = time();
    $header = fcmBase64UrlEncode(json_encode([
        'alg' => 'RS256',
        'typ' => 'JWT',
    ]));

    $claimSet = fcmBase64UrlEncode(json_encode([
        'iss' => $sa['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token',
        'iat' => $now,
        'exp' => $now + 3600,
    ]));

    $signingInput = $header . '.' . $claimSet;
    $signature = '';
    $signed = openssl_sign($signingInput, $signature, $sa['private_key'], OPENSSL_ALGO_SHA256);

    if (!$signed) {
        error_log('FCM: Failed to sign JWT assertion with OpenSSL.');
        return null;
    }

    $jwt = $signingInput . '.' . fcmBase64UrlEncode($signature);
    $tokenUrl = $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token';

    $ch = curl_init($tokenUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]),
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        error_log("FCM: OAuth token request failed (HTTP $httpCode): $curlErr $response");
        return null;
    }

    $data = json_decode($response, true);
    if (empty($data['access_token'])) {
        error_log('FCM: OAuth response missing access_token.');
        return null;
    }

    $accessToken = $data['access_token'];
    $expiresAt = $now + (int) ($data['expires_in'] ?? 3600);

    return $accessToken;
}

/**
 * Send a single FCM v1 notification to one device registration token.
 *
 * @return array{ok: bool, unregistered: bool, error: string}
 */
function fcmSendToToken(string $fcmToken, string $title, string $body, array $data = []): array
{
    $sa = fcmGetServiceAccount();
    $accessToken = fcmGetAccessToken();

    if ($sa === null || $accessToken === null) {
        return [
            'ok' => false,
            'unregistered' => false,
            'error' => 'FCM is not configured or OAuth token failed.',
        ];
    }

    $stringData = [];
    foreach ($data as $k => $v) {
        $stringData[(string) $k] = (string) $v;
    }

    $payload = [
        'message' => [
            'token' => $fcmToken,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'android' => [
                'priority' => 'high',
                'notification' => [
                    'sound' => 'default',
                ],
            ],
        ],
    ];

    if (!empty($stringData)) {
        $payload['message']['data'] = $stringData;
    }

    $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($sa['project_id']) . '/messages:send';

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json; UTF-8',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return [
            'ok' => false,
            'unregistered' => false,
            'error' => $curlErr ?: 'cURL request failed',
        ];
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        return ['ok' => true, 'unregistered' => false, 'error' => ''];
    }

    $unregistered = ($httpCode === 404) || (strpos($response, 'UNREGISTERED') !== false);

    return [
        'ok' => false,
        'unregistered' => $unregistered,
        'error' => "HTTP $httpCode: $response",
    ];
}

/**
 * Send FCM push notifications to a list of tokens and remove stale/unregistered tokens.
 *
 * @param string[] $tokens
 * @return array{sent: int, failed: int}
 */
function fcmSendBatch(mysqli $conn, array $tokens, string $title, string $body, array $data = []): array
{
    $sent = 0;
    $failed = 0;

    foreach ($tokens as $token) {
        $result = fcmSendToToken($token, $title, $body, $data);

        if ($result['ok']) {
            $sent++;
        } else {
            $failed++;
            error_log('FCM send failed: ' . $result['error']);

            if ($result['unregistered']) {
                $del = $conn->prepare('DELETE FROM patient_fcm_tokens WHERE fcm_token = ?');
                if ($del) {
                    $del->bind_param('s', $token);
                    $del->execute();
                    $del->close();
                }
            }
        }
    }

    return ['sent' => $sent, 'failed' => $failed];
}

/**
 * Send FCM push notification to all registered devices of a single patient.
 *
 * @return array{sent: int, failed: int}
 */
function fcmSendToPatient(mysqli $conn, int $patientId, string $title, string $body, array $data = []): array
{
    $stmt = $conn->prepare('SELECT fcm_token FROM patient_fcm_tokens WHERE patient_id = ?');
    if (!$stmt) {
        return ['sent' => 0, 'failed' => 0];
    }

    $stmt->bind_param('i', $patientId);
    $stmt->execute();
    $res = $stmt->get_result();

    $tokens = [];
    while ($row = $res->fetch_assoc()) {
        if (!empty($row['fcm_token'])) {
            $tokens[] = $row['fcm_token'];
        }
    }
    $stmt->close();

    if (empty($tokens)) {
        return ['sent' => 0, 'failed' => 0];
    }

    return fcmSendBatch($conn, $tokens, $title, $body, $data);
}

/**
 * Send FCM push notification to all registered devices of active TB patients.
 *
 * @return array{sent: int, failed: int}
 */
function fcmSendToAllActivePatients(mysqli $conn, string $title, string $body, array $data = []): array
{
    $res = $conn->query("
        SELECT DISTINCT t.fcm_token
        FROM patient_fcm_tokens t
        INNER JOIN patients p ON p.patient_id = t.patient_id
        WHERE p.status = 'Active'
    ");

    if (!$res) {
        return ['sent' => 0, 'failed' => 0];
    }

    $tokens = [];
    while ($row = $res->fetch_assoc()) {
        if (!empty($row['fcm_token'])) {
            $tokens[] = $row['fcm_token'];
        }
    }

    if (empty($tokens)) {
        return ['sent' => 0, 'failed' => 0];
    }

    return fcmSendBatch($conn, $tokens, $title, $body, $data);
}
