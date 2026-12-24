<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Wrong email or password.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($request->user()->homeRoute());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $email = strtolower(trim($data['email']));

        $user = User::where('email', $email)->where('is_active', true)->first();
        if (! $user) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'We could not find an active account with that email.']);
        }

        $otp = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($otp), 'created_at' => now()]
        );

        $appName = Setting::get('restaurant_name') ?: config('app.name');

        Mail::send('emails.reset-otp', [
            'name' => $user->name,
            'otp' => $otp,
            'appName' => $appName,
        ], function ($message) use ($user, $appName) {
            $message->to($user->email, $user->name)
                ->subject("{$appName} – Password Reset OTP");
        });

        return redirect()->route('password.reset', ['email' => $email])
            ->with('status', 'A 6-digit OTP has been sent to your email.');
    }

    public function showResetPassword(Request $request)
    {
        return view('auth.reset-password', [
            'email' => $request->query('email', old('email', '')),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
            'password' => ['required', 'min:6', 'confirmed'],
        ]);

        $email = strtolower(trim($data['email']));
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (! $record || now()->diffInMinutes($record->created_at) > 10 || ! Hash::check($data['otp'], $record->token)) {
            return back()->withInput($request->only('email'))->withErrors(['otp' => 'Invalid or expired OTP. Please request a new one.']);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Account not found.']);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
        ])->setRememberToken(Str::random(60));
        $user->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return redirect()->route('login')->with('status', 'Password updated successfully! You can now log in.');
    }
}
