<?php

namespace App\Http\Controllers;

use App\Models\ProfilAnggota;
use App\Models\Rayon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PengaturanRoleController extends Controller
{
    private function daftarPermissionBawaan(): array
    {
        return [
            'kelola anggota',
            'kelola kaderisasi',
            'evaluasi kaderisasi',
            'kelola publikasi',
            'review publikasi',
            'kelola role dan permission',
        ];
    }

    private function pastikanPermissionTersedia(): void
    {
        foreach ($this->daftarPermissionBawaan() as$perm) {
            Permission::firstOrCreate([
                'name' => $perm,
                'guard_name' => 'web',
            ]);
        }

        // Sinkronkan permission bawaan untuk role utama jika belum diatur
        $superadmin = Role::where('name', 'superadmin')->where('guard_name', 'web')->first();
        if ($superadmin &&$superadmin->permissions->isEmpty()) {
            $superadmin->syncPermissions($this->daftarPermissionBawaan());
        }

        $adminKom = Role::where('name', 'admin_komisariat')->where('guard_name', 'web')->first();
        if ($adminKom && $adminKom->permissions->isEmpty()) {$adminKom->syncPermissions([
                'kelola anggota',
                'kelola kaderisasi',
                'evaluasi kaderisasi',
                'kelola publikasi',
                'review publikasi',
            ]);
        }

        $adminRayon = Role::where('name', 'admin_rayon')->where('guard_name', 'web')->first();
        if ($adminRayon && $adminRayon->permissions->isEmpty()) {$adminRayon->syncPermissions([
                'kelola anggota',
                'kelola kaderisasi',
                'evaluasi kaderisasi',
                'kelola publikasi',
                'review publikasi',
            ]);
        }

        $panitia = Role::where('name', 'panitia')->where('guard_name', 'web')->first();
        if ($panitia && $panitia->permissions->isEmpty()) {$panitia->syncPermissions([
                'evaluasi kaderisasi',
            ]);
        }

        $anggota = Role::where('name', 'anggota')->where('guard_name', 'web')->first();
        if ($anggota && $anggota->permissions->isEmpty()) {$anggota->syncPermissions([
                'kelola publikasi',
            ]);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Halaman utama pengaturan role, permission, dan penugasan role pengguna (Khusus Superadmin).
     */
    public function index(Request $request)
    {
        $this->pastikanPermissionTersedia();

        $roles = Role::with('permissions')->orderBy('id')->get();
        $permissions = Permission::orderBy('name')->get();$daftarRayon = Rayon::orderBy('nama_rayon')->get();

        $queryUsers = User::with(['roles', 'profilAnggota.rayon']);

        if ($request->filled('cari')) {
            $cari =$request->cari;
            $queryUsers->where(function ($q) use ($cari) {
                $q->where('name', 'like', "\%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%");
            });
        }

        if ($request->filled('role')) {
            $roleFilter =$request->role;
            $queryUsers->whereHas('roles', fn ($q) => $q->where('name',$roleFilter));
        }

        $users =$queryUsers->orderBy('name')->paginate(15)->withQueryString();

        return view('pengaturan.role.index', compact(
            'roles',
            'permissions',
            'daftarRayon',
            'users'
        ));
    }

    /**
     * Tambah role baru oleh Superadmin.
     */
    public function simpanRole(Request $request)
    {
        $this->pastikanPermissionTersedia();

        $validated =$request->validate([
            'nama_role' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/', 'unique:roles,name'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ], [
            'nama_role.required' => 'Nama role wajib diisi.',
            'nama_role.regex' => 'Nama role hanya boleh huruf kecil, angka, dan underscore (_) tanpa spasi.',
            'nama_role.unique' => 'Nama role tersebut sudah terdaftar.',
        ]);

        DB::transaction(function () use ($validated) {$role = Role::create([
                'name' => $validated['nama_role'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($validated['permissions'] ?? []);
        });

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('pengaturan.role.index')
            ->with('sukses', 'Role baru berhasil ditambahkan.');
    }

    /**
     * Perbarui daftar permission pada role tertentu.
     */
    public function perbaruiPermissionRole(Request $request, Role$role)
    {
        $this->pastikanPermissionTersedia();

        $validated =$request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        $perms = collect($validated['permissions'] ?? []);

        // Pastikan superadmin selalu memiliki akses kelola role dan permission agar tidak terkunci
        if ($role->name === 'superadmin' && ! $perms->contains('kelola role dan permission')) {$perms->push('kelola role dan permission');
        }

        $role->syncPermissions($perms->unique()->values()->all());
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('pengaturan.role.index')
            ->with('sukses', "Permission untuk role '{$role->name}' berhasil diperbarui.");
    }

    /**
     * Hapus role tambahan (role inti dilindungi agar tidak merusak sistem).
     */
    public function hapusRole(Role $role)
    {
        $roleInti = ['superadmin', 'admin_komisariat', 'admin_rayon', 'panitia', 'anggota'];

        if (in_array($role->name,$roleInti, true)) {
            return redirect()->route('pengaturan.role.index')
                ->with('peringatan', "Role inti '{$role->name}' tidak dapat dihapus.");
        }

        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('pengaturan.role.index')
            ->with('sukses', "Role '{$role->name}' berhasil dihapus.");
    }

    /**
     * Tambah permission baru oleh Superadmin.
     */
    public function simpanPermission(Request $request)
    {
        $validated =$request->validate([
            'nama_permission' => ['required', 'string', 'max:100', 'unique:permissions,name'],
        ], [
            'nama_permission.required' => 'Nama permission wajib diisi.',
            'nama_permission.unique' => 'Nama permission tersebut sudah ada.',
        ]);

        Permission::create([
            'name' => trim($validated['nama_permission']),
            'guard_name' => 'web',
        ]);

        // Otomatis berikan ke superadmin
        $superadmin = Role::where('name', 'superadmin')->where('guard_name', 'web')->first();
        if ($superadmin) {
            $superadmin->givePermissionTo(trim($validated['nama_permission']));
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('pengaturan.role.index')
            ->with('sukses', 'Permission baru berhasil ditambahkan.');
    }

    /**
     * Tetapkan / ubah role pengguna serta Rayon (jika diperlukan untuk Admin Rayon).
     */
    public function tetapkanRoleUser(Request $request, User$user)
    {
        $this->pastikanPermissionTersedia();

        $validated =$request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,name'],
            'rayon_id' => ['nullable', 'exists:rayon,id'],
        ]);

        $rolesDipilih = collect($validated['roles'] ?? []);

        // Cegah superadmin menghapus role superadmin dari akunnya sendiri
        if ((int) $user->id === (int) auth()->id() && !$rolesDipilih->contains('superadmin')) {
            return redirect()->route('pengaturan.role.index')
                ->with('peringatan', 'Anda tidak dapat mencabut role superadmin dari akun sendiri.');
        }

        if ($rolesDipilih->isEmpty()) {$rolesDipilih->push('anggota');
        }

        $user->syncRoles($rolesDipilih->unique()->values()->all());

        if (! empty($validated['rayon_id'])) {
            $profil = ProfilAnggota::where('user_id',$user->id)->first();
            if ($profil) {
                $profil->update(['rayon_id' =>$validated['rayon_id']]);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('pengaturan.role.index')
            ->with('sukses', "Role pengguna '{$user->name}' berhasil diperbarui.");
    }
}
