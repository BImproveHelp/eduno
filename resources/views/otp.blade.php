@extends('includes.main')

@section('page-title', 'OTP Verification')

@section('content')
    <div class="grid min-h-dvh place-items-center bg-white p-4 text-gray-900">
        <div class="w-full max-w-sm rounded border border-gray-300 p-6">
            <form method="POST" action="{{ route('otp.verify') }}">
                @csrf
                <h1 class="mb-2 text-4xl font-bold">OTP Verification</h1>
                <p class="mb-4 text-gray-600">Please enter the OTP sent to your email. The code expires after 10 minutes.</p>
                <div class="mb-4">
                    <label for="otp" class="block mb-1 text-sm text-gray-600">OTP</label>
                    <input type="hidden" id="otp" name="otp">
                    <div class="flex gap-2" role="group" aria-label="6-digit OTP" @error('otp') aria-describedby="otp-error" @enderror>
                        @for ($i = 0; $i < 6; $i++)
                            <input type="text" inputmode="numeric" pattern="[0-9]" maxlength="1"
                                class="otp-digit w-full min-w-0 rounded border border-gray-300 p-2 text-center text-xl focus:outline-2 focus:outline-offset-2 focus:outline-gray-500"
                                aria-label="OTP digit {{ $i + 1 }}" @if ($i === 0) autocomplete="one-time-code" @endif required>
                        @endfor
                    </div>
                    @error('otp') <p id="otp-error" role="alert" class="mt-1 text-xs text-gray-600">{{ $message }}</p> @enderror
                    <script>
                        const otpDigits = document.querySelectorAll('.otp-digit');
                        const otpValue = document.getElementById('otp');

                        otpDigits.forEach((input, index) => {
                            input.addEventListener('input', () => {
                                input.value = input.value.replace(/\D/g, '').slice(-1);
                                otpValue.value = [...otpDigits].map(digit => digit.value).join('');
                                if (input.value && index < otpDigits.length - 1) otpDigits[index + 1].focus();
                            });
                            input.addEventListener('keydown', event => {
                                if (event.key === 'Backspace' && !input.value && index > 0) otpDigits[index - 1].focus();
                            });
                            input.addEventListener('paste', event => {
                                const pasted = event.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
                                if (!pasted) return;
                                event.preventDefault();
                                [...pasted].forEach((digit, position) => {
                                    if (otpDigits[position]) otpDigits[position].value = digit;
                                });
                                otpValue.value = [...otpDigits].map(digit => digit.value).join('');
                                otpDigits[Math.min(pasted.length, 5)].focus();
                            });
                        });
                    </script>
                </div>
                <button type="submit" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 text-gray-900 hover:bg-gray-200 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">Verify OTP</button>
                <p class="mt-4 text-center text-sm text-gray-600">Need a new code? <a href="{{ route('register') }}" class="text-gray-900 underline underline-offset-4 hover:text-gray-600">Register again</a></p>
            </form>
        </div>
    </div>
@endsection
