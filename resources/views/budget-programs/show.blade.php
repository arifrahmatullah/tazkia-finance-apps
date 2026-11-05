<x-layouts.app title="Rincian Program Kerja">

@php
    // $sisa/$terpakaiAlokasi di sini dihitung dari SEMUA program di alokasi (departemen) yang
    // sama -- dikirim controller -- supaya konsisten dengan ringkasan di daftar Program Kerja.
    // $totalUsed tetap total program INI saja (buat kolom "Total Program").
    $pagu       = (float) $budgetProgram->budgetAllocation->amount;
    $totalUsed  = (float) $budgetProgram->total_amount;
    $sisa       = $sisaAlokasi;
    $paguPct    = $pagu > 0 ? min(100, round($terpakaiAlokasi / $pagu * 100)) : 0;
    $overBudget = $pagu > 0 && $terpakaiAlokasi > $pagu;
    $freq       = max(1, (int) $budgetProgram->frequency);
    $schedules  = $budgetProgram->schedules;
    $filledCount = $schedules->whereNotNull('estimated_date')->count();

    // Breakdown nominal per rincian KHUSUS tiap termin (override-aware) -- dipakai modal Edit
    // Termin supaya Keuangan bisa geser nominal antar termin per rincian, bukan cuma lump total.
    $hasMultipleDetails = $budgetProgram->details->count() > 1;
    $scheduleDetailsMap = $schedules->mapWithKeys(function ($sch) use ($budgetProgram) {
        return [$sch->id => $budgetProgram->details->map(fn($d) => [
            'id'          => $d->id,
            'description' => $d->description,
            'unit_price'  => $sch->effectiveUnitPriceFor($d),
        ])->values()];
    });

    // Data termin buat modal "Pindahkan Saldo Antar Termin" -- nominal & terpakai per termin,
    // supaya JS bisa hitung sisa yang boleh dipindah tanpa round-trip ke server tiap ganti pilihan.
    $nominalPerTerminForTransfer = $freq > 0 ? $totalUsed / $freq : 0;
    $schedulesForTransfer = $schedules->map(fn($sch) => [
        'id'     => $sch->id,
        'termin' => $sch->termin,
        'label'  => $sch->monthLabel() ?? "Termin {$sch->termin}",
        'amount' => (float) ($sch->amount ?? $nominalPerTerminForTransfer),
        'used'   => (float) $sch->fundRequests->filter(fn($fr) => !$fr->isVoid())->sum('amount'),
    ])->values();
@endphp

<div class="flex items-center justify-between mb-5">
    <div>
        <a href="{{ route('budget-programs.index') }}" class="inline-flex items-center gap-1.5 text-xs text-slate-400 hover:text-orange-500 no-underline transition-colors mb-1">
            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
            Program Kerja
        </a>
        <h2 class="text-lg font-bold text-slate-900 m-0">{{ $budgetProgram->name }}</h2>
        <p class="text-xs text-slate-400 m-0">
            {{ $budgetProgram->budgetAllocation->department->name }}
            <span class="mx-1 text-slate-300">·</span>
            {{ $budgetProgram->budgetAllocation->budgetPeriod->name }}
            <span class="mx-1 text-slate-300">·</span>
            <span class="font-semibold text-slate-500">{{ $freq }}× per periode</span>
            @if($budgetProgram->type)
            <span class="mx-1 text-slate-300">·</span>
            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold
                {{ $budgetProgram->type === 'pengadaan' ? 'bg-sky-50 text-sky-600' : ($budgetProgram->type === 'kegiatan' ? 'bg-violet-50 text-violet-600' : 'bg-emerald-50 text-emerald-600') }}">
                {{ $budgetProgram->type_label }}
            </span>
            @endif
        </p>
    </div>
    <a href="{{ route('budget-programs.edit', $budgetProgram) }}"
       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 text-slate-600 text-sm font-semibold hover:bg-slate-200 transition-colors no-underline">
        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        Edit Program
    </a>
</div>

@if(session('success'))
<div class="flex items-center gap-2.5 px-4 py-3 bg-green-50 border border-green-200 rounded-xl mb-4 text-sm text-green-700">
    <svg width="16" height="16" fill="#16a34a" viewBox="0 0 20 20" class="shrink-0"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
    {{ session('success') }}
</div>
@endif

@if($pendingChangeRequests->isNotEmpty())
<div class="flex items-start gap-2.5 px-4 py-3 bg-amber-50 border border-amber-300 rounded-xl mb-4 text-sm text-amber-800">
    <svg width="16" height="16" fill="none" stroke="#d97706" stroke-width="2" viewBox="0 0 24 24" class="shrink-0 mt-0.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
    <div>
        <div class="font-semibold">{{ $pendingChangeRequests->count() }} perubahan menunggu approval</div>
        <ul class="mt-1 mb-0 pl-4 text-xs text-amber-700">
            @foreach($pendingChangeRequests as $cr)
            <li>{{ $cr->summary }} — langkah {{ $cr->current_step }}/{{ $cr->total_steps }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

{{-- Pagu summary --}}
<div class="bg-white rounded-xl border border-slate-100 shadow-sm px-5 py-4 mb-4">
    <div class="flex items-center gap-5 flex-wrap">
        <div>
            <div class="text-[11px] text-slate-400 uppercase tracking-wide font-semibold">Pagu Alokasi</div>
            <div class="text-base font-bold text-slate-800 font-mono">Rp {{ number_format($pagu, 0, ',', '.') }}</div>
        </div>
        <div class="w-px h-8 bg-slate-100"></div>
        <div>
            <div class="text-[11px] text-slate-400 uppercase tracking-wide font-semibold">Total Program</div>
            <div class="text-base font-bold {{ $overBudget ? 'text-red-600' : 'text-orange-600' }} font-mono">Rp {{ number_format($totalUsed, 0, ',', '.') }}</div>
        </div>
        <div class="w-px h-8 bg-slate-100"></div>
        <div>
            <div class="text-[11px] text-slate-400 uppercase tracking-wide font-semibold">Sisa Alokasi</div>
            <div class="text-base font-bold {{ $sisa < 0 ? 'text-red-600' : 'text-green-600' }} font-mono">Rp {{ number_format($sisa, 0, ',', '.') }}</div>
            <div class="text-[10px] text-slate-400">dipakai bersama program lain</div>
        </div>
        <div class="w-px h-8 bg-slate-100"></div>
        <div>
            <div class="text-[11px] text-slate-400 uppercase tracking-wide font-semibold">Per Termin</div>
            <div class="text-base font-bold text-slate-700 font-mono">Rp {{ number_format($freq > 0 ? $totalUsed / $freq : 0, 0, ',', '.') }}</div>
        </div>
    </div>
    @if($pagu > 0)
    <div class="w-full bg-slate-100 rounded-full h-2 mt-3">
        <div class="h-2 rounded-full transition-all {{ $overBudget ? 'bg-red-500' : ($paguPct > 80 ? 'bg-orange-500' : 'bg-green-500') }}"
            style="width: {{ $paguPct }}%"></div>
    </div>
    <div class="text-xs text-slate-400 mt-1">{{ $paguPct }}% terpakai dari pagu alokasi</div>
    @endif
    @if($overBudget)
    <div class="mt-2 text-xs font-semibold text-red-600">⚠ Total rincian melebihi pagu anggaran!</div>
    @endif
</div>

{{-- Rincian table --}}
<div class="bg-white rounded-xl shadow-sm overflow-hidden mb-4">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <span class="text-sm font-bold text-slate-900">Rincian Kegiatan</span>
        <span class="bg-slate-100 text-slate-500 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">{{ $budgetProgram->details->count() }} item</span>
    </div>

    @if($budgetProgram->details->isEmpty())
        <div class="px-4 py-8 text-center text-slate-400 text-sm">Belum ada rincian.</div>
    @else
    <div class="overflow-x-auto">
        <table class="w-full border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-100">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wide w-8">#</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Jenis Pengeluaran</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Deskripsi</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Nominal/Termin</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Total (×{{ $freq }})</th>
                    <th class="px-4 py-3 w-[80px]"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($budgetProgram->details as $i => $detail)
                <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                    <td class="px-4 py-3 text-xs text-slate-400 align-middle">{{ $i + 1 }}</td>
                    <td class="px-4 py-3 align-middle">
                        @if($detail->account)
                            <div class="text-[11px] font-mono text-slate-400">{{ $detail->account->code }}</div>
                            <div class="text-xs text-slate-600">{{ $detail->account->name }}</div>
                        @else
                            <span class="text-slate-300 text-xs">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-sm text-slate-800 font-medium align-middle">
                        {{ $detail->description }}
                        @if($detail->termins->isNotEmpty())
                        <div class="text-[10px] text-slate-400 font-normal mt-0.5">Cuma termin {{ $detail->termins->pluck('termin')->sort()->implode(', ') }}</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right font-mono text-sm text-slate-600 align-middle">
                        Rp {{ number_format($detail->unit_price, 0, ',', '.') }}
                    </td>
                    <td class="px-4 py-3 text-right font-mono text-sm font-bold text-orange-700 align-middle">
                        Rp {{ number_format($detail->total_amount, 0, ',', '.') }}
                    </td>
                    <td class="px-4 py-3 align-middle">
                        <div class="flex gap-1.5 justify-end">
                            <a href="{{ route('budget-program-details.edit', $detail) }}"
                               class="inline-flex items-center p-1.5 rounded-lg text-slate-400 hover:text-blue-500 hover:bg-blue-50 transition-colors no-underline" title="Edit">
                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                            <form id="del-dtl-{{ $detail->id }}" method="POST" action="{{ route('budget-program-details.destroy', $detail) }}">@csrf @method('DELETE')</form>
                            <button type="button" onclick="confirmDelete('del-dtl-{{ $detail->id }}', '{{ addslashes($detail->description) }}')"
                                class="inline-flex items-center p-1.5 rounded-lg text-slate-300 hover:text-red-500 hover:bg-red-50 transition-colors border-0 bg-transparent cursor-pointer" title="Hapus">
                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-orange-50 border-t-2 border-orange-100">
                    <td colspan="4" class="px-4 py-3 text-sm font-bold text-orange-700">Total Program</td>
                    <td class="px-4 py-3 text-right font-mono text-sm font-bold text-orange-700">Rp {{ number_format($totalUsed, 0, ',', '.') }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</div>

{{-- Estimasi Jadwal --}}
<div id="jadwal" class="bg-white rounded-xl shadow-sm overflow-hidden mb-4" style="scroll-margin-top: 90px">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
        <div class="flex items-center gap-2.5">
            <span class="text-sm font-bold text-slate-900">Estimasi Jadwal Pengeluaran</span>
            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $filledCount === $freq ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-600' }}">
                {{ $filledCount }}/{{ $freq }} terisi
            </span>
            @unless($budgetProgram->isWithinPlanningWindow())
            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700" title="Periode perencanaan sudah lewat">Butuh approval</span>
            @endunless
        </div>
        <button type="button" onclick="openAutoFill()"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-orange-200 bg-orange-50 text-orange-600 text-xs font-semibold hover:bg-orange-100 transition-colors cursor-pointer">
            <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            Isi Otomatis
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-100">
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-slate-400 uppercase tracking-wide w-16">Termin</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wide w-[160px]"></th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Tanggal Estimasi</th>
                    <th class="px-4 py-3 text-right text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Nominal</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Catatan</th>
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Status Pengajuan</th>
                </tr>
            </thead>
            <tbody>
                @php $nominalPerTermin = $freq > 0 ? $totalUsed / $freq : 0; @endphp
                @forelse($schedules as $sch)
                @php $schAmount = $sch->amount ?? $nominalPerTermin; @endphp
                <tr class="border-b border-slate-50 hover:bg-slate-50/60 transition-colors" id="row-{{ $sch->id }}">
                    <td class="px-4 py-3 text-center align-middle">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">{{ $sch->termin }}</span>
                    </td>
                    <td class="px-4 py-3 align-middle">
                        <button type="button" onclick="openEdit('{{ $sch->id }}', '{{ $sch->estimated_date?->format('Y-m-d') ?? '' }}', '{{ addslashes($sch->notes ?? '') }}', {{ $sch->termin }}, {{ $schAmount }})"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border-0 cursor-pointer transition-colors {{ $sch->estimated_date ? 'bg-blue-50 text-blue-600 hover:bg-blue-100' : 'bg-orange-50 text-orange-500 hover:bg-orange-100' }}">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            {{ $sch->estimated_date ? 'Edit tanggal' : 'Isi tanggal' }}
                        </button>
                    </td>
                    <td class="px-4 py-3 align-middle">
                        @if($sch->estimated_date)
                            <span class="text-sm text-slate-700 font-semibold">{{ $sch->estimated_date->format('d M Y') }}</span>
                        @else
                            <span class="text-xs text-slate-300 italic">Belum diisi</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right font-mono text-sm text-slate-700 align-middle">
                        <div class="inline-flex items-center gap-1.5">
                            <button type="button" onclick="openEdit('{{ $sch->id }}', '{{ $sch->estimated_date?->format('Y-m-d') ?? '' }}', '{{ addslashes($sch->notes ?? '') }}', {{ $sch->termin }}, {{ $schAmount }})"
                                class="inline-flex items-center gap-1 border-0 bg-transparent cursor-pointer text-slate-700 hover:text-orange-500 transition-colors" id="amount-label-{{ $sch->id }}">
                                Rp {{ number_format($schAmount, 0, ',', '.') }}
                                <svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <div class="relative inline-flex group">
                                <button type="button" onclick="openTransfer('{{ $sch->id }}')"
                                    class="inline-flex items-center justify-center w-6 h-6 rounded-lg border border-blue-200 bg-blue-50 text-blue-500 hover:bg-blue-100 cursor-pointer transition-colors shrink-0">
                                    <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M7 16V4m0 0L3 8m4-4l4 4m6 4v12m0 0l4-4m-4 4l-4-4"/></svg>
                                </button>
                                <div class="pointer-events-none absolute left-1/2 -translate-x-1/2 bottom-full mb-2 hidden group-hover:block whitespace-nowrap px-2.5 py-1.5 rounded-lg bg-slate-800 text-white text-[11px] font-medium shadow-lg z-20">
                                    Pindahkan sisa nominal ke/dari termin lain
                                    <div class="absolute left-1/2 -translate-x-1/2 top-full w-0 h-0 border-x-4 border-x-transparent border-t-4 border-t-slate-800"></div>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 align-middle text-sm text-slate-500">{{ $sch->notes ?? '—' }}</td>
                    <td class="px-4 py-3 align-middle">
                        @php
                            $frStatusBadge = function ($fr) {
                                $map = [
                                    'draft'     => ['bg-slate-100 text-slate-500', 'Draft'],
                                    'pending'   => ['bg-yellow-100 text-yellow-700', 'Menunggu Approval'],
                                    'approved'  => $fr->disbursed_at ? ['bg-blue-100 text-blue-700', 'Sudah Dicairkan'] : ['bg-green-100 text-green-700', 'Disetujui'],
                                    'rejected'  => ['bg-red-100 text-red-600', 'Ditolak'],
                                    'cancelled' => ['bg-slate-200 text-slate-600', 'Dibatalkan'],
                                ];
                                return $map[$fr->status] ?? ['bg-slate-100 text-slate-500', $fr->status];
                            };
                            // Satu termin sekarang bisa ditempeli beberapa pengajuan aktif sekaligus
                            // (per-rincian, bukan cuma satu pengajuan borongan semua rincian).
                            $activeFrs = $sch->fundRequests->filter(fn($fr) => !$fr->isVoid())->sortBy('created_at')->values();
                            $voidFrs   = $sch->fundRequests->filter(fn($fr) => $fr->isVoid())->sortByDesc('created_at')->values();
                            $ceilingTermin = $sch->amount !== null ? (float) $sch->amount : $budgetProgram->nominal_per_termin;
                            $usedTermin    = (float) $activeFrs->sum('amount');
                            $sisaTermin    = max($ceilingTermin - $usedTermin, 0);
                        @endphp
                        @if($activeFrs->isNotEmpty())
                            <div class="flex flex-col gap-1">
                                @foreach($activeFrs as $afr)
                                    @php [$frCls, $frLabel] = $frStatusBadge($afr); @endphp
                                    <a href="{{ route('fund-requests.show', $afr) }}" class="inline-flex items-center gap-1.5 no-underline">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $frCls }}">{{ $frLabel }}</span>
                                        <span class="text-[11px] text-slate-400 font-mono">{{ $afr->reference }}</span>
                                        <span class="text-[10px] text-slate-400">Rp {{ number_format($afr->amount, 0, ',', '.') }}</span>
                                    </a>
                                @endforeach
                                <span class="text-[10px] {{ $usedTermin >= $ceilingTermin ? 'text-red-500 font-semibold' : 'text-slate-400' }}">
                                    Terpakai Rp {{ number_format($usedTermin, 0, ',', '.') }} dari Rp {{ number_format($ceilingTermin, 0, ',', '.') }}
                                    — sisa Rp {{ number_format($sisaTermin, 0, ',', '.') }}
                                </span>
                            </div>
                        @else
                            <div class="flex flex-col gap-1">
                                <span class="inline-flex w-fit px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-50 text-slate-400">Tersedia</span>
                                <span class="text-[10px] text-slate-400">Sisa Rp {{ number_format($sisaTermin, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if($voidFrs->isNotEmpty())
                            <button type="button" onclick="document.getElementById('hist-{{ $sch->id }}').classList.toggle('hidden')"
                                class="block mt-1 text-[10px] text-orange-500 underline bg-transparent border-0 cursor-pointer p-0">
                                +{{ $voidFrs->count() }} riwayat
                            </button>
                            <div id="hist-{{ $sch->id }}" class="hidden mt-1.5 flex flex-col gap-1">
                                @foreach($voidFrs as $hfr)
                                    @php [$hCls, $hLabel] = $frStatusBadge($hfr); @endphp
                                    <a href="{{ route('fund-requests.show', $hfr) }}" class="inline-flex items-center gap-1.5 no-underline">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $hCls }}">{{ $hLabel }}</span>
                                        <span class="text-[10px] text-slate-400 font-mono">{{ $hfr->reference }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-6 text-center text-slate-400 text-sm">Belum ada jadwal. Coba simpan ulang program.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Tambah rincian --}}
@if(!$overBudget)
<div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <span class="text-sm font-bold text-slate-900">Tambah Rincian</span>
        @if($pagu > 0)
        <span class="text-xs text-slate-400">Sisa: <span class="font-semibold text-green-600 font-mono">Rp {{ number_format($sisa, 0, ',', '.') }}</span></span>
        @endif
    </div>
    <form method="POST" action="{{ route('budget-program-details.store') }}" class="px-5 py-5">
        @csrf
        <input type="hidden" name="budget_program_id" value="{{ $budgetProgram->id }}">

        @if($errors->any())
        <div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Jenis Pengeluaran</label>
                <select name="account_id"
                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm text-slate-700 bg-white outline-none focus:border-orange-400 transition-colors">
                    <option value="">— Pilih jenis pengeluaran —</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}" {{ old('account_id') == $account->id ? 'selected' : '' }}>
                            {{ $account->code }} — {{ $account->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Deskripsi <span class="text-red-500">*</span></label>
                <input type="text" name="description" value="{{ old('description') }}"
                    placeholder="Transportasi, Konsumsi, ..."
                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm text-slate-700 bg-white outline-none focus:border-orange-400 transition-colors @error('description') border-red-400 @enderror">
                @error('description') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                    Nominal/Termin (Rp) <span class="text-red-500">*</span>
                    <span class="font-normal text-slate-400">× <span id="freqLabelAdd">{{ $freq }}</span>×</span>
                </label>
                <input type="text" id="nominalDisplay" placeholder="0"
                    class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm text-slate-700 bg-white outline-none focus:border-orange-400 transition-colors font-mono @error('unit_price') border-red-400 @enderror"
                    oninput="fmtNominal(this)" value="{{ old('unit_price') ? number_format((int)old('unit_price'), 0, ',', '.') : '' }}">
                <input type="hidden" name="unit_price" id="nominalHidden" value="{{ old('unit_price', 0) }}">
                @error('unit_price') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        @if($freq > 1)
        @php $addDefaultTerminIds = old('termin_ids', $schedules->pluck('id')->all()); @endphp
        <div class="mt-4">
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                Frekuensi Rincian <span class="text-red-500">*</span>
                <span class="font-normal text-slate-400 ml-1">maks. {{ $freq }}× (ikut frekuensi program)</span>
            </label>
            <div class="flex items-center gap-2 flex-wrap">
                <input type="number" id="rincian-freq-input-add" min="1" max="{{ $freq }}" value="{{ count($addDefaultTerminIds) }}"
                    class="w-20 px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm text-slate-700 bg-white outline-none focus:border-orange-400 transition-colors font-mono"
                    oninput="applyFreqToCheckboxesAdd(parseInt(this.value) || 1)">
                <div class="flex gap-1.5 flex-wrap">
                    @for ($f = 1; $f <= $freq; $f++)
                    <button type="button" data-val="{{ $f }}"
                        class="freq-btn-rincian-add px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors cursor-pointer
                            {{ count($addDefaultTerminIds) == $f ? 'bg-orange-500 text-white border-orange-500' : 'bg-white text-slate-600 border-slate-200 hover:border-orange-300 hover:text-orange-600' }}"
                        onclick="applyFreqToCheckboxesAdd({{ $f }})">{{ $f }}×</button>
                    @endfor
                </div>
            </div>
            <p class="text-[11px] text-slate-400 mt-1.5">Otomatis pakai termin pertama sejumlah ini. Mau pilih termin tertentu (bukan yang pertama)? Atur langsung di checklist di bawah.</p>
        </div>

        <div class="mt-4">
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Berlaku di Termin</label>
            <div class="flex flex-wrap gap-3">
                @foreach($schedules as $sch)
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                    <input type="checkbox" name="termin_ids[]" value="{{ $sch->id }}"
                        {{ in_array($sch->id, $addDefaultTerminIds) ? 'checked' : '' }}
                        onchange="recalcFreqAdd()" class="w-3.5 h-3.5 accent-orange-500">
                    Termin {{ $sch->termin }}{{ $sch->monthLabel() ? ' ('.$sch->monthLabel().')' : '' }}
                </label>
                @endforeach
            </div>
            <input type="hidden" name="termin_ids_submitted" value="1">
            @error('termin_ids') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            <div class="text-[11px] text-slate-400 mt-1">Uncek termin yang tidak dipakai rincian ini (mis. biaya sekali bayar).</div>
        </div>
        @endif

        <div class="flex items-center gap-3 mt-4">
            <button type="submit"
                class="px-5 py-2.5 rounded-xl bg-gradient-to-br from-orange-400 to-orange-500 text-white text-sm font-semibold border-0 cursor-pointer hover:-translate-y-px transition-all">
                + Tambah
            </button>
            @if($pagu > 0)
            <span id="budgetWarning" class="text-xs text-red-500 hidden">⚠ Melebihi sisa pagu!</span>
            @endif
        </div>
    </form>
</div>
@endif

{{-- Modal: Edit tanggal per termin --}}
<div id="modal-edit" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4" style="background:rgba(0,0,0,.35)">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md flex flex-col" style="max-height:88vh;">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 shrink-0">
            <h3 class="text-sm font-bold text-slate-900" id="modal-edit-title">Edit Termin</h3>
            <button type="button" onclick="closeEdit()" class="text-slate-400 hover:text-slate-600 border-0 bg-transparent cursor-pointer text-lg leading-none">×</button>
        </div>
        <div class="flex flex-col gap-3 px-6 py-4 overflow-y-auto" style="min-height:0;">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tanggal Estimasi</label>
                <input type="date" id="edit-date" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm outline-none focus:border-orange-400 transition-colors">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Catatan (opsional)</label>
                <input type="text" id="edit-notes" placeholder="Pembayaran 1" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm outline-none focus:border-orange-400 transition-colors">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nominal Termin Ini (Rp)</label>
                <input type="text" id="edit-amount-display" inputmode="numeric" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm outline-none focus:border-orange-400 transition-colors font-mono" oninput="fmtEditAmount(this)">
                <input type="hidden" id="edit-amount">
                <div class="text-[11px] text-slate-400 mt-1">Total semua termin tidak boleh melebihi total pagu program (Rp {{ number_format($totalUsed, 0, ',', '.') }}).</div>
                <div id="edit-amount-error" class="text-[11px] text-red-500 mt-1" style="display:none"></div>
            </div>
            @if($hasMultipleDetails)
            <div id="edit-breakdown-wrap" class="border-t border-slate-100 pt-3">
                <label class="block text-xs font-semibold text-slate-600 mb-2">
                    Breakdown per Rincian <span class="font-normal text-slate-400">(jumlahnya harus sama persis dengan Nominal Termin Ini)</span>
                </label>
                <div id="edit-breakdown-rows" class="flex flex-col gap-2.5"></div>
                <div class="flex items-center justify-between mt-3 pt-2.5 border-t border-slate-100 text-[11px]">
                    <span class="text-slate-400">Jumlah breakdown: <span id="edit-breakdown-sum" class="font-mono font-semibold text-slate-700">Rp 0</span></span>
                    <span id="edit-breakdown-match" class="font-semibold"></span>
                </div>
            </div>
            @endif
        </div>
        <div class="flex gap-2.5 px-6 py-4 border-t border-slate-100 shrink-0">
            <button type="button" id="edit-save-btn" onclick="saveEdit()"
                class="flex-1 px-4 py-2.5 rounded-xl bg-gradient-to-br from-orange-400 to-orange-500 text-white text-sm font-semibold border-0 cursor-pointer hover:-translate-y-px transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                Simpan
            </button>
            <button type="button" onclick="closeEdit()"
                class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-600 bg-white cursor-pointer hover:bg-slate-50 transition-colors">
                Batal
            </button>
        </div>
    </div>
</div>

{{-- Modal: Pindahkan Saldo Antar Termin --}}
<div id="modal-transfer" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4" style="background:rgba(0,0,0,.35)">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md flex flex-col" style="max-height:88vh;">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 shrink-0">
            <h3 class="text-sm font-bold text-slate-900">Pindahkan Saldo Antar Termin</h3>
            <button type="button" onclick="closeTransfer()" class="text-slate-400 hover:text-slate-600 border-0 bg-transparent cursor-pointer text-lg leading-none">×</button>
        </div>
        <div class="flex flex-col gap-3 px-6 py-4 overflow-y-auto" style="min-height:0;">
            <p class="text-xs text-slate-400 -mt-1">Geser sisa nominal dari satu termin ke termin lain. Total program tidak berubah, jadi tidak memotong sisa alokasi anggaran departemen.</p>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Dari Termin</label>
                <select id="transfer-from" onchange="onTransferChange()" class="no-select2 w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm text-slate-700 bg-white outline-none focus:border-purple-400 transition-colors"></select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Ke Termin</label>
                <select id="transfer-to" onchange="onTransferChange()" class="no-select2 w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm text-slate-700 bg-white outline-none focus:border-purple-400 transition-colors"></select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nominal Dipindah (Rp)</label>
                <input type="text" id="transfer-amount-display" inputmode="numeric" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm outline-none focus:border-purple-400 transition-colors font-mono" oninput="onTransferAmountInput(this)">
                <input type="hidden" id="transfer-amount">
                <div id="transfer-max-hint" class="text-[11px] text-slate-400 mt-1"></div>
            </div>
            <div id="transfer-preview" class="border-t border-slate-100 pt-3 text-xs text-slate-600 flex flex-col gap-1"></div>
            <div id="transfer-error" class="text-[11px] text-red-500" style="display:none"></div>
        </div>
        <div class="flex gap-2.5 px-6 py-4 border-t border-slate-100 shrink-0">
            <button type="button" id="transfer-save-btn" onclick="saveTransfer()"
                class="flex-1 px-4 py-2.5 rounded-xl bg-gradient-to-br from-purple-400 to-purple-500 text-white text-sm font-semibold border-0 cursor-pointer hover:-translate-y-px transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                Pindahkan
            </button>
            <button type="button" onclick="closeTransfer()"
                class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-600 bg-white cursor-pointer hover:bg-slate-50 transition-colors">
                Batal
            </button>
        </div>
    </div>
</div>

{{-- Modal: Isi Otomatis --}}
<div id="modal-autofill" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4" style="background:rgba(0,0,0,.35)">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-slate-900">Isi Otomatis Jadwal</h3>
            <button type="button" onclick="closeAutoFill()" class="text-slate-400 hover:text-slate-600 border-0 bg-transparent cursor-pointer text-lg leading-none">×</button>
        </div>
        <form method="POST" action="{{ route('budget-program-schedules.bulk', $budgetProgram) }}" id="form-autofill">
            @csrf
            <div class="flex flex-col gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tanggal Termin Pertama <span class="text-red-500">*</span></label>
                    <input type="date" name="start_date" id="af-start" required
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm outline-none focus:border-orange-400 transition-colors">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Pola Pengulangan</label>
                    <select name="pattern" id="af-pattern"
                        class="no-select2 w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm text-slate-700 bg-white outline-none focus:border-orange-400 transition-colors"
                        onchange="toggleCustomInterval(this.value)">
                        <option value="weekly">Mingguan (tiap 1 minggu)</option>
                        <option value="biweekly">Dua Mingguan (tiap 2 minggu)</option>
                        <option value="monthly">Bulanan (tiap 1 bulan)</option>
                        <option value="quarterly">Triwulan (tiap 3 bulan)</option>
                        <option value="semiannual">Semesteran (tiap 6 bulan / 2× setahun)</option>
                        <option value="annual">Tahunan (tiap 12 bulan / 1× setahun)</option>
                        <option value="custom">Kustom (interval hari)</option>
                    </select>
                </div>
                <div id="custom-interval-row" class="hidden">
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Interval (hari)</label>
                    <input type="number" name="interval" id="af-interval" value="30" min="1"
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm outline-none focus:border-orange-400 transition-colors font-mono">
                </div>
                <p class="text-xs text-slate-400 mt-0.5">
                    Akan mengisi {{ $freq }} termin mulai dari tanggal yang dipilih. Kamu masih bisa edit manual setelahnya.
                </p>
            </div>
            <div class="flex gap-2.5 mt-5">
                <button type="submit"
                    class="flex-1 px-4 py-2.5 rounded-xl bg-gradient-to-br from-orange-400 to-orange-500 text-white text-sm font-semibold border-0 cursor-pointer hover:-translate-y-px transition-all">
                    Isi Sekarang
                </button>
                <button type="button" onclick="closeAutoFill()"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-slate-600 bg-white cursor-pointer hover:bg-slate-50 transition-colors">
                    Batal
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const sisaPagu = {{ $sisa }};
const hasPagu  = {{ $pagu > 0 ? 'true' : 'false' }};
let freqCountAdd = {{ $freq }};
const hasMultipleDetails = {{ $hasMultipleDetails ? 'true' : 'false' }};
const scheduleDetailsMap = @json($scheduleDetailsMap);

// Isi input "Frekuensi Rincian" -- centang N termin PERTAMA (urut), sisanya diuncek.
function applyFreqToCheckboxesAdd(n) {
    n = Math.max(1, Math.min(n, {{ $freq }}));
    const boxes = Array.from(document.querySelectorAll('input[name="termin_ids[]"]'));
    boxes.forEach((box, idx) => { box.checked = idx < n; });
    recalcFreqAdd();
}

// Dihitung ulang dari checklist "Berlaku di Termin" -- kalau checklist-nya ada (freq > 1)
// dan semua tercentang berarti default, tetap pakai frekuensi program. Sekaligus
// sinkronkan balik ke input angka & tombol cepat "Frekuensi Rincian".
function recalcFreqAdd() {
    const boxes = document.querySelectorAll('input[name="termin_ids[]"]');
    if (boxes.length > 0) {
        const checked = document.querySelectorAll('input[name="termin_ids[]"]:checked').length;
        freqCountAdd = checked > 0 ? checked : {{ $freq }};
        document.getElementById('freqLabelAdd').textContent = freqCountAdd;

        const freqInput = document.getElementById('rincian-freq-input-add');
        if (freqInput) freqInput.value = freqCountAdd;
        document.querySelectorAll('.freq-btn-rincian-add').forEach(btn => {
            const active = parseInt(btn.dataset.val) === freqCountAdd;
            btn.classList.toggle('bg-orange-500', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('border-orange-500', active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('text-slate-600', !active);
            btn.classList.toggle('border-slate-200', !active);
        });
    }
    fmtNominal(document.getElementById('nominalDisplay'));
}

function fmtNominal(input) {
    const raw = input.value.replace(/[^\d]/g, '');
    document.getElementById('nominalHidden').value = raw || '0';
    input.value = raw ? parseInt(raw).toLocaleString('id-ID') : '';
    if (hasPagu) {
        // Nominal yang diisi per termin -- total barisnya (sesuai server) = nominal × jumlah termin efektif.
        const totalBaris = (parseInt(raw) || 0) * freqCountAdd;
        const warn = document.getElementById('budgetWarning');
        if (warn) warn.classList.toggle('hidden', totalBaris <= sisaPagu);
    }
}

// ----- Edit modal -----
let editingId = null;

function fmtEditAmount(input) {
    const raw = input.value.replace(/[^\d]/g, '');
    document.getElementById('edit-amount').value = raw || '0';
    input.value = raw ? parseInt(raw).toLocaleString('id-ID') : '';
    checkBreakdownMatch();
}

function escHtmlEdit(str) {
    return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function renderBreakdown(scheduleId) {
    const wrap = document.getElementById('edit-breakdown-wrap');
    if (!wrap) return; // program cuma 1 rincian -- tidak ada breakdown

    const details = scheduleDetailsMap[scheduleId] || [];
    const rowsEl = document.getElementById('edit-breakdown-rows');
    // Deskripsi ditaruh DI ATAS input (bukan sebaris) supaya nama rincian yang panjang tetap
    // terbaca penuh, tidak kepotong "...".
    rowsEl.innerHTML = details.map(d => `
        <div>
            <label class="block text-[11px] text-slate-500 mb-1 leading-snug">${escHtmlEdit(d.description)}</label>
            <input type="text" inputmode="numeric" class="edit-breakdown-input w-full px-3 py-2 border border-slate-200 rounded-lg text-right font-mono text-xs outline-none focus:border-orange-400"
                data-detail-id="${d.id}" value="${Math.round(d.unit_price).toLocaleString('id-ID')}"
                oninput="onBreakdownInput(this)">
        </div>
    `).join('');

    checkBreakdownMatch();
}

function onBreakdownInput(input) {
    const raw = input.value.replace(/[^\d]/g, '');
    input.value = raw ? parseInt(raw).toLocaleString('id-ID') : '';
    checkBreakdownMatch();
}

// Jumlah breakdown per rincian HARUS persis sama dengan Nominal Termin Ini -- tombol Simpan
// dikunci selama belum sama, supaya total termin & rincian tidak pernah kontradiksi.
function checkBreakdownMatch() {
    const saveBtn = document.getElementById('edit-save-btn');
    const wrap = document.getElementById('edit-breakdown-wrap');
    if (!wrap) { if (saveBtn) saveBtn.disabled = false; return; }

    const inputs = Array.from(document.querySelectorAll('.edit-breakdown-input'));
    const sum = inputs.reduce((t, el) => t + (parseInt(el.value.replace(/[^\d]/g, '')) || 0), 0);
    const target = parseInt(document.getElementById('edit-amount').value) || 0;

    document.getElementById('edit-breakdown-sum').textContent = 'Rp ' + sum.toLocaleString('id-ID');
    const matchEl = document.getElementById('edit-breakdown-match');
    const match = sum === target;
    matchEl.textContent = match ? '✓ Sudah sama' : '✗ Belum sama dengan Nominal Termin Ini';
    matchEl.className = 'font-semibold ' + (match ? 'text-green-600' : 'text-red-500');
    if (saveBtn) saveBtn.disabled = !match;
}

function openEdit(id, date, notes, termin, amount) {
    editingId = id;
    document.getElementById('edit-date').value  = date || '';
    document.getElementById('edit-notes').value = notes || '';
    document.getElementById('edit-notes').placeholder = 'Pembayaran ' + termin;
    const amountInt = Math.round(amount || 0);
    document.getElementById('edit-amount-display').value = amountInt.toLocaleString('id-ID');
    document.getElementById('edit-amount').value = amountInt;
    document.getElementById('edit-amount-error').style.display = 'none';
    renderBreakdown(id);
    document.getElementById('modal-edit').classList.remove('hidden');
}

function closeEdit() {
    document.getElementById('modal-edit').classList.add('hidden');
    editingId = null;
}

function saveEdit() {
    if (!editingId) return;
    const date   = document.getElementById('edit-date').value;
    const notes  = document.getElementById('edit-notes').value;
    const amount = document.getElementById('edit-amount').value;

    const payload = { estimated_date: date || null, notes: notes || null, amount: amount };

    if (document.getElementById('edit-breakdown-wrap')) {
        payload.details = Array.from(document.querySelectorAll('.edit-breakdown-input')).map(el => ({
            budget_program_detail_id: el.dataset.detailId,
            unit_price: parseInt(el.value.replace(/[^\d]/g, '')) || 0,
        }));
    }

    fetch(`/budget-program-schedules/${editingId}`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                         || '{{ csrf_token() }}',
        },
        body: JSON.stringify(payload),
    })
    .then(async r => ({ ok: r.ok, data: await r.json() }))
    .then(({ ok, data }) => {
        if (data.success) {
            closeEdit();
            if (data.pending) {
                alert('Periode perencanaan sudah lewat. Perubahan nominal disimpan sebagai permintaan dan menunggu approval Keuangan.');
            } else if (data.new_program_total && data.program_total_direction === 'grow') {
                alert('Total program otomatis bertambah jadi Rp ' + Number(data.new_program_total).toLocaleString('id-ID') + ' untuk menampung kenaikan termin ini.');
            } else if (data.new_program_total !== null && data.program_total_direction === 'shrink') {
                alert('Total program otomatis berkurang jadi Rp ' + Number(data.new_program_total).toLocaleString('id-ID') + ' mengikuti penurunan termin ini. Sisa alokasi anggaran departemen ikut bertambah.');
            }
            window.location.reload();
        } else if (!ok) {
            const err = document.getElementById('edit-amount-error');
            err.textContent = data.message || 'Gagal menyimpan.';
            err.style.display = 'block';
        }
    })
    .catch(() => alert('Gagal menyimpan. Coba lagi.'));
}

document.getElementById('modal-edit').addEventListener('click', function(e) {
    if (e.target === this) closeEdit();
});

// ----- Transfer modal -----
const schedulesForTransfer = @json($schedulesForTransfer);

function transferOptionsHtml(excludeId) {
    return schedulesForTransfer
        .filter(s => s.id !== excludeId)
        .map(s => `<option value="${s.id}">${escHtmlEdit(s.label)} (Rp ${Math.round(s.amount).toLocaleString('id-ID')})</option>`)
        .join('');
}

function openTransfer(fromId) {
    const fromSelect = document.getElementById('transfer-from');
    const toSelect   = document.getElementById('transfer-to');

    fromSelect.innerHTML = schedulesForTransfer.map(s => `<option value="${s.id}">${escHtmlEdit(s.label)} (Rp ${Math.round(s.amount).toLocaleString('id-ID')})</option>`).join('');
    fromSelect.value = fromId;
    toSelect.innerHTML = transferOptionsHtml(fromId);

    document.getElementById('transfer-amount-display').value = '';
    document.getElementById('transfer-amount').value = '0';
    document.getElementById('transfer-error').style.display = 'none';

    onTransferChange();
    document.getElementById('modal-transfer').classList.remove('hidden');
}

function closeTransfer() {
    document.getElementById('modal-transfer').classList.add('hidden');
}

function findSchedule(id) {
    return schedulesForTransfer.find(s => s.id === id);
}

function onTransferChange() {
    const fromId = document.getElementById('transfer-from').value;
    const toSelect = document.getElementById('transfer-to');
    const currentTo = toSelect.value;
    toSelect.innerHTML = transferOptionsHtml(fromId);
    if (currentTo && currentTo !== fromId) toSelect.value = currentTo;

    updateTransferPreview();
}

function onTransferAmountInput(input) {
    const raw = input.value.replace(/[^\d]/g, '');
    const value = raw ? parseInt(raw, 10) : 0;
    document.getElementById('transfer-amount').value = value;
    input.value = value ? value.toLocaleString('id-ID') : '';
    updateTransferPreview();
}

function updateTransferPreview() {
    const from = findSchedule(document.getElementById('transfer-from').value);
    const to   = findSchedule(document.getElementById('transfer-to').value);
    const amount = parseInt(document.getElementById('transfer-amount').value) || 0;
    const saveBtn = document.getElementById('transfer-save-btn');
    const hint = document.getElementById('transfer-max-hint');
    const preview = document.getElementById('transfer-preview');

    if (!from || !to) {
        hint.textContent = '';
        preview.innerHTML = '';
        saveBtn.disabled = true;
        return;
    }

    const available = Math.max(0, from.amount - from.used);
    hint.textContent = `Sisa yang bisa dipindah dari ${from.label}: Rp ${Math.round(available).toLocaleString('id-ID')}`;

    const fromAfter = from.amount - amount;
    const toAfter   = to.amount + amount;

    preview.innerHTML = `
        <div class="flex justify-between"><span>${escHtmlEdit(from.label)} jadi</span><span class="font-mono font-semibold ${fromAfter < from.used ? 'text-red-500' : 'text-slate-700'}">Rp ${Math.round(fromAfter).toLocaleString('id-ID')}</span></div>
        <div class="flex justify-between"><span>${escHtmlEdit(to.label)} jadi</span><span class="font-mono font-semibold text-slate-700">Rp ${Math.round(toAfter).toLocaleString('id-ID')}</span></div>
        <div class="text-slate-400">Total program tetap tidak berubah.</div>
    `;

    saveBtn.disabled = !(amount > 0 && amount <= available + 0.01);
}

function saveTransfer() {
    const fromId = document.getElementById('transfer-from').value;
    const toId   = document.getElementById('transfer-to').value;
    const amount = document.getElementById('transfer-amount').value;

    fetch(`{{ route('budget-program-schedules.transfer', $budgetProgram) }}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                         || '{{ csrf_token() }}',
        },
        body: JSON.stringify({ from_schedule_id: fromId, to_schedule_id: toId, amount: amount }),
    })
    .then(async r => ({ ok: r.ok, data: await r.json() }))
    .then(({ ok, data }) => {
        if (data.success) {
            closeTransfer();
            if (data.pending) {
                alert('Periode perencanaan sudah lewat. Pemindahan saldo disimpan sebagai permintaan dan menunggu approval Keuangan.');
            }
            window.location.reload();
        } else if (!ok) {
            const err = document.getElementById('transfer-error');
            err.textContent = data.message || 'Gagal memindahkan saldo.';
            err.style.display = 'block';
        }
    })
    .catch(() => alert('Gagal memindahkan saldo. Coba lagi.'));
}

document.getElementById('modal-transfer').addEventListener('click', function(e) {
    if (e.target === this) closeTransfer();
});

// ----- Auto-fill modal -----
function openAutoFill() {
    document.getElementById('modal-autofill').classList.remove('hidden');
}

function closeAutoFill() {
    document.getElementById('modal-autofill').classList.add('hidden');
}

function toggleCustomInterval(val) {
    document.getElementById('custom-interval-row').classList.toggle('hidden', val !== 'custom');
}

document.getElementById('modal-autofill').addEventListener('click', function(e) {
    if (e.target === this) closeAutoFill();
});

// ----- Arahkan langsung ke Estimasi Jadwal saat dibuka dengan #jadwal (mis. setelah buat program) -----
document.addEventListener('DOMContentLoaded', () => {
    if (window.location.hash !== '#jadwal') return;
    const card = document.getElementById('jadwal');
    if (!card) return;
    setTimeout(() => card.scrollIntoView({ behavior: 'smooth', block: 'start' }), 150);
    card.style.transition = 'box-shadow .4s';
    card.style.boxShadow = '0 0 0 3px rgba(249,115,22,.5)';
    setTimeout(() => { card.style.boxShadow = ''; }, 2800);
});
</script>

</x-layouts.app>
