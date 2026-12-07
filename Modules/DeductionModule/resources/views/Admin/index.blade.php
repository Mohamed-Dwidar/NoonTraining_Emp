@extends('layoutmodule::layouts.layout_main')

@section('title')
    الجزاءات والخصومات
@endsection

@section('content')
    <div class="content-wrapper container-fluid">

        <div class="content-header mb-2">
            <div class="d-flex align-items-center justify-content-between">
                <h3><i class="fa fa-minus-circle"></i> &nbsp; الجزاءات والخصومات</h3>
            </div>
        </div>

        @include('layoutmodule::layouts.flash')

        {{-- ─── Filter bar ─── --}}
        <div class="card mb-2">
            <div class="card-body py-2 px-2">
                <form method="GET" action="{{ route('admin.deductions.index') }}" id="filterForm">
                    <div class="row align-items-end">
                        <div class="col-md-3">
                            <label class="d-block mb-1"><strong>الشهر</strong></label>
                            @include('layoutmodule::layouts.month_select', ['name' => 'month', 'selected' => $month, 'required' => true])
                        </div>
                        <div class="col-md-3">
                            <label class="d-block mb-1"><strong>الفرع</strong></label>
                            <select name="branch_id" id="branchSelect" class="form-control">
                                <option value="">-- كل الفروع --</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ $branchId == $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="d-block mb-1"><strong>القسم</strong></label>
                            <select name="department_id" id="deptSelect" class="form-control">
                                <option value="">-- كل الأقسام --</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="d-block mb-1"><strong>الحالة</strong></label>
                            <select name="status" class="form-control">
                                <option value="">-- الكل --</option>
                                @foreach ($statuses as $key => $label)
                                    <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label class="d-block mb-1">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fa fa-search"></i> بحث
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ─── Deductions table ─── --}}
        <div class="card">
            <div class="card-header">
                <div class="row">
                    <div class="col-lg-12" style="text-align: left;">
                        <a class="btn btn-success round btn-min-width mr-1 mb-1"
                            href="{{ route('admin.deductions.create', ['month' => $month]) }}" role="button">تسجيل خصم
                            جديد</a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                @if ($deductions->isEmpty())
                    <p class="text-center py-4 mt-2 text-muted">لا توجد خصومات لهذا الشهر</p>
                @else
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr class="head">
                                    <th>#</th>
                                    <th>الموظف</th>
                                    <th>الشهر</th>
                                    <th>النوع</th>
                                    <th>المبلغ</th>
                                    <th>السبب / المخالفة</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($deductions as $i => $deduction)
                                    @php $emp = $deduction->employee; @endphp
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>
                                            <div class="strong">{{ $emp->name ?? '—' }}</div>
                                            <small class="text-muted">
                                                {{ $emp->branch->name ?? '' }}
                                                @if ($emp->department)
                                                    &nbsp;/&nbsp; {{ $emp->department->name }}
                                                @endif
                                            </small>
                                        </td>
                                        <td>{{ $deduction->month }}</td>
                                        <td>
                                            @if ($deduction->type === 'violation')
                                                <span class="badge badge-danger">
                                                    <i class="fa fa-exclamation-triangle"></i> مخالفة
                                                </span>
                                            @else
                                                <span class="badge badge-secondary">
                                                    <i class="fa fa-pencil"></i> مخصص
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge badge-success">
                                                {{ number_format($deduction->amount, 2) }} ر.س
                                                @if ($deduction->violation_repeat_number)
                                                    <br><small class="badge badge-info-red mr-1 px-1">المرة
                                                        {{ $deduction->violation_repeat_number ?? 1 }}</small>
                                                @endif
                                            </span>

                                        </td>
                                        <td style="max-width:220px; white-space:normal;">
                                            @if ($deduction->type === 'violation' && $deduction->violation)
                                                <strong>{{ $deduction->violation->name }}</strong>

                                                @if ($deduction->reason)
                                                    <br><small class="text-muted">{{ \Illuminate\Support\Str::limit($deduction->reason, 100) }}</small>
                                                @endif
                                            @else
                                                {{ \Illuminate\Support\Str::limit($deduction->reason ?? '—', 100) }}
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;" id="status-cell-{{ $deduction->id }}">
                                            @include('deductionmodules::Admin.partials.status_cell')
                                        </td>
                                        <td style="white-space:nowrap;">
                                            <button type="button" class="btn btn-sm btn-info review-btn" title="مراجعة / القرار"
                                                data-url="{{ route('admin.deductions.show', $deduction->id) }}">
                                                <i class="fa fa-gavel"></i>
                                            </button>
                                            <a href="{{ route('admin.deductions.edit', $deduction->id) }}"
                                                class="btn btn-sm btn-warning">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            <form method="POST"
                                                action="{{ route('admin.deductions.destroy', $deduction->id) }}"
                                                class="d-inline" onsubmit="return confirm('هل تريد حذف هذه الخصم؟')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-2">
                        {{ $deductions->links('pagination::bootstrap-4') }}
                    </div>
                @endif
            </div>
        </div>

    </div>

    {{-- ========== Review modal ========== --}}
    <div class="modal fade" id="reviewModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background:#495057; color:#fff;">
                    <h5 class="modal-title"><i class="fa fa-gavel"></i> مراجعة الخصم</h5>
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
                </div>
                <div class="alert alert-success mb-0 rounded-0" id="reviewSuccess" style="display:none;"></div>
                <div class="modal-body" id="reviewModalBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // ── Review popup: load, decide by AJAX, refresh the popup + the row's status (no reload) ──
        (function() {
            var body    = document.getElementById('reviewModalBody');
            var success = document.getElementById('reviewSuccess');
            var spinner = '<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x"></i></div>';
            var token   = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            document.querySelectorAll('.review-btn').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    success.style.display = 'none';
                    body.innerHTML = spinner;
                    $('#reviewModal').modal('show');
                    fetch(this.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function(r) { if (!r.ok) throw r; return r.text(); })
                        .then(function(html) { body.innerHTML = html; })
                        .catch(function() { body.innerHTML = '<p class="text-danger text-center py-3">تعذر تحميل البيانات</p>'; });
                });
            });

            // The form is replaced after each save, so listen on the modal body.
            body.addEventListener('submit', function(e) {
                var form = e.target.closest('.decision-form');
                if (!form) return;
                e.preventDefault();

                var submitter = e.submitter;
                if (!submitter || (submitter.dataset.confirm && !confirm(submitter.dataset.confirm))) return;

                var data = new FormData(form);
                data.append('status', submitter.value);
                var errorBox = form.querySelector('.decision-error');
                errorBox.style.display = 'none';
                form.querySelectorAll('button').forEach(function(b) { b.disabled = true; });

                fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: data
                })
                    .then(function(r) { return r.json().then(function(json) { return { ok: r.ok, json: json }; }); })
                    .then(function(res) {
                        if (!res.ok) {
                            errorBox.textContent = res.json.message || 'حدث خطأ، حاول مرة أخرى';
                            errorBox.style.display = 'block';
                            form.querySelectorAll('button').forEach(function(b) { b.disabled = false; });
                            return;
                        }
                        body.innerHTML = res.json.html;
                        success.textContent = res.json.message;
                        success.style.display = 'block';
                        var cell = document.getElementById('status-cell-' + form.dataset.id);
                        if (cell) cell.innerHTML = res.json.status_cell;
                    })
                    .catch(function() {
                        errorBox.textContent = 'حدث خطأ، حاول مرة أخرى';
                        errorBox.style.display = 'block';
                        form.querySelectorAll('button').forEach(function(b) { b.disabled = false; });
                    });
            });
        })();

        (function() {
            var deptsByBranch = @json($departments->groupBy('branch_id')->map(fn($g) => $g->map(fn($d) => ['id' => $d->id, 'name' => $d->name])->values()));

            var branchSelect = document.getElementById('branchSelect');
            var deptSelect = document.getElementById('deptSelect');
            var selectedDept = {{ $deptId ? (int) $deptId : 'null' }};

            function populateDepts(branchId) {
                var opts = '<option value="">-- كل الأقسام --</option>';
                var list = deptsByBranch[branchId] || [];
                list.forEach(function(d) {
                    var sel = (selectedDept && d.id === selectedDept) ? ' selected' : '';
                    opts += '<option value="' + d.id + '"' + sel + '>' + d.name + '</option>';
                });
                deptSelect.innerHTML = opts;
            }

            branchSelect.addEventListener('change', function() {
                selectedDept = null;
                populateDepts(this.value);
            });

            if (branchSelect.value) populateDepts(branchSelect.value);
        })();
    </script>
@endpush
