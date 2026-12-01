<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('is_approved', 'asc')
                     ->orderBy('created_at', 'desc')
                     ->paginate(10);

        return view('users.index', compact('users'));
    }

    /**
     * Menampilkan form edit user.
     */
    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    /**
     * Update data user (Bisa untuk Approve ATAU Edit Profil).
     */
    public function update(Request $request, User $user)
    {
        if ($request->has('approve_action')) {
            $user->update(['is_approved' => true]);
            return redirect()->back()->with('success', 'Akun ' . $user->name . ' berhasil disetujui!');
        }

        if ($user->isDemoAccount()) {
            return redirect()->route('users.index')
                ->with('error', 'Akun demo (' . $user->email . ') dikunci dan tidak dapat diubah.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->route('users.index')
            ->with('success', 'Data pengguna berhasil diperbarui!');
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:admin,manager,staff,supplier',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'is_approved' => true, 
        ]);

        return redirect()->route('users.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan!');
    }

    public function destroy(User $user)
    {
        if ($user->id == Auth::id()) {
            return redirect()->back()->with('error', 'Anda tidak bisa menghapus akun sendiri!');
        }

        if ($user->isDemoAccount()) {
            return redirect()->back()->with('error', 'Akun demo (' . $user->email . ') dikunci dan tidak dapat dihapus.');
        }

        $hasRestocks = \App\Models\Restock::where('user_id', $user->id)
            ->orWhere('supplier_id', $user->id)
            ->exists();

        if ($hasRestocks) {
            return redirect()->back()->with('error', 'Gagal hapus! Pengguna ini masih terkait dengan data Restock Order.');
        }

        $user->delete();

        return redirect()->back()->with('success', 'Akun berhasil dihapus/ditolak.');
    }
}