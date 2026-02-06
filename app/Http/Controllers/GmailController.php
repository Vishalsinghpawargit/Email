<?php

namespace App\Http\Controllers;

use App\Models\GmailAccount;
use App\Services\GmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GmailController extends Controller
{
    public function __construct(protected GmailService $gmailService)
    {
    }

    public function connect()
    {
        $account = GmailAccount::where('user_id', Auth::id())
            ->where('is_connected', true)
            ->first();

        if ($account) {
            return redirect()->route('gmail.inbox');
        }

        return view('gmail.connect');
    }

    public function redirect()
    {
        return redirect($this->gmailService->getAuthUrl());
    }

    public function callback(Request $request)
    {
        if ($request->has('error')) {
            return redirect()->route('gmail.connect')
                ->with('error', 'Authorization was cancelled.');
        }

        try {
            $userData = $this->gmailService->handleCallback($request->get('code'));

            GmailAccount::updateOrCreate(
                [
                    'user_id' => Auth::id(),
                    'email' => $userData['email'],
                ],
                [
                    'google_id' => $userData['google_id'],
                    'name' => $userData['name'],
                    'avatar' => $userData['avatar'],
                    'access_token' => $userData['access_token'],
                    'refresh_token' => $userData['refresh_token'],
                    'token_expires_at' => now()->addSeconds($userData['expires_in']),
                    'is_connected' => true,
                ]
            );

            return redirect()->route('gmail.inbox')
                ->with('success', 'Gmail connected successfully!');

        } catch (\Exception $e) {
            return redirect()->route('gmail.connect')
                ->with('error', 'Failed to connect: ' . $e->getMessage());
        }
    }

    public function inbox(Request $request)
    {
        $account = GmailAccount::where('user_id', Auth::id())
            ->where('is_connected', true)
            ->firstOrFail();

        $this->gmailService->setAccount($account);

        $result = $this->gmailService->getMessages(
            maxResults: 20,
            pageToken: $request->get('page')
        );

        return view('gmail.inbox', [
            'account' => $account,
            'emails' => $result['emails'],
            'nextPageToken' => $result['nextPageToken'],
        ]);
    }

    public function show(string $id)
    {
        $account = GmailAccount::where('user_id', Auth::id())
            ->where('is_connected', true)
            ->firstOrFail();

        $this->gmailService->setAccount($account);
        $this->gmailService->markAsRead($id);

        $email = $this->gmailService->getMessage($id);

        return view('gmail.show', [
            'account' => $account,
            'email' => $email,
        ]);
    }

    public function compose()
    {
        $account = GmailAccount::where('user_id', Auth::id())
            ->where('is_connected', true)
            ->firstOrFail();

        return view('gmail.compose', ['account' => $account]);
    }

    public function send(Request $request)
    {
        $request->validate([
            'to' => 'required|email',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        $account = GmailAccount::where('user_id', Auth::id())
            ->where('is_connected', true)
            ->firstOrFail();

        $this->gmailService->setAccount($account);

        $this->gmailService->sendEmail(
            $request->input('to'),
            $request->input('subject'),
            $request->input('body')
        );

        return redirect()->route('gmail.inbox')
            ->with('success', 'Email sent successfully!');
    }

    public function disconnect()
    {
        GmailAccount::where('user_id', Auth::id())->update([
            'is_connected' => false,
        ]);

        return redirect()->route('gmail.connect')
            ->with('success', 'Gmail disconnected.');
    }
}