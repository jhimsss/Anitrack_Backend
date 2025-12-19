<?php

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;


class LoginHistoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = LoginHistory::query()
            ->where('user_id', auth()->id())
            ->latest('login_at');

        $perPage = $request->input('limit', 20);
        $history = $query->paginate($perPage);

        return response()->json($history);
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
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $history = LoginHistory::with('user')->findOrFail($id);
        
        if (auth()->user()->role !== 'admin' && $history->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json($history);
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
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
    }
}
