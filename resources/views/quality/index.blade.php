<x-app-layout>
    <x-slot name="title">الاختبار والتحسين</x-slot>
    <x-slot name="headerTitle">الاختبار والتحسين المستمر</x-slot>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <p class="text-xs font-bold text-slate-400">معدل نجاح المعيار المرجعي</p>
            <h3 class="text-3xl font-black text-brand-700 mt-1">{{ $overallSuccess }}%</h3>
            <p class="text-[11px] text-slate-500 mt-1">خط أساس تاريخي، وليس نتيجة تشغيل مباشرة</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <p class="text-xs font-bold text-slate-400">حالات الاختبار</p>
            <h3 class="text-3xl font-black text-slate-800 mt-1">{{ $cases->count() }}</h3>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <p class="text-xs font-bold text-slate-400">اختبارات المستخدم</p>
            <h3 class="text-3xl font-black text-slate-800 mt-1">{{ $sessions->count() }}</h3>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <p class="text-xs font-bold text-slate-400">ملاحظات مفتوحة</p>
            <h3 class="text-3xl font-black text-amber-600 mt-1">{{ $feedback->where('status', '!=', 'completed')->count() }}</h3>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
        <section class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="p-5 border-b border-slate-100">
                <h3 class="font-bold text-slate-800">خطة اختبار مؤشرات الأداء</h3>
                <p class="text-xs text-slate-500 mt-1">الأهداف قابلة للإدارة والنتائج الحالية لا تُعتبر خطوط أساس تلقائياً.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-xs">
                    <thead class="bg-slate-50 text-slate-500"><tr><th class="p-3">المؤشر</th><th class="p-3">الهدف</th><th class="p-3">طريقة القياس</th><th class="p-3">النتيجة</th><th class="p-3">التقييم</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($performance as $item)
                            <tr><td class="p-3 font-bold">{{ $item->name }}</td><td class="p-3">{{ $item->target }}</td><td class="p-3">{{ $item->measurement_method }}</td><td class="p-3">{{ $item->current_result ?? 'لم يقاس' }}</td><td class="p-3">{{ $item->evaluation_status }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-bold text-slate-800 mb-4">تقييم الذكاء الاصطناعي — خط أساس 14 حالة</h3>
            <canvas id="evaluationChart" height="150"></canvas>
            <div class="mt-4 grid grid-cols-2 gap-2">
                @foreach($baseline as $item)
                    @php $rate = $item->total_cases > 0 ? round(($item->successful_cases / $item->total_cases) * 100, 1) : 0; @endphp
                    <div class="p-3 rounded-xl bg-slate-50 text-xs">
                        <div class="font-bold text-slate-700">{{ $item->criterion }}</div>
                        <div class="text-brand-700 font-black mt-1">{{ $item->successful_cases }}/{{ $item->total_cases }} ({{ $rate }}%)</div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="bg-white rounded-2xl border border-slate-200 mb-6 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div><h3 class="font-bold text-slate-800">حالات الاختبار والتنفيذ</h3><p class="text-xs text-slate-500 mt-1">أضف حالة، نفّذها، واحتفظ بنتيجة كل مرة.</p></div>
            <button type="button" onclick="document.getElementById('caseForm').classList.toggle('hidden')" class="px-4 py-2 rounded-xl bg-brand-600 text-white text-xs font-bold">حالة جديدة</button>
        </div>
        <form id="caseForm" method="POST" action="{{ route('quality.cases.store') }}" class="hidden p-5 bg-slate-50 border-b border-slate-100 grid grid-cols-1 md:grid-cols-3 gap-3">
            @csrf
            <select name="test_category" required class="p-2.5 rounded-xl border border-slate-200 text-xs bg-white">
                @foreach(['استخراج بيانات الطلب','التحقق من البيانات','فهم تفاصيل الطلب','الرسائل الغامضة','اكتشاف الحقول الناقصة','المصادقة','مدخلات غير صالحة','فشل خدمة الذكاء الاصطناعي','الرجوع للقواعد'] as $category)
                    <option value="{{ $category }}">{{ $category }}</option>
                @endforeach
            </select>
            <textarea name="input_data" required maxlength="5000" rows="2" placeholder="بيانات الإدخال" class="p-2.5 rounded-xl border border-slate-200 text-xs"></textarea>
            <div class="space-y-2">
                <textarea name="expected_result" required maxlength="5000" rows="2" placeholder="النتيجة المتوقعة" class="w-full p-2.5 rounded-xl border border-slate-200 text-xs"></textarea>
                <button class="w-full px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold">حفظ الحالة</button>
            </div>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="bg-slate-50 text-slate-500"><tr><th class="p-3">المعرف</th><th class="p-3">الفئة</th><th class="p-3">الإدخال</th><th class="p-3">المتوقع</th><th class="p-3">الحالة</th><th class="p-3">تنفيذ</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($cases as $case)
                        <tr>
                            <td class="p-3 font-mono">TC-{{ str_pad($case->id, 4, '0', STR_PAD_LEFT) }}</td>
                            <td class="p-3 font-bold">{{ $case->test_category }}</td>
                            <td class="p-3 max-w-xs">{{ $case->input_data }}</td>
                            <td class="p-3 max-w-xs">{{ $case->expected_result }}</td>
                            <td class="p-3"><span class="px-2 py-1 rounded-full {{ $case->status === 'passed' ? 'bg-emerald-50 text-emerald-700' : ($case->status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600') }}">{{ $case->status }}</span></td>
                            <td class="p-3">
                                <form method="POST" action="{{ route('quality.cases.execute', $case->id) }}" class="flex gap-2">
                                    @csrf
                                    <input name="actual_result" value="{{ $case->actual_result }}" required maxlength="5000" placeholder="النتيجة الفعلية" class="w-40 p-2 rounded-lg border border-slate-200">
                                    <button class="px-3 py-2 rounded-lg bg-brand-50 text-brand-700 font-bold">تنفيذ</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-6 text-center text-slate-400">لا توجد حالات اختبار مسجلة بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
        <section class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-bold text-slate-800 mb-4">اختبارات المستخدم</h3>
            <form method="POST" action="{{ route('quality.user-sessions.store') }}" class="grid grid-cols-2 gap-3 mb-5">
                @csrf
                <input name="user_category" required placeholder="فئة المستخدم" class="p-2.5 rounded-xl border border-slate-200 text-xs">
                <select name="task_completed" class="p-2.5 rounded-xl border border-slate-200 text-xs"><option value="1">أتم المهمة</option><option value="0">لم تتم المهمة</option></select>
                <input name="completion_time_seconds" type="number" min="1" placeholder="زمن الإتمام بالثواني" class="p-2.5 rounded-xl border border-slate-200 text-xs">
                <select name="ease_score" required class="p-2.5 rounded-xl border border-slate-200 text-xs">@for($i=1;$i<=5;$i++)<option value="{{ $i }}">{{ $i }} — سهولة الاستخدام</option>@endfor</select>
                <textarea name="feedback" maxlength="3000" placeholder="ملاحظات المستخدم" class="col-span-2 p-2.5 rounded-xl border border-slate-200 text-xs"></textarea>
                <textarea name="difficulties" maxlength="3000" placeholder="الصعوبات المحددة" class="col-span-2 p-2.5 rounded-xl border border-slate-200 text-xs"></textarea>
                <button class="col-span-2 px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold">تسجيل الجلسة</button>
            </form>
            @foreach($sessions as $session)
                <div class="p-3 mb-2 rounded-xl bg-slate-50 text-xs flex items-center justify-between">
                    <div><span class="font-bold">{{ $session->user_category }}</span><span class="text-slate-500 mr-2">{{ $session->task_completed ? 'أتم المهمة' : 'لم يتمكن' }}</span></div>
                    <div class="font-black text-brand-700">{{ $session->ease_score }}/5</div>
                </div>
            @endforeach
        </section>

        <section class="bg-white rounded-2xl border border-slate-200 p-5">
            <h3 class="font-bold text-slate-800 mb-4">التحسينات والتاريخ المرجعي</h3>
            @foreach($improvements as $item)
                @php $pct = $item->improvement_percentage ?? 0; @endphp
                <div class="p-3 mb-3 rounded-xl border border-slate-100">
                    <div class="flex justify-between text-xs mb-2"><span class="font-bold">{{ $item->description }}</span><span class="text-slate-500">{{ $item->status }}</span></div>
                    <div class="text-xs text-slate-600">قبل {{ $item->previous_result }} ← بعد {{ $item->current_result }}</div>
                    <div class="h-2 bg-slate-100 rounded-full mt-2 overflow-hidden"><div class="h-full bg-brand-500" style="width: {{ min(100, max(0, $pct)) }}%"></div></div>
                    <div class="text-[11px] text-brand-700 mt-1">{{ $pct }}% تحسن مسجل تاريخياً</div>
                </div>
            @endforeach
        </section>
    </div>

    <section class="bg-white rounded-2xl border border-slate-200 mb-6 p-5">
        <h3 class="font-bold text-slate-800 mb-4">إدارة الملاحظات والأولويات</h3>
        <form method="POST" action="{{ route('quality.feedback.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-5">
            @csrf
            <input name="description" required maxlength="3000" placeholder="وصف الملاحظة" class="md:col-span-2 p-2.5 rounded-xl border border-slate-200 text-xs">
            <input name="category" required maxlength="100" placeholder="الفئة" class="p-2.5 rounded-xl border border-slate-200 text-xs">
            <select name="impact_level" class="p-2.5 rounded-xl border border-slate-200 text-xs"><option value="high">تأثير مرتفع</option><option value="medium">تأثير متوسط</option><option value="low">تأثير منخفض</option></select>
            <select name="implementation_effort" class="p-2.5 rounded-xl border border-slate-200 text-xs"><option value="low">جهد منخفض</option><option value="medium">جهد متوسط</option><option value="high">جهد مرتفع</option></select>
            <input name="assigned_team_member" maxlength="200" placeholder="مسؤول التنفيذ" class="p-2.5 rounded-xl border border-slate-200 text-xs">
            <button class="px-4 py-2 rounded-xl bg-brand-600 text-white text-xs font-bold">إضافة الملاحظة</button>
        </form>
        <div class="space-y-2">
            @foreach($feedback as $item)
                <div class="p-3 rounded-xl border border-slate-100 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-slate-800">{{ $item->description }}</span>
                        <span class="px-2 py-1 rounded-full {{ $item->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">الأولوية {{ $item->priority }} — {{ $item->status }}</span>
                    </div>
                    <form method="POST" action="{{ route('quality.feedback.update', $item->id) }}" class="mt-3 flex gap-2">
                        @csrf
                        <select name="status" class="p-2 rounded-lg border border-slate-200"><option value="open" @selected($item->status==='open')>مفتوحة</option><option value="in_progress" @selected($item->status==='in_progress')>قيد التنفيذ</option><option value="completed" @selected($item->status==='completed')>مكتملة</option><option value="rejected" @selected($item->status==='rejected')>مرفوضة</option></select>
                        <input name="assigned_team_member" value="{{ $item->assigned_team_member }}" placeholder="مسؤول" class="p-2 rounded-lg border border-slate-200 flex-1">
                        <button class="px-3 rounded-lg bg-slate-800 text-white">تحديث</button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>

    <section class="bg-white rounded-2xl border border-slate-200 p-5">
        <h3 class="font-bold text-slate-800 mb-4">تحليل الفشل المتكرر</h3>
        @forelse($failureCounts as $failure)
            <div class="flex items-center gap-3 mb-2 text-xs"><span class="w-40 truncate">{{ $failure->error_description }}</span><div class="flex-1 h-2 bg-slate-100 rounded-full"><div class="h-full bg-rose-500 rounded-full" style="width: {{ min(100, $failure->count * 20) }}%"></div></div><b>{{ $failure->count }}</b></div>
        @empty
            <p class="text-xs text-slate-400">لا توجد بيانات فشل مسجلة بعد.</p>
        @endforelse
    </section>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const canvas = document.getElementById('evaluationChart');
            if (!canvas) return;
            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: @json($baseline->pluck('criterion')->values()),
                    datasets: [{ label: 'نسبة النجاح', data: @json($baseline->map(fn($item) => round($item->successful_cases / $item->total_cases * 100, 1))->values()), backgroundColor: '#30699E', borderRadius: 6 }]
                },
                options: { responsive: true, scales: { y: { beginAtZero: true, max: 100 } }, plugins: { legend: { labels: { font: { family: 'Tajawal' } } } } }
            });
        });
    </script>
    @endpush
</x-app-layout>
