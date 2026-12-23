<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * Display a listing of users with search.
     */
    public function index(Request $request): View
    {
        $query = User::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        $viewName = view()->exists('admin.users.index') ? 'admin.users.index' : 'dashboard';
        return view($viewName, compact('users'));
    }

    /**
     * Toggle user active/inactive status (PATCH).
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        // Admin tidak bisa menonaktifkan dirinya sendiri
        if ($user->id === $actor->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        // Akun superadmin tidak dapat dinonaktifkan dari panel
        if ($user->isSuperadmin()) {
            return back()->with('error', 'Akun Super Admin tidak dapat dinonaktifkan.');
        }

        // Hanya superadmin yang boleh mengubah status akun admin lain
        if ($user->isAdmin() && ! $actor->isSuperadmin()) {
            return back()->with('error', 'Hanya Super Admin yang dapat mengubah status akun Admin.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Akun \"{$user->name}\" berhasil {$status}.");
    }

    /**
     * Change a user's role (superadmin only).
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if (! $actor->isSuperadmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengubah peran pengguna.');
        }

        if ($user->id === $actor->id) {
            return back()->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
        }

        if ($user->isSuperadmin()) {
            return back()->with('error', 'Peran Super Admin tidak dapat diubah.');
        }

        $role = (string) $request->input('role', '');

        if (! in_array($role, ['user', 'admin'], true)) {
            return back()->with('error', 'Peran tidak valid. Pilih Pengguna atau Admin.');
        }

        if (strtolower($user->role ?? 'user') === $role) {
            return back()->with('success', "Peran \"{$user->name}\" tidak berubah.");
        }

        $user->update(['role' => $role]);

        $label = $role === 'admin' ? 'Admin' : 'Pengguna';

        return back()->with('success', "Peran \"{$user->name}\" berhasil diubah menjadi {$label}.");
    }
}
