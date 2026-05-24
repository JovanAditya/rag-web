<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RespondentController extends Controller
{
    /**
     * Show the respondent entry form.
     */
    public function showForm()
    {
        return view('respondent');
    }

    /**
     * Handle the respondent auto-registration/login.
     */
    public function enter(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:50'],
        ]);

        $nim = $request->input('nim');
        $name = $request->input('name');

        // Check if user with username = NIM already exists
        $user = User::where('username', $nim)->first();

        if ($user) {
            if ($user->is_respondent && trim($user->name) !== trim($name)) {
                return back()->withErrors(['nim' => 'NIM sudah terdaftar dengan nama yang berbeda.'])->withInput();
            }
        } else {
            $user = User::create([
                'username' => $nim,
                'name' => $name,
                'nim_nidn' => $nim,
                'email' => 'responden@siassist',
                'password' => bcrypt('res' . $nim),
                'role' => 'user',
                'is_respondent' => true,
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('chat.index');
    }
}
