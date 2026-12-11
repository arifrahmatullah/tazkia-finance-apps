<?php

namespace App\Services;

use App\Models\Account;
use App\Models\CashTopupRequest;
use App\Models\FundRefund;
use App\Models\FundReport;
use App\Models\FundRequest;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Posting jurnal otomatis untuk siklus dana, mengikuti perlakuan aplikasi
 * keuangan lama (Java):
 *
 *  - Pencairan kegiatan/pengadaan  : Dr Uang Muka          / Cr Bank
 *  - Pencairan pembayaran          : Dr Beban (per akun)   / Cr Bank
 *  - Laporan disetujui             : Dr Beban (per akun)   / Cr Uang Muka (sebesar terpakai)
 *  - Pengembalian dikonfirmasi     : Dr Bank               / Cr Uang Muka (sebesar sisa)
 *
 * "Per akun": debit dipecah mengikuti akun-akun di rincian kegiatan yang
 * benar-benar diajukan (fund_request_details) -- rincian dengan akun yang
 * sama digabung jadi satu baris, akun berbeda jadi baris terpisah. Untuk
 * realisasi laporan (amount_used bisa < amount diajukan), porsi tiap akun
 * dialokasikan proporsional terhadap nominal yang direncanakan per akun.
 * Kalau pengajuan tidak punya rincian per baris (data lama sebelum fitur
 * ini ada), jatuh balik ke satu akun representatif (expenseAccount()).
 *
 * Semua method mengembalikan [JournalEntry|null, string|null $warning].
 * Jika akun yang dibutuhkan tidak ada di COA organisasi, jurnal dilewati
 * dengan pesan peringatan — proses bisnisnya tidak diblokir.
 */
class FundJournalService
{
    public const ADVANCE_CODES = [
        'kegiatan'  => '1.1.03.00.01', // Uang Muka Kegiatan
        'pengadaan' => '1.1.03.00.02', // Uang Muka Pengadaan Barang dan Jasa
    ];

    public function postDisbursement(FundRequest $fundRequest, User $user): array
    {
        $fundRequest->loadMissing(['budgetProgram.details', 'disburseAccount', 'details.account']);

        if ($existing = $this->existingEntry('fund_request.disbursement', $fundRequest->id)) {
            return [$existing, null];
        }

        $type = $fundRequest->budgetProgram?->type;
        if (!$type) {
            return [null, 'Jurnal tidak dibuat: program kerja belum memiliki jenis (pengadaan/kegiatan/pembayaran).'];
        }

        $bank = $fundRequest->disburseAccount;
        if (!$bank) {
            return [null, 'Jurnal tidak dibuat: rekening pencairan tidak ditemukan.'];
        }

        $amount = (float) $fundRequest->amount;

        if ($type === 'pembayaran') {
            $description = 'Pembayaran langsung ' . $fundRequest->reference . ' — ' . $fundRequest->title;

            $splitLines = $this->splitAccountAmounts($fundRequest->details, $amount);
            if ($splitLines) {
                $entry = $this->createSplitEntry(
                    $fundRequest->organization_id, $user, 'fund_request.disbursement', $fundRequest->id,
                    $description, $splitLines, $bank, $amount,
                );
                return [$entry, null];
            }

            $debit = $this->expenseAccount($fundRequest);
            if (!$debit) {
                return [null, 'Jurnal tidak dibuat: akun beban belum diatur pada program kerja "' . $fundRequest->budgetProgram->name . '".'];
            }

            $entry = $this->createEntry(
                $fundRequest->organization_id, $user, 'fund_request.disbursement', $fundRequest->id,
                $description, $debit, $bank, $amount,
            );
            return [$entry, null];
        }

        $debit = $this->advanceAccount($fundRequest->organization_id, $type);
        if (!$debit) {
            return [null, 'Jurnal tidak dibuat: akun "' . $this->advanceName($type) . '" (' . self::ADVANCE_CODES[$type] . ') belum ada di COA organisasi ini.'];
        }
        $description = 'Pencairan uang muka ' . $fundRequest->reference . ' — ' . $fundRequest->title;

        $entry = $this->createEntry(
            $fundRequest->organization_id,
            $user,
            'fund_request.disbursement',
            $fundRequest->id,
            $description,
            $debit,
            $bank,
            $amount,
        );

        return [$entry, null];
    }

    public function postReportApproval(FundReport $fundReport, User $user): array
    {
        $fundReport->loadMissing('fundRequest.budgetProgram.details', 'fundRequest.details.account');
        $fundRequest = $fundReport->fundRequest;

        if ($existing = $this->existingEntry('fund_report.approval', $fundReport->id)) {
            return [$existing, null];
        }

        $type = $fundRequest->budgetProgram?->type;
        if (!in_array($type, ['kegiatan', 'pengadaan'], true)) {
            // Pembayaran dibebankan penuh saat pencairan; tanpa jenis tidak ada uang muka
            return [null, null];
        }

        $advance = $this->advanceAccount($fundRequest->organization_id, $type);
        if (!$advance) {
            return [null, 'Jurnal realisasi tidak dibuat: akun "' . $this->advanceName($type) . '" (' . self::ADVANCE_CODES[$type] . ') belum ada di COA organisasi ini.'];
        }

        $amountUsed  = (float) $fundReport->amount_used;
        $description = 'Realisasi laporan dana ' . $fundRequest->reference . ' — ' . $fundRequest->title;

        // Dipecah proporsional per akun sesuai porsi rencana masing-masing di rincian yang
        // diajukan -- misal rencana 60% Bensin/40% Konsumsi, dan yang kepakai cuma 80% dari
        // total diajukan, maka realisasinya 80% dari porsi masing-masing akun tsb.
        $splitLines = $this->splitAccountAmounts($fundRequest->details, $amountUsed);
        if ($splitLines) {
            $entry = $this->createSplitEntry(
                $fundRequest->organization_id, $user, 'fund_report.approval', $fundReport->id,
                $description, $splitLines, $advance, $amountUsed,
            );
            return [$entry, null];
        }

        $expense = $this->expenseAccount($fundRequest);
        if (!$expense) {
            return [null, 'Jurnal realisasi tidak dibuat: akun beban belum diatur pada program kerja "' . $fundRequest->budgetProgram->name . '".'];
        }

        $entry = $this->createEntry(
            $fundRequest->organization_id,
            $user,
            'fund_report.approval',
            $fundReport->id,
            $description,
            $expense,
            $advance,
            $amountUsed,
        );

        return [$entry, null];
    }

    public function postRefundConfirmation(FundRefund $fundRefund, User $user): array
    {
        $fundRefund->loadMissing(['fundRequest.budgetProgram', 'refundAccount']);
        $fundRequest = $fundRefund->fundRequest;

        if ($existing = $this->existingEntry('fund_refund.confirmation', $fundRefund->id)) {
            return [$existing, null];
        }

        $type = $fundRequest->budgetProgram?->type;
        if (!in_array($type, ['kegiatan', 'pengadaan'], true)) {
            return [null, null];
        }

        $advance = $this->advanceAccount($fundRequest->organization_id, $type);
        if (!$advance) {
            return [null, 'Jurnal pengembalian tidak dibuat: akun "' . $this->advanceName($type) . '" (' . self::ADVANCE_CODES[$type] . ') belum ada di COA organisasi ini.'];
        }

        $bank = $fundRefund->refundAccount;
        if (!$bank) {
            return [null, 'Jurnal pengembalian tidak dibuat: rekening tujuan pengembalian tidak ditemukan.'];
        }

        $entry = $this->createEntry(
            $fundRequest->organization_id,
            $user,
            'fund_refund.confirmation',
            $fundRefund->id,
            'Pengembalian sisa dana ' . $fundRequest->reference . ' — ' . $fundRequest->title,
            $bank,
            $advance,
            (float) $fundRefund->amount,
        );

        return [$entry, null];
    }

    // Posting saldo yang disetujui Yayasan: DUA jurnal terpisah (beda organisasi), sama
    // seperti transfer antar-perusahaan biasa -- masing-masing sisi mencatat sesuai akun yang
    // dipilih sendiri saat itu (Kampus/STMIK saat mengajukan, Yayasan saat approve):
    //   - Sisi Kampus/STMIK : Dr rekening tujuan (target_account)     / Cr akun lawan Kampus (source_credit_account)
    //   - Sisi Yayasan      : Dr akun lawan Yayasan (yayasan_debit)   / Cr rekening sumber Yayasan (yayasan_source)
    // Dua source_type berbeda dipakai (meski source_id sama) supaya existingEntry() bisa
    // menemukan masing-masing entry secara independen kalau approve() dipanggil ulang.
    public function postCashTopupApproval(CashTopupRequest $topup, User $user, ?string $entryDate = null): array
    {
        // load() (bukan loadMissing()) karena caller baru saja update() kolom yayasan_source_account_id
        // / yayasan_debit_account_id di instance yang sama -- loadMissing() akan melewatkan relasi yang
        // sebelumnya sempat ke-cache null (mis. dari show() sebelum approval) walau kolomnya sudah terisi.
        $topup->load(['requestingOrganization', 'targetAccount', 'sourceCreditAccount', 'yayasanSourceAccount', 'yayasanDebitAccount']);

        $amount = (float) $topup->amount;
        $desc   = 'Pengajuan saldo ' . $topup->reference . ' -- ' . $topup->requestingOrganization->name;

        $childEntry = $this->existingEntry('cash_topup_request.child', $topup->id);
        if (!$childEntry) {
            $childEntry = $this->createEntry(
                $topup->requesting_organization_id,
                $user,
                'cash_topup_request.child',
                $topup->id,
                $desc,
                $topup->targetAccount,
                $topup->sourceCreditAccount,
                $amount,
                $entryDate,
            );
        }

        $yayasanEntry = $this->existingEntry('cash_topup_request.yayasan', $topup->id);
        if (!$yayasanEntry) {
            $yayasanEntry = $this->createEntry(
                $topup->yayasanDebitAccount->organization_id,
                $user,
                'cash_topup_request.yayasan',
                $topup->id,
                $desc,
                $topup->yayasanDebitAccount,
                $topup->yayasanSourceAccount,
                $amount,
                $entryDate,
            );
        }

        return [$childEntry, $yayasanEntry, null];
    }

    public function hasAdvanceAccount(string $organizationId, string $type): bool
    {
        return isset(self::ADVANCE_CODES[$type]) && $this->advanceAccount($organizationId, $type) !== null;
    }

    /**
     * Koreksi jurnal pencairan saat jenis program berubah dari "pembayaran" ke kegiatan/pengadaan
     * SETELAH dana cair: pencairan lama sudah membebankan dana langsung ke akun Beban, padahal
     * seharusnya masuk Uang Muka dulu (beban baru diakui saat laporan disetujui). Jurnal koreksi:
     * Dr Uang Muka (jenis baru) / Cr akun-akun Beban yang dulu didebit -- nominal per akun persis
     * sama dengan sisi debit jurnal pencairan asli. Idempoten per pengajuan.
     */
    public function correctPaymentToAdvance(FundRequest $fundRequest, string $newType, User $user): array
    {
        if ($existing = $this->existingEntry('fund_request.type_correction', $fundRequest->id)) {
            return [$existing, null];
        }

        $original = $this->existingEntry('fund_request.disbursement', $fundRequest->id);
        if (!$original) {
            return [null, 'Jurnal koreksi ' . $fundRequest->reference . ' tidak dibuat: jurnal pencairan aslinya tidak ditemukan (kemungkinan dulu dilewati).'];
        }

        $advance = $this->advanceAccount($fundRequest->organization_id, $newType);
        if (!$advance) {
            return [null, 'Jurnal koreksi ' . $fundRequest->reference . ' tidak dibuat: akun "' . $this->advanceName($newType) . '" belum ada di COA organisasi ini.'];
        }

        $expenseLines = $original->lines()->where('debit', '>', 0)->get();
        $total = (float) $expenseLines->sum('debit');
        if ($total <= 0) {
            return [null, 'Jurnal koreksi ' . $fundRequest->reference . ' tidak dibuat: jurnal pencairan asli tidak punya sisi debit.'];
        }

        $description = 'Koreksi jenis program (pembayaran -> ' . $newType . ') ' . $fundRequest->reference . ' — ' . $fundRequest->title;

        $entry = DB::transaction(function () use ($fundRequest, $user, $advance, $expenseLines, $total, $description) {
            $date = now()->toDateString();

            $entry = JournalEntry::create([
                'organization_id' => $fundRequest->organization_id,
                'entry_date'      => $date,
                'reference'       => JournalEntry::generateReference($fundRequest->organization_id, $date),
                'description'     => $description,
                'status'          => 'posted',
                'source_type'     => 'fund_request.type_correction',
                'source_id'       => $fundRequest->id,
                'created_by'      => $user->id,
                'posted_at'       => now(),
                'posted_by'       => $user->id,
            ]);

            JournalEntryLine::create([
                'journal_entry_id' => $entry->id,
                'account_id'       => $advance->id,
                'description'      => $description,
                'debit'            => $total,
                'credit'           => 0,
                'sort_order'       => 0,
            ]);

            $sort = 1;
            foreach ($expenseLines as $line) {
                JournalEntryLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id'       => $line->account_id,
                    'description'      => $description,
                    'debit'            => 0,
                    'credit'           => $line->debit,
                    'sort_order'       => $sort++,
                ]);
            }

            return $entry;
        });

        return [$entry, null];
    }

    private function createEntry(
        string $organizationId,
        User $user,
        string $sourceType,
        string $sourceId,
        string $description,
        Account $debitAccount,
        Account $creditAccount,
        float $amount,
        ?string $entryDate = null,
    ): JournalEntry {
        return DB::transaction(function () use ($organizationId, $user, $sourceType, $sourceId, $description, $debitAccount, $creditAccount, $amount, $entryDate) {
            $date = $entryDate ?? now()->toDateString();

            $entry = JournalEntry::create([
                'organization_id' => $organizationId,
                'entry_date'      => $date,
                'reference'       => JournalEntry::generateReference($organizationId, $date),
                'description'     => $description,
                'status'          => 'posted',
                'source_type'     => $sourceType,
                'source_id'       => $sourceId,
                'created_by'      => $user->id,
                'posted_at'       => now(),
                'posted_by'       => $user->id,
            ]);

            JournalEntryLine::create([
                'journal_entry_id' => $entry->id,
                'account_id'       => $debitAccount->id,
                'description'      => $description,
                'debit'            => $amount,
                'credit'           => 0,
                'sort_order'       => 0,
            ]);

            JournalEntryLine::create([
                'journal_entry_id' => $entry->id,
                'account_id'       => $creditAccount->id,
                'description'      => $description,
                'debit'            => 0,
                'credit'           => $amount,
                'sort_order'       => 1,
            ]);

            return $entry;
        });
    }

    // Sama seperti createEntry(), tapi sisi debit boleh lebih dari satu baris --
    // satu baris per akun berbeda (dari splitAccountAmounts()).
    private function createSplitEntry(
        string $organizationId,
        User $user,
        string $sourceType,
        string $sourceId,
        string $description,
        Collection $debitLines,
        Account $creditAccount,
        float $totalAmount,
    ): JournalEntry {
        return DB::transaction(function () use ($organizationId, $user, $sourceType, $sourceId, $description, $debitLines, $creditAccount, $totalAmount) {
            $date = now()->toDateString();

            $entry = JournalEntry::create([
                'organization_id' => $organizationId,
                'entry_date'      => $date,
                'reference'       => JournalEntry::generateReference($organizationId, $date),
                'description'     => $description,
                'status'          => 'posted',
                'source_type'     => $sourceType,
                'source_id'       => $sourceId,
                'created_by'      => $user->id,
                'posted_at'       => now(),
                'posted_by'       => $user->id,
            ]);

            $sort = 0;
            foreach ($debitLines as $line) {
                JournalEntryLine::create([
                    'journal_entry_id' => $entry->id,
                    'account_id'       => $line['account']->id,
                    'description'      => $description,
                    'debit'            => $line['amount'],
                    'credit'           => 0,
                    'sort_order'       => $sort++,
                ]);
            }

            JournalEntryLine::create([
                'journal_entry_id' => $entry->id,
                'account_id'       => $creditAccount->id,
                'description'      => $description,
                'debit'            => 0,
                'credit'           => $totalAmount,
                'sort_order'       => $sort,
            ]);

            return $entry;
        });
    }

    // Kelompokkan rincian pengajuan (fund_request_details) per akun, lalu alokasikan
    // $targetTotal ke tiap kelompok proporsional terhadap porsi rencananya masing-masing
    // (baris terakhir menyerap sisa pembulatan supaya totalnya pas sama dengan $targetTotal).
    // Rincian dengan akun sama otomatis tergabung jadi satu baris. Null kalau pengajuan
    // tidak punya rincian per baris sama sekali (data lama) atau tidak ada akun valid --
    // caller lalu jatuh balik ke satu akun representatif (expenseAccount()).
    private function splitAccountAmounts(Collection $details, float $targetTotal): ?Collection
    {
        $details = $details->filter(fn($d) => $d->account_id && $d->account);
        if ($details->isEmpty()) {
            return null;
        }

        $grandTotal = (float) $details->sum('total_amount');
        if ($grandTotal <= 0) {
            return null;
        }

        $groups = $details->groupBy('account_id')->values();
        $lines = collect();
        $allocated = 0.0;
        $lastIndex = $groups->count() - 1;

        foreach ($groups as $i => $group) {
            $account = $group->first()->account;

            if ($i === $lastIndex) {
                $amount = round($targetTotal - $allocated, 2);
            } else {
                $share = (float) $group->sum('total_amount') / $grandTotal;
                $amount = round($targetTotal * $share, 2);
                $allocated += $amount;
            }

            if ($amount > 0) {
                $lines->push(['account' => $account, 'amount' => $amount]);
            }
        }

        return $lines->isEmpty() ? null : $lines;
    }

    private function existingEntry(string $sourceType, string $sourceId): ?JournalEntry
    {
        return JournalEntry::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();
    }

    private function advanceAccount(string $organizationId, string $type): ?Account
    {
        return Account::where('organization_id', $organizationId)
            ->where('code', self::ADVANCE_CODES[$type])
            ->where('is_active', true)
            ->where('is_header', false)
            ->first();
    }

    private function advanceName(string $type): string
    {
        return $type === 'kegiatan' ? 'Uang Muka Kegiatan' : 'Uang Muka Pengadaan Barang dan Jasa';
    }

    // Akun beban program: akun di program kerja, atau akun rincian pertama yang terisi
    private function expenseAccount(FundRequest $fundRequest): ?Account
    {
        $program = $fundRequest->budgetProgram;
        if (!$program) return null;

        if ($program->account && !$program->account->is_header) {
            return $program->account;
        }

        $detailAccountId = $program->details->firstWhere('account_id', '!=', null)?->account_id;

        return $detailAccountId ? Account::find($detailAccountId) : null;
    }
}
