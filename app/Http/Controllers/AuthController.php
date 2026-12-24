<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin() { seo()->title('Login')->noindex(); return view('auth.login'); }
    public function showRegister() { seo()->title('Create an account')->noindex(); return view('auth.register'); }
    public function showAdminLogin() { seo()->title('Admin Login')->noindex(); return view('admin.login'); }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($cred, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }
        $wishlist = session('wishlist', []);
        $cartItems = session('cart', []);
        $coupon = session('coupon');
        $request->session()->regenerate();
        session(['wishlist' => $wishlist, 'cart' => $cartItems, 'coupon' => $coupon]);
        wishlist()->mergeSession();

        if ($request->is('admin/*')) {
            return Auth::user()->is_admin ? redirect()->intended(route('admin.dashboard')) : redirect()->route('account.index');
        }

        return redirect()->intended(route('account.index'));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:150|unique:users',
            'phone' => 'nullable|string|max:20', 'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $user = User::create($data);
        Auth::login($user);
        wishlist()->mergeSession();

        return redirect()->route('account.index')->with('success', 'Welcome to '.setting('site_name').'! 💖');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
