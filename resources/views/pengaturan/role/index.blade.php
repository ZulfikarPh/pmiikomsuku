<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30 mb-1">
                    Otoritas Sistem &bull; Superadmin
                </span>
                <h2 class="font-extrabold text-lg sm:text-xl text-slate-900 dark:text-white leading-tight tracking-tight">
                    Pengaturan Role &amp; Permission
                </h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">
                    Kelola peran (role), hak akses (permission), dan penetapan role pengguna di lingkungan SISUKU.
                </p>
            </div>
        </div>
    </x-slot>

    @php
        $roles = $roles ?? collect();
        $permissions = $permissions ?? collect();
        $users = $users ?? collect();
    @endphp

    <div class="py-6 sm:py-8 bg-slate-100 dark:bg-[#09090b] min-h-screen text-slate-800 dark:text-zinc-100 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('sukses'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300 text-sm font-medium">
                    {{ session('sukses') }}
                </div>
            @endif

            @if (session('peringatan'))
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 dark:bg-amber-500/10 dark:border-amber-500/30 dark:text-amber-200 text-sm font-medium">
                    {{ session('peringatan') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-500/10 dark:border-rose-500/30 dark:text-rose-300 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- 4 Stat Cards Ber-Bar-Chart -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <x-humdash-stat-card
                    title="Total Role"
                    :value="number_format($roles->count())"
                    delta="Peran"
                    :positive="true"
                    caption="Role sistem terdaftar"
                    accent="blue"
                    :bars="[20, 25, 30, 35, 32, 42, 40, 48, 45, 52, 50, 55]"
                />

                <x-humdash-stat-card
                    title="Total Permission"
                    :value="number_format($permissions->count())"
                    delta="Akses"
                    :positive="true"
                    caption="Hak akses granular"
                    accent="emerald"
                    :bars="[25, 34, 40, 48, 45, 58, 55, 68, 64, 76, 72, 80]"
                />

                <x-humdash-stat-card
                    title="Pengguna Terdaftar"
                    :value="number_format(method_exists($users, 'total') ? $users->total() : $users->count())"
                    delta="Akun"
                    :positive="true"
                    caption="Akun pengguna sistem"
                    accent="cyan"
                    :bars="[30, 42, 48, 60, 56, 70, 66, 80, 76, 88, 84, 92]"
                />

                <x-humdash-stat-card
                    title="Level Otoritas"
                    value="RBAC"
                    delta="Aktif"
                    :positive="true"
                    caption="Role &amp; permission terjaga"
                    accent="amber"
                    :bars="[22, 30, 35, 42, 40, 50, 48, 58, 55, 65, 62, 70]"
                />
            </div>

            <!-- Form Tambah Role & Permission -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-[#111115] rounded-2xl p-6 border border-slate-200/90 dark:border-zinc-800/90 space-y-4 shadow-2xs dark:shadow-none">
                    <div class="border-b border-slate-200/80 dark:border-zinc-800/80 pb-3">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Buat Role Baru</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Tambahkan peran baru ke sistem.</p>
                    </div>

                    <form method="POST" action="{{ route('pengaturan.role.simpanRole') }}" class="flex flex-col sm:flex-row gap-3">
                        @csrf
                        <input type="text" name="name" required placeholder="Contoh: bendahara_komisariat" class="flex-1 rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        <button type="submit" class="bg-indigo-600 text-white text-xs font-bold px-5 py-2.5 rounded-xl hover:bg-indigo-500 transition shrink-0 cursor-pointer">
                            + Simpan Role
                        </button>
                    </form>
                </div>

                <div class="bg-white dark:bg-[#111115] rounded-2xl p-6 border border-slate-200/90 dark:border-zinc-800/90 space-y-4 shadow-2xs dark:shadow-none">
                    <div class="border-b border-slate-200/80 dark:border-zinc-800/80 pb-3">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Buat Permission Baru</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Tambahkan izin akses baru untuk dipetakan ke role.</p>
                    </div>

                    <form method="POST" action="{{ route('pengaturan.role.simpanPermission') }}" class="flex flex-col sm:flex-row gap-3">
                        @csrf
                        <input type="text" name="name" required placeholder="Contoh: kelola keuangan" class="flex-1 rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 placeholder-slate-400 dark:placeholder-zinc-500 text-sm focus:border-indigo-500 focus:ring-indigo-500/30">
                        <button type="submit" class="bg-amber-400 text-zinc-950 text-xs font-extrabold px-5 py-2.5 rounded-xl hover:bg-amber-300 transition shrink-0 cursor-pointer">
                            + Simpan Permission
                        </button>
                    </form>
                </div>
            </div>

            <!-- Matriks Permission per Role -->
            <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 overflow-hidden shadow-2xs dark:shadow-none">
                <div class="px-6 py-4 border-b border-slate-200/80 dark:border-zinc-800/80">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Hak Akses (Permission) per Role</h3>
                    <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Centang permission yang dimiliki masing-masing role lalu simpan.</p>
                </div>

                <div class="divide-y divide-slate-200/80 dark:divide-zinc-800/80">
                    @forelse ($roles as $role)
                        @php
                            $rolePermNames = $role->permissions?->pluck('name')->all() ?? [];
                            $isProtectedRole = in_array($role->name, ['superadmin'], true);
                        @endphp

                        <div class="p-6 space-y-4 hover:bg-slate-50/70 dark:hover:bg-[#14141a] transition">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="px-3 py-1 rounded-lg text-xs font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30">
                                        {{ $role->name }}
                                    </span>
                                    <span class="text-xs text-slate-500 dark:text-zinc-400">{{ count($rolePermNames) }} permission aktif</span>
                                </div>

                                @if (! $isProtectedRole)
                                    <form method="POST" action="{{ route('pengaturan.role.hapusRole', $role->id) }}" onsubmit="return confirm('Hapus role {{ $role->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30 text-xs font-bold px-3 py-1.5 rounded-xl hover:bg-rose-100 dark:hover:bg-rose-500/25 transition cursor-pointer">
                                            Hapus Role
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('pengaturan.role.perbaruiPermissionRole', $role->id) }}" class="space-y-4">
                                @csrf
                                @method('PUT')

                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2.5">
                                    @foreach ($permissions as $perm)
                                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-50 border border-slate-200 hover:border-slate-300 dark:bg-[#18181f] dark:border-zinc-800 dark:hover:border-zinc-700 text-xs text-slate-700 dark:text-zinc-200 cursor-pointer">
                                            <input
                                                type="checkbox"
                                                name="permissions[]"
                                                value="{{ $perm->name }}"
                                                @checked(in_array($perm->name, $rolePermNames, true))
                                                class="rounded bg-white dark:bg-[#111115] border-slate-300 dark:border-zinc-600 text-indigo-600 focus:ring-indigo-500/30"
                                            >
                                            <span class="truncate">{{ $perm->name }}</span>
                                        </label>
                                    @endforeach
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit" class="bg-indigo-600 text-white text-xs font-bold px-4 py-2 rounded-xl hover:bg-indigo-500 transition cursor-pointer">
                                        Simpan Permission Role
                                    </button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-500 dark:text-zinc-400 text-sm">
                            Belum ada data role terdaftar.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Penetapan Role Pengguna -->
            <div class="bg-white dark:bg-[#111115] rounded-2xl border border-slate-200/90 dark:border-zinc-800/90 overflow-hidden shadow-2xs dark:shadow-none">
                <div class="px-6 py-4 border-b border-slate-200/80 dark:border-zinc-800/80">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Penetapan Role Pengguna</h3>
                    <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Atur role akun pengguna secara langsung.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200/90 dark:divide-zinc-800/90 text-xs">
                        <thead class="bg-slate-50 dark:bg-[#16161d] text-slate-500 dark:text-zinc-400 font-bold uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3.5 text-left">Pengguna</th>
                                <th class="px-4 py-3.5 text-left">Role Saat Ini</th>
                                <th class="px-5 py-3.5 text-right">Ubah Role</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-zinc-800/70">
                            @forelse ($users as $u)
                                @php
                                    $currentRole = $u->roles?->first()?->name ?? '';
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-[#18181f]/70 transition">
                                    <td class="px-5 py-3.5 align-middle">
                                        <div class="font-bold text-sm text-slate-900 dark:text-white">{{ $u->name }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-zinc-400">{{ $u->email }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-middle">
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:border-indigo-500/30">
                                            {{ $currentRole !== '' ? $currentRole : 'Tanpa Role' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 align-middle text-right">
                                        <form method="POST" action="{{ route('pengaturan.role.tetapkanRoleUser', $u->id) }}" class="inline-flex items-center gap-2">
                                            @csrf
                                            @method('PUT')

                                            <select name="role" class="rounded-xl bg-slate-50 dark:bg-[#18181f] border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-zinc-100 text-xs py-1.5 focus:border-indigo-500 focus:ring-indigo-500/30">
                                                @foreach ($roles as $r)
                                                    <option value="{{ $r->name }}" @selected($currentRole === $r->name)>{{ $r->name }}</option>
                                                @endforeach
                                            </select>

                                            <button type="submit" class="bg-amber-400 text-zinc-950 text-xs font-extrabold px-3.5 py-1.5 rounded-xl hover:bg-amber-300 transition cursor-pointer">
                                                Tetapkan
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-8 text-center text-slate-500 dark:text-zinc-400 text-sm">
                                        Belum ada data pengguna.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if (method_exists($users, 'links'))
                <div>
                    {{ $users->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
