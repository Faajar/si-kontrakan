<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(Role::class)],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $users = User::with('penyewa')
            ->when($filter['q'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('no_whatsapp', 'like', "%{$search}%");
                });
            })
            ->when($filter['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when(($filter['status'] ?? null) === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when(($filter['status'] ?? null) === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 WHEN 'petugas' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $ringkasanPeran = User::query()
            ->selectRaw('role, count(*) as jumlah')
            ->groupBy('role')
            ->pluck('jumlah', 'role');

        return view('admin.users.index', [
            'users' => $users,
            'filter' => $filter,
            'ringkasanPeran' => $ringkasanPeran,
            'jumlahNonaktif' => User::where('is_active', false)->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.form', [
            'targetUser' => new User(['role' => Role::Penyewa, 'is_active' => true]),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated) {
            $user = new User([
                'name' => $validated['name'],
                'username' => $validated['username'] ?? null,
                'email' => $validated['email'],
                'no_whatsapp' => $validated['no_whatsapp'] ?? null,
                'password' => $validated['password'],
            ]);
            $user->forceFill([
                'role' => $validated['role'],
                'is_active' => (bool) $validated['is_active'],
                'email_verified_at' => now(),
            ])->save();

            if ($user->isPenyewa() && $user->no_whatsapp) {
                $user->penyewa()->create([
                    'nama' => $user->name,
                    'no_whatsapp' => $user->no_whatsapp,
                ]);
            }

            return $user;
        });

        ActivityLog::catat('tambah_pengguna', 'Kelola Pengguna', "Menambahkan akun {$user->name} ({$user->role->label()}).");

        return redirect()->route('admin.users.index')->with('success', "Akun pengguna {$user->name} berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', [
            'targetUser' => $user,
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validated();

        if ($request->user()->is($user)) {
            if ($validated['role'] !== Role::Admin->value) {
                return back()->withInput()->withErrors(['role' => 'Anda tidak dapat menurunkan peran akun Anda sendiri.']);
            }
            if (! (bool) $validated['is_active']) {
                return back()->withInput()->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
            }
        }

        DB::transaction(function () use ($user, $validated) {
            $payload = [
                'name' => $validated['name'],
                'username' => $validated['username'] ?? null,
                'email' => $validated['email'],
                'no_whatsapp' => $validated['no_whatsapp'] ?? null,
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = $validated['password'];
            }

            $user->fill($payload);
            $user->forceFill([
                'role' => $validated['role'],
                'is_active' => (bool) $validated['is_active'],
            ])->save();

            if (! $user->is_active) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            if ($user->isPenyewa() && ! $user->penyewa && $user->no_whatsapp) {
                $user->penyewa()->create([
                    'nama' => $user->name,
                    'no_whatsapp' => $user->no_whatsapp,
                ]);
            } elseif ($user->penyewa) {
                $user->penyewa->update([
                    'nama' => $user->name,
                    'no_whatsapp' => $user->no_whatsapp ?: $user->penyewa->no_whatsapp,
                ]);
            }
        });

        ActivityLog::catat('ubah_pengguna', 'Kelola Pengguna', "Memperbarui akun {$user->name} (peran: {$user->role->label()}, aktif: ".($user->is_active ? 'Ya' : 'Tidak').').');

        return redirect()->route('admin.users.index')->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan.');
        }

        Gate::authorize('toggleActive', $user);

        $statusBaru = ! $user->is_active;
        $user->forceFill(['is_active' => $statusBaru])->save();

        if (! $statusBaru) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $labelStatus = $statusBaru ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLog::catat('status_pengguna', 'Kelola Pengguna', "Akun {$user->name} ({$user->email}) {$labelStatus}.");

        return redirect()->route('admin.users.index')->with('success', "Akun {$user->name} berhasil {$labelStatus}.");
    }
}
