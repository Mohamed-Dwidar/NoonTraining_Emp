<span class="badge badge-{{ $deduction->statusBadge() }}">{{ $deduction->statusLabel() }}</span>
@if ($deduction->awaitsAdminReply())
    <div><small class="text-warning"><i class="fa fa-comment"></i> ملاحظة جديدة من الموظف</small></div>
@elseif ($deduction->employee_note)
    <div><small class="text-muted"><i class="fa fa-comment-o"></i> يوجد ملاحظة</small></div>
@endif
