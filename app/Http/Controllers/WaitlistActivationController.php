<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class WaitlistActivationController extends Controller
{
    public function store(User $user): RedirectResponse
    {
        $activated = DB::transaction(function () use ($user): bool {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($user->status !== 'pending') {
                return false;
            }

            $user->setAccountActive(true);

            return true;
        });

        return back()->with(
            $activated ? 'status' : 'error',
            $activated ? 'The account is active and can now sign in.' : 'This account is no longer waiting for activation.',
        );
    }
}
