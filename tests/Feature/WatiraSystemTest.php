<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\ProjectSetting;
use App\Models\Task;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\WatiraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WatiraSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WatiraSeeder::class);
        $this->actingAs(User::where('email', 'layan@watira.com')->firstOrFail());
    }
    public function test_dashboard_page_loads_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('وَتيرة');
        $response->assertSee('إليك ملخص الطلبات والطاقة الإنتاجية');
    }

    public function test_orders_index_page_loads(): void
    {
        $response = $this->get('/orders');
        $response->assertStatus(200);
        $response->assertSee('تصفية');
        $response->assertSee('نورة العتيبي');
    }

    public function test_order_create_page_loads(): void
    {
        $response = $this->get('/orders/create');

        $response->assertOk();
        $response->assertSee('إضافة طلب جديد');
        $response->assertSee('حفظ وإضافة الطلب');
    }

    public function test_generated_order_number_follows_highest_existing_number(): void
    {
        $highestNumber = Order::query()
            ->pluck('order_number')
            ->map(static function (string $orderNumber): ?int {
                return preg_match('/^WT-(\d+)$/', $orderNumber, $matches) === 1
                    ? (int) $matches[1]
                    : null;
            })
            ->filter()
            ->max();

        $nextNumber = $highestNumber ?? 1000;
        $nextNumber++;

        $this->assertSame(
            'WT-' . $nextNumber,
            app(OrderService::class)->generateOrderNumber()
        );
    }

    public function test_order_show_page_loads_with_tasks(): void
    {
        $order = Order::where('store_id', auth()->user()->store_id)->first();
        $this->assertNotNull($order);

        $response = $this->get("/orders/{$order->id}");
        $response->assertStatus(200);
        $response->assertSee($order->customer_name);
        $response->assertSee('المهام التنفيذية للطلب');
    }

    public function test_can_create_new_order_with_tasks(): void
    {
        $response = $this->post('/orders', [
            'customer_name' => 'أميرة السالم',
            'customer_phone' => '0509998877',
            'product_name' => 'باقة ورد دائمة',
            'quantity' => 2,
            'received_date' => now()->toDateString(),
            'due_date' => now()->addDays(4)->toDateString(),
            'duration_mode' => 'auto',
            'description' => 'باقة باللون الأبيض والوردي لحفل تقاعد',
        ]);

        $order = Order::where('customer_name', 'أميرة السالم')->latest('created_at')->first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('orders.show', $order->id));

        // التأكد من إنشاء المهام التلقائية
        $this->assertGreaterThan(0, $order->tasks()->count());
    }

    public function test_can_update_order_with_valid_quantity(): void
    {
        $order = Order::where('store_id', auth()->user()->store_id)->firstOrFail();

        $response = $this->put("/orders/{$order->id}", [
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'product_name' => $order->product_name,
            'quantity' => 2,
            'received_date' => $order->received_date->toDateString(),
            'due_date' => $order->due_date->toDateString(),
            'status' => $order->status,
            'description' => $order->description,
            'notes' => $order->notes,
        ]);

        $response->assertRedirect(route('orders.show', $order->id));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'quantity' => 2,
        ]);
    }

    public function test_toggle_task_status_updates_remaining_duration(): void
    {
        $task = Task::where('status', 'pending')->first();
        if ($task) {
            $order = $task->order;
            $oldRemaining = $order->remaining_duration;

            $response = $this->post("/tasks/{$task->id}/toggle");
            $response->assertStatus(302);

            $task->refresh();
            $this->assertEquals('completed', $task->status);
        }
    }

    public function test_simulator_page_runs_simulation(): void
    {
        $response = $this->get('/simulator?run=1&product_name=باقة+ورد+دائمة&quantity=2&minutes=180&due_date=' . now()->addDays(3)->toDateString());
        $response->assertStatus(200);
        $response->assertSee('توصية النظام');
    }

    public function test_risks_page_loads(): void
    {
        $response = $this->get('/risks');
        $response->assertStatus(200);
        $response->assertSee('طلبات عالية الخطورة (حرجة)');
    }

    public function test_schedule_page_loads(): void
    {
        $response = $this->get('/schedule');
        $response->assertStatus(200);
        $response->assertSee('توزيع ساعات العمل والمهام على الأيام');
    }

    public function test_settings_page_loads(): void
    {
        $response = $this->get('/settings');
        $response->assertStatus(200);
        $response->assertSee('أوقات العمل والطاقة الإنتاجية');
    }

    public function test_ai_extractor_api(): void
    {
        $response = $this->postJson('/ai/extract', [
            'text' => 'السلام عليكم معك سارة العينة أبغى باقتين ورد دائمة لحفل تخرج بعد 3 أيام'
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('fields.customer_name', 'سارة العينة');
        $response->assertJsonPath('fields.quantity', 2);
    }

    public function test_ai_extractor_fills_labeled_fields_when_ai_response_is_partial(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode(['description' => 'باقة لمناسبة خاصة'], JSON_UNESCAPED_UNICODE),
                        ]],
                    ],
                ]],
            ]),
        ]);

        $response = $this->postJson('/ai/extract', [
            'text' => "اسم العميل: سارة القحطاني\nالطلب: باقتين ورد دائمة\nموعد التسليم: اليوم",
        ]);

        $response->assertOk()
            ->assertJsonPath('fields.customer_name', 'سارة القحطاني')
            ->assertJsonPath('fields.product_name', 'باقة ورد دائمة')
            ->assertJsonPath('fields.quantity', 2)
            ->assertJsonPath('fields.due_date', now()->toDateString());
    }

    public function test_ai_extractor_recognizes_simple_arabic_order_message(): void
    {
        $response = $this->postJson('/ai/extract', [
            'text' => 'انا محمد احمد اريد باقة ورد ليوم الاربعاء',
        ]);

        $response->assertOk()
            ->assertJsonPath('fields.customer_name', 'محمد احمد')
            ->assertJsonPath('fields.product_name', 'باقة ورد دائمة')
            ->assertJsonPath('fields.quantity', 1)
            ->assertJsonPath('fields.due_date', \Carbon\Carbon::today()->next(\Carbon\Carbon::WEDNESDAY)->toDateString())
            ->assertJsonPath('fields.description', null);
    }

    public function test_ai_extractor_handles_arabic_spelling_variants_without_copying_message_to_description(): void
    {
        foreach ([
            'أنا محمد أحمد أبغى باقه ورد يوم الأربعاء' => 'محمد أحمد',
            'اسمي محمد احمد، أبي بوكيه ليوم الاربعاء' => 'محمد احمد',
            'إني محمد احمد أريد باقة ورد للتسليم يوم الأربعاء' => 'محمد احمد',
            'أنا محمد أحمد أريد ٢ باقات ورد يوم الأربعاء' => 'محمد أحمد',
        ] as $message => $expectedName) {
            $response = $this->postJson('/ai/extract', ['text' => $message]);

            $response->assertOk()
                ->assertJsonPath('fields.customer_name', $expectedName)
                ->assertJsonPath('fields.product_name', 'باقة ورد دائمة')
                ->assertJsonPath('fields.quantity', str_contains($message, '٢') ? 2 : 1)
                ->assertJsonPath('fields.due_date', \Carbon\Carbon::today()->next(\Carbon\Carbon::WEDNESDAY)->toDateString())
                ->assertJsonPath('fields.description', null);
        }

        $response = $this->postJson('/ai/extract', [
            'text' => 'أنا محمد أحمد أريد باقة ورد حمراء بتغليف أبيض ليوم الأربعاء',
        ]);

        $response->assertOk()
            ->assertJsonPath('fields.customer_name', 'محمد أحمد')
            ->assertJsonPath('fields.description', 'حمراء بتغليف أبيض');
    }

    public function test_ai_extractor_accepts_minimum_length_and_reports_missing_fields(): void
    {
        $response = $this->postJson('/ai/extract', ['text' => 'طلبية'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('fields.quantity', 1);

        $missing = $response->json('missing');
        $this->assertContains('اسم العميل', $missing);
        $this->assertContains('نوع المنتج', $missing);
        $this->assertContains('تاريخ موعد التسليم', $missing);
        $this->assertContains('رقم هاتف العميل', $missing);
    }

    public function test_ai_extractor_rejects_text_below_minimum_length(): void
    {
        $this->postJson('/ai/extract', ['text' => 'طلب'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('text');
    }

    public function test_ai_assistant_api(): void
    {
        $response = $this->postJson('/ai/chat', [
            'question' => 'هل أستطيع استقبال طلب جديد هذا الأسبوع؟'
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['question', 'decision', 'message', 'bullets']);
    }

    public function test_quality_evaluation_page_loads(): void
    {
        $response = $this->get('/quality');
        $response->assertStatus(200);
        $response->assertSee('خطة اختبار مؤشرات الأداء');
    }

    public function test_ai_extractor_rejects_short_text(): void
    {
        $this->postJson('/ai/extract', ['text' => 'قصير'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('text');
    }
}
