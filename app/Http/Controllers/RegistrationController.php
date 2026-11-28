<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationOtp;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = mb_strtolower($data['email']);
        $password = Hash::make($data['password']);
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user = DB::transaction(function () use ($data, $email, $password, $otp): User {
            $matches = User::query()
                ->where(fn ($query) => $query->where('email', $email)->orWhere('phone', $data['phone']))
                ->lockForUpdate()
                ->get();

            $user = $matches->first();

            if ($matches->count() > 1 || ($user && (
                $user->email !== $email ||
                $user->phone !== $data['phone'] ||
                $user->status !== 'pending' ||
                $user->email_verified_at !== null
            ))) {
                throw ValidationException::withMessages([
                    'email' => 'This email or phone is already registered. Please log in or use different details.',
                ]);
            }

            $user ??= new User;

            if (! $user->exists) {
                $user->name = $data['name'];
                $user->email = $email;
                $user->phone = $data['phone'];
                $user->password = $password;
                $user->status = 'pending';
            }

            $user->otp = $otp;
            $user->otp_expires_at = now()->addMinutes(10);
            $user->otp_attempts = 0;
            $user->save();

            return $user;
        });

        Mail::to($user->email)->send(new RegistrationOtp($otp));

        $request->session()->regenerate();
        $request->session()->put('registration', [
            'user_id' => $user->id,
            'name' => $data['name'],
            'password' => $password,
        ]);

        return redirect()->route('otp');
    }

    public function showOtp(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('registration.user_id')) {
            return redirect()->route('register')->withErrors(['email' => 'Please register before verifying your email.']);
        }

        return view('otp');
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $registration = $request->session()->get('registration');

        if (! is_array($registration) || ! isset($registration['user_id'], $registration['name'], $registration['password'])) {
            return redirect()->route('register')->withErrors(['email' => 'Please register before verifying your email.']);
        }

        $data = $request->validate(['otp' => ['required', 'string', 'digits:6']]);

        $result = DB::transaction(function () use ($registration, $data): string {
            $user = User::query()->lockForUpdate()->find($registration['user_id']);

            if (! $user || $user->status !== 'pending' || $user->email_verified_at !== null) {
                return 'unavailable';
            }

            if ($user->otp_attempts >= 5 || ! $user->otp || ! $user->otp_expires_at || $user->otp_expires_at->lessThanOrEqualTo(now())) {
                return 'expired';
            }

            if (! hash_equals($user->otp, $data['otp'])) {
                $user->increment('otp_attempts');

                return 'invalid';
            }

            $user->name = $registration['name'];
            $user->password = $registration['password'];
            $user->status = 'active';
            $user->email_verified_at = now();
            $user->otp = null;
            $user->otp_expires_at = null;
            $user->otp_attempts = 0;
            $user->save();

            return 'verified';
        });

        if ($result === 'unavailable') {
            $request->session()->forget('registration');

            return redirect()->route('register')->withErrors(['email' => 'This registration is no longer available.']);
        }

        if ($result !== 'verified') {
            return back()->withErrors([
                'otp' => $result === 'expired'
                    ? 'This code has expired or has too many attempts. Please register again for a new code.'
                    : 'The verification code is incorrect.',
            ]);
        }

        $request->session()->forget('registration');
        $request->session()->regenerate();

        return redirect()->route('login')->with('status', 'Email verified. Your registration is complete.');
    }
}
