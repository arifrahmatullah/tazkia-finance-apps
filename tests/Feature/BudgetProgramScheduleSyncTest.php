<?php

namespace Tests\Feature;

use App\Models\BudgetAllocation;
use App\Models\BudgetPeriod;
use App\Models\BudgetProgram;
use App\Models\Department;
use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Nominal termin di Estimasi Jadwal harus selalu ikut rincian -- regresi kasus program
// "Dana Stimulus Oprasional Organisasi Mahasiswa": rincian Rp 1 juta × 10 termin tapi
// termin 2-15 nyangkut di Rp 15 juta karena sync lama cuma membandingkan dengan rata-rata.
class BudgetProgramScheduleSyncTest extends TestCase
{
    use RefreshDatabase;

    private function makeProgram(int $frequency): BudgetProgram
    {
        $org = Organization::create(['name' => 'Org', 'code' => 'ORG']);
        $dept = Department::create(['organization_id' => $org->id, 'code' => 'D1', 'name' => 'Dept']);
        $period = BudgetPeriod::create([
            'organization_id' => $org->id, 'code' => 'P1', 'name' => 'Periode',
            'period_start' => '2026-01-01', 'period_end' => '2026-12-31',
        ]);
        $alloc = BudgetAllocation::create(['budget_period_id' => $period->id, 'department_id' => $dept->id, 'amount' => 500000000]);

        $program = BudgetProgram::create([
            'budget_allocation_id' => $alloc->id, 'name' => 'Program', 'type' => 'kegiatan', 'frequency' => $frequency,
        ]);
        $program->details()->create(['description' => 'Rincian', 'quantity' => $frequency, 'unit_price' => 15000000]);
        $program->regenerateSchedules();

        return $program->fresh();
    }

    private function amounts(BudgetProgram $program): array
    {
        return $program->schedules()->orderBy('termin')->pluck('amount')->map(fn($a) => (float) $a)->all();
    }

    public function test_termin_ikut_rincian_walau_nominalnya_sudah_beda_dari_rata_rata(): void
    {
        $program = $this->makeProgram(15);

        // Termin 1 diturunkan lewat Edit Termin: unit_price rincian bergeser, termin lain dikunci
        // di Rp 15 juta -- inilah yang dulu bikin termin lain dianggap "sudah di-custom".
        $first = $program->schedules()->where('termin', 1)->first();
        $program->lockImplicitScheduleAmounts($first->id, 15000000);
        $program->shrinkTotalAmountBy(14000000);
        $first->update(['amount' => 1000000]);

        // Rincian diubah jadi Rp 1 juta, cuma berlaku di termin 1-10.
        $detail = $program->details()->first();
        $termin1to10 = $program->schedules()->where('termin', '<=', 10)->pluck('id')->all();
        $detail->update(['unit_price' => 1000000, 'quantity' => 10]);
        $detail->termins()->sync($termin1to10);
        $program->syncScheduleAmountsFromDetails();

        $this->assertSame(
            array_merge(array_fill(0, 10, 1000000.0), array_fill(0, 5, 0.0)),
            $this->amounts($program)
        );
    }

    public function test_kurangi_frekuensi_lalu_sync_jadi_10_termin_sesuai_rincian(): void
    {
        $program = $this->makeProgram(15);
        $program->details()->first()->update(['unit_price' => 1000000]);

        $program->update(['frequency' => 10]);
        $program->regenerateSchedules();
        $program->load('details.termins');
        foreach ($program->details as $d) {
            $d->syncQuantityFromTermins();
        }
        $program->syncScheduleAmountsFromDetails();

        $this->assertSame(array_fill(0, 10, 1000000.0), $this->amounts($program));
        $this->assertEquals(10000000, $program->fresh()->total_amount);
    }
}
