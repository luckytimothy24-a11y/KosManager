<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\OwnerProfile;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'role' => ['required', 'string', Rule::in([UserRole::OWNER->value, UserRole::PENCARI->value])],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'role.required' => 'Pilih jenis akun yang ingin didaftarkan.',
            'role.in' => 'Jenis akun tidak valid. Pilih Owner atau Pencari Kos.',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
            ]);

            if ($validated['role'] === UserRole::OWNER->value) {
                // Owner baru wajib melewati verifikasi sebelum dapat mempublikasikan kos.
                OwnerProfile::create([
                    'user_id' => $user->id,
                    'verification_status' => OwnerProfile::STATUS_PENDING,
                ]);
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        if ($validated['role'] === UserRole::OWNER->value) {
            return redirect()
                ->route('owner.verification.show')
                ->with('success', 'Akun owner berhasil dibuat. Lengkapi data verifikasi agar kos Anda dapat dipublikasikan.');
        }

        return redirect(RouteServiceProvider::HOME);
    }
}
