<x-app-layout>
    <x-slot name="title">لوحة التحكم</x-slot>
    <x-slot name="headerTitle">لوحة التحكم والمؤشرات الذكية</x-slot>

    <div class="space-y-6">
        <section class="rounded-2xl bg-gradient-to-l from-brand-600 to-indigo-600 p-5 text-white shadow-md sm:p-7">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="mb-1 text-sm font-semibold text-brand-100">{{ $today->locale('ar')->translatedFormat('l، j F Y') }} · {{ auth()->user()->store?->name }}</p>
                    <h1 class="break-words text-2xl font-black sm:text-3xl">أهلاً، {{ auth()->user()->name }}</h1>
                    <p class="mt-2 text-sm text-indigo-100">إليك ملخص الطلبات والطاقة الإنتاجية خلال الأسبوعين القادمين.</p>
                    <div class="mt-4 inline-flex max-w-full flex-wrap items-center gap-2 rounded-full bg-white/15 px-3 py-1.5 text-xs font-bold">
                        <span class="h-2 w-2 rounded-full {{ $workloadRatio >= 85 ? 'bg-rose-300' : ($workloadRatio >= 65 ? 'bg-amber-300' : 'bg-emerald-300') }}"></span>
                        {{ $workloadRatio >= 85 ? 'السعة محدودة — راجع المحاكاة قبل قبول طلب' : ($workloadRatio >= 65 ? 'ضغط العمل متوسط' : 'توجد سعة متاحة لاستقبال الطلبات') }}
                    </div>
                </div>
                <a href="{{ route('orders.create') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-800 shadow-sm transition hover:bg-brand-50">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>طلب جديد</span>
                </a>
            </div>
        </section>

        <section aria-label="إحصائيات الطلبات" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            @php
                $statistics = [
                    ['label' => 'إجمالي الطلبات', 'value' => $totalOrders, 'icon' => 'inbox', 'tone' => 'bg-brand-50 text-brand-700'],
                    ['label' => 'جديدة / لم تبدأ', 'value' => $newOrders, 'icon' => 'hourglass', 'tone' => 'bg-blue-50 text-blue-700'],
                    ['label' => 'قيد التنفيذ', 'value' => $inProgressOrders, 'icon' => 'timer', 'tone' => 'bg-amber-50 text-amber-700'],
                    ['label' => 'مكتملة', 'value' => $totalCompleted, 'icon' => 'circle-check', 'tone' => 'bg-emerald-50 text-emerald-700'],
                    ['label' => 'معرضة لخطر التأخير', 'value' => $atRiskCount, 'icon' => 'triangle-alert', 'tone' => 'bg-amber-50 text-amber-700'],
                    ['label' => 'متأخرة', 'value' => $totalLate, 'icon' => 'clock-3', 'tone' => 'bg-rose-50 text-rose-700'],
                ];
            @endphp
            @foreach($statistics as $statistic)
                <article class="flex min-h-32 items-center justify-between rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
                    <div class="min-w-0">
                        <p class="text-xs font-bold leading-relaxed text-slate-500">{{ $statistic['label'] }}</p>
                        <p class="mt-2 text-3xl font-black text-slate-800">{{ $statistic['value'] }}</p>
                        <p class="mt-1 text-[11px] text-slate-400">حسب سجلات المتجر</p>
                    </div>
                    <div class="mr-3 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $statistic['tone'] }}">
                        <i data-lucide="{{ $statistic['icon'] }}" class="h-5 w-5"></i>
                    </div>
                </article>
            @endforeach
        </section>

        <section class="grid grid-cols-1 items-stretch gap-5 lg:grid-cols-3">
            <article class="flex flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm lg:col-span-1">
                <div class="mb-5">
                    <h2 class="text-base font-bold text-slate-800">نظرة على ضغط العمل</h2>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">الالتزامات الحالية مقارنة بالطاقة الإنتاجية المتاحة خلال 14 يوماً.</p>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="text-slate-500">ساعات العمل المطلوبة</span>
                        <strong class="font-black text-slate-800">{{ $requiredWorkingHours }} ساعة</strong>
                    </div>
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="text-slate-500">الساعات المتاحة خلال 14 يوماً</span>
                        <strong class="font-black text-slate-800">{{ $availableWorkingHours }} ساعة</strong>
                    </div>
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3 text-sm">
                            <span class="text-slate-500">استغلال القدرة الإنتاجية</span>
                            <strong class="font-black {{ $workloadRatio >= 85 ? 'text-brand-600' : ($workloadRatio >= 65 ? 'text-amber-600' : 'text-emerald-600') }}">{{ $workloadRatio }}%</strong>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="استغلال القدرة الإنتاجية" aria-valuenow="{{ $workloadRatio }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full transition-all {{ $workloadRatio >= 65 && $workloadRatio < 85 ? 'bg-amber-500' : 'bg-brand-600' }}" style="width: {{ min(100, $workloadRatio) }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="mt-5 rounded-xl border p-3 text-xs leading-relaxed {{ $workloadRatio >= 85 ? 'border-rose-200 bg-rose-50 text-rose-700' : ($workloadRatio >= 65 ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700') }}">
                    <div class="flex items-start gap-2">
                        <i data-lucide="{{ $workloadRatio >= 85 ? 'triangle-alert' : 'activity' }}" class="mt-0.5 h-4 w-4 shrink-0"></i>
                        <span>{{ $workloadRatio >= 85 ? 'السعة الإنتاجية محدودة. اختبر تأثير الموعد والكمية قبل تأكيد طلب جديد.' : ($workloadRatio >= 65 ? 'الجدول يعمل بضغط متوسط. راجع مواعيد التسليم عند قبول طلبات عاجلة.' : 'الجدول الحالي يملك هامشاً جيداً لاستقبال عمل إضافي.') }}</span>
                    </div>
                </div>

                <div class="mt-auto space-y-2 pt-5">
                    <a href="{{ route('simulator.index') }}" class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-brand-700">
                        <i data-lucide="flask-conical" class="h-4 w-4"></i>
                        <span>محاكاة قبول طلب جديد</span>
                    </a>
                    <button onclick="openAiChatModal()" class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100">
                        <i data-lucide="sparkles" class="h-4 w-4 text-brand-600"></i>
                        <span>اسأل مساعد وَتيرة</span>
                    </button>
                </div>
            </article>

            <article class="flex min-h-[360px] flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm lg:col-span-2">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-800">حجم العمل خلال 14 يوماً (ساعات)</h2>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">مقارنة العمل الإنتاجي المجدول بساعات العمل المتاحة في كل يوم.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-bold text-slate-600">الطاقة اليومية: {{ round($settings->daily_productive_hours, 1) }} ساعة</span>
                </div>
                <div class="relative min-h-[280px] flex-1">
                    <canvas id="workloadChart" aria-label="مخطط ساعات العمل المطلوبة والمتاحة لليوم الواحد خلال الأسبوعين القادمين"></canvas>
                </div>
            </article>
        </section>

        <section class="grid grid-cols-1 items-stretch gap-5 lg:grid-cols-3">
            <article class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm lg:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
                    <div class="flex items-center gap-2">
                        <i data-lucide="shield-alert" class="h-5 w-5 text-rose-600"></i>
                        <div>
                            <h2 class="font-bold text-slate-800">الطلبات التي تتطلب متابعة</h2>
                            <p class="mt-0.5 text-xs text-slate-500">الطلبات الأعلى خطورة ومواعيد التسليم القادمة.</p>
                        </div>
                    </div>
                    <a href="{{ route('orders.index') }}" class="text-xs font-bold text-brand-600 transition hover:text-brand-800">عرض جميع الطلبات ←</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-xs">
                        <thead class="border-b border-slate-100 bg-slate-50 font-bold text-slate-500">
                            <tr>
                                <th class="p-3.5">رقم الطلب والعميل</th>
                                <th class="p-3.5">المنتج</th>
                                <th class="p-3.5">موعد التسليم</th>
                                <th class="p-3.5">العمل المتبقي</th>
                                <th class="p-3.5">مستوى الخطر</th>
                                <th class="p-3.5 text-center">إجراء</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($criticalOrders as $order)
                                @php $risk = $risks[$order->id] ?? null; @endphp
                                <tr class="transition-colors hover:bg-slate-50/60">
                                    <td class="p-3.5">
                                        <div class="font-bold text-slate-800">{{ $order->customer_name }}</div>
                                        <span class="font-mono text-[11px] text-slate-400">{{ $order->order_number }}</span>
                                    </td>
                                    <td class="p-3.5 font-medium text-slate-700">{{ $order->product_name }} ({{ $order->quantity }})</td>
                                    <td class="p-3.5">
                                        <div class="font-bold {{ $order->due_date->isPast() && $order->status !== 'completed' ? 'text-rose-600' : 'text-slate-700' }}">{{ $order->due_date->format('Y-m-d') }}</div>
                                        <span class="text-[10px] text-slate-400">{{ $order->due_date->diffForHumans() }}</span>
                                    </td>
                                    <td class="p-3.5 font-bold text-slate-700">{{ $order->remaining_duration }} دقيقة</td>
                                    <td class="p-3.5">
                                        @if(($risk['level'] ?? '') === 'high' || $order->status === 'late')
                                            <span class="inline-flex items-center gap-1 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 text-[10px] font-bold text-rose-700"><span class="h-1.5 w-1.5 rounded-full bg-rose-600"></span>مرتفع</span>
                                        @elseif(($risk['level'] ?? '') === 'medium')
                                            <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-700"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>متوسط</span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>منخفض</span>
                                        @endif
                                    </td>
                                    <td class="p-3.5 text-center">
                                        <a href="{{ route('orders.show', $order->id) }}" class="rounded-lg bg-brand-50 px-2.5 py-1 font-bold text-[11px] text-brand-600 transition hover:bg-brand-100 hover:text-brand-800">التفاصيل</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-6 text-center text-slate-400">لا توجد طلبات نشطة حالياً.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="flex flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i data-lucide="bell-ring" class="h-5 w-5 text-amber-500"></i>
                        <h2 class="font-bold text-slate-800">التنبيهات المهمة</h2>
                    </div>
                    <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-bold text-amber-700">{{ $alerts->where('is_read', false)->count() }} جديد</span>
                </div>
                <div class="flex-1 space-y-3">
                    @forelse($alerts as $alert)
                        <div class="rounded-xl border p-3.5 text-xs {{ $alert->risk_level === 'high' ? 'border-rose-100 bg-rose-50/50' : 'border-slate-100 bg-slate-50' }}">
                            <div class="mb-1 flex items-center justify-between gap-2">
                                <span class="font-bold {{ $alert->risk_level === 'high' ? 'text-rose-700' : 'text-slate-800' }}">{{ $alert->alert_type === 'overdue' ? 'تجاوز الموعد' : ($alert->alert_type === 'heavy_load' ? 'عبء إنتاجي مكثف' : 'ضغط في الجدول') }}</span>
                                <span class="shrink-0 text-[10px] text-slate-400">{{ $alert->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="leading-relaxed text-slate-600">{{ $alert->message }}</p>
                            @if($alert->action)
                                <div class="mt-2 flex items-start gap-1.5 rounded-lg border border-slate-200/60 bg-white p-2 text-[11px] font-medium text-slate-700">
                                    <i data-lucide="lightbulb" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-500"></i>
                                    <span>{{ $alert->action }}</span>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">لا توجد تنبيهات جديدة في الوقت الحالي.</div>
                    @endforelse
                </div>
                <div class="mt-4 border-t border-slate-100 pt-3 text-center">
                    <a href="{{ route('risks.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-brand-600 transition hover:text-brand-700">
                        <span>مراجعة التنبؤ بالتأخير والمخاطر</span>
                        <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                    </a>
                </div>
            </article>
        </section>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('workloadChart');
            if (!canvas) return;

            const daysData = @json($upcomingDays);
            const labels = daysData.map(day => day.day_name + ' ' + day.date.slice(5));
            const requiredHours = daysData.map(day => Math.round(day.load / 60 * 10) / 10);
            const availableHours = daysData.map(day => Math.round(day.capacity / 60 * 10) / 10);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'ساعات العمل المطلوبة',
                            data: requiredHours,
                            backgroundColor: '#30699E',
                            borderRadius: 5,
                            maxBarThickness: 22,
                        },
                        {
                            label: 'ساعات العمل المتاحة',
                            data: availableHours,
                            backgroundColor: '#4A99A5',
                            borderRadius: 5,
                            maxBarThickness: 22,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            rtl: true,
                            labels: { usePointStyle: true, pointStyle: 'rectRounded', padding: 18, font: { family: 'Tajawal', size: 11, weight: 'bold' } }
                        },
                        tooltip: {
                            rtl: true,
                            titleFont: { family: 'Tajawal' },
                            bodyFont: { family: 'Tajawal' }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8, font: { family: 'Tajawal', size: 9 } }
                        },
                        y: {
                            beginAtZero: true,
                            title: { display: true, text: 'ساعات', font: { family: 'Tajawal', size: 10 } },
                            ticks: { font: { family: 'Tajawal', size: 10 } }
                        }
                    }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
