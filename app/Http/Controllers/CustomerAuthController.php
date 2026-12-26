<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CustomerAuthController extends Controller
{
    public function sendOtp(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'regex:/^[0-9]{10}$/'],
        ]);

        $customer = Customer::firstOrCreate(['phone' => $data['phone']]);

        // Dummy OTP for flow verification (ready to swap to SMS / UltraMsg later)
        $otp = (string) random_int(100000, 999999);

        $customer->update([
            'otp_code' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'OTP sent to ' . $data['phone'],
            'demo_otp' => $otp,
            'needs_name' => blank($customer->name),
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'regex:/^[0-9]{10}$/'],
            'otp' => ['required', 'digits:6'],
            'name' => ['nullable', 'string', 'max:80'],
        ]);

        $customer = Customer::where('phone', $data['phone'])->first();

        if (! $customer || ! $customer->otp_code || ! $customer->otp_expires_at || $customer->otp_expires_at->isPast() || ! Hash::check($data['otp'], $customer->otp_code)) {
            return response()->json(['message' => 'Invalid or expired OTP. Please try again.'], 422);
        }

        $updates = ['otp_code' => null, 'otp_expires_at' => null];
        if (filled($data['name'])) {
            $updates['name'] = trim($data['name']);
        }
        $customer->update($updates);

        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();

        return response()->json([
            'ok' => true,
            'redirect' => route('customer.portal.home'),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
