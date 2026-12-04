<?php

namespace App\Services;

use App\Models\BudgetProgram;
use App\Models\BudgetProgramApprovalPosition;
use App\Models\BudgetProgramChangeApproval;
use App\Models\BudgetProgramChangeRequest;
use App\Models\BudgetProgramDetail;
use App\Models\BudgetProgramSchedule;
use App\Models\EmployeePosition;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Edit Program Kerja (info, rincian, nominal per termin) di luar periode perencanaan
// (planning_start s.d. planning_end) tidak diterapkan langsung -- harus lewat approval
// berjenjang: Keuangan lalu jabatan step-2 (mis. Warek Bidang Sumberdaya, dikonfigurasi
// per organisasi di budget_program_approval_positions). Kalau organisasi belum
// dikonfigurasi step-2-nya, cukup satu langkah (Keuangan saja).
class BudgetProgramChangeService
{
    public function requestChange(BudgetProgram $program, User $user, string $action, ?string $subjectId, array $payload, string $summary): BudgetProgramChangeRequest
    {
        $orgId    = $program->budgetAllocation->department->organization_id;
        $step2Pos = BudgetProgramApprovalPosition::where('organization_id', $orgId)->first();
        $totalSteps = $step2Pos ? 2 : 1;

        return DB::transaction(function () use ($program, $user, $action, $subjectId, $payload, $summary, $totalSteps, $step2Pos) {
            $request = BudgetProgramChangeRequest::create([
                'budget_program_id' => $program->id,
                'requested_by'      => $user->id,
                'action'            => $action,
                'subject_id'        => $subjectId,
                'payload'           => $payload,
                'summary'           => $summary,
                'status'            => 'pending',
                'current_step'      => 1,
                'total_steps'       => $totalSteps,
            ]);

            $request->approvals()->create(['step' => 1, 'approver_role' => 'keuangan', 'status' => 'waiting']);
            if ($totalSteps === 2) {
                $request->approvals()->create(['step' => 2, 'approver_role' => 'step2', 'status' => 'waiting']);
            }

            return $request;
        });
    }

    public function canApprove(BudgetProgramChangeApproval $approval, User $user): bool
    {
        if ($approval->status !== 'waiting' || $approval->changeRequest->current_step !== $approval->step) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        $program = $approval->changeRequest->budgetProgram()->with('budgetAllocation.department')->first();
        $orgId   = $program->budgetAllocation->department->organization_id;

        if (!$user->canAccessOrganization($orgId)) {
            return false;
        }

        if ($approval->approver_role === 'keuangan') {
            return $user->hasPermission('menu.pencairan-dana');
        }

        // step2: pemegang jabatan yang dikonfigurasi utk organisasi ini
        $step2Pos = BudgetProgramApprovalPosition::where('organization_id', $orgId)->first();
        if (!$step2Pos) {
            return false;
        }

        $employee = $user->employee;
        if (!$employee) {
            return false;
        }

        return EmployeePosition::where('employee_id', $employee->id)
            ->where('position_id', $step2Pos->step2_position_id)
            ->where('is_active', true)
            ->exists();
    }

    public function approve(BudgetProgramChangeApproval $approval, User $user, ?string $notes = null): void
    {
        $approval->update(['status' => 'approved', 'notes' => $notes, 'acted_at' => now(), 'approver_user_id' => $user->id]);

        $request = $approval->changeRequest;
        if ($approval->step >= $request->total_steps) {
            $this->apply($request);
            $request->update(['status' => 'approved']);
        } else {
            $request->update(['current_step' => $approval->step + 1]);
        }
    }

    public function reject(BudgetProgramChangeApproval $approval, User $user, string $notes): void
    {
        $approval->update(['status' => 'rejected', 'notes' => $notes, 'acted_at' => now(), 'approver_user_id' => $user->id]);
        $approval->changeRequest->update(['status' => 'rejected']);
    }

    // Semua permintaan yang menunggu approval dari $user pada langkah saat ini
    public function pendingFor(User $user): Collection
    {
        return BudgetProgramChangeApproval::with(['changeRequest.budgetProgram.budgetAllocation.department', 'changeRequest.requestedBy'])
            ->where('status', 'waiting')
            ->whereHas('changeRequest', fn($q) => $q->where('status', 'pending')->whereColumn('current_step', 'budget_program_change_approvals.step'))
            ->get()
            ->filter(fn($approval) => $this->canApprove($approval, $user))
            ->values();
    }

    private function apply(BudgetProgramChangeRequest $request): void
    {
        $program = $request->budgetProgram;
        $payload = $request->payload ?? [];

        match ($request->action) {
            'update_info' => $this->applyUpdateInfo($program, $payload),
            'add_detail'  => $this->applyAddDetail($program, $payload),
            'update_detail' => $this->applyUpdateDetail($request->subject_id, $payload),
            'delete_detail' => BudgetProgramDetail::find($request->subject_id)?->delete(),
            'update_schedule'   => $this->applyUpdateSchedule($request->subject_id, $payload),
            'transfer_schedule' => $this->applyTransferSchedule($request->subject_id, $payload),
            default => null,
        };

        if (in_array($request->action, ['add_detail', 'update_detail', 'delete_detail'])) {
            $program->syncScheduleAmountsFromDetails();
        }
    }

    private function applyUpdateInfo(BudgetProgram $program, array $payload): void
    {
        $oldFrequency = (int) $program->frequency;
        $program->update($payload);

        if (array_key_exists('frequency', $payload) && (int) $payload['frequency'] !== $oldFrequency) {
            $program = $program->refresh();
            $program->regenerateSchedules();
            $program->load('details.termins');
            foreach ($program->details as $detail) {
                $detail->syncQuantityFromTermins();
            }
            $program->syncScheduleAmountsFromDetails();
        }
    }

    // '_termin_ids' cuma dititipkan waktu requestChange() dibuat (lihat
    // BudgetProgramDetailController::store()/update()) buat rincian yang di-custom cuma
    // berlaku di sebagian termin -- bukan kolom beneran, jangan ikut di-mass-assign.
    private function applyAddDetail(BudgetProgram $program, array $payload): void
    {
        $terminIds = $payload['_termin_ids'] ?? null;
        $detail = $program->details()->create(collect($payload)->except('_termin_ids')->toArray());
        $detail->update(['quantity' => $terminIds ? count($terminIds) : $program->frequency]);
        if ($terminIds) {
            $detail->termins()->sync($terminIds);
        }
    }

    private function applyUpdateDetail(string $detailId, array $payload): void
    {
        $detail = BudgetProgramDetail::find($detailId);
        if (!$detail) {
            return;
        }

        $terminIds = $payload['_termin_ids'] ?? null;
        $detail->update(collect($payload)->except('_termin_ids')->toArray());
        $detail->termins()->sync($terminIds ?? []);
        $detail->syncQuantityFromTermins();
    }

    private function applyUpdateSchedule(string $scheduleId, array $payload): void
    {
        $schedule = BudgetProgramSchedule::with('budgetProgram')->find($scheduleId);
        if (!$schedule) {
            return;
        }

        // '_grow_excess'/'_shrink_excess'/'_lock_nominal_per_termin' cuma dititipkan waktu
        // requestChange() dibuat (lihat BudgetProgramScheduleController::update()) supaya
        // kenaikan/penurunan total program (via rincian) ikut diterapkan begitu approval-nya
        // disetujui -- bukan kolom schedule beneran, jangan ikut di-mass-assign.
        if (isset($payload['_grow_excess'])) {
            $schedule->budgetProgram->lockImplicitScheduleAmounts($schedule->id, (float) $payload['_lock_nominal_per_termin']);
            $schedule->budgetProgram->growTotalAmountBy((float) $payload['_grow_excess']);
        }
        if (isset($payload['_shrink_excess'])) {
            $schedule->budgetProgram->lockImplicitScheduleAmounts($schedule->id, (float) $payload['_lock_nominal_per_termin']);
            $schedule->budgetProgram->shrinkTotalAmountBy((float) $payload['_shrink_excess']);
        }

        $schedule->update(collect($payload)->except(['_grow_excess', '_shrink_excess', '_lock_nominal_per_termin'])->toArray());

        foreach ($payload['details'] ?? [] as $d) {
            \App\Models\BudgetProgramScheduleDetail::updateOrCreate(
                [
                    'budget_program_schedule_id' => $schedule->id,
                    'budget_program_detail_id'   => $d['budget_program_detail_id'],
                ],
                ['unit_price' => $d['unit_price']]
            );
        }
    }

    // Terapkan pindahan saldo antar termin yang sempat ditunda approval (di luar periode
    // perencanaan) -- $subjectId di sini adalah termin SUMBER, tujuannya dititipkan di payload.
    private function applyTransferSchedule(string $subjectId, array $payload): void
    {
        $from = BudgetProgramSchedule::find($subjectId);
        $to   = isset($payload['to_schedule_id']) ? BudgetProgramSchedule::find($payload['to_schedule_id']) : null;
        if (!$from || !$to) {
            return;
        }

        $from->update(['amount' => $payload['from_amount']]);
        $to->update(['amount' => $payload['to_amount']]);
    }
}
