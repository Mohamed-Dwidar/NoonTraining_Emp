{{-- One row of the employee deductions list (also returned by AJAX to refresh the row). --}}
<tr id="deduction-row-{{ $deduction->id }}" class="{{ $deduction->isNewForEmployee() ? 'deduction-new' : '' }}">
    <td class="strong">
        {{ $deduction->month }}
        @if ($deduction->isNewForEmployee())
            <span class="badge badge-danger">جديد</span>
        @endif
    </td>
    <td>
        @if ($deduction->type === 'violation')
            <span class="badge badge-danger"><i class="fa fa-exclamation-triangle"></i> مخالفة</span>
        @else
            <span class="badge badge-secondary">خصم</span>
        @endif
    </td>
    <td class="reason-cell">
        @if ($deduction->type === 'violation' && $deduction->violation)
            {{ $deduction->violation->name }}
        @else
            {{ \Illuminate\Support\Str::limit($deduction->reason ?? '—', 60) }}
        @endif
    </td>
    <td><strong class="text-danger">{{ number_format($deduction->amount, 2) }}</strong></td>
    <td><span class="badge badge-{{ $deduction->statusBadge() }}">{{ $deduction->statusLabel() }}</span></td>
    <td>
        @if ($deduction->employee_note)
            <small class="text-success"><i class="fa fa-check"></i> تم الإرسال</small>
        @elseif ($deduction->canAddEmployeeNote())
            <small class="text-warning">لم يُرسل</small>
        @else
            <small class="text-muted">—</small>
        @endif
    </td>
    <td>
        <button type="button" class="btn btn-sm btn-info details-btn" data-id="{{ $deduction->id }}"
            data-url="{{ route('employee.deductions.show', $deduction->id) }}">
            <i class="fa fa-eye"></i> التفاصيل
        </button>
    </td>
</tr>
