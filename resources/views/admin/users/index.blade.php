@php
    $users = $users ?? collect();
    $userRows = method_exists($users, 'getCollection') ? $users->getCollection() : collect($users);
    $hasSearch = request()->filled('search');
    $currentUserId = auth()->id();
    $actor = auth()->user();
    $isSuperadminActor = $actor && method_exists($actor, 'isSuperadmin') && $actor->isSuperadmin();

    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $formatTanggal = function ($value) use ($bulanIndo) {
        if (! $value) {
            return '—';
        }
        try {
            $date = $value instanceof \Carbon\CarbonInterface ? $value : \Carbon\Carbon::parse($value);
        } catch (\Throwable $e) {
            return '—';
        }
        return $date->format('d') . ' ' . $bulanIndo[(int) $date->format('n')] . ' ' . $date->format('Y');
    };
@endphp

<x-admin-layout title="Kelola Pengguna">
    <x-page-header title="Kelola Pengguna"
        subtitle="Cari akun pengguna dan atur status aktif/nonaktif. Data latihan pribadi pengguna tidak ditampilkan di sini.">
    </x-page-header>

    <div class="space-y-5">
        {{-- PENCARIAN --}}
        <form method="GET" action="{{ route('admin.users.index') }}"
            x-data="{ loading: false }" x-on:submit="loading = true"
            class="bg-white rounded-card border border-slate-100 shadow-card p-4">
            <div class="flex flex-col sm:flex-row sm:items-end gap-3">
                <div class="flex-1 min-w-0">
                    <x-input name="search" label="Cari Pengguna" :value="request('search')"
                        placeholder="Nama atau email pengguna..." maxlength="100" />
                </div>
                <div class="flex items-center gap-2">
                    <x-submit-button variant="primary" size="md" loading-text="Mencari..." class="flex-1 sm:flex-none min-h-11">
                        <x-icon name="search" class="w-4 h-4" />
                        Cari
                    </x-submit-button>
                    @if ($hasSearch)
                        <x-button href="{{ route('admin.users.index') }}" variant="outline" size="md"
                            class="min-h-11" aria-label="Reset pencarian" title="Reset pencarian">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                        </x-button>
                    @endif
                </div>
            </div>
        </form>

        @if ($userRows->isEmpty())
            <x-empty-state icon="users"
                :title="$hasSearch ? 'Pengguna tidak ditemukan' : 'Belum ada pengguna'"
                text="{{ $hasSearch ? 'Tidak ada pengguna yang cocok dengan kata kunci tersebut. Coba nama atau email lain, atau reset pencarian.' : 'Pengguna yang mendaftar di BugarKu akan muncul di halaman ini.' }}">
                @if ($hasSearch)
                    <x-slot:actions>
                        <x-button href="{{ route('admin.users.index') }}" variant="outline" size="md">
                            <x-icon name="rotate-ccw" class="w-4 h-4" />
                            Reset Pencarian
                        </x-button>
                    </x-slot:actions>
                @endif
            </x-empty-state>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                <p>
                    Menampilkan <strong class="text-navy">{{ $userRows->count() }}</strong> pengguna{{ method_exists($users, 'total') && $users->total() ? ' dari total ' . $users->total() : '' }}.
                </p>
                @if ($hasSearch)
                    <a href="{{ route('admin.users.index') }}"
                        class="min-h-11 inline-flex items-center gap-1 font-semibold text-primary-dark hover:underline">
                        <x-icon name="rotate-ccw" class="w-3.5 h-3.5" />
                        Tampilkan semua
                    </a>
                @endif
            </div>

            <div class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[880px] text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-navy text-[11px] sm:text-xs">
                                <th scope="col" class="py-3.5 px-3 font-bold">Pengguna</th>
                                <th scope="col" class="py-3.5 px-3 font-bold">Email</th>
                                <th scope="col" class="py-3.5 px-3 font-bold">Peran</th>
                                <th scope="col" class="py-3.5 px-3 font-bold">Status Akun</th>
                                <th scope="col" class="py-3.5 px-3 font-bold">Terdaftar</th>
                                <th scope="col" class="py-3.5 px-3 font-bold text-right">Ubah Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-600">
                            @foreach ($userRows as $user)
                                @php
                                    $userId = $user->getKey() ?? $user->id ?? null;
                                    $userName = $user->name ?? 'Tanpa Nama';
                                    $roleRaw = strtolower((string) ($user->role ?? 'user'));
                                    $isAdminRole = in_array($roleRaw, ['admin', 'superadmin'], true);
                                    $roleLabel = $roleRaw === 'superadmin' ? 'Super Admin' : ($isAdminRole ? 'Admin' : 'Pengguna');
                                    $isActive = (bool) ($user->is_active ?? true);
                                    $isSelf = $currentUserId !== null && (int) $currentUserId === (int) $userId;
                                    $initial = strtoupper(mb_substr($userName, 0, 1));
                                    $canToggle = ! $isSelf && $roleRaw !== 'superadmin' && ($isSuperadminActor || ! $isAdminRole);
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors align-middle">
                                    <td class="py-3.5 px-3">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-9 h-9 rounded-full flex items-center justify-center font-headline font-bold text-xs text-white shrink-0 {{ $isAdminRole ? 'bg-navy' : 'bg-primary' }}"
                                                aria-hidden="true">{{ $initial }}</span>
                                            <div class="min-w-0">
                                                <p class="font-semibold text-navy truncate">{{ $userName }}</p>
                                                @if ($isSelf)
                                                    <p class="text-[11px] text-muted">Akun Anda</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <span class="text-slate-600 whitespace-nowrap">{{ $user->email ?? '—' }}</span>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <div class="flex flex-col items-start gap-1.5">
                                            <x-badge :tone="$isAdminRole ? 'navy' : 'gray'">
                                                @if ($isAdminRole)
                                                    <x-icon name="shield" class="w-3 h-3" />
                                                @endif
                                                {{ $roleLabel }}
                                            </x-badge>
                                            @if ($isSuperadminActor && ! $isSelf && $roleRaw !== 'superadmin')
                                                <form method="POST" action="{{ route('admin.users.role', $user) }}"
                                                    x-data="{ loading: false }" x-on:submit="loading = true"
                                                    class="flex items-center gap-1.5">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label for="role-{{ $userId }}" class="sr-only">Peran {{ $userName }}</label>
                                                    <select id="role-{{ $userId }}" name="role"
                                                        class="h-10 px-2.5 text-xs text-navy bg-white border border-slate-300 rounded-button focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none cursor-pointer">
                                                        <option value="user" @selected($roleRaw === 'user')>Pengguna</option>
                                                        <option value="admin" @selected($roleRaw === 'admin')>Admin</option>
                                                    </select>
                                                    <button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading ? 'true' : 'false'"
                                                        class="min-h-10 px-3 rounded-button border border-slate-300 text-xs font-semibold text-navy hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/60 disabled:opacity-60 disabled:cursor-not-allowed">
                                                        Simpan
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3">
                                        <x-badge :tone="$isActive ? 'green' : 'red'" dot>
                                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                        </x-badge>
                                    </td>
                                    <td class="py-3.5 px-3 whitespace-nowrap">{{ $formatTanggal($user->created_at ?? null) }}</td>
                                    <td class="py-3.5 px-3">
                                        <div class="flex justify-end">
                                            @if ($isSelf)
                                                <span class="inline-flex items-center gap-1.5 min-h-11 px-3 rounded-button bg-slate-50 border border-slate-200 text-xs font-semibold text-muted whitespace-nowrap">
                                                    <x-icon name="lock" class="w-3.5 h-3.5" />
                                                    Akun Anda
                                                </span>
                                            @elseif (! $canToggle)
                                                <span class="inline-flex items-center gap-1.5 min-h-11 px-3 rounded-button bg-slate-50 border border-slate-200 text-xs font-semibold text-muted whitespace-nowrap">
                                                    <x-icon name="lock" class="w-3.5 h-3.5" />
                                                    {{ $roleRaw === 'superadmin' ? 'Super Admin' : 'Khusus Super Admin' }}
                                                </span>
                                            @else
                                                <form method="POST" action="{{ route('admin.users.toggle', $user) }}"
                                                    x-data="{ loading: false }" x-on:submit="loading = true">
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-submit-button :variant="$isActive ? 'outline' : 'primary'" size="sm"
                                                        class="min-h-11"
                                                        :loading-text="$isActive ? 'Menonaktifkan...' : 'Mengaktifkan...'"
                                                        :aria-label="($isActive ? 'Nonaktifkan akun ' : 'Aktifkan akun ') . $userName">
                                                        <x-icon :name="$isActive ? 'eye-off' : 'eye'" class="w-4 h-4" />
                                                        {{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </x-submit-button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if (method_exists($users, 'links'))
                <div class="mt-6">{{ $users->links() }}</div>
            @endif

            <div class="rounded-card border border-primary/15 bg-primary/5 p-4 flex items-start gap-2.5 text-xs text-slate-700 leading-relaxed">
                <x-icon name="info" class="w-4 h-4 text-primary-dark shrink-0 mt-0.5" />
                <p>
                    Menonaktifkan akun akan mencegah pengguna masuk ke BugarKu tanpa menghapus data latihannya.
                    Kamu tidak dapat menonaktifkan akun Anda sendiri.
                    @if ($isSuperadminActor)
                        Sebagai Super Admin, kamu dapat mengubah peran pengguna antara Pengguna dan Admin serta menonaktifkan akun Admin. Akun Super Admin tidak dapat diubah.
                    @else
                        Hanya Super Admin yang dapat mengubah peran pengguna atau menonaktifkan akun Admin.
                    @endif
                </p>
            </div>
        @endif
    </div>
</x-admin-layout>
