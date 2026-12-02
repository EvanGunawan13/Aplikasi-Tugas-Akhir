<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $role = $request->input('role');

        $query = User::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role) {
            $query->where('role', $role);
        }

        $users = $query->orderBy('name')->paginate(10)->withQueryString();

        return view('users.index', compact('users', 'search', 'role'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', Password::defaults()],
            'role' => 'required|in:pemilik,admin,petugas_gudang,kasir',
            'is_active' => 'boolean',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::record('create', 'user', "Menambahkan akun {$user->name} ({$user->role})");

        return redirect()->route('users.index')->with('success', "Akun {$user->name} berhasil dibuat.");
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:50|unique:users,username,' . $user->id,
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => ['nullable', Password::defaults()],
            'role' => 'required|in:pemilik,admin,petugas_gudang,kasir',
            'is_active' => 'boolean',
        ]);

        // Pemilik tidak boleh menonaktifkan dirinya sendiri
        if ($user->id === auth()->id() && !$request->boolean('is_active')) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        // Pemilik satu-satunya tidak boleh mengubah rolenya sendiri
        if ($user->role === 'pemilik' && $validated['role'] !== 'pemilik' && User::where('role', 'pemilik')->count() <= 1) {
            return back()->with('error', 'Role tidak dapat diubah karena sistem harus memiliki minimal satu Pemilik.');
        }

        $updateData = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active', true),
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);
        ActivityLog::record('update', 'user', "Memperbarui akun {$user->username}");

        return redirect()->route('users.index')->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user)
    {
        // Pemilik tidak boleh menghapus akunnya sendiri
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        // Cek apakah user sudah memiliki riwayat transaksi agar riwayat tidak ikut terhapus
        $hasTransactions = \App\Models\Sale::where('cashier_id', $user->id)->exists()
            || \App\Models\Purchase::where('created_by', $user->id)->exists()
            || \App\Models\PartnerOutput::where('created_by', $user->id)->exists()
            || \App\Models\StockAdjustment::where('created_by', $user->id)->exists();

        if ($hasTransactions) {
            return back()->with('error', 'Akun tidak dapat dihapus karena sudah memiliki riwayat transaksi. Silakan nonaktifkan akun saja.');
        }

        $name = $user->name;
        $user->delete();
        ActivityLog::record('delete', 'user', "Menghapus akun {$name}");

        return redirect()->route('users.index')->with('success', "Akun {$name} berhasil dihapus.");
    }
}
