<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Push;

use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Cache;

/**
 * Sends push notifications via the FCM HTTP v1 API. Authenticates with a Google
 * service-account JSON key; the access token is cached until it expires.
 *
 * @see https://firebase.google.com/docs/cloud-messaging/send-message
 */
final class FcmPush implements PushSender
{
    private const TOKEN_CACHE_KEY = 'fcm:access_token';

    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public function __construct(
        private readonly Http $http,
        private readonly string $projectId,
        private readonly string $credentialsJson,
    ) {}

    public function send(string $token, PushMessage $message): string
    {
        $accessToken = $this->accessToken();

        $response = $this->http
            ->withToken($accessToken)
            ->post("https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send", [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $message->title,
                        'body' => $message->body,
                    ],
                    'data' => $message->data !== [] ? $message->data : null,
                    'android' => [
                        'priority' => 'high',
                    ],
                    'apns' => [
                        'payload' => [
                            'aps' => [
                                'sound' => 'default',
                            ],
                        ],
                    ],
                ],
            ]);

        if ($response->failed()) {
            $error = $response->json('error.message', $response->body());

            // Token is no longer valid — caller should delete it.
            if ($response->status() === 404 || str_contains((string) $error, 'UNREGISTERED')) {
                throw new PushFailed("Token unregistered: {$error}");
            }

            throw new PushFailed("FCM send failed ({$response->status()}): {$error}");
        }

        return (string) $response->json('name', '');
    }

    /** Get a cached OAuth2 access token, or request a fresh one. */
    private function accessToken(): string
    {
        return Cache::remember(self::TOKEN_CACHE_KEY, 3300, function (): string {
            $credentials = json_decode($this->credentialsJson, true, 512, JSON_THROW_ON_ERROR);

            $jwt = $this->buildJwt(
                (string) $credentials['client_email'],
                (string) $credentials['private_key'],
            );

            $response = $this->http->asForm()->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->failed()) {
                throw new PushFailed('Failed to get FCM access token: '.$response->body());
            }

            return (string) $response->json('access_token');
        });
    }

    /** Build a signed JWT for the FCM scope. */
    private function buildJwt(string $clientEmail, string $privateKey): string
    {
        $header = $this->base64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));

        $now = time();
        $payload = $this->base64url(json_encode([
            'iss' => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ], JSON_THROW_ON_ERROR));

        $unsigned = "{$header}.{$payload}";
        $signature = '';
        openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        return "{$unsigned}.".$this->base64url($signature);
    }

    private function base64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
