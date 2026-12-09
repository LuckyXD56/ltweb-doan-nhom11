<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['status' => 'error', 'message' => 'Vui lòng đăng nhập để tiếp tục.'], 401);
            }
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để tiếp tục.');
        }

        $user = Auth::user();
        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['status' => 'error', 'message' => 'Tài khoản đã bị khóa.'], 403);
            }
            return redirect()->route('login')->with('error', 'Tài khoản của bạn đã bị khóa.');
        }

        if ($user->role === 'chu_tro' && !$user->is_approved) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['status' => 'error', 'message' => 'Tài khoản Chủ trọ đang chờ Quản trị viên duyệt.'], 403);
            }
            return redirect()->route('home')->with('error', 'Tài khoản Chủ trọ của bạn đang chờ Quản trị viên phê duyệt.');
        }

        if (!in_array($user->role, $roles, true)) {
            Log::warning('cam_truy_cap', [
                'user_id' => $user->id,
                'role' => $user->role,
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['status' => 'error', 'message' => 'Bạn không có quyền thực hiện thao tác này.'], 403);
            }
            abort(403, 'Bạn không có quyền truy cập trang này.');
        }

        return $next($request);
    }
}
