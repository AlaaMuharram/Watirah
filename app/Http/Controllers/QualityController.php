<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QualityController extends Controller
{
    public function index(): View
    {
        $storeId = auth()->user()->store_id;
        $this->seedBaseline($storeId);

        $performance = DB::table('performance_indicators')->where('store_id', $storeId)->get();
        $cases = DB::table('test_cases')->where('store_id', $storeId)->latest('updated_at')->get();
        $evaluations = DB::table('ai_evaluation_results')->where('store_id', $storeId)->orderByDesc('evaluated_at')->get();
        $sessions = DB::table('user_test_sessions')->where('store_id', $storeId)->latest()->get();
        $feedback = DB::table('feedback_records')->where('store_id', $storeId)->orderByDesc('priority')->latest()->get();
        $improvements = DB::table('improvement_history')->where('store_id', $storeId)->latest()->get();

        $baseline = $evaluations->where('is_baseline', true);
        $baselineSuccess = $baseline->sum('successful_cases');
        $baselineTotal = $baseline->sum('total_cases');
        $overallSuccess = $baselineTotal > 0 ? round(($baselineSuccess / $baselineTotal) * 100, 1) : 0;

        $failureCounts = DB::table('test_cases')
            ->where('store_id', $storeId)
            ->whereNotNull('error_description')
            ->where('error_description', '!=', '')
            ->select('error_description', DB::raw('count(*) as count'))
            ->groupBy('error_description')
            ->orderByDesc('count')
            ->limit(8)
            ->get();

        return view('quality.index', compact(
            'performance',
            'cases',
            'evaluations',
            'sessions',
            'feedback',
            'improvements',
            'baseline',
            'overallSuccess',
            'failureCounts'
        ));
    }

    public function storeCase(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'test_category' => 'required|string|max:100',
            'input_data' => 'required|string|max:5000',
            'expected_result' => 'required|string|max:5000',
        ]);

        DB::table('test_cases')->insert([
            'store_id' => auth()->user()->store_id,
            ...$validated,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'تمت إضافة حالة الاختبار.');
    }

    public function executeCase(Request $request, int $id): RedirectResponse
    {
        $storeId = auth()->user()->store_id;
        $case = DB::table('test_cases')->where('store_id', $storeId)->where('id', $id)->firstOrFail();
        $validated = $request->validate([
            'actual_result' => 'required|string|max:5000',
            'error_description' => 'nullable|string|max:2000',
        ]);

        $passed = mb_strtolower(trim($validated['actual_result'])) === mb_strtolower(trim($case->expected_result));
        $status = $passed ? 'passed' : 'failed';

        DB::transaction(function () use ($storeId, $case, $validated, $status) {
            DB::table('test_cases')->where('id', $case->id)->update([
                'actual_result' => $validated['actual_result'],
                'status' => $status,
                'error_description' => $validated['error_description'] ?: ($status === 'failed' ? 'النتيجة الفعلية لا تطابق النتيجة المتوقعة.' : null),
                'executed_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('test_executions')->insert([
                'store_id' => $storeId,
                'test_case_id' => $case->id,
                'actual_result' => $validated['actual_result'],
                'status' => $status,
                'error_description' => $validated['error_description'] ?: ($status === 'failed' ? 'النتيجة الفعلية لا تطابق النتيجة المتوقعة.' : null),
                'executed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', $status === 'passed' ? 'نجحت حالة الاختبار.' : 'فشلت حالة الاختبار ويمكن إعادة تنفيذها.');
    }

    public function storeUserSession(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_category' => 'required|string|max:100',
            'task_completed' => 'required|boolean',
            'completion_time_seconds' => 'nullable|integer|min:1',
            'ease_score' => 'required|integer|min:1|max:5',
            'feedback' => 'nullable|string|max:3000',
            'difficulties' => 'nullable|string|max:3000',
        ]);

        DB::table('user_test_sessions')->insert([
            'store_id' => auth()->user()->store_id,
            ...$validated,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'تم تسجيل جلسة الاختبار للمستخدم.');
    }

    public function storeFeedback(Request $request): RedirectResponse
    {
        $validated = $this->validateFeedback($request);
        DB::table('feedback_records')->insert([
            'store_id' => auth()->user()->store_id,
            ...$validated,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'تمت إضافة الملاحظات وإضافة الأولوية.');
    }

    public function updateFeedback(Request $request, int $id): RedirectResponse
    {
        $storeId = auth()->user()->store_id;
        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,completed,rejected',
            'notes' => 'nullable|string|max:3000',
            'assigned_team_member' => 'nullable|string|max:200',
        ]);
        DB::table('feedback_records')->where('store_id', $storeId)->where('id', $id)->update([
            ...$validated,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'تم تحديث حالة الملاحظة.');
    }

    private function validateFeedback(Request $request): array
    {
        $data = $request->validate([
            'description' => 'required|string|max:3000',
            'category' => 'required|string|max:100',
            'impact_level' => 'required|in:low,medium,high',
            'implementation_effort' => 'required|in:low,medium,high',
            'assigned_team_member' => 'nullable|string|max:200',
            'status' => 'nullable|in:open,in_progress,completed,rejected',
            'notes' => 'nullable|string|max:3000',
        ]);

        $impact = ['low' => 1, 'medium' => 2, 'high' => 3][$data['impact_level']];
        $effort = ['low' => 3, 'medium' => 2, 'high' => 1][$data['implementation_effort']];
        $data['priority'] = max(1, min(5, $impact + $effort));
        $data['status'] = $data['status'] ?? 'open';
        return $data;
    }

    private function seedBaseline(int $storeId): void
    {
        $indicators = [
            ['Delay Reduction', 'مقارنة التأخيرات في آخر ثلاثة أشهر', '30% within 3 months', 'Production history', null, 'pending'],
            ['Delay Prediction Accuracy', 'مطابقة التنبؤات بنتائج التسليم الفعلية', 'At least 85%', 'Test executions', null, 'pending'],
            ['Delivery Schedule Conflict Reduction', 'مقارنة التعارضات قبل وبعد التحسين', '40% within 3 months', 'Schedule reports', null, 'pending'],
            ['Order Extraction Accuracy', 'حساب حقول الاستخراج الصحيحة من إجمالي الحقول', 'At least 90%', 'AI evaluation', null, 'pending'],
        ];
        foreach ($indicators as [$name, $method, $target, $tool, $result, $status]) {
            DB::table('performance_indicators')->updateOrInsert(
                ['store_id' => $storeId, 'name' => $name],
                ['measurement_method' => $method, 'target' => $target, 'measurement_tool' => $tool, 'current_result' => $result, 'evaluation_status' => $status, 'updated_at' => now(), 'created_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]
            );
        }

        $baseline = [
            ['Order Data Extraction', 11, 14],
            ['Data Validation', 12, 14],
            ['Understanding Order Details', 10, 14],
            ['Handling Ambiguous Messages', 9, 14],
        ];
        foreach ($baseline as [$criterion, $success, $total]) {
            DB::table('ai_evaluation_results')->updateOrInsert(
                ['store_id' => $storeId, 'criterion' => $criterion, 'is_baseline' => true],
                ['successful_cases' => $success, 'total_cases' => $total, 'evaluated_at' => now(), 'updated_at' => now(), 'created_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]
            );
        }

        $improvements = [
            ['Delivery Date Extraction', 'Historical evaluation', 64, 85, 'high', 'evidence_confirmed'],
            ['Manual Order Entry Usability', 'Historical user testing', 340, 450, 'medium', 'evidence_confirmed'],
            ['Order Editing Clarity', 'Historical user testing', 3, 5, 'medium', 'evidence_confirmed'],
            ['Missing Field Detection', 'Historical evaluation', 85, 100, 'high', 'evidence_confirmed'],
        ];
        foreach ($improvements as [$description, $source, $before, $after, $priority, $status]) {
            DB::table('improvement_history')->updateOrInsert(
                ['store_id' => $storeId, 'description' => $description],
                [
                    'data_source' => $source,
                    'previous_result' => $before,
                    'current_result' => $after,
                    'improvement_percentage' => $before > 0 ? round((($after - $before) / $before) * 100, 2) : null,
                    'priority' => $priority,
                    'status' => $status,
                    'updated_at' => now(),
                    'created_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')
                ]
            );
        }
    }
}
