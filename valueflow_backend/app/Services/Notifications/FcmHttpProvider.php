<?php

namespace App\Services\Notifications;

use App\Contracts\NotificationProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmHttpProvider implements NotificationProviderInterface
{
    protected string $apiUrl;
    protected string $projectId;

    public function __construct()
    {
        $this->projectId = config('services.fcm.project_id');
        $this->apiUrl = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";
    }

    public function sendPush(string $title, string $body, string $token, array $data = []): bool
    {
        $accessToken = $this->getAccessToken();

        if (!$accessToken) {
            Log::error('FcmHttpProvider: Failed to get access token.');
            return false;
        }

        $payload = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => $data,
            ],
        ];

        $response = Http::withToken($accessToken)
            ->post($this->apiUrl, $payload);

        if ($response->failed()) {
            Log::error('FcmHttpProvider: Push notification failed.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return false;
        }

        return true;
    }

    /**
     * Get OAuth2 access token from Firebase service account.
     */
    protected function getAccessToken(): ?string
    {
        $credentialsPath = config('services.fcm.credentials_path');

        if (!file_exists($credentialsPath)) {
            Log::error('FcmHttpProvider: Service account file not found.', ['path' => $credentialsPath]);
            return null;
        }

        $credentials = json_decode(file_get_contents($credentialsPath), true);

        $now = time();
        $payload = [
            'iss' => $credentials['client_email'],
            'sub' => $credentials['client_email'],
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        ];

        $header = base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = base64_encode(json_encode($payload));
        $signature = '';

        openssl_sign("$header.$claims", $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
        $jwt = "$header.$claims." . base64_encode($signature);

        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        if ($tokenResponse->failed()) {
            Log::error('FcmHttpProvider: Failed to obtain access token.', ['body' => $tokenResponse->body()]);
            return null;
        }

        return $tokenResponse->json('access_token');
    }
}
