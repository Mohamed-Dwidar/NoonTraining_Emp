{{-- Review popup body (loaded by AJAX into #reviewModal on Admin/index). --}}
@php
    $emp = $deduction->employee;
    $statusApproved  = \Modules\DeductionModule\App\Http\Models\Deduction::STATUS_APPROVED;
    $statusCancelled = \Modules\DeductionModule\App\Http\Models\Deduction::STATUS_CANCELLED;
@endphp

<div class="d-flex justify-content-between align-items-center mb-1">
    <h6 class="mb-0"><strong>١- بيانات الخصم</strong></h6>
    <span class="badge badge-{{ $deduction->statusBadge() }}" style="font-size:13px; padding:5px 10px;">{{ $deduction->statusLabel() }}</span>
</div>
<table class="table table-bordered table-sm mb-2">
    <tbody>
        <tr>
            <th style="width:30%">الموظف</th>
            <td>
                {{ $emp->name ?? '—' }}
                <small class="text-muted">
                    {{ $emp->branch->name ?? '' }}
                    @if ($emp?->department) / {{ $emp->department->name }} @endif
                </small>
            </td>
        </tr>
        <tr><th>الشهر</th><td>{{ $deduction->month }}</td></tr>
        <tr>
            <th>النوع</th>
            <td>
                @if ($deduction->type === 'violation')
                    مخالفة: <strong>{{ $deduction->violation->name ?? '—' }}</strong>
                    @if ($deduction->violation_repeat_number) (المرة {{ $deduction->violation_repeat_number }}) @endif
                @else
                    مخصص
                @endif
            </td>
        </tr>
        <tr><th>المبلغ</th><td><strong class="text-danger">{{ number_format($deduction->amount, 2) }} ر.س</strong></td></tr>
        <tr><th>سبب الخصم</th><td style="white-space:pre-line;">{{ $deduction->reason ?: '—' }}</td></tr>
        <tr><th>تاريخ التسجيل</th><td>{{ $deduction->created_at?->format('Y-m-d H:i') }}</td></tr>
    </tbody>
</table>

<h6 class="mb-1"><strong>٢- ملاحظة / تبرير الموظف</strong></h6>
<div class="mb-2">
    @if ($deduction->employee_note)
        <div style="white-space:pre-line; background:#fff8e1; border-right:3px solid #f0ad4e; padding:10px;">{{ $deduction->employee_note }}</div>
        <small class="text-muted"><i class="fa fa-clock-o"></i> {{ $deduction->employee_note_at?->format('Y-m-d H:i') }}</small>
    @else
        <p class="text-muted mb-0">لم يكتب الموظف أي ملاحظة بعد.</p>
    @endif
</div>

<h6 class="mb-1"><strong>٣- رد الإدارة والقرار</strong></h6>
@unless ($deduction->isPending())
    <div class="alert alert-{{ $deduction->status === $statusApproved ? 'warning' : 'success' }} mb-1">
        <strong>القرار: {{ $deduction->statusLabel() }}</strong>
        @if ($deduction->decided_at) — {{ $deduction->decided_at->format('Y-m-d H:i') }} @endif
        @if ($deduction->admin_reply)
            <div class="mt-1" style="white-space:pre-line;">{{ $deduction->admin_reply }}</div>
        @endif
    </div>

    @if ($bonusUrl)
        <div class="alert alert-info mb-1">
            <i class="fa fa-info-circle"></i>
            الخصم ملغي ولكنه ما زال محسوباً في مرتب شهر {{ $deduction->month }}.
            للتعويض أضف مكافأة للموظف في الشهر التالي.
            <div class="mt-1">
                <a href="{{ $bonusUrl }}" class="btn btn-success btn-sm" target="_blank">
                    <i class="fa fa-gift"></i> إضافة مكافأة تعويضية
                </a>
            </div>
        </div>
    @endif

    <p class="text-muted mb-1">يمكنك تغيير القرار من النموذج التالي:</p>
@endunless

<form class="decision-form" method="POST" action="{{ route('admin.deductions.decide', $deduction->id) }}" data-id="{{ $deduction->id }}">
    @csrf
    <div class="alert alert-danger decision-error mb-1" style="display:none;"></div>
    <div class="form-group">
        <label for="admin_reply">
            الرد على الموظف
            @if ($deduction->employee_note) <span class="text-danger">*</span> @endif
        </label>
        <textarea id="admin_reply" name="admin_reply" rows="3" maxlength="2000" class="form-control">{{ $deduction->admin_reply }}</textarea>
    </div>

    <button type="submit" name="status" value="{{ $statusApproved }}" class="btn btn-danger"
        data-confirm="اعتماد الخصم؟">
        <i class="fa fa-check"></i> اعتماد الخصم
    </button>
    <button type="submit" name="status" value="{{ $statusCancelled }}" class="btn btn-success"
        data-confirm="إلغاء الخصم؟ سيبقى محسوباً في مرتب هذا الشهر ويتم تعويضه بمكافأة في الشهر التالي.">
        <i class="fa fa-times"></i> إلغاء الخصم
    </button>
</form>
