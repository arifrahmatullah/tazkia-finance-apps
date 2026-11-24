<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Dashboard' }} — Tazkia Finance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Inter', sans-serif; }

        /* Active nav indicator bar */
        .nav-item.active::before {
            content: '';
            position: absolute; left: -10px; top: 50%; transform: translateY(-50%);
            width: 3px; height: 18px;
            background: #f97316; border-radius: 0 3px 3px 0;
        }

        /* Sub-menu dot */
        .nav-subitem::before {
            content: ''; width: 5px; height: 5px;
            border-radius: 50%; background: currentColor;
            opacity: 0.5; flex-shrink: 0;
        }

        /* Sidebar scrollbar */
        .sidebar-nav { scrollbar-width: thin; scrollbar-color: rgba(249,115,22,0.4) transparent; }
        .sidebar-nav::-webkit-scrollbar { width: 3px; }
        .sidebar-nav::-webkit-scrollbar-track { background: transparent; }
        .sidebar-nav::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, rgba(249,115,22,0.6), rgba(234,88,12,0.3));
            border-radius: 99px;
        }

        /* Mobile sidebar */
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .sidebar-overlay.show { display: block; }
            .main-wrapper { margin-left: 0 !important; }
        }
    </style>
</head>
<body class="m-0 bg-slate-100">

{{-- Sidebar Overlay (mobile) --}}
<div class="sidebar-overlay hidden fixed inset-0 bg-black/50 z-[49]"
     id="sidebar-overlay" onclick="closeSidebar()"></div>

{{-- SIDEBAR --}}
<aside class="sidebar w-[260px] h-screen fixed top-0 left-0 z-50 flex flex-col overflow-hidden transition-transform duration-300"
    id="sidebar"
    style="background: linear-gradient(180deg, #040f2e 0%, #0d2d6b 100%);">

    {{-- Logo --}}
    <div class="px-5 py-5 border-b border-white/[0.07]">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-[9px] flex items-center justify-center flex-shrink-0 shadow-lg"
                style="background: linear-gradient(135deg, #ea580c, #f97316); box-shadow: 0 3px 10px rgba(234,88,12,0.35);">
                <svg width="18" height="18" fill="none" stroke="white" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M4 19h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <div class="text-white font-bold text-[0.95rem] leading-tight">Tazkia Finance</div>
                <div class="text-blue-300 text-[0.62rem] tracking-[0.08em] uppercase font-medium">Management System</div>
            </div>
        </div>
    </div>

    {{-- Navigation --}}
    <nav class="sidebar-nav flex-1 py-3 overflow-y-auto">

        {{-- Dashboard --}}
        @if(auth()->user()->hasPermission('menu.dashboard'))
        <a href="{{ route('dashboard') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('dashboard') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('dashboard') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            Dashboard
        </a>
        @endif

        {{-- MASTER DATA --}}
        @php $showMaster = auth()->user()->hasPermission('menu.organisasi') || auth()->user()->hasPermission('menu.departemen') || auth()->user()->hasPermission('menu.jabatan') || auth()->user()->hasPermission('menu.karyawan') || auth()->user()->hasPermission('menu.approval-settings') || auth()->user()->hasPermission('menu.master-bank'); @endphp
        @if($showMaster)
        <div class="px-5 pt-4 pb-1.5 text-[0.65rem] font-semibold text-slate-400/70 tracking-[0.1em] uppercase">Master Data</div>

        @if(auth()->user()->hasPermission('menu.organisasi') || auth()->user()->hasPermission('menu.departemen') || auth()->user()->hasPermission('menu.jabatan'))
        <div>
            <div class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg cursor-pointer text-[0.835rem] transition-all relative
                        {{ request()->routeIs('organizations.*') || request()->routeIs('departments.*') || request()->routeIs('positions.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}"
                 onclick="toggleSubmenu('sub-org')">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="{{ request()->routeIs('organizations.*') ? 'text-orange-300' : 'opacity-80' }}">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                </svg>
                Organisasi
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="ml-auto transition-transform duration-200" id="arrow-org">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>
            <div class="nav-submenu {{ request()->routeIs('organizations.*') || request()->routeIs('departments.*') || request()->routeIs('positions.*') ? 'open' : '' }} hidden" id="sub-org">
                @if(auth()->user()->hasPermission('menu.organisasi'))
                <a href="{{ route('organizations.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('organizations.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Daftar Organisasi</a>
                @endif
                @if(auth()->user()->hasPermission('menu.departemen'))
                <a href="{{ route('departments.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('departments.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Departemen</a>
                @endif
                @if(auth()->user()->hasPermission('menu.jabatan'))
                <a href="{{ route('positions.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('positions.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Jabatan</a>
                @endif
            </div>
        </div>
        @endif

        @if(auth()->user()->hasPermission('menu.master-bank'))
        <a href="{{ route('banks.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('banks.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('banks.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h16a1 1 0 001-1V6a1 1 0 00-1-1H4a1 1 0 00-1 1v12a1 1 0 001 1z"/>
            </svg>
            Bank
        </a>
        @endif

        @if(auth()->user()->hasPermission('menu.karyawan'))
        <a href="{{ route('employees.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('employees.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('employees.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Karyawan
        </a>
        @endif

        @if(auth()->user()->hasPermission('menu.approval-settings'))
        <div>
            <div class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg cursor-pointer text-[0.835rem] transition-all relative
                        {{ request()->routeIs('approval-settings.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}"
                 onclick="toggleSubmenu('sub-pengaturan')">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="{{ request()->routeIs('approval-settings.*') ? 'text-orange-300' : 'opacity-80' }}">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                Pengaturan
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="ml-auto transition-transform duration-200" id="arrow-pengaturan">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>
            <div class="nav-submenu {{ request()->routeIs('approval-settings.*') ? 'open' : '' }} hidden" id="sub-pengaturan">
                <a href="{{ route('approval-settings.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('approval-settings.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Setting Approval</a>
            </div>
        </div>
        @endif
        @endif

        {{-- KEUANGAN --}}
        @php $showKeuangan = auth()->user()->hasPermission('menu.periode-anggaran') || auth()->user()->hasPermission('menu.estimasi-pendapatan') || auth()->user()->hasPermission('menu.pagu-anggaran') || auth()->user()->hasPermission('menu.program-kerja') || auth()->user()->hasPermission('menu.pengajuan-dana') || auth()->user()->hasPermission('menu.inbox-approval') || auth()->user()->hasPermission('menu.pencairan-dana') || auth()->user()->hasPermission('menu.blokir-pengajuan') || auth()->user()->hasPermission('menu.rekonsiliasi-bank') || auth()->user()->employee?->activePosition; @endphp
        @if($showKeuangan)
        <div class="px-5 pt-4 pb-1.5 text-[0.65rem] font-semibold text-slate-400/70 tracking-[0.1em] uppercase">Keuangan</div>

        @if(auth()->user()->hasPermission('menu.periode-anggaran') || auth()->user()->hasPermission('menu.estimasi-pendapatan') || auth()->user()->hasPermission('menu.pagu-anggaran'))
        <div>
            <div class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg cursor-pointer text-[0.835rem] transition-all relative
                        {{ request()->routeIs('budget-periods.*') || request()->routeIs('budget-allocations.*') || request()->routeIs('income-estimates.*') || request()->routeIs('income-estimate-details.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}"
                 onclick="toggleSubmenu('sub-anggaran')">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="{{ request()->routeIs('budget-periods.*') || request()->routeIs('budget-allocations.*') || request()->routeIs('income-estimates.*') ? 'text-orange-300' : 'opacity-80' }}">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                Anggaran
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="ml-auto transition-transform duration-200" id="arrow-anggaran">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>
            <div class="nav-submenu {{ request()->routeIs('budget-periods.*') || request()->routeIs('budget-allocations.*') || request()->routeIs('income-estimates.*') || request()->routeIs('income-estimate-details.*') ? 'open' : '' }} hidden" id="sub-anggaran">
                @if(auth()->user()->hasPermission('menu.periode-anggaran'))
                <a href="{{ route('budget-periods.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('budget-periods.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Periode Anggaran</a>
                @endif
                @if(auth()->user()->hasPermission('menu.estimasi-pendapatan'))
                <a href="{{ route('income-estimates.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('income-estimates.*') || request()->routeIs('income-estimate-details.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Estimasi Pendapatan</a>
                @endif
                @if(auth()->user()->hasPermission('menu.pagu-anggaran'))
                <a href="{{ route('budget-allocations.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('budget-allocations.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Pagu Anggaran</a>
                @endif
            </div>
        </div>
        @endif

        @if(auth()->user()->hasPermission('menu.program-kerja'))
        <a href="{{ route('budget-programs.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('budget-programs.*') || request()->routeIs('budget-program-details.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('budget-programs.*') || request()->routeIs('budget-program-details.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
            </svg>
            Program Kerja
        </a>
        @endif

        @php
            // Jumlah pengajuan yang menunggu approval user ini (untuk badge sidebar) --
            // didefinisikan di luar blok @if di bawah supaya tetap ada nilainya (dipakai lagi
            // nanti di grup "Approval") walau user tidak lolos kondisi menu Pengajuan Dana.
            // Staf bisa merangkap >1 jabatan aktif sekaligus -- dicek terhadap SEMUA jabatan
            // aktifnya (Employee::activePositionIds()), bukan cuma satu "jabatan utama"
            // (activePosition() tunggal), supaya badge-nya tidak ketinggalan approval yang
            // approver_position_id-nya cocok salah satu jabatan lain yang dia pegang.
            $inboxWaitingCount = 0;
            $inboxPositionIds = auth()->user()->employee?->activePositionIds() ?? [];
        @endphp
        @if(auth()->user()->hasPermission('menu.pengajuan-dana') || auth()->user()->hasPermission('menu.inbox-approval') || !empty($inboxPositionIds))
        @php
            if (!empty($inboxPositionIds)) {
                $inboxOrgIds = auth()->user()->organizationIds();
                $inboxWaitingCount = \App\Models\FundRequestApproval::whereIn('approver_position_id', $inboxPositionIds)
                    ->where('status', 'waiting')
                    ->whereHas('fundRequest', function ($q) use ($inboxOrgIds) {
                        $q->where('status', 'pending')
                          ->whereColumn('current_step', 'fund_request_approvals.step');
                        if ($inboxOrgIds !== null) {
                            $q->whereIn('organization_id', $inboxOrgIds);
                        }
                    })
                    ->count();
            }
        @endphp
        @php $pengajuanActive = request()->routeIs('fund-requests.*') || request()->routeIs('fund-reports.*') || request()->routeIs('fund-refunds.*'); @endphp
        <div>
            <div class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg cursor-pointer text-[0.835rem] transition-all relative
                        {{ $pengajuanActive ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}"
                 onclick="toggleSubmenu('sub-pengajuan')">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="{{ $pengajuanActive ? 'text-orange-300' : 'opacity-80' }}">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Pengajuan Dana
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="ml-auto transition-transform duration-200" id="arrow-pengajuan">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>
            <div class="nav-submenu {{ $pengajuanActive ? 'open' : '' }} hidden" id="sub-pengajuan">
                @if(auth()->user()->hasPermission('menu.pengajuan-dana'))
                <a href="{{ route('fund-requests.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('fund-requests.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Pengajuan Saya</a>
                @php
                    // Pengajuan sudah cair tapi belum dilaporkan (untuk badge sidebar)
                    $laporanPendingCount = 0;
                    $laporanEmployee = auth()->user()->employee;
                    if ($laporanEmployee) {
                        $laporanReportedIds = \App\Models\FundReport::where('reported_by', auth()->id())
                            ->whereIn('status', ['waiting', 'approved'])
                            ->pluck('fund_request_id');
                        $laporanPendingCount = \App\Models\FundRequest::where('requester_id', $laporanEmployee->id)
                            ->whereNotNull('disbursed_at')
                            ->whereNotIn('id', $laporanReportedIds)
                            ->whereDoesntHave('budgetProgram', fn($p) => $p->where('type', 'pembayaran'))
                            ->count();
                    }
                @endphp
                <a href="{{ route('fund-reports.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('fund-reports.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">
                    Laporan Dana
                    @if($laporanPendingCount > 0)
                    <span class="ml-auto inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $laporanPendingCount }}</span>
                    @endif
                </a>
                @php
                    // Tagihan pengembalian dana milik pengaju yang belum dibayar (untuk badge sidebar)
                    $refundPendingCount = 0;
                    $refundEmployee = auth()->user()->employee;
                    if ($refundEmployee) {
                        $refundPendingCount = \App\Models\FundRefund::where('status', 'pending')
                            ->whereHas('fundRequest', fn($q) => $q->where('requester_id', $refundEmployee->id))
                            ->count();
                    }
                @endphp
                <a href="{{ route('fund-refunds.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('fund-refunds.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">
                    Pengembalian Dana
                    @if($refundPendingCount > 0)
                    <span class="ml-auto inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $refundPendingCount }}</span>
                    @endif
                </a>
                @endif
            </div>
        </div>
        @endif

        @php
            $canSeeInboxApproval = auth()->user()->hasPermission('menu.pengajuan-dana')
                || auth()->user()->hasPermission('menu.inbox-approval')
                || !empty($inboxPositionIds);
            $canSeeBudgetChangeApprovals = auth()->user()->hasPermission('menu.pencairan-dana')
                || auth()->user()->isSuperAdmin()
                || \App\Models\BudgetProgramApprovalPosition::whereIn(
                    'step2_position_id',
                    auth()->user()->employee?->activePositions()->pluck('position_id') ?? []
                )->exists();
            $budgetChangeApprovalCount = $canSeeBudgetChangeApprovals
                ? app(\App\Services\BudgetProgramChangeService::class)->pendingFor(auth()->user())->count()
                : 0;
            $topupOrgIds = auth()->user()->organizationIds();
            $canSeeTopupApprovals = auth()->user()->hasPermission('menu.pencairan-dana')
                && ($topupOrgIds === null || auth()->user()->isSuperAdmin()
                    || \App\Models\Organization::whereIn('parent_id', $topupOrgIds)->exists());
            $topupApprovalCount = $canSeeTopupApprovals
                ? \App\Models\CashTopupRequest::where('status', 'pending')
                    ->whereHas('requestingOrganization', fn($q) => $q->when($topupOrgIds !== null, fn($sq) => $sq->whereIn('parent_id', $topupOrgIds)))
                    ->count()
                : 0;
            $approvalActive = request()->routeIs('fund-approvals.*') || request()->routeIs('budget-program-change-requests.*') || request()->routeIs('cash-topup-requests.*');
        @endphp
        @if($canSeeInboxApproval || $canSeeBudgetChangeApprovals || $canSeeTopupApprovals)
        <div>
            <div class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg cursor-pointer text-[0.835rem] transition-all relative
                        {{ $approvalActive ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}"
                 onclick="toggleSubmenu('sub-approval')">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="{{ $approvalActive ? 'text-orange-300' : 'opacity-80' }}">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                Approval
                @php $totalApprovalCount = $inboxWaitingCount + $budgetChangeApprovalCount + $topupApprovalCount; @endphp
                @if($totalApprovalCount > 0)
                <span class="ml-auto mr-1.5 inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $totalApprovalCount }}</span>
                @endif
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="transition-transform duration-200 {{ $totalApprovalCount > 0 ? '' : 'ml-auto' }}" id="arrow-approval">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>
            <div class="nav-submenu {{ $approvalActive ? 'open' : '' }} hidden" id="sub-approval">
                @if($canSeeInboxApproval)
                <a href="{{ route('fund-approvals.inbox') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('fund-approvals.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">
                    Inbox Approval
                    @if($inboxWaitingCount > 0)
                    <span class="ml-auto inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $inboxWaitingCount }}</span>
                    @endif
                </a>
                @endif
                @if($canSeeBudgetChangeApprovals)
                <a href="{{ route('budget-program-change-requests.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('budget-program-change-requests.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">
                    Approval Program Kerja
                    @if($budgetChangeApprovalCount > 0)
                    <span class="ml-auto inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $budgetChangeApprovalCount }}</span>
                    @endif
                </a>
                @endif
                @if($canSeeTopupApprovals)
                <a href="{{ route('cash-topup-requests.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('cash-topup-requests.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">
                    Approval Saldo
                    @if($topupApprovalCount > 0)
                    <span class="ml-auto inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $topupApprovalCount }}</span>
                    @endif
                </a>
                @endif
            </div>
        </div>
        @endif

        @if(auth()->user()->hasPermission('menu.pencairan-dana'))
        @php
            // Jumlah pengajuan disetujui yang belum dicairkan (untuk badge sidebar)
            $financeOrgIds = auth()->user()->organizationIds();
            $pencairanWaitingCount = \App\Models\FundRequest::where('status', 'approved')
                ->whereNull('disbursed_at')
                ->when($financeOrgIds !== null, fn($q) => $q->whereIn('organization_id', $financeOrgIds))
                ->count();
            // Laporan penggunaan dana yang menunggu verifikasi Keuangan (untuk badge sidebar)
            $laporanWaitingCountFinance = \App\Models\FundReport::where('status', 'waiting')
                ->whereHas('fundRequest', fn($q) => $q->when($financeOrgIds !== null, fn($sq) => $sq->whereIn('organization_id', $financeOrgIds)))
                ->count();
            // Pengembalian dana yang sudah dibayar pengaju, menunggu dikonfirmasi Keuangan (untuk badge sidebar)
            $pengembalianWaitingCount = \App\Models\FundRefund::where('status', 'waiting')
                ->whereHas('fundRequest', fn($q) => $q->when($financeOrgIds !== null, fn($sq) => $sq->whereIn('organization_id', $financeOrgIds)))
                ->count();
            // Program pembayaran yang dananya sudah cair tapi belum dicek Keuangan (untuk badge sidebar)
            $pembayaranUncheckedCount = \App\Models\BudgetProgram::where('type', 'pembayaran')
                ->whereNull('payment_verified_at')
                ->whereHas('fundRequests', fn($q) => $q->whereNotNull('disbursed_at')->whereNotIn('status', \App\Models\FundRequest::VOID_STATUSES))
                ->when($financeOrgIds !== null, fn($q) => $q->whereHas('budgetAllocation.department', fn($d) => $d->whereIn('organization_id', $financeOrgIds)))
                ->count();
            // "Pengajuan Saldo" di sini cuma buat user yang benar-benar berperan di organisasi
            // anak (Kampus/STMIK) -- Yayasan/superadmin sudah punya "Approval Saldo" di menu
            // Approval, supaya tidak dua menu berbeda sama-sama aktif untuk halaman yang sama.
            $canRequestTopupNav = $financeOrgIds !== null
                && \App\Models\Organization::whereNotNull('parent_id')->whereIn('id', $financeOrgIds)->exists();
        @endphp
        <div>
            <div class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg cursor-pointer text-[0.835rem] transition-all relative
                        {{ request()->routeIs('finance.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}"
                 onclick="toggleSubmenu('sub-finance')">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="{{ request()->routeIs('finance.*') ? 'text-orange-300' : 'opacity-80' }}">
                    <rect x="1" y="4" width="22" height="16" rx="2" ry="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <line x1="1" y1="10" x2="23" y2="10" stroke-linecap="round"/>
                </svg>
                Keuangan
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="ml-auto transition-transform duration-200" id="arrow-finance">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>
            <div class="nav-submenu {{ request()->routeIs('finance.*') ? 'open' : '' }} hidden" id="sub-finance">
                <a href="{{ route('finance.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('finance.index') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">
                    Pencairan Dana
                    @if($pencairanWaitingCount > 0)
                    <span class="ml-auto inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $pencairanWaitingCount }}</span>
                    @endif
                </a>
                <a href="{{ route('finance.laporan') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('finance.laporan*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">
                    Verifikasi Laporan
                    @if($laporanWaitingCountFinance > 0)
                    <span class="ml-auto inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $laporanWaitingCountFinance }}</span>
                    @endif
                </a>
                <a href="{{ route('finance.pengembalian') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('finance.pengembalian*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">
                    Pengembalian Dana
                    @if($pengembalianWaitingCount > 0)
                    <span class="ml-auto inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $pengembalianWaitingCount }}</span>
                    @endif
                </a>
                <a href="{{ route('finance.verifikasi-pembayaran') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('finance.verifikasi-pembayaran*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">
                    Verifikasi Pembayaran
                    @if($pembayaranUncheckedCount > 0)
                    <span class="ml-auto inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold leading-none">{{ $pembayaranUncheckedCount }}</span>
                    @endif
                </a>
                @if($canRequestTopupNav)
                <a href="{{ route('cash-topup-requests.index') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('cash-topup-requests.*') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Pengajuan Saldo</a>
                @endif
            </div>
        </div>
        @endif

        @if(auth()->user()->hasPermission('menu.blokir-pengajuan'))
        <a href="{{ route('fund-request-blocks.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('fund-request-blocks.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('fund-request-blocks.*') ? 'text-orange-300' : 'opacity-80' }}">
                <rect x="3" y="11" width="18" height="10" rx="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0110 0v4"/>
            </svg>
            Blokir Pengajuan
        </a>
        @endif

        @if(auth()->user()->hasPermission('menu.rekonsiliasi-bank'))
        <a href="{{ route('bank-reconciliations.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('bank-reconciliations.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('bank-reconciliations.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            </svg>
            Rekonsiliasi Bank
        </a>
        @endif
        @endif

        {{-- AKUNTING --}}
        @if(auth()->user()->hasPermission('menu.jurnal-umum') || auth()->user()->hasPermission('menu.coa') || auth()->user()->hasPermission('menu.aset-tetap'))
        <div class="px-5 pt-4 pb-1.5 text-[0.65rem] font-semibold text-slate-400/70 tracking-[0.1em] uppercase">Akunting</div>

        @if(auth()->user()->hasPermission('menu.jurnal-umum'))
        <a href="{{ route('journal-entries.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('journal-entries.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('journal-entries.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Jurnal Umum
        </a>
        <a href="{{ route('journal-templates.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('journal-templates.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('journal-templates.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
            </svg>
            Template Jurnal
        </a>
        <a href="{{ route('beginning-balances.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('beginning-balances.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('beginning-balances.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 6l9-3 9 3M4 10h16M6 10v8m4-8v8m4-8v8m4-8v8M3 21h18"/>
            </svg>
            Saldo Awal
        </a>
        @endif

        @if(auth()->user()->hasPermission('menu.coa'))
        <a href="{{ route('accounts.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('accounts.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('accounts.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/>
            </svg>
            Bagan Akun
        </a>
        @endif

        @if(auth()->user()->hasPermission('menu.aset-tetap'))
        <a href="{{ route('fixed-assets.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('fixed-assets.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('fixed-assets.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18M13 21V11l6 3v7M9 9v.01M9 12v.01M9 15v.01"/>
            </svg>
            Aset Tetap
        </a>
        @endif
        @endif

        {{-- LAPORAN --}}
        @if(auth()->user()->hasPermission('menu.laporan') || auth()->user()->hasPermission('menu.laporan-akuntansi'))
        <div class="px-5 pt-4 pb-1.5 text-[0.65rem] font-semibold text-slate-400/70 tracking-[0.1em] uppercase">Laporan</div>
        <div>
            <div class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg cursor-pointer text-[0.835rem] transition-all relative
                        {{ request()->routeIs('reports.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}"
                 onclick="toggleSubmenu('sub-laporan')">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="{{ request()->routeIs('reports.*') ? 'text-orange-300' : 'opacity-80' }}">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Laporan Keuangan
                <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                    class="ml-auto transition-transform duration-200" id="arrow-laporan">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </div>
            <div class="nav-submenu {{ request()->routeIs('reports.*') ? 'open' : '' }} hidden" id="sub-laporan">
                @if(auth()->user()->hasPermission('menu.laporan'))
                <a href="{{ route('reports.fund-requests') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.fund-requests') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Pengajuan Dana</a>
                <a href="{{ route('reports.disbursements') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.disbursements') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Pencairan Dana</a>
                <a href="{{ route('reports.budget-realization') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.budget-realization') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Realisasi Anggaran</a>
                <a href="{{ route('reports.department-transactions') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.department-transactions') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Transaksi Departemen</a>
                <a href="{{ route('reports.monthly-realization') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.monthly-realization') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Realisasi Bulanan</a>
                <a href="{{ route('reports.detail-transactions') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.detail-transactions') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Detail Transaksi</a>
                @endif
                @if(auth()->user()->hasPermission('menu.laporan-akuntansi'))
                <a href="{{ route('reports.general-ledger') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.general-ledger') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Buku Besar</a>
                <a href="{{ route('reports.trial-balance') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.trial-balance') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Neraca Saldo</a>
                <a href="{{ route('reports.income-statement') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.income-statement') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Laba Rugi</a>
                <a href="{{ route('reports.balance-sheet') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.balance-sheet') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Neraca</a>
                <a href="{{ route('reports.cash-flow') }}"
                   class="nav-subitem flex items-center gap-2 py-[7px] px-4 pl-[46px] mx-2.5 rounded-lg no-underline text-[0.8rem] transition-all
                          {{ request()->routeIs('reports.cash-flow') ? 'active text-blue-300' : 'text-slate-400/80 hover:bg-white/5 hover:text-white' }}">Arus Kas</a>
                @endif
            </div>
        </div>
        @endif

        {{-- SISTEM --}}
        @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('menu.users') || auth()->user()->hasPermission('menu.role-permissions') || auth()->user()->hasPermission('menu.audit-logs'))
        <div class="px-5 pt-4 pb-1.5 text-[0.65rem] font-semibold text-slate-400/70 tracking-[0.1em] uppercase">Sistem</div>

        @if(auth()->user()->hasPermission('menu.users'))
        <a href="{{ route('users.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('users.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('users.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            Manajemen User
        </a>
        @endif

        @if(auth()->user()->hasPermission('menu.role-permissions'))
        <a href="{{ route('role-permissions.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('role-permissions.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('role-permissions.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            Setting Permission
        </a>
        @endif

        @if(auth()->user()->isSuperAdmin() || auth()->user()->hasPermission('menu.audit-logs'))
        <a href="{{ route('audit-logs.index') }}"
           class="nav-item flex items-center gap-2.5 px-5 py-[9px] mx-2.5 rounded-lg no-underline text-[0.835rem] transition-all relative
                  {{ request()->routeIs('audit-logs.*') ? 'active bg-orange-500/[0.15] text-white font-[550]' : 'text-slate-300/85 font-[450] hover:bg-white/10 hover:text-white' }}">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"
                class="{{ request()->routeIs('audit-logs.*') ? 'text-orange-300' : 'opacity-80' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
            </svg>
            Audit Log
        </a>
        @endif
        @endif


    </nav>

    {{-- User card --}}
    <div class="p-4 border-t border-white/[0.07]">
        <div class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl bg-white/[0.06] cursor-pointer hover:bg-white/10 transition-colors">
            <div class="w-[34px] h-[34px] rounded-[9px] flex items-center justify-center font-bold text-[0.8rem] text-white flex-shrink-0"
                style="background: linear-gradient(135deg, #ea580c, #f97316);">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-white text-[0.8rem] font-semibold truncate">{{ auth()->user()->name }}</div>
                {{-- Tampilkan jabatan; kalau tidak punya jabatan aktif, baru pakai role --}}
                <div class="text-blue-300 text-[0.68rem] mt-px truncate">
                    {{ auth()->user()->employee?->activePosition?->position?->name ?? (auth()->user()->activeRole()?->name ?? '-') }}
                </div>
                @if(auth()->user()->hasMultipleRoles())
                <a href="{{ route('role-select.show') }}" class="text-orange-300 text-[0.64rem] mt-0.5 inline-flex items-center gap-1 no-underline hover:text-orange-200 transition-colors">
                    <svg width="10" height="10" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Ganti Role
                </a>
                @endif
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Logout"
                    class="bg-transparent border-0 cursor-pointer text-slate-400/70 p-1 rounded-md flex items-center hover:text-red-400 transition-colors">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</aside>

{{-- MAIN WRAPPER --}}
<div class="main-wrapper ml-[260px] min-h-screen flex flex-col">

    {{-- HEADER --}}
    <header class="bg-white border-b border-slate-200 px-6 h-[60px] flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-3.5">
            {{-- Mobile hamburger --}}
            <button onclick="openSidebar()"
                class="lg:hidden bg-transparent border-0 cursor-pointer p-1.5 rounded-lg text-slate-500">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            {{-- Breadcrumb / Page title --}}
            <div>
                <h1 class="text-[0.95rem] font-semibold text-slate-900 m-0 leading-tight">{{ $title ?? 'Dashboard' }}</h1>
                @isset($breadcrumb)
                <div class="text-[0.72rem] text-slate-400 mt-px">{{ $breadcrumb }}</div>
                @endisset
            </div>
        </div>

        {{-- Header Right --}}
        <div class="flex items-center gap-2.5">
            @php
                $activeRole    = auth()->user()->activeRole();
                $headerOrgIds  = auth()->user()->organizationIds();
                if ($headerOrgIds === null) {
                    $orgLabel = 'Semua Organisasi';
                } else {
                    $orgLabel = \App\Models\Organization::whereIn('id', $headerOrgIds)->pluck('name')->join(', ') ?: '-';
                }
            @endphp

            {{-- Role badge --}}
            @if(auth()->user()->hasMultipleRoles())
            <div class="px-3 py-1.5 rounded-full bg-orange-50 border border-orange-200 text-[0.72rem] font-semibold text-orange-700">
                {{ $activeRole?->name ?? '-' }}
            </div>
            @endif

            {{-- Org badge --}}
            <div class="px-3 py-1.5 rounded-full bg-blue-50 border border-blue-200 text-[0.72rem] font-semibold text-blue-700">
                {{ $orgLabel }}
            </div>

            {{-- Notification --}}
            <div class="relative" id="notif-wrap">
                <button type="button" onclick="toggleNotifDropdown()" class="relative w-9 h-9 rounded-[9px] bg-slate-50 border border-slate-200 flex items-center justify-center cursor-pointer text-slate-500 hover:bg-slate-100 transition-colors">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <span id="notif-badge" class="hidden absolute top-[5px] right-[5px] min-w-[15px] h-[15px] px-[3px] rounded-full bg-orange-500 border-2 border-white text-white text-[9px] font-bold leading-[11px] text-center"></span>
                </button>

                {{-- Dropdown --}}
                <div id="notif-dropdown" class="hidden absolute right-0 top-[calc(100%+8px)] w-[340px] max-h-[420px] bg-white rounded-xl shadow-2xl border border-slate-100 overflow-hidden z-50">
                    <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-800">Notifikasi</span>
                        <a href="{{ route('notifications.index') }}" class="text-[11px] font-semibold text-orange-500 no-underline hover:underline">Lihat semua</a>
                    </div>
                    <div id="notif-list" class="overflow-y-auto max-h-[340px]">
                        <div class="px-4 py-8 text-center text-xs text-slate-400">Memuat...</div>
                    </div>
                </div>
            </div>

            {{-- Avatar --}}
            <div class="w-9 h-9 rounded-[9px] flex items-center justify-center font-bold text-[0.8rem] text-white cursor-pointer"
                style="background: linear-gradient(135deg, #0d2d6b, #1a4fad);">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
        </div>
    </header>

    {{-- PAGE CONTENT --}}
    <main class="px-7 py-7 flex-1">
        {{ $slot }}
    </main>

</div>

{{-- CONFIRM MODAL --}}
<div id="confirm-overlay"
    class="hidden fixed inset-0 z-[999] bg-slate-900/50 backdrop-blur-sm items-center justify-center">
    <div id="confirm-box"
        class="bg-white rounded-2xl w-[380px] max-w-[90vw] shadow-2xl overflow-hidden scale-95 opacity-0 transition-all duration-[180ms]">
        {{-- Header --}}
        <div class="p-5 pb-0 flex items-start gap-3.5">
            <div id="confirm-icon" class="w-[42px] h-[42px] rounded-xl flex-shrink-0 bg-red-50 flex items-center justify-center">
                <svg width="20" height="20" fill="none" stroke="#dc2626" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </div>
            <div>
                <div id="confirm-title" class="text-[0.97rem] font-bold text-slate-900">Hapus Data</div>
                <div id="confirm-message" class="text-[0.82rem] text-slate-500 mt-1 leading-relaxed"></div>
            </div>
        </div>

        {{-- Warning note --}}
        <div id="confirm-warning" class="mx-5 mt-3.5 px-3 py-2.5 bg-orange-50 border border-orange-200 rounded-lg flex items-center gap-2">
            <svg width="14" height="14" fill="none" stroke="#c2410c" stroke-width="2" viewBox="0 0 24 24" class="flex-shrink-0">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span id="confirm-warning-text" class="text-[0.75rem] text-orange-700 font-medium">Tindakan ini tidak dapat dibatalkan.</span>
        </div>

        {{-- Buttons --}}
        <div class="px-5 py-4 flex gap-2 justify-end">
            <button onclick="closeConfirm()"
                class="px-5 py-2.5 rounded-xl text-[0.83rem] font-medium text-slate-700 bg-slate-100 border border-slate-200 cursor-pointer hover:bg-slate-200 transition-colors">
                Batal
            </button>
            <button id="confirm-btn" onclick="submitConfirm()"
                class="px-5 py-2.5 rounded-xl text-[0.83rem] font-semibold text-white border-0 cursor-pointer shadow-sm hover:shadow-md hover:-translate-y-px transition-all flex items-center gap-1.5">
                <span id="confirm-btn-label">Ya, Hapus</span>
            </button>
        </div>
    </div>
</div>

<script>
    // ── Confirm Modal ──────────────────────────────────────
    let _confirmForm = null;
    let _confirmCallback = null;

    function confirmDelete(formId, name) {
        _confirmForm = document.getElementById(formId);
        _confirmCallback = null;
        document.getElementById('confirm-message').innerHTML =
            'Yakin ingin menghapus <strong>"' + name + '"</strong>?';
        _showConfirm('Hapus Data', '#fef2f2', '#dc2626', 'Ya, Hapus', '#ef4444', '#dc2626', 'Tindakan ini tidak dapat dibatalkan.');
    }

    function confirmModal(title, message, callback, btnLabel, warningText) {
        _confirmForm = null;
        _confirmCallback = callback;
        document.getElementById('confirm-message').innerHTML = message;
        _showConfirm(title, '#fffbeb', '#d97706', btnLabel || 'Ya, Lanjutkan', '#f97316', '#ea580c', warningText || null);
    }

    function _showConfirm(title, iconBg, iconColor, btnLabel, btnFrom, btnTo, warningText) {
        document.getElementById('confirm-title').textContent = title;
        document.getElementById('confirm-icon').style.background = iconBg;
        document.getElementById('confirm-icon').querySelector('svg').style.stroke = iconColor;
        document.getElementById('confirm-btn-label').textContent = btnLabel;
        document.getElementById('confirm-btn').style.background =
            'linear-gradient(to bottom right, ' + btnFrom + ', ' + btnTo + ')';
        const warn = document.getElementById('confirm-warning');
        if (warningText) {
            document.getElementById('confirm-warning-text').textContent = warningText;
            warn.style.display = 'flex';
        } else {
            warn.style.display = 'none';
        }
        const overlay = document.getElementById('confirm-overlay');
        overlay.style.display = 'flex';
        setTimeout(() => {
            const box = document.getElementById('confirm-box');
            box.style.transform = 'scale(1)';
            box.style.opacity   = '1';
        }, 10);
    }

    function closeConfirm() {
        const box     = document.getElementById('confirm-box');
        const overlay = document.getElementById('confirm-overlay');
        box.style.transform = 'scale(0.95)';
        box.style.opacity   = '0';
        setTimeout(() => { overlay.style.display = 'none'; }, 180);
        _confirmForm = null;
    }

    function submitConfirm() {
        if (_confirmCallback) { closeConfirm(); _confirmCallback(); }
        else if (_confirmForm) _confirmForm.submit();
    }

    document.getElementById('confirm-overlay').addEventListener('click', function(e) {
        if (e.target === this) closeConfirm();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeConfirm();
    });

    // ── Sidebar ────────────────────────────────────────────
    function toggleSubmenu(id) {
        const sub = document.getElementById(id);
        const arrowId = id.replace('sub-', 'arrow-');
        const arrow = document.getElementById(arrowId);
        const isOpen = !sub.classList.contains('hidden');
        sub.classList.toggle('hidden');
        if (arrow) arrow.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(180deg)';
    }

    function openSidebar() {
        document.getElementById('sidebar').classList.add('open');
        document.getElementById('sidebar-overlay').classList.add('show');
        document.getElementById('sidebar-overlay').classList.remove('hidden');
    }
    function closeSidebar() {
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('sidebar-overlay').classList.remove('show');
        document.getElementById('sidebar-overlay').classList.add('hidden');
    }

    // Auto-open submenu if active
    document.querySelectorAll('.nav-submenu').forEach(sub => {
        if (sub.querySelector('.active')) {
            sub.classList.remove('hidden');
            const arrowId = sub.id.replace('sub-', 'arrow-');
            const arrow = document.getElementById(arrowId);
            if (arrow) arrow.style.transform = 'rotate(180deg)';
        }
    });

    // Scroll sidebar so the active menu item is visible without manual scrolling
    const activeNavEl = document.querySelector('.sidebar-nav .nav-item.active, .sidebar-nav .nav-subitem.active');
    if (activeNavEl) {
        activeNavEl.scrollIntoView({ block: 'center' });
    }

    // ── Notifikasi ─────────────────────────────────────────
    const notifCsrf = '{{ csrf_token() }}';

    function toggleNotifDropdown() {
        const dd = document.getElementById('notif-dropdown');
        const isHidden = dd.classList.contains('hidden');
        dd.classList.toggle('hidden');
        if (isHidden) loadNotifications();
    }

    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('notif-wrap');
        if (wrap && !wrap.contains(e.target)) {
            document.getElementById('notif-dropdown').classList.add('hidden');
        }
    });

    function renderNotifList(items) {
        const list = document.getElementById('notif-list');
        if (!items.length) {
            list.innerHTML = '<div class="px-4 py-8 text-center text-xs text-slate-400">Belum ada notifikasi.</div>';
            return;
        }
        list.innerHTML = items.map(function (n) {
            const dot = n.read ? '' : '<span class="w-1.5 h-1.5 rounded-full bg-orange-400 flex-shrink-0 mt-1.5"></span>';
            return '<button type="button" onclick="readNotif(\'' + n.id + '\', \'' + n.url + '\')" ' +
                'class="w-full text-left px-4 py-3 flex items-start gap-2 border-0 border-b border-slate-50 last:border-0 cursor-pointer hover:bg-slate-50 transition-colors ' + (n.read ? '' : 'bg-orange-50/40') + '">' +
                dot +
                '<div class="flex-1 min-w-0">' +
                '<div class="font-mono text-[10px] font-bold text-slate-400">' + (n.reference || '') + '</div>' +
                '<div class="text-xs font-semibold text-slate-800 mt-0.5 leading-snug">' + (n.title || '') + '</div>' +
                '<div class="text-[10px] text-slate-400 mt-1">' + n.created_at + '</div>' +
                '</div></button>';
        }).join('');
    }

    function loadNotifications() {
        fetch('{{ route("notifications.recent") }}', { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                updateNotifBadge(data.unread_count);
                renderNotifList(data.notifications);
            });
    }

    function updateNotifBadge(count) {
        const badge = document.getElementById('notif-badge');
        if (count > 0) {
            badge.textContent = count > 9 ? '9+' : count;
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    }

    function readNotif(id, url) {
        fetch('/notifications/' + id + '/read', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': notifCsrf, 'Accept': 'application/json' },
        }).then(() => { window.location.href = url && url !== '#' ? url : '{{ route("notifications.index") }}'; });
    }

    updateNotifBadge({{ auth()->user()->unreadNotifications()->count() }});
    setInterval(loadNotifications, 60000);
</script>

</body>
</html>
