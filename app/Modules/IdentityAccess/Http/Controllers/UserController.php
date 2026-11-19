<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Models\User;
use App\Modules\IdentityAccess\Services\UserManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController
{
    public function __construct(private UserManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $actor = $request->user();
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $users = User::query()
            ->with(['roles', 'primaryRole'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $manageableIds = $users->getCollection()
            ->filter(fn (User $u) => $this->manager->canManage($actor, $u))
            ->pluck('id')
            ->all();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'status' => $status,
            'manageableIds' => $manageableIds,
        ]);
    }

    public function create(Request $request): View
    {
        return view('users.create', [
            'roles' => $this->manager->assignableRoles($request->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'regex:/^[a-z0-9._]{3,50}$/', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]{6,30}$/'],
            'password' => ['required', 'string', Password::min(10)->letters()->numbers()],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer'],
            'primary_role_id' => ['required', 'integer'],
        ], $this->messages());

        $user = $this->manager->create($request->user(), $data);

        return redirect()->route('users.index')
            ->with('success', "Akun {$user->username} berhasil dibuat. Sampaikan password sementara kepada pemiliknya.");
    }

    public function edit(Request $request, User $user): View
    {
        abort_unless($this->manager->canManage($request->user(), $user), 403);

        return view('users.edit', [
            'target' => $user->load('roles'),
            'roles' => $this->manager->assignableRoles($request->user()),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($this->manager->canManage($request->user(), $user), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]{6,30}$/'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer'],
            'primary_role_id' => ['required', 'integer'],
        ], $this->messages());

        $this->manager->update($request->user(), $user->load('roles'), $data);

        return redirect()->route('users.index')
            ->with('success', "Data akun {$user->username} berhasil diperbarui.");
    }

    public function status(Request $request, User $user): RedirectResponse
    {
        abort_unless($this->manager->canManage($request->user(), $user), 403);

        $data = $request->validate([
            'status' => ['required', 'in:active,inactive'],
            'reason' => [Rule::requiredIf($request->input('status') === 'inactive'), 'nullable', 'string', 'max:500'],
        ], $this->messages());

        $this->manager->setStatus($request->user(), $user->load('roles'), $data['status'], $data['reason'] ?? null);

        return redirect()->route('users.index')->with(
            'success',
            $data['status'] === 'inactive'
                ? "Akun {$user->username} dinonaktifkan dan semua sesinya diakhiri."
                : "Akun {$user->username} diaktifkan kembali."
        );
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.regex' => 'Username hanya boleh huruf kecil, angka, titik, dan garis bawah (3–50 karakter).',
            'username.unique' => 'Username sudah dipakai.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai.',
            'phone.regex' => 'Nomor telepon hanya boleh angka, spasi, tanda + dan -.',
            'password.required' => 'Password sementara wajib diisi.',
            'roles.required' => 'Pilih minimal satu role.',
            'roles.min' => 'Pilih minimal satu role.',
            'primary_role_id.required' => 'Pilih role utama.',
            'reason.required' => 'Alasan wajib diisi untuk menonaktifkan akun.',
        ];
    }
}
