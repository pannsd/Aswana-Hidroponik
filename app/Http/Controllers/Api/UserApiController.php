<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserApiController extends Controller
{
    
    public function index(): JsonResponse
    {
        $users = User::select('id', 'name', 'role', 'created_at')->latest()->get();

        return response()->json([
            'status' => 'success',
            'total' => $users->count(),
            'data' => $users,
        ]);
    }

    
    public function show(int $id): JsonResponse
    {
        $user = User::select('id', 'name', 'role', 'created_at')->find($id);

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data user tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $user,
        ]);
    }

    
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:users,name'],
            'role' => ['required', 'in:owner,pekerja'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'User baru berhasil ditambahkan.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
        ], 201);
    }

    
    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data user tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->ignore($user->id)],
            'role' => ['required', 'in:owner,pekerja'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== $user->role) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak dapat mengubah peran akun sendiri.',
            ], 422);
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Data user berhasil diperbarui.',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
            ],
        ]);
    }

    //  (Khusus Owner)
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = User::find($id);

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data user tidak ditemukan.',
            ], 404);
        }

        if ($user->id === $request->user()->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak dapat menghapus akun yang sedang login.',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Akun user berhasil dihapus.',
        ]);
    }
}