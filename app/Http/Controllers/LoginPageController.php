<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginPageController extends Controller
{
    public function admin(): View
    {
        return view('login', [
            'title' => 'Admin Login',
            'heading' => 'Admin Login',
            'description' => 'Enter any details to continue to the admin panel.',
            'action' => route('admin.login.submit'),
            'buttonText' => 'Continue to Admin Panel',
        ]);
    }

    public function submitAdmin(): RedirectResponse
    {
        return redirect()->route('admin.quizzes.index');
    }

    public function logoutAdmin(): RedirectResponse
    {
        return redirect()->route('landing');
    }

    public function user(): View
    {
        return view('login', [
            'title' => 'User Login',
            'heading' => 'User Login',
            'description' => 'Enter any details to continue to the quiz section.',
            'action' => route('user.login.submit'),
            'buttonText' => 'Continue to User Quiz Section',
            'showNameField' => true,
        ]);
    }

    public function submitUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $email = $data['email'] ?? $this->guestEmail($request);

        $request->session()->put([
            'quiz_user_name' => $data['name'] ?? 'Guest User',
            'quiz_user_email' => $email,
        ]);

        return redirect()->route('quizzes.index');
    }

    public function logoutUser(Request $request): RedirectResponse
    {
        $request->session()->forget([
            'quiz_user_name',
            'quiz_user_email',
            'quiz_user_key',
        ]);

        return redirect()->route('landing');
    }

    private function guestEmail(Request $request): string
    {
        if (! $request->session()->has('quiz_user_key')) {
            $request->session()->put('quiz_user_key', Str::uuid()->toString());
        }

        return 'guest-'.$request->session()->get('quiz_user_key').'@quiz.local';
    }
}
