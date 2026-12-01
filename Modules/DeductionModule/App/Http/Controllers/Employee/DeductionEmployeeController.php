<?php

namespace Modules\DeductionModule\App\Http\Controllers\Employee;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Modules\DeductionModule\App\Http\Models\Deduction;
use Modules\DeductionModule\Services\DeductionService;

/**
 * Employee portal: "خصوماتي" — the employee sees their deductions and may write a
 * note / justification while the admin has not decided yet.
 */
class DeductionEmployeeController extends Controller
{
    protected DeductionService $deductionService;

    public function __construct(DeductionService $deductionService)
    {
        $this->deductionService = $deductionService;
    }

    private function currentEmployeeId(): int
    {
        return (int) auth()->guard('employee')->user()->userable_id;
    }

    public function index(Request $request)
    {
        $employeeId = $this->currentEmployeeId();
        $status     = $request->input('status');
        $months     = $this->deductionService->monthsForEmployee($employeeId);
        // «الكل» (empty) by default; ignore anything that isn't one of the employee's months.
        $month      = in_array($request->input('month'), $months, true) ? $request->input('month') : null;

        $deductions = $this->deductionService->filter([
            'employee_id' => $employeeId,
            'status'      => $status,
            'month'       => $month,
        ])->with('violation')->orderByDesc('month')->orderByDesc('id')->paginate(15)->withQueryString();

        $statuses = Deduction::STATUSES;

        return view('deductionmodules::Employee.index', compact('deductions', 'status', 'statuses', 'months', 'month'));
    }

    /** AJAX: details popup. Opening it marks the deduction as seen (badge count goes down). */
    public function show(int $id)
    {
        $employeeId = $this->currentEmployeeId();
        $deduction  = $this->deductionService->findForEmployee($id, $employeeId);
        abort_if(!$deduction, 404);

        $this->deductionService->markSeenByEmployee($deduction);

        return $this->detailsResponse($deduction->fresh(), $employeeId);
    }

    /** AJAX: send the note / justification — once, while pending. */
    public function saveNote(Request $request, int $id)
    {
        $employeeId = $this->currentEmployeeId();
        $deduction  = $this->deductionService->findForEmployee($id, $employeeId);
        abort_if(!$deduction, 404);

        $validator = Validator::make($request->all(), [
            'employee_note' => 'required|string|max:2000',
        ], [
            'employee_note.required' => 'اكتب الملاحظة أو التبرير',
            'employee_note.max'      => 'الملاحظة طويلة جداً (الحد الأقصى 2000 حرف)',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        if (!$this->deductionService->saveEmployeeNote($deduction, $request->employee_note)) {
            return response()->json([
                'message' => $deduction->isPending()
                    ? 'تم إرسال التبرير من قبل ولا يمكن تعديله'
                    : 'لا يمكن إرسال تبرير بعد صدور قرار الإدارة',
            ], 422);
        }

        return $this->detailsResponse($deduction->fresh(), $employeeId, 'تم إرسال تبريرك للإدارة');
    }

    private function detailsResponse(Deduction $deduction, int $employeeId, ?string $message = null)
    {
        return response()->json([
            'message'      => $message,
            'html'         => view('deductionmodules::Employee.partials.details', compact('deduction'))->render(),
            'row'          => view('deductionmodules::Employee.partials.row', compact('deduction'))->render(),
            'unseen_count' => $this->deductionService->unseenCountForEmployee($employeeId),
        ]);
    }
}
