<?php

namespace App\Http\Controllers;

use App\Models\DangNhapSai;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->dashboardRoute());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string'],
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        $phone = trim($credentials['phone']);
        $ip = (string) $request->ip();

        $failRecord = DangNhapSai::where('phone', $phone)->where('ip_address', $ip)->first();
        if ($failRecord && $failRecord->locked_until && $failRecord->locked_until->isFuture()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($failRecord->locked_until) / 60));
            $msg = "Bạn đã nhập sai quá 5 lần. Tài khoản tạm khóa {$minutes} phút trên thiết bị này.";
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 429);
            }
            return response()->view('auth.login', ['lockoutError' => $msg, 'oldPhone' => $phone], 429);
        }

        $user = User::where('phone', $phone)->first();
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            $attempts = 1;
            if ($failRecord && $failRecord->last_attempt_at && $failRecord->last_attempt_at->gt(now()->subMinutes(15))) {
                $attempts = $failRecord->attempts + 1;
            }
            $lockedUntil = $attempts >= 5 ? now()->addMinutes(15) : null;

            DangNhapSai::updateOrCreate(
                ['phone' => $phone, 'ip_address' => $ip],
                [
                    'attempts' => $attempts,
                    'locked_until' => $lockedUntil,
                    'last_attempt_at' => now(),
                ]
            );

            Log::warning('dang_nhap_sai', ['phone' => $phone, 'ip' => $ip, 'attempts' => $attempts]);

            $status = $lockedUntil ? 429 : 401;
            $msg = $lockedUntil
                ? 'Bạn đã nhập sai 5 lần liên tiếp. Vui lòng thử lại sau 15 phút.'
                : 'Sai số điện thoại hoặc mật khẩu.';

            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], $status);
            }
            return response()->view('auth.login', ['lockoutError' => $msg, 'oldPhone' => $phone], $status);
        }

        if (!$user->is_active) {
            $msg = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Quản trị viên.';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 403);
            }
            return back()->withInput(['phone' => $phone])->with('error', $msg);
        }

        if ($user->role === 'chu_tro' && !$user->is_approved) {
            $msg = 'Tài khoản Chủ trọ của bạn đang chờ Quản trị viên xét duyệt.';
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $msg], 403);
            }
            return back()->withInput(['phone' => $phone])->with('error', $msg);
        }

        if ($failRecord) {
            $failRecord->delete();
        }

        Auth::login($user);
        $request->session()->regenerate();

        $redirectUrl = route($user->dashboardRoute());
        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => 'Đăng nhập thành công!', 'redirect' => $redirectUrl]);
        }

        return redirect()->intended($redirectUrl)->with('success', 'Đăng nhập thành công!');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->dashboardRoute());
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'role' => ['required', 'in:sinh_vien,chu_tro'],
            'fullname' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'regex:/^[0-9]{9,15}$/', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'role.in' => 'Vai trò đăng ký chỉ được chọn Sinh viên hoặc Chủ trọ.',
            'phone.regex' => 'Số điện thoại phải gồm 9–15 chữ số.',
            'phone.unique' => 'Số điện thoại này đã được đăng ký.',
            'email.unique' => 'Email này đã được sử dụng.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        $isApproved = $validated['role'] === 'sinh_vien';

        User::create([
            'role' => $validated['role'],
            'fullname' => trim($validated['fullname']),
            'phone' => trim($validated['phone']),
            'email' => !empty($validated['email']) ? trim($validated['email']) : null,
            'password' => $validated['password'],
            'is_approved' => $isApproved,
            'is_active' => true,
        ]);

        $msg = $isApproved
            ? 'Đăng ký tài khoản Sinh viên thành công! Bạn có thể đăng nhập ngay.'
            : 'Đăng ký tài khoản Chủ trọ thành công! Vui lòng chờ Quản trị viên phê duyệt trước khi đăng nhập.';

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => $msg, 'redirect' => route('login')], 201);
        }

        return redirect()->route('login')->with('success', $msg);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Bạn đã đăng xuất an toàn.');
    }

    public function showChangePassword()
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed', 'different:current_password'],
        ], [
            'password.confirmed' => 'Mật khẩu mới xác nhận không khớp.',
            'password.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
        ]);

        $user = Auth::user();
        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Mật khẩu hiện tại không đúng.']);
        }

        $user->update(['password' => $validated['password']]);
        $request->session()->regenerate();

        return back()->with('success', 'Đổi mật khẩu thành công!');
    }
}
