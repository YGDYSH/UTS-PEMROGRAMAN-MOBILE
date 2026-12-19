@php
    $totalUsers = (int) ($totalUsers ?? 0);
    $activeUsers = (int) ($activeUsers ?? 0);
    $totalExercises = (int) ($totalExercises ?? 0);
    $totalPlans = (int) ($totalPlans ?? 0);
    $registrationChartLabels = is_array($registrationChartLabels ?? null) ? array_values($registrationChartLabels) : [];
    $registrationChartData = is_array($registrationChartData ?? null) ? array_values($registrationChartData) : [];
    $latestUsers = $latestUsers ?? collect();

    $inactiveUsers = max(0, $totalUsers - $activeUsers);
    $activePercent = $totalUsers > 0 ? (int) round(($activeUsers / $totalUsers) * 100) : 0;
    $hasChartData = count($registrationChartLabels) > 0 && count($registrationChartLabels) === count($registrationChartData);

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

    $adminChartConfig = [
        'registrations' => [
            'labels' => $registrationChartLabels,
            'data' => array_map('intval', $registrationChartData),
        ],
    ];
@endphp

<x-admin-layout title="Dashboard Admin">
    <x-page-header title="Dashboard Admin"
        subtitle="Pantau pertumbuhan pengguna dan kelola master data BugarKu dari satu tempat.">
        <x-slot:actions>
            <x-button href="{{ route('admin.exercises.index') }}" variant="outline" size="md">
                <x-icon name="dumbbell" class="w-4 h-4" />
                Kelola Gerakan
            </x-button>
            <x-button href="{{ route('admin.users.index') }}" variant="primary" size="md">
                <x-icon name="users" class="w-4 h-4" />
                Kelola Pengguna
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-5">
        {{-- STAT CARDS --}}
        <section aria-label="Statistik utama" class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
            <x-stat-card label="Total Pengguna" :value="number_format($totalUsers, 0, ',', '.')" tone="primary"
                :trend="$activeUsers . ' pengguna aktif'">
                <x-slot:icon><x-icon name="users" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>

            <x-stat-card label="Pengguna Aktif" :value="number_format($activeUsers, 0, ',', '.')" tone="success"
                :trend="$activePercent . '% dari total pengguna'">
                <x-slot:icon><x-icon name="user" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>

            <x-stat-card label="Total Gerakan" :value="number_format($totalExercises, 0, ',', '.')" tone="accent"
                trend="Pustaka gerakan">
                <x-slot:icon><x-icon name="dumbbell" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>

            <x-stat-card label="Total Program" :value="number_format($totalPlans, 0, ',', '.')" tone="navy"
                trend="Dibuat pengguna">
                <x-slot:icon><x-icon name="list" class="w-5 h-5" /></x-slot:icon>
            </x-stat-card>
        </section>

        {{-- GRAFIK PENDAFTARAN 8 MINGGU --}}
        <section class="bg-white rounded-card border border-slate-100 shadow-card p-5 sm:p-6"
            aria-labelledby="admin-chart-title">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
                <div>
                    <h2 id="admin-chart-title" class="font-headline text-base sm:text-lg font-bold text-navy">Pendaftaran Pengguna Baru</h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-muted">Jumlah pendaftar per minggu selama 8 minggu terakhir.</p>
                </div>
                <x-badge tone="green">
                    <x-icon name="bar-chart" class="w-3 h-3" />
                    8 minggu
                </x-badge>
            </div>

            @if ($hasChartData)
                <div class="relative h-64 sm:h-72 w-full">
                    <canvas id="admin-registration-chart" role="img"
                        aria-label="Grafik garis jumlah pendaftaran pengguna baru selama 8 minggu terakhir"></canvas>
                </div>
                <script type="application/json" id="admin-charts-config">{!! json_encode($adminChartConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
                <p class="mt-3 text-[11px] text-muted">
                    Total pendaftar 8 minggu terakhir:
                    <strong class="text-navy">{{ number_format(array_sum(array_map('intval', $registrationChartData)), 0, ',', '.') }}</strong> pengguna.
                </p>
            @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 px-5 py-10 text-center" data-chart-empty>
                    <span class="w-12 h-12 mx-auto rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                        <x-icon name="bar-chart" class="w-6 h-6" />
                    </span>
                    <p class="mt-3 font-headline font-bold text-navy text-sm">Belum ada data pendaftaran</p>
                    <p class="mt-1 text-xs text-muted max-w-xs mx-auto">Grafik akan muncul setelah ada pengguna baru yang mendaftar.</p>
                </div>
            @endif
        </section>

        {{-- PENGGUNA TERBARU --}}
        <section class="bg-white rounded-card border border-slate-100 shadow-card overflow-hidden"
            aria-labelledby="admin-latest-users-title">
            <div class="p-5 sm:p-6 pb-4 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="admin-latest-users-title" class="font-headline text-base sm:text-lg font-bold text-navy">Pengguna Terbaru</h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-muted">Lima akun yang paling baru mendaftar.</p>
                </div>
                <a href="{{ route('admin.users.index') }}"
                    class="inline-flex items-center gap-1.5 min-h-11 px-2 rounded-lg text-xs sm:text-sm font-bold text-primary-dark hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50">
                    Lihat Semua
                    <x-icon name="arrow-right" class="w-4 h-4" />
                </a>
            </div>

            @if ($latestUsers->isEmpty())
                <div class="px-5 sm:px-6 pb-6">
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 px-5 py-8 text-center">
                        <span class="w-12 h-12 mx-auto rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                            <x-icon name="users" class="w-6 h-6" />
                        </span>
                        <p class="mt-3 font-headline font-bold text-navy text-sm">Belum ada pengguna terdaftar</p>
                        <p class="mt-1 text-xs text-muted max-w-xs mx-auto">Pengguna baru akan muncul di sini setelah mereka mendaftar.</p>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto border-t border-slate-100">
                    <table class="w-full min-w-[640px] text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-navy text-[11px] sm:text-xs">
                                <th scope="col" class="py-3 px-4 sm:px-6 font-bold">Nama</th>
                                <th scope="col" class="py-3 px-4 font-bold">Email</th>
                                <th scope="col" class="py-3 px-4 font-bold">Peran</th>
                                <th scope="col" class="py-3 px-4 font-bold">Status</th>
                                <th scope="col" class="py-3 px-4 sm:px-6 font-bold">Terdaftar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-600">
                            @foreach ($latestUsers as $latestUser)
                                @php
                                    $roleRaw = strtolower((string) ($latestUser->role ?? 'user'));
                                    $isAdminRole = in_array($roleRaw, ['admin', 'superadmin'], true);
                                    $roleLabel = $roleRaw === 'superadmin' ? 'Super Admin' : ($isAdminRole ? 'Admin' : 'Pengguna');
                                    $userActive = (bool) ($latestUser->is_active ?? true);
                                    $initial = strtoupper(mb_substr((string) ($latestUser->name ?? '?'), 0, 1));
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors align-middle">
                                    <td class="py-3 px-4 sm:px-6">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-8 h-8 rounded-full flex items-center justify-center font-headline font-bold text-xs text-white shrink-0 {{ $isAdminRole ? 'bg-navy' : 'bg-primary' }}"
                                                aria-hidden="true">{{ $initial }}</span>
                                            <span class="font-semibold text-navy truncate">{{ $latestUser->name ?? 'Tanpa Nama' }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">{{ $latestUser->email ?? '—' }}</td>
                                    <td class="py-3 px-4">
                                        <x-badge :tone="$isAdminRole ? 'navy' : 'gray'">{{ $roleLabel }}</x-badge>
                                    </td>
                                    <td class="py-3 px-4">
                                        <x-badge :tone="$userActive ? 'green' : 'yellow'" dot>{{ $userActive ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                    </td>
                                    <td class="py-3 px-4 sm:px-6 whitespace-nowrap">{{ $formatTanggal($latestUser->created_at ?? null) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($inactiveUsers > 0)
            <p class="text-xs text-muted">
                Ada <strong class="text-navy">{{ $inactiveUsers }}</strong> pengguna nonaktif. Kamu bisa mengaktifkannya kembali dari halaman
                <a href="{{ route('admin.users.index') }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark hover:underline">Kelola Pengguna</a>.
            </p>
        @endif
    </div>
</x-admin-layout>
