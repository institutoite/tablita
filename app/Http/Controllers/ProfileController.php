<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        return view('profile.show', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'nickname' => ['nullable','string','max:40'],
            'avatar'   => ['nullable','image','mimes:jpeg,png,webp','max:2048'], // 2MB
        ]);

        if (array_key_exists('nickname', $data)) {
            $user->nickname = $data['nickname'];
        }

        if ($request->hasFile('avatar')) {
            // Borrar avatar anterior si existe
            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar_path = $path;
        }

        $user->save();

        return redirect()->route('profile.show')->with('status', 'Perfil actualizado');
    }
}
