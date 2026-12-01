@extends('layoutmodule::layouts.layout_main')

@section('title')
    خصوماتي
@endsection

@section('content')
    <div class="content-wrapper container-fluid">

        <div class="content-header mb-2">
            <h3><i class="fa fa-minus-circle"></i> &nbsp; الخصومات والجزاءات</h3>
        </div>

        @include('layoutmodule::layouts.flash')

        <div class="alert alert-success" id="pageSuccess" style="display:none;"></div>

        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i>
            اضغط «التفاصيل» لعرض الخصم. يمكنك إرسال تبرير <strong>مرة واحدة</strong> على أي خصم بانتظار القرار،
            وستقوم الإدارة بالرد واعتماد الخصم أو إلغاؤه. في حالة الإلغاء يتم تعويضك بمكافأة في الشهر التالي.
        </div>

        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('employee.deductions.index') }}">
                    <div class="row align-items-end">
                        <div class="col-md-3">
                            <label class="d-block mb-1"><strong>الشهر</strong></label>
                            <select name="month" class="form-control" onchange="this.form.submit()">
                                <option value="">-- الكل --</option>
                                @foreach ($months as $m)
                                    <option value="{{ $m }}" {{ $month === $m ? 'selected' : '' }}>
                                        {{ \Carbon\Carbon::parse($m . '-01')->locale('ar')->translatedFormat('F Y') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="d-block mb-1"><strong>الحالة</strong></label>
                            <select name="status" class="form-control" onchange="this.form.submit()">
                                <option value="">-- الكل --</option>
                                @foreach ($statuses as $key => $label)
                                    <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="card-body p-0">
                @if ($deductions->isEmpty())
                    <p class="text-center py-4 mt-2 text-muted">{{ $month || $status ? 'لا توجد خصومات بهذه الفلاتر' : 'لا توجد خصومات' }}</p>
                @else
                    <table class="table mb-0" id="myDeductionsTable">
                        <thead>
                            <tr class="head">
                                <th>الشهر</th>
                                <th>النوع</th>
                                <th>السبب / المخالفة</th>
                                <th>المبلغ (ر.س)</th>
                                <th>الحالة</th>
                                <th>التبرير</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deductions as $deduction)
                                @include('deductionmodules::Employee.partials.row')
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-2 px-1">
                        {{ $deductions->links('pagination::bootstrap-4') }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ========== Details modal ========== --}}
    <div class="modal fade" id="deductionModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background:#495057; color:#fff;">
                    <h5 class="modal-title"><i class="fa fa-minus-circle"></i> تفاصيل الخصم</h5>
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
                </div>
                <div class="modal-body" id="deductionModalBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        #myDeductionsTable tr.deduction-new { background: #fff3cd; }
        #myDeductionsTable td.reason-cell { max-width: 260px; white-space: normal; }
    </style>
@endpush

@push('scripts')
    <script>
        window.setDeductionsBadge = function(count) {
            var badge = document.getElementById('deductionsBadge');
            if (!badge) return;
            badge.textContent = count;
            badge.style.display = count > 0 ? '' : 'none';
        };

        (function() {
            var body    = document.getElementById('deductionModalBody');
            var token   = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            var spinner = '<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x"></i></div>';

            // Refresh the row, the popup and the «خصوماتي» badge from a JSON response.
            function apply(id, json) {
                body.innerHTML = json.html;
                var row = document.getElementById('deduction-row-' + id);
                if (row) row.outerHTML = json.row;
                if (window.setDeductionsBadge) window.setDeductionsBadge(json.unseen_count);
            }

            // Rows are replaced after each update, so listen on the table.
            document.addEventListener('click', function(e) {
                var btn = e.target.closest('.details-btn');
                if (!btn) return;
                document.getElementById('pageSuccess').style.display = 'none';
                body.innerHTML = spinner;
                $('#deductionModal').modal('show');
                fetch(btn.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                    .then(function(r) { if (!r.ok) throw r; return r.json(); })
                    .then(function(json) { apply(btn.dataset.id, json); })
                    .catch(function() { body.innerHTML = '<p class="text-danger text-center py-3">تعذر تحميل البيانات</p>'; });
            });

            body.addEventListener('submit', function(e) {
                var form = e.target.closest('.note-form');
                if (!form) return;
                e.preventDefault();
                if (!confirm('إرسال التبرير؟ لا يمكن تعديله بعد الإرسال.')) return;

                var errorBox = form.querySelector('.note-error');
                var button   = form.querySelector('button');
                errorBox.style.display = 'none';
                button.disabled = true;

                fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: new FormData(form)
                })
                    .then(function(r) { return r.json().then(function(json) { return { ok: r.ok, json: json }; }); })
                    .then(function(res) {
                        if (!res.ok) {
                            errorBox.textContent = res.json.message || 'حدث خطأ، حاول مرة أخرى';
                            errorBox.style.display = 'block';
                            button.disabled = false;
                            return;
                        }
                        apply(form.dataset.id, res.json);
                        $('#deductionModal').modal('hide');
                        var pageSuccess = document.getElementById('pageSuccess');
                        pageSuccess.textContent = res.json.message;
                        pageSuccess.style.display = 'block';
                        pageSuccess.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    })
                    .catch(function() {
                        errorBox.textContent = 'حدث خطأ، حاول مرة أخرى';
                        errorBox.style.display = 'block';
                        button.disabled = false;
                    });
            });
        })();
    </script>
@endpush
