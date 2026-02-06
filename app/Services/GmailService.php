<?php

namespace App\Services;

use App\Models\GmailAccount;
use Google\Client as GoogleClient;
use Google\Service\Gmail;
use Google\Service\Oauth2;

class GmailService
{
    protected GoogleClient $client;
    protected ?Gmail $gmail = null;
    protected ?GmailAccount $account = null;

    public function __construct()
    {
        $this->client = new GoogleClient();
        $this->client->setClientId(config('services.google.client_id'));
        $this->client->setClientSecret(config('services.google.client_secret'));
        $this->client->setRedirectUri(config('services.google.redirect_uri'));
        $this->client->setAccessType('offline');
        $this->client->setPrompt('consent');
        $this->client->setScopes([
            Gmail::GMAIL_READONLY,
            Gmail::GMAIL_SEND,
            Gmail::GMAIL_MODIFY,
            'https://www.googleapis.com/auth/userinfo.email',
            'https://www.googleapis.com/auth/userinfo.profile',
        ]);
    }

    public function getAuthUrl(): string
    {
        return $this->client->createAuthUrl();
    }

    public function handleCallback(string $code): array
    {
        $token = $this->client->fetchAccessTokenWithAuthCode($code);

        if (isset($token['error'])) {
            throw new \Exception('Failed to get access token: ' . $token['error']);
        }

        $this->client->setAccessToken($token);

        $oauth2 = new Oauth2($this->client);
        $userInfo = $oauth2->userinfo->get();

        return [
            'google_id' => $userInfo->id,
            'email' => $userInfo->email,
            'name' => $userInfo->name,
            'avatar' => $userInfo->picture,
            'access_token' => $token['access_token'],
            'refresh_token' => $token['refresh_token'] ?? null,
            'expires_in' => $token['expires_in'],
        ];
    }

    public function setAccount(GmailAccount $account): self
    {
        $this->account = $account;
        $this->refreshTokenIfNeeded();

        $this->client->setAccessToken([
            'access_token' => $account->access_token,
            'refresh_token' => $account->refresh_token,
        ]);

        $this->gmail = new Gmail($this->client);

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

        $this->client->refreshToken($this->account->refresh_token);
        $newToken = $this->client->getAccessToken();

        $this->account->update([
            'access_token' => $newToken['access_token'],
            'token_expires_at' => now()->addSeconds($newToken['expires_in']),
        ]);
    }

    public function getMessages(int $maxResults = 20, ?string $pageToken = null): array
    {
        $params = [
            'maxResults' => $maxResults,
            'labelIds' => ['INBOX'],
        ];

        if ($pageToken) {
            $params['pageToken'] = $pageToken;
        }

        $response = $this->gmail->users_messages->listUsersMessages('me', $params);

        $emails = [];
        foreach ($response->getMessages() ?? [] as $message) {
            $emails[] = $this->getMessage($message->getId());
        }

        return [
            'emails' => $emails,
            'nextPageToken' => $response->getNextPageToken(),
        ];
    }

    public function getMessage(string $messageId): array
    {
        $message = $this->gmail->users_messages->get('me', $messageId, ['format' => 'full']);

        $headers = collect($message->getPayload()->getHeaders())
            ->keyBy(fn($h) => strtolower($h->getName()))
            ->map(fn($h) => $h->getValue());

        return [
            'id' => $message->getId(),
            'thread_id' => $message->getThreadId(),
            'from' => $this->parseEmail($headers->get('from', '')),
            'to' => $headers->get('to', ''),
            'subject' => $headers->get('subject', '(No Subject)'),
            'date' => $headers->get('date', ''),
            'snippet' => $message->getSnippet(),
            'body' => $this->getBody($message->getPayload()),
            'is_read' => !in_array('UNREAD', $message->getLabelIds() ?? []),
            'labels' => $message->getLabelIds(),
        ];
    }

    protected function parseEmail(string $email): array
    {
        if (preg_match('/^(.+?)\s*<(.+?)>$/', $email, $matches)) {
            return ['name' => trim($matches[1], ' "'), 'email' => $matches[2]];
        }
        return ['name' => null, 'email' => $email];
    }

    protected function getBody($payload): string
    {
        $body = '';

        if ($payload->getBody()->getData()) {
            $body = $this->decodeBody($payload->getBody()->getData());
        }

        foreach ($payload->getParts() ?? [] as $part) {
            if ($part->getMimeType() === 'text/html') {
                return $this->decodeBody($part->getBody()->getData());
            }
            if ($part->getMimeType() === 'text/plain' && !$body) {
                $body = $this->decodeBody($part->getBody()->getData());
            }
            if ($part->getParts()) {
                $nestedBody = $this->getBody($part);
                if ($nestedBody) {
                    $body = $nestedBody;
                }
            }
        }

        return $body;
    }

    protected function decodeBody(?string $data): string
    {
        if (!$data) {
            return '';
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    public function sendEmail(string $to, string $subject, string $body): array
    {
        $rawMessage = "To: {$to}\r\n";
        $rawMessage .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $rawMessage .= "MIME-Version: 1.0\r\n";
        $rawMessage .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
        $rawMessage .= $body;

        $encodedMessage = rtrim(strtr(base64_encode($rawMessage), '+/', '-_'), '=');

        $message = new \Google\Service\Gmail\Message();
        $message->setRaw($encodedMessage);

        $sent = $this->gmail->users_messages->send('me', $message);

        return $this->getMessage($sent->getId());
    }

    public function markAsRead(string $messageId): void
    {
        $request = new \Google\Service\Gmail\ModifyMessageRequest();
        $request->setRemoveLabelIds(['UNREAD']);
        $this->gmail->users_messages->modify('me', $messageId, $request);
    }
}