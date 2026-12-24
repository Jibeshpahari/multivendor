<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\RegisterRequest;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VendorAuthController extends Controller
{
    public function vendorLoginView()
    {
        return view('vendor.auth.login');
    }

    public function vendorRegisterView()
    {
        return view('vendor.auth.register');
    }

    public function vendorRegisterPost(RegisterRequest $request)
    {
        $validated = $request->validated();

        $baseSlug = Str::limit(Str::slug($validated['store_name']), 240, '');
        if ($baseSlug === '') {
            return back()->withErrors([
                'store_name' => 'The store name must contain at least one letter or number.',
            ])->withInput();
        }

        $storeSlug = $baseSlug;
        $suffix = 1;
        while (VendorProfile::where('store_slug', $storeSlug)->exists()) {
            $storeSlug = $baseSlug . '-' . $suffix++;
        }

        

        DB::transaction(function () use ($validated, $storeSlug) {
            $vendor = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'vendor',
                'status' => 'pending',
            ]);

            $vendor->vendorProfile()->create([
                'store_name' => $validated['store_name'],
                'store_slug' => $storeSlug,
            ]);
        });

        return redirect()->route('vendor.login.view')
            ->with('success', 'Your vendor registration was submitted. You can sign in after your account is approved.');
    }

    public function vendorLoginPost(Request $request)
    {
        $request->validate([
            'email'    => 'required|string|email|max:255',
            'password' => 'required|string|min:8',
        ], [
            'email.required'   => 'Email is required.',
            'email.email'      => 'Enter a valid email address.',
            'password.required' => 'Password is required.',
            'password.string'  => 'Enter a valid password.',
            'password.min'     => 'Password must be at least 8 characters.',
        ]);

        if (Auth::attempt([
            'email' => $request->email,
            'password' => $request->password,
            'role' => 'vendor',
            'status' => 'active',
        ], $request->boolean('remember_me'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('vendor.dashboard'));
        }

        return back()->withErrors(['error' => 'The provided credentials are incorrect.'])->withInput();
    }

    public function vendorLogout(Request $request)
    {
        abort_unless(Auth::user()?->role === 'vendor', 403);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('vendor.login.view');
    }
}
