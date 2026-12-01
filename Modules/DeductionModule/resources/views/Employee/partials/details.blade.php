{{-- Details popup body for the employee (loaded by AJAX). --}}
<div class="d-flex justify-content-between align-items-center mb-1">
    <strong>شهر {{ $deduction->month }}</strong>
    <span class="badge badge-{{ $deduction->statusBadge() }}" style="font-size:13px; padding:5px 10px;">{{ $deduction->statusLabel() }}</span>
</div>

<table class="table table-bordered table-sm mb-2">
    <tbody>
        <tr>
            <th style="width:30%">النوع</th>
            <td>
                @if ($deduction->type === 'violation')
                    مخالفة: <strong>{{ $deduction->violation->name ?? '—' }}</strong>
                    @if ($deduction->violation_repeat_number) (المرة {{ $deduction->violation_repeat_number }}) @endif
                @else
                    خصم
                @endif
            </td>
        </tr>
        <tr><th>المبلغ</th><td><strong class="text-danger">{{ number_format($deduction->amount, 2) }} ر.س</strong></td></tr>
        <tr><th>سبب الخصم</th><td style="white-space:pre-line;">{{ $deduction->reason ?: '—' }}</td></tr>
        <tr><th>تاريخ التسجيل</th><td>{{ $deduction->created_at?->format('Y-m-d') }}</td></tr>
    </tbody>
</table>

<h6 class="mb-1"><strong>تبريري / ملاحظتي</strong></h6>
@if ($deduction->employee_note)
    <div class="mb-2">
        <div style="white-space:pre-line; background:#fff8e1; border-right:3px solid #f0ad4e; padding:10px;">{{ $deduction->employee_note }}</div>
        <small class="text-muted"><i class="fa fa-clock-o"></i> أُرسل في {{ $deduction->employee_note_at?->format('Y-m-d H:i') }} — لا يمكن تعديله</small>
    </div>
@elseif ($deduction->canAddEmployeeNote())
    <form class="note-form mb-2" method="POST" action="{{ route('employee.deductions.note', $deduction->id) }}" data-id="{{ $deduction->id }}">
        @csrf
        <div class="alert alert-danger note-error mb-1" style="display:none;"></div>
        <textarea name="employee_note" rows="4" maxlength="2000" class="form-control mb-1" required
            placeholder="اكتب تبريرك أو ملاحظتك على هذا الخصم"></textarea>
        <small class="text-warning d-block mb-1"><i class="fa fa-exclamation-circle"></i> يمكن إرسال التبرير مرة واحدة فقط ولا يمكن تعديله بعد الإرسال.</small>
        <button type="submit" class="btn btn-primary btn-sm">
            <i class="fa fa-paper-plane"></i> إرسال التبرير
        </button>
    </form>
@else
    <p class="text-muted mb-2">لم يتم إرسال تبرير.</p>
@endif

@unless ($deduction->isPending())
    <h6 class="mb-1"><strong>رد الإدارة</strong>
        @if ($deduction->decided_at) <small class="text-muted">— {{ $deduction->decided_at->format('Y-m-d') }}</small> @endif
    </h6>
    <div style="white-space:pre-line; background:#f8f9fa; border-right:3px solid #495057; padding:10px;">{{ $deduction->admin_reply ?: '—' }}</div>
    @if ($deduction->status === \Modules\DeductionModule\App\Http\Models\Deduction::STATUS_CANCELLED)
        <div class="alert alert-success mt-1 mb-0">
            <i class="fa fa-check"></i> تم إلغاء الخصم، وسيتم تعويضك بمكافأة في الشهر التالي.
        </div>
    @endif
@endunless
