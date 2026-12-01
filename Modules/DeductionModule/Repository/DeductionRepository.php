<?php

namespace Modules\DeductionModule\Repository;

use Prettus\Repository\Eloquent\BaseRepository;
use Modules\DeductionModule\App\Http\Models\Deduction;

class DeductionRepository extends BaseRepository
{
    public function model()
    {
        return Deduction::class;
    }

    function filter($request) {
        return Deduction::filter($request);
    }

    public function sumByEmployeeAndMonth(int $employeeId, string $month): float
    {
        return (float) Deduction::where('employee_id', $employeeId)
                                ->where('month', $month)
                                ->sum('amount');
    }

    public function countViolationRepeats(int $employeeId, int $violationId, string $month, ?int $excludeId = null): int
    {
        $query = Deduction::where('employee_id', $employeeId)
            ->where('violation_id', $violationId)
            ->where('month', $month)
            ->where('type', 'violation');

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->count();
    }

    public function getByEmployeeAndMonth(int $employeeId, string $month)
    {
        return Deduction::where('employee_id', $employeeId)->where('month', $month)->get();
    }

    /** The employee's own deduction, or null when it belongs to someone else. */
    public function findForEmployee(int $id, int $employeeId): ?Deduction
    {
        return Deduction::where('id', $id)->where('employee_id', $employeeId)->first();
    }

    public function countUnseenForEmployee(int $employeeId): int
    {
        return Deduction::where('employee_id', $employeeId)->whereNull('employee_seen_at')->count();
    }

    /** Distinct months (Y-m) the employee has deductions in, newest first. */
    public function monthsForEmployee(int $employeeId): array
    {
        return Deduction::where('employee_id', $employeeId)
            ->distinct()->orderByDesc('month')->pluck('month')->all();
    }
}
