<?php

namespace Modules\DeductionModule\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Modules\DeductionModule\App\Http\Models\Deduction;
use Modules\DeductionModule\Repository\DeductionRepository;
use Modules\ViolationModule\Repository\ViolationRepository;
use Modules\PayrollModule\Repository\PayrollRepository;

class DeductionService {

    protected DeductionRepository $deductionRepository;
    protected PayrollRepository $payrollRepository;
    protected ViolationRepository $violationRepository;

    public function __construct(DeductionRepository $deductionRepository, PayrollRepository $payrollRepository, ViolationRepository $violationRepository) {
        $this->deductionRepository = $deductionRepository;
        $this->payrollRepository = $payrollRepository;
        $this->violationRepository = $violationRepository;
    }

    /**
     * Get all deductions
     */
    public function findAll() {
        return $this->deductionRepository->all();
    }

    public function paginate($perPage = 15) {
        return $this->deductionRepository->paginate($perPage);
    }

    public function filter($request = []) {
        return $this->deductionRepository->filter($request);
    }

    /**
     * Get a single deduction
     */
    public function find($id) {
        return $this->deductionRepository->find($id);
    }

    public function create(array $data) {
        $deduction = $this->deductionRepository->create([
            'type'         => $data['type'] ?? 'general',
            'employee_id' => $data['employee_id'],
            'month'        => $data['month'],
            'violation_id' => $data['violation_id'] ?? null,
            'violation_repeat_number' => $data['violation_repeat_number'] ?? null,
            'amount'       => $data['amount'],
            'reason'       => $data['reason'] ?? null,
            'status'       => Deduction::STATUS_PENDING,
        ]);

        // Recalculate the payroll for the employee
        $this->payrollRepository->recalculateForEmployee($data['employee_id'], $data['month']);

        return $deduction;
    }

    public function update(array $data) {
        $updateData = [
            'type'         => $data['type'] ?? 'general',
            'employee_id' => $data['employee_id'],
            'month'        => $data['month'],
            'violation_id' => $data['violation_id'] ?? null,
            'violation_repeat_number' => $data['violation_repeat_number'] ?? null,
            'amount'       => $data['amount'],
            'reason'       => $data['reason'] ?? null,
        ];
        $deduction = $this->deductionRepository->update(
            $updateData,
            $data['id']
        );

        // Recalculate the payroll for the employee
        $this->payrollRepository->recalculateForEmployee($data['employee_id'], $data['month']);

        return $deduction;
    }
    public function delete(int $id): void {
        $oldDeduction = $this->find($id);
        $delete = $this->deductionRepository->delete($id);

        // Recalculate the payroll for the employee
        $this->payrollRepository->recalculateForEmployee($oldDeduction->employee_id, $oldDeduction->month);
    }

    public function resolveViolationDeduction(int $employeeId, int $violationId, string $month, ?int $excludeId = null): array {
        $count        = $this->deductionRepository->countViolationRepeats($employeeId, $violationId, $month, $excludeId);
        $repeatNumber = $count + 1;

        $tiers  = $this->violationRepository->getRepeats($violationId);
        $amount = 0;

        if ($tiers->isNotEmpty()) {
            $tier   = $tiers->firstWhere('repeat_number', $repeatNumber) ?? $tiers->last();
            $amount = $tier->deduction_amount;
        }

        return [
            'repeat_number' => $repeatNumber,
            'amount'        => $amount,
        ];
    }

    /**
     * Amount for the violation-amount AJAX: null when the violation does not exist;
     * with no employee chosen yet, previews the first tier as repeat #1.
     */
    public function violationAmount(int $employeeId, int $violationId, string $month, ?int $excludeId = null): ?array {
        $violation = $violationId ? $this->violationRepository->findWhere(['id' => $violationId])->first() : null;
        if (!$violation) {
            return null;
        }

        if (!$employeeId) {
            $tier = $this->violationRepository->getRepeats($violationId)->first();
            $result = ['repeat_number' => 1, 'amount' => $tier?->deduction_amount ?? 0];
        } else {
            $result = $this->resolveViolationDeduction($employeeId, $violationId, $month, $excludeId);
        }

        return $result + ['violation_name' => $violation->name];
    }

    // ─── Review workflow: admin adds → employee note → admin reply + decision ───

    /** The employee's own deduction, or null. */
    public function findForEmployee(int $id, int $employeeId): ?Deduction {
        return $this->deductionRepository->findForEmployee($id, $employeeId);
    }

    /**
     * Step 2 — the employee sends a note / justification: once, and only while the admin
     * has not decided yet. Returns false otherwise.
     */
    public function saveEmployeeNote(Deduction $deduction, string $note): bool {
        if (!$deduction->canAddEmployeeNote()) {
            return false;
        }

        $this->deductionRepository->update([
            'employee_note'    => $note,
            'employee_note_at' => now(),
        ], $deduction->id);

        return true;
    }

    /** The employee opened the details popup: no longer "new". */
    public function markSeenByEmployee(Deduction $deduction): void {
        if ($deduction->isNewForEmployee()) {
            $this->deductionRepository->update(['employee_seen_at' => now()], $deduction->id);
        }
    }

    /** Months for the employee's month filter. */
    public function monthsForEmployee(int $employeeId): array {
        return $this->deductionRepository->monthsForEmployee($employeeId);
    }

    /** Badge count on «خصوماتي». */
    public function unseenCountForEmployee(int $employeeId): int {
        return $this->deductionRepository->countUnseenForEmployee($employeeId);
    }

    /**
     * Step 3 — the admin replies and approves or cancels the deduction.
     * The payroll is not changed: a cancelled deduction stays in its month and the
     * admin compensates it with a bonus in the next month (see compensationBonusUrl).
     */
    public function decide(Deduction $deduction, string $status, ?string $reply): Deduction {
        return $this->deductionRepository->update([
            'status'      => $status,
            'admin_reply'      => $reply,
            'decided_at'       => now(),
            'employee_seen_at' => null, // the decision / reply is new for the employee
        ], $deduction->id);
    }

    /** Bonus create form pre-filled with the cancelled deduction: same employee and amount, next month. */
    public function compensationBonusUrl(Deduction $deduction): string {
        $employee = $deduction->employee;

        return route('admin.bonuses.create', [
            'branch_id'     => $employee?->branch_id,
            'department_id' => $employee?->department_id,
            'employee_id'   => $deduction->employee_id,
            'month'         => Carbon::createFromFormat('Y-m', $deduction->month)->startOfMonth()->addMonth()->format('Y-m'),
            'amount'        => $deduction->amount,
            'reason'        => 'تعويض عن خصم ملغي (شهر ' . $deduction->month . '): ' . ($deduction->violation?->name ?? $deduction->reason),
        ]);
    }
}
