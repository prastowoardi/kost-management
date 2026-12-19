<?php

namespace App\Http\Controllers\Api;

use App\Helpers\LogHelper;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class MobileAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'push_token' => 'nullable|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            LogHelper::logError(
                'LOGIN_FAILED',
                "Percobaan login gagal pada email: {$request->email}",
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal Login.',
            ], 401);
        }

        if (! Hash::check($request->password, $user->password)) {
            LogHelper::logError(
                'LOGIN_FAILED',
                "Percobaan login gagal pada email: {$request->email} — password salah",
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal Login.',
            ], 401);
        }

        if (! $user->is_active) {
            LogHelper::logError(
                'LOGIN_FAILED',
                "Percobaan login akun nonaktif: {$request->email}",
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda dinonaktifkan. Hubungi administrator.',
            ], 403);
        }

        if ($request->push_token) {
            User::where('expo_push_token', $request->push_token)->update(['expo_push_token' => null]);

            $user->expo_push_token = $request->push_token;
            $user->save();
        }

        $user->tokens()->delete();
        $token = $user->createToken('mobile_token')->plainTextToken;

        LogHelper::log('LOGIN_MOBILE', 'Login via mobile', $user, null, $user);

        return response()->json([
            'status' => 'success',
            'message' => 'Login Berhasil',
            'token' => $token,
            'user' => [
                'uuid' => $user->uuid,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        try {
            $user = $request->user();
            $user->update(['expo_push_token' => null]);

            $user->currentAccessToken()->delete();

            LogHelper::log('LOGOUT_MOBILE', 'Logout via mobile');

            return response()->json([
                'status' => 'success',
                'message' => 'Berhasil Logout',
            ]);
        } catch (\Throwable $e) {
            LogHelper::logError('LOGOUT_MOBILE_FAILED', 'Gagal logout', $e);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal logout',
            ], 500);
        }
    }

    public function getAdminStats()
    {
        return response()->json([
            'total_rooms' => Room::count(),
            'occupied_rooms' => Room::where('status', 'occupied')->count(),
            'pending_complaints' => Complaint::where('status', 'pending')->count(),
            'monthly_income' => Payment::whereMonth('created_at', now()->month)->sum('amount'),
        ]);
    }

    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => ['required'],
            'new_password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'new_password.min' => 'Password baru minimal harus 8 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();

        if (! Hash::check($request->current_password, $user->password)) {
            LogHelper::logError(
                'CHANGE_PASSWORD_FAILED',
                'Gagal ganti password: password lama salah',
            );

            return response()->json([
                'status' => 'error',
                'message' => 'Password lama yang Anda masukkan salah.',
            ], 401);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        // Cabut token Sanctum lama selain token sesi yang sedang dipakai
        $currentTokenId = $user->currentAccessToken()?->id;
        $tokenQuery = $user->tokens();
        if ($currentTokenId) {
            $tokenQuery->where('id', '!=', $currentTokenId);
        }
        $tokenQuery->delete();

        LogHelper::log('CHANGE_PASSWORD', 'Berhasil ganti password');

        return response()->json([
            'status' => 'success',
            'message' => 'Password berhasil diperbarui.',
        ], 200);
    }
}
