<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Models\LoginHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Register a new user (farmer/admin)
     */
    public function register(Request $request)
{
    $data = $request->validate([
        'first_name' => 'required|string|max:255',
        'middle_name' => 'nullable|string|max:255',
        'last_name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users',
        'phone' => 'nullable|string|max:20',
        'password' => 'required|string|min:6|confirmed',
        'barangay' => 'required|string|max:255',
        'municipality' => 'required|string|max:255',
        'province' => 'required|string|max:255',
        'birthdate' => 'required|date',
        'years_farming' => 'required|integer|min:0',
    ]);

    try {
        $result = DB::transaction(function () use ($data) {
            $user = User::create([
                ...$data,
                'password' => Hash::make($data['password']),
                'role' => $data['role'] ?? 'farmer',
                'registration_date' => now(),
                'is_active' => true,
            ]);

            $token = $user->createToken('api-token')->plainTextToken;

            return ['user' => $user, 'token' => $token];
        });

        return response()->json([
            'success' => true,
            'message' => 'User registered successfully',
            'data' => [
                'user' => $result['user'],
                'token' => $result['token']
            ]
        ], 201);
    } catch (\Exception $e) {
        \Log::error('Registration error: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'Registration failed: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Upload profile picture for authenticated user.
     * Expects multipart/form-data with field `profile_picture`.
     */
    public function uploadProfilePicture(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'profile_picture' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $file = $request->file('profile_picture');

        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'No file uploaded'
            ], 400);
        }

        if ($user->profile_picture) {
            try {
                $url = $user->profile_picture;
                $prefix = '/storage/';
                if (str_starts_with($url, $prefix)) {
                    $relative = substr($url, strlen($prefix));
                    if (Storage::disk('public')->exists($relative)) {
                        Storage::disk('public')->delete($relative);
                    }
                }
            } catch (\Exception $e) {
            }
        }

        $path = $file->store('profile_pictures', 'public');

        $publicUrl = Storage::url($path); 

        $user->profile_picture = $publicUrl;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile picture uploaded',
            'data' => ['url' => $publicUrl]
        ]);
    }

    /**
     * Login user
     */
    public function login(Request $request)
    { \Log::info('Login attempt', ['email' => $request->email]);

    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required|string',
    ]);

    if (!Auth::attempt($credentials)) {
        \Log::warning('Login failed for email: ' . $request->email);
        return response()->json([
            'success' => false,
            'message' => 'Invalid credentials'
        ], 401);
    }

    $user = $request->user();
    $token = $user->createToken('api-token|' . $request->userAgent())->plainTextToken;

    \Log::info('Creating login history for user: ' . $user->id);
    
    try {
        DB::transaction(function () use ($user, $request) {
            $loginHistory = new LoginHistory();
            $loginHistory->user_id = $user->id;
            $loginHistory->user_agent = $request->header('User-Agent', 'Unknown');
            $loginHistory->save();
        });

        \Log::info('Login history saved successfully');

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'user' => $user
        ], 200);

    } catch (\Exception $e) {
        \Log::error('Login history error: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login successful (history not recorded)',
            'token' => $token,
            'user' => $user
        ], 200);
    }
    }

    /**
     * Logout user
     */
    public function logout(Request $request)
    {

        DB::beginTransaction();
        
        try {
            $user = $request->user();
            
            if ($user) {
                $updated = LoginHistory::where('user_id', $user->id)
                    ->whereNull('logout_at')
                    ->latest('login_at')
                    ->update(['logout_at' => now()]);

                Log::info('User logged out', [
                    'user_id' => $user->id,
                    'records_updated' => $updated
                ]);
            }

            $request->user()->currentAccessToken()->delete();
            
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Logged out successfully'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Logout failed', [
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to logout: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get authenticated user
     */
    public function user(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => ['user' => $user]
        ], 200);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'first_name' => 'sometimes|required|string|max:255',
            'middle_name' => 'sometimes|nullable|string|max:255',
            'last_name' => 'sometimes|required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'barangay' => 'sometimes|required|string|max:255',
            'municipality' => 'sometimes|required|string|max:255',
            'province' => 'sometimes|required|string|max:255',
            'birthdate' => 'sometimes|date',
            'years_farming' => 'sometimes|integer|min:0',
            'profile_picture' => 'nullable|string',
        ]);

        try {
            $user->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => ['user' => $user]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update profile: ' . $e->getMessage()
            ], 500);
        }
    }
}
