<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function index()
    {
        $settings = [
            'company_name'         => Setting::getValue('company_name', 'Wangjee Agribiotech'),
            'grace_period_minutes' => Setting::getValue('grace_period_minutes', 15),
            'scan_cooldown_minutes'=> Setting::getValue('scan_cooldown_minutes', 5),
            'timezone'             => Setting::getValue('timezone', config('app.timezone', 'Asia/Manila')),
        ];

        $user = Auth::user();

        return view('admin.settings.index', compact('settings', 'user'));
    }

    public function updateSystem(Request $request)
    {
        $validated = $request->validate([
            'company_name'          => ['required', 'string', 'max:120'],
            'grace_period_minutes'  => ['required', 'integer', 'min:0', 'max:120'],
            'scan_cooldown_minutes' => ['required', 'integer', 'min:0', 'max:60'],
            'timezone'              => ['required', 'timezone'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value);
        }

        return back()->with('success', 'System and attendance settings updated successfully.');
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
        ]);

        $user->update($validated);

        return back()->with('success', 'Admin profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password changed successfully.');
    }
}