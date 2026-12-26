<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $staffMembers = User::where('role', 'staff')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($q) => $q->where('is_active', $status === 'active'))
            ->withCount('transactions')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('owner.staff.index', [
            'staffMembers' => $staffMembers,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'regex:/^[\p{L}\s]+$/u'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'password' => ['required', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama staff wajib diisi.',
            'name.regex' => 'Nama staff hanya boleh berisi huruf dan spasi (tanpa angka atau simbol).',
            'email.required' => 'Email staff wajib diisi.',
            'email.unique' => 'Email sudah terdaftar di sistem.',
            'phone.regex' => 'Nomor telepon harus diawali dengan 08 atau 62 dan hanya berisi angka (9–15 digit).',
            'password.required' => 'Password wajib diisi untuk akun baru.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => 'staff',
            'is_active' => $request->boolean('is_active', true),
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('owner.staff.index')
            ->with('success', 'Akun staff baru berhasil dibuat.');
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        abort_unless($staff->role === 'staff', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'regex:/^[\p{L}\s]+$/u'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($staff->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^(08|62)[0-9]{7,13}$/'],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama staff wajib diisi.',
            'name.regex' => 'Nama staff hanya boleh berisi huruf dan spasi (tanpa angka atau simbol).',
            'email.required' => 'Email staff wajib diisi.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'phone.regex' => 'Nomor telepon harus diawali dengan 08 atau 62 dan hanya berisi angka (9–15 digit).',
            'password.min' => 'Password baru minimal 6 karakter.',
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $staff->update($data);

        return redirect()->route('owner.staff.index')
            ->with('success', "Data akun {$staff->name} berhasil diperbarui.");
    }

    public function destroy(User $staff): RedirectResponse
    {
        abort_unless($staff->role === 'staff', 404);

        $name = $staff->name;
        $staff->delete();

        return redirect()->route('owner.staff.index')
            ->with('success', "Akun staff {$name} berhasil dihapus.");
    }
}
