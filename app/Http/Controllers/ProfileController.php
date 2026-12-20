<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Nonaktifkan penghapusan akun mandiri untuk menjaga keutuhan data keanggotaan & kaderisasi.
     */
    public function destroy(Request $request): RedirectResponse
    {
        return Redirect::route('profile.edit')->with(
            'peringatan',
            'Fitur hapus akun mandiri dinonaktifkan. Hubungi pengurus atau admin berwenang jika akun perlu diproses.'
        );
    }
}
