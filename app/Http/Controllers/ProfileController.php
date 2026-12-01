<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $conCorreoAnterior = clone $user;

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;

            // El enlace de restablecimiento se guarda por correo, no por usuario: si quedaba
            // vivo, quien después usara el correo anterior podía perder su cuenta con él.
            $this->borrarEnlaceDeRestablecimiento($conCorreoAnterior);
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['bail', 'required', 'string', 'current-password'],
        ]);

        $user = $request->user();

        Auth::logout();

        // Sin esto el enlace de restablecimiento pendiente sobrevivía a la cuenta (con el correo
        // de quien se dio de baja) y servía para la cuenta nueva que se registrara con ese correo.
        $this->borrarEnlaceDeRestablecimiento($user);

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    private function borrarEnlaceDeRestablecimiento(User $user): void
    {
        Password::broker()->deleteToken($user);
    }
}
