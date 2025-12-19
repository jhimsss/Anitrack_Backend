<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        {
    $request->validate([
        'first_name' => 'required|string|max:255',
        'last_name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:8',
        'role' => 'required|string',
        'phone' => 'nullable|string',
        'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
    ]);

    $user = new User($request->except('profile_picture', 'password'));
    $user->password = bcrypt($request->password);

    if ($request->hasFile('profile_picture')) {
        $file = $request->file('profile_picture');
        $filename = time() . '_' . $file->getClientOriginalName();
        $file->move(public_path('uploads/profile_pictures'), $filename);
        $user->profile_picture = 'uploads/profile_pictures/' . $filename;
    }

    $user->save();

    return response()->json(['status' => 'success', 'user' => $user], 201);

    }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        DB::transaction(function () use ($request, $id) {
            $user = User::findOrFail($id);

            $request->validate([
                'first_name' => 'sometimes|string|max:255',
                'last_name' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|unique:users,email,' . $user->id,
                'password' => 'nullable|string|min:8',
                'role' => 'sometimes|string',
                'phone' => 'nullable|string',
                'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            $user->fill($request->except('profile_picture', 'password'));

            if ($request->filled('password')) {
                $user->password = bcrypt($request->password);
            }

            if ($request->hasFile('profile_picture')) {
                $file = $request->file('profile_picture');
                $filename = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads/profile_pictures'), $filename);
                $user->profile_picture = 'uploads/profile_pictures/' . $filename;
            }

            $user->save();
        });

        $user = User::findOrFail($id);
        return response()->json(['status' => 'success', 'user' => $user], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
    }


    public function listFarmers()
    {
        try {
            $farmers = User::where('role', 'farmer')
                ->where('is_active', true)
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get([
                    'id',
                    'first_name',
                    'middle_name',
                    'last_name',
                    'email',
                    'phone',
                    'address',
                    'barangay',
                    'municipality',
                    'province',
                    'birthdate',
                    'years_farming',
                    'profile_picture',
                    'is_active',
                    'created_at'
                ]);
                

            return response()->json([
                'status' => 'success',
                'total' => $farmers->count(),
                'farmers' => $farmers
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch farmers: ' . $e->getMessage()
            ], 500);
        }
    }
}
