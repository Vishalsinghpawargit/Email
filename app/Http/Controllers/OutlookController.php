<?php

namespace App\Http\Controllers;

use App\Models\OutlookAccount;
use App\Services\OutlookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class OutlookController extends Controller
{
    public function __construct(protected OutlookService $outlookService)
    {
    }

    public function connect()
    {
        $account = OutlookAccount::where('user_id', Auth::id())
            ->where('is_connected', true)
            ->first();

        if ($account) {
            return redirect()->route('outlook.inbox');
        }

        return view('outlook.connect');
    }

    public function redirect(Request $request)
    {
        $state = Str::random(40);
        $request->session()->put('outlook_oauth_state', $state);

        return redirect($this->outlookService->getAuthUrl($state));
    }

    public function callback(Request $request)
    {
        if ($request->has('error')) {
            return redirect()->route('outlook.connect')
                ->with('error', 'Authorization was cancelled.');
        }

        $state = $request->get('state');
        $expected = $request->session()->pull('outlook_oauth_state');
        if (!$state || !$expected || !hash_equals($expected, $state)) {
            return redirect()->route('outlook.connect')
                ->with('error', 'Invalid OAuth state.');
        }

        try {
            $userData = $this->outlookService->handleCallback($request->get('code'));

            OutlookAccount::updateOrCreate(
                [
                    'user_id' => Auth::id(),
                    'email' => $userData['email'],
                ],
                [
                    'microsoft_id' => $userData['microsoft_id'],
                    'name' => $userData['name'],
                    'avatar' => $userData['avatar'],
                    'access_token' => $userData['access_token'],
                    'refresh_token' => $userData['refresh_token'],
                    'token_expires_at' => now()->addSeconds($userData['expires_in']),
                    'is_connected' => true,
                ]
            );

            return redirect()->route('outlook.inbox')
                ->with('success', 'Outlook connected successfully!');
        } catch (\Exception $e) {
            return redirect()->route('outlook.connect')
                ->with('error', 'Failed to connect: ' . $e->getMessage());
        }
    }

    public function inbox(Request $request)
    {
        $account = OutlookAccount::where('user_id', Auth::id())
            ->where('is_connected', true)
            ->firstOrFail();

        $this->outlookService->setAccount($account);

        $result = $this->outlookService->getMessages(
            maxResults: 20,
            pageLink: $request->get('page')
        );

        return view('outlook.inbox', [
            'account' => $account,
            'emails' => $result['emails'],
            'nextPageLink' => $result['nextPageLink'],
        ]);
    }

    public function show(string $id)
    {
        $account = OutlookAccount::where('user_id', Auth::id())
            ->where('is_connected', true)
            ->firstOrFail();

        $this->outlookService->setAccount($account);
        $this->outlookService->markAsRead($id);

        $email = $this->outlookService->getMessage($id);

        return view('outlook.show', [
            'account' => $account,
            'email' => $email,
        ]);
    }

    public function compose()
    {
        $account = OutlookAccount::where('user_id', Auth::id())
            ->where('is_connected', true)
            ->firstOrFail();

        return view('outlook.compose', ['account' => $account]);
    }

    public function send(Request $request)
    {
        $request->validate([
            'to' => 'required|email',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ]);

        $account = OutlookAccount::where('user_id', Auth::id())
            ->where('is_connected', true)
            ->firstOrFail();

        $this->outlookService->setAccount($account);

        $this->outlookService->sendEmail(
            $request->input('to'),
            $request->input('subject'),
            $request->input('body')
        );

        return redirect()->route('outlook.inbox')
            ->with('success', 'Email sent successfully!');
    }

    public function disconnect()
    {
        OutlookAccount::where('user_id', Auth::id())->update([
            'is_connected' => false,
        ]);

        return redirect()->route('outlook.connect')
            ->with('success', 'Outlook disconnected.');
    }
}
