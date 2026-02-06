<?php

namespace App\Services;

use App\Models\OutlookAccount;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class OutlookService
{
    protected ?OutlookAccount $account = null;

    public function getAuthUrl(string $state): string
    {
        $query = http_build_query([
            'client_id' => config('services.microsoft.client_id'),
            'response_type' => 'code',
            'redirect_uri' => config('services.microsoft.redirect_uri'),
            'response_mode' => 'query',
            'scope' => implode(' ', $this->scopes()),
            'state' => $state,
        ]);

        return 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize?' . $query;
    }

    public function handleCallback(string $code): array
    {
        $token = $this->fetchToken([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => config('services.microsoft.redirect_uri'),
        ]);

        $me = $this->graphGet('/me', $token['access_token']);

        return [
            'microsoft_id' => $me['id'] ?? null,
            'email' => $me['mail'] ?? $me['userPrincipalName'] ?? null,
            'name' => $me['displayName'] ?? null,
            'avatar' => null,
            'access_token' => $token['access_token'],
            'refresh_token' => $token['refresh_token'] ?? null,
            'expires_in' => $token['expires_in'] ?? 3600,
        ];
    }

    public function setAccount(OutlookAccount $account): self
    {
        $this->account = $account;
        $this->refreshTokenIfNeeded();

        return $this;
    }

    protected function refreshTokenIfNeeded(): void
    {
        if (!$this->account->isTokenExpired()) {
            return;
        }

        if (!$this->account->refresh_token) {
            throw new \Exception('No refresh token available');
        }

        $token = $this->fetchToken([
            'grant_type' => 'refresh_token',
            'refresh_token' => $this->account->refresh_token,
        ]);

        $this->account->update([
            'access_token' => $token['access_token'],
            'refresh_token' => $token['refresh_token'] ?? $this->account->refresh_token,
            'token_expires_at' => now()->addSeconds($token['expires_in'] ?? 3600),
        ]);
    }

    public function getMessages(int $maxResults = 20, ?string $pageLink = null): array
    {
        $endpoint = $pageLink ?: '/me/mailFolders/Inbox/messages?' . http_build_query([
            '$top' => $maxResults,
            '$orderby' => 'receivedDateTime DESC',
            '$select' => 'id,subject,bodyPreview,from,receivedDateTime,isRead',
        ]);

        $response = $this->graphGet($endpoint, $this->account->access_token, (bool) $pageLink);

        $emails = [];
        foreach ($response['value'] ?? [] as $message) {
            $emails[] = $this->mapMessageSummary($message);
        }

        return [
            'emails' => $emails,
            'nextPageLink' => $response['@odata.nextLink'] ?? null,
        ];
    }

    public function getMessage(string $messageId): array
    {
        $message = $this->graphGet(
            '/me/messages/' . rawurlencode($messageId) . '?' . http_build_query([
                '$select' => 'id,subject,body,from,toRecipients,receivedDateTime,isRead',
            ]),
            $this->account->access_token,
            false
        );

        return $this->mapMessageDetail($message);
    }

    public function sendEmail(string $to, string $subject, string $body): void
    {
        $payload = [
            'message' => [
                'subject' => $subject,
                'body' => [
                    'contentType' => 'HTML',
                    'content' => $body,
                ],
                'toRecipients' => [
                    [
                        'emailAddress' => [
                            'address' => $to,
                        ],
                    ],
                ],
            ],
            'saveToSentItems' => true,
        ];

        $this->graphPost('/me/sendMail', $payload, $this->account->access_token);
    }

    public function markAsRead(string $messageId): void
    {
        $this->graphPatch(
            '/me/messages/' . rawurlencode($messageId),
            ['isRead' => true],
            $this->account->access_token
        );
    }

    protected function mapMessageSummary(array $message): array
    {
        $from = $message['from']['emailAddress'] ?? [];

        return [
            'id' => $message['id'] ?? null,
            'from' => [
                'name' => $from['name'] ?? null,
                'email' => $from['address'] ?? null,
            ],
            'subject' => $message['subject'] ?? '(No Subject)',
            'date' => $message['receivedDateTime'] ?? '',
            'snippet' => $message['bodyPreview'] ?? '',
            'is_read' => (bool) ($message['isRead'] ?? false),
        ];
    }

    protected function mapMessageDetail(array $message): array
    {
        $from = $message['from']['emailAddress'] ?? [];
        $to = Arr::first($message['toRecipients'] ?? []);
        $toEmail = $to['emailAddress']['address'] ?? '';

        $body = $message['body']['content'] ?? '';
        $bodyType = strtolower($message['body']['contentType'] ?? 'html');
        if ($bodyType === 'text') {
            $body = nl2br(e($body));
        }

        return [
            'id' => $message['id'] ?? null,
            'from' => [
                'name' => $from['name'] ?? null,
                'email' => $from['address'] ?? null,
            ],
            'to' => $toEmail,
            'subject' => $message['subject'] ?? '(No Subject)',
            'date' => $message['receivedDateTime'] ?? '',
            'body' => $body,
            'is_read' => (bool) ($message['isRead'] ?? false),
        ];
    }

    protected function fetchToken(array $fields): array
    {
        $payload = array_merge([
            'client_id' => config('services.microsoft.client_id'),
            'client_secret' => config('services.microsoft.client_secret'),
            'scope' => implode(' ', $this->scopes()),
        ], $fields);

        $response = Http::asForm()->post(
            'https://login.microsoftonline.com/common/oauth2/v2.0/token',
            $payload
        );

        if (!$response->successful()) {
            throw new \Exception('Token request failed: ' . $response->body());
        }

        return $response->json();
    }

    protected function scopes(): array
    {
        return [
            'offline_access',
            'User.Read',
            'Mail.Read',
            'Mail.ReadWrite',
            'Mail.Send',
        ];
    }

    protected function graphGet(string $endpoint, string $token, bool $absolute = false): array
    {
        $url = $absolute ? $endpoint : $this->graphBase() . $endpoint;

        $response = Http::withToken($token)->get($url);

        if (!$response->successful()) {
            throw new \Exception('Graph GET failed: ' . $response->body());
        }

        return $response->json();
    }

    protected function graphPost(string $endpoint, array $payload, string $token): void
    {
        $response = Http::withToken($token)->post($this->graphBase() . $endpoint, $payload);

        if (!$response->successful()) {
            throw new \Exception('Graph POST failed: ' . $response->body());
        }
    }

    protected function graphPatch(string $endpoint, array $payload, string $token): void
    {
        $response = Http::withToken($token)->patch($this->graphBase() . $endpoint, $payload);

        if (!$response->successful()) {
            throw new \Exception('Graph PATCH failed: ' . $response->body());
        }
    }

    protected function graphBase(): string
    {
        return 'https://graph.microsoft.com/v1.0';
    }
}
