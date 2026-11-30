<?php

namespace App\Services\Inventory;

use App\Enums\UnitStatus;
use App\Models\ProductUnit;
use App\Models\UnitQcResult;
use App\Models\UnitStatusHistory;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class UnitQcService
{
    /**
     * Record a QC checklist result and update unit status accordingly.
     *
     * @param  array<string, bool>  $checklist
     */
    public function recordQc(
        ProductUnit $unit,
        User $checker,
        array $checklist,
        bool $passed,
        ?string $notes = null,
        bool $publishIfPassed = true,
    ): UnitQcResult {
        return DB::transaction(function () use ($unit, $checker, $checklist, $passed, $notes, $publishIfPassed): UnitQcResult {
            $lockedUnit = ProductUnit::query()->lockForUpdate()->findOrFail($unit->id);

            $qcResult = $lockedUnit->qcResults()->create([
                'checked_by' => $checker->id,
                'checklist' => $checklist,
                'passed' => $passed,
                'notes' => $notes,
                'checked_at' => now(),
            ]);

            $targetStatus = match (true) {
                $passed && $publishIfPassed => UnitStatus::Available,
                $passed => UnitStatus::Qc,
                default => UnitStatus::Qc,
            };

            if ($lockedUnit->status !== $targetStatus) {
                $fromStatus = $lockedUnit->status;
                $lockedUnit->update(['status' => $targetStatus]);

                UnitStatusHistory::query()->create([
                    'product_unit_id' => $lockedUnit->id,
                    'actor_id' => $checker->id,
                    'from_status' => $fromStatus,
                    'to_status' => $targetStatus,
                    'notes' => $passed ? 'Lulus QC' : 'Tidak lulus QC: '.($notes ?? '-'),
                    'created_at' => now(),
                ]);
            }

            return $qcResult;
        });
    }

    /**
     * Transition a unit's status while enforcing the mandatory QC-before-Available rule (UN-07).
     */
    public function transitionStatus(
        ProductUnit $unit,
        UnitStatus $toStatus,
        ?User $actor = null,
        ?string $notes = null,
    ): ProductUnit {
        return DB::transaction(function () use ($unit, $toStatus, $actor, $notes): ProductUnit {
            $lockedUnit = ProductUnit::query()->lockForUpdate()->findOrFail($unit->id);

            if ($toStatus === UnitStatus::Available && ! $lockedUnit->hasPassedQc()) {
                throw new DomainException("Unit {$lockedUnit->unit_code} tidak dapat berstatus Tersedia sebelum lulus QC.");
            }

            if ($lockedUnit->status === $toStatus) {
                return $lockedUnit;
            }

            $fromStatus = $lockedUnit->status;
            $lockedUnit->update(['status' => $toStatus]);

            UnitStatusHistory::query()->create([
                'product_unit_id' => $lockedUnit->id,
                'actor_id' => $actor?->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'notes' => $notes,
                'created_at' => now(),
            ]);

            return $lockedUnit;
        });
    }
}
