<?php

namespace Modules\DeductionModule\App\Http\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\EmployeeModule\App\Http\Models\Employee;
use Modules\ViolationModule\App\Http\Models\Violation;

class Deduction extends Model {
    use HasFactory;

    protected $guarded = [];

    public const STATUS_PENDING   = 'pending';
    public const STATUS_APPROVED  = 'approved';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING   => 'بانتظار القرار',
        self::STATUS_APPROVED  => 'معتمد',
        self::STATUS_CANCELLED => 'ملغي',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'employee_note_at' => 'datetime',
        'decided_at'       => 'datetime',
        'employee_seen_at' => 'datetime',
    ];

    public function isPending(): bool {
        return ($this->status ?? self::STATUS_PENDING) === self::STATUS_PENDING;
    }

    public function statusLabel(): string {
        return self::STATUSES[$this->status] ?? self::STATUSES[self::STATUS_PENDING];
    }

    /** Bootstrap badge colour for the status. */
    public function statusBadge(): string {
        return match ($this->status) {
            self::STATUS_APPROVED  => 'danger',
            self::STATUS_CANCELLED => 'success',
            default                => 'warning',
        };
    }

    /** New for the employee: never opened, or decided since they last opened it. */
    public function isNewForEmployee(): bool {
        return $this->employee_seen_at === null;
    }

    /** The employee may send one note, only while pending. */
    public function canAddEmployeeNote(): bool {
        return $this->isPending() && blank($this->employee_note);
    }

    /** Pending deductions where the employee has written a note the admin has not decided on yet. */
    public function awaitsAdminReply(): bool {
        return $this->isPending() && filled($this->employee_note);
    }

    public function employee() {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function violation() {
        return $this->belongsTo(Violation::class, 'violation_id');
    }

    public function scopeFilter($query, $request) {
        if (isset($request['employee_id'])) {
            $query->where('employee_id', $request['employee_id']);
        }

        if (!empty($request['status']) && array_key_exists($request['status'], self::STATUSES)) {
            $query->where('status', $request['status']);
        }

        if (isset($request['month'])) {
            $query->where('month', $request['month']);
        }

        if (isset($request['branch_id'])) {
            $query->whereHas('employee', function ($q) use ($request) {
                $q->where('branch_id', $request['branch_id']);
            });
        }

        if (isset($request['department_id'])) {
            $query->whereHas('employee', function ($q) use ($request) {
                $q->where('department_id', $request['department_id']);
            });
        }

        return $query;
    }
}
