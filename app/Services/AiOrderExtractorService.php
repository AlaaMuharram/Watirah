<?php

namespace App\Services;

use App\Models\ProductType;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiOrderExtractorService
{
    /**
     * استخراج بيانات الطلب من نص محادثة باللغة العربية
     */
    public function extract(string $text, ?string $today = null): array
    {
        $today = $today ? Carbon::parse($today) : Carbon::today();
        $text = trim($text);
        $ruleResult = $this->extractWithRuleEngine($text, $today);

        $geminiKey = config('services.gemini.key') ?? env('GEMINI_API_KEY');
        if (empty($geminiKey)) {
            return $ruleResult;
        }

        $llmResult = $this->extractWithGemini($text, $today, $geminiKey);
        if ($llmResult === null) {
            return $ruleResult;
        }

        foreach ($llmResult['fields'] as $key => $value) {
            if ($key === 'description' && is_string($value)) {
                $description = $this->cleanDescription($value);
                if ($description !== null) {
                    $ruleResult['fields'][$key] = $description;
                }
            } elseif (empty($ruleResult['fields'][$key] ?? null) && !empty($value)) {
                $ruleResult['fields'][$key] = $value;
            }
        }

        $ruleResult['engine'] = 'gemini-llm+rules';
        $ruleResult['missing'] = $this->findMissingFields($ruleResult['fields']);
        $ruleResult['confidence'] = empty($ruleResult['missing'])
            ? 0.98
            : (count($ruleResult['missing']) === 1 ? 0.75 : 0.5);

        return $ruleResult;
    }

    /**
     * محرك القواعد المخصص للنصوص العربية
     */
    protected function extractWithRuleEngine(string $text, Carbon $today): array
    {
        $products = ProductType::all();
        $customerName = $this->findCustomerName($text);
        $productMatch = $this->findProduct($text, $products);
        $quantity = $this->findQuantity($text);
        $dueDate = $this->findDueDate($text, $today);
        $phone = $this->findPhone($text);

        $fields = [
            'customer_name' => $customerName,
            'customer_phone' => $phone,
            'product_name' => $productMatch['product_name'] ?? null,
            'unit_duration' => $productMatch['unit_duration'] ?? null,
            'quantity' => $quantity ?: 1,
            'due_date' => $dueDate['date'] ?? null,
            'due_date_phrase' => $dueDate['phrase'] ?? null,
            'description' => $this->cleanDescription($text),
        ];

        $missing = $this->findMissingFields($fields);

        return [
            'success' => true,
            'engine' => 'rules',
            'fields' => $fields,
            'missing' => $missing,
            'confidence' => empty($missing) ? 0.95 : (count($missing) === 1 ? 0.75 : 0.5),
        ];
    }

    protected function findMissingFields(array $fields): array
    {
        $requiredFields = [
            'customer_name' => 'اسم العميل',
            'product_name' => 'نوع المنتج',
            'due_date' => 'تاريخ موعد التسليم',
            'customer_phone' => 'رقم هاتف العميل',
        ];

        $missing = [];
        foreach ($requiredFields as $field => $label) {
            if (empty($fields[$field])) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /**
     * استخراج اسم العميل من أسطر المحادثة
     */
    protected function findCustomerName(string $text): ?string
    {
        if (preg_match('/(?:اسم\s*(?:العميل|الزبون)|الاسم|العميل|العميلة)\s*[:：]?\s*([^,\n،;؛]+)/u', $text, $m)) {
            $name = preg_replace('/\s+(?:والطلب|الطلب|المنتج|التسليم|موعد التسليم)\b.*$/u', '', trim($m[1]));
            if ($name !== '') {
                return $name;
            }
        }

        $lines = explode("\n", $text);
        foreach ($lines as $line) {
            // نمط محادثات واتساب: [12:30] سارة القحطاني: السلام عليكم
            if (preg_match('/^(?:\[[^\]]+\]|\d{1,2}[\/\.]\d{1,2}[\/\.]\d{2,4}[^:\n]{0,20})?\s*([^:\n\[\]]{2,30}):\s*\S/u', $line, $m)) {
                $name = trim($m[1]);
                if (!in_array($name, ['أنا', 'المتجر', 'خدمة العملاء', 'الدعم', 'Admin'])) {
                    return $name;
                }
            }

            // نمط "اسمي فلان" أو "معك فلان"
            if (preg_match('/(?:(?:(?:أنا|انا|إنا|اني|إني|انني|إنني|معك|معاي|معايا)\s+)?(?:اسمي|إسمي|اسمى|إسمى)|(?:أنا|انا|إنا|اني|إني|انني|إنني|معك|معاي|معايا|العميلة|العميل))\s+([^\s\.\,،:؛]+(?:\s+[^\s\.\,،:؛]+)?)/u', $line, $m)) {
                return trim($m[1]);
            }
        }

        return null;
    }

    /**
     * مطابقة نوع المنتج
     */
    protected function findProduct(string $text, $products): ?array
    {
        $normalizedText = $this->normalizeArabic($text);
        foreach ($products as $p) {
            if (mb_stripos($normalizedText, $this->normalizeArabic($p->product_name)) !== false) {
                return [
                    'product_name' => $p->product_name,
                    'unit_duration' => $p->estimated_unit_duration,
                ];
            }
        }

        // كلمات دلالية عامة
        if (preg_match('/(باقة|باقه|باقات|باقتين|بوكيه|بوكي)/u', $normalizedText)) {
            return ['product_name' => 'باقة ورد دائمة', 'unit_duration' => 90];
        }
        if (preg_match('/(بوكس|صندوق|علبة|علبه|علب)/u', $normalizedText)) {
            return ['product_name' => 'بوكس هدايا', 'unit_duration' => 120];
        }
        if (preg_match('/(توزيعات|توزيعة|توزيعه|هدايا تخرج|تذكار)/u', $normalizedText)) {
            return ['product_name' => 'توزيعات مناسبات', 'unit_duration' => 20];
        }
        if (preg_match('/(لوحة|لوحه|برواز|جدارية|جداريه)/u', $normalizedText)) {
            return ['product_name' => 'لوحة ديكور يدوية', 'unit_duration' => 180];
        }
        if (preg_match('/(وردة|ورده|وردات)/u', $normalizedText)) {
            return ['product_name' => 'وردة منفردة', 'unit_duration' => 15];
        }

        return null;
    }

    /**
     * استخراج الكمية
     */
    protected function findQuantity(string $text): int
    {
        $text = $this->normalizeArabic($text);

        // أرقام صريحة قبل أو بعد الكلمات
        if (preg_match('/(\d+)\s*(?:حبات|حبة|قطع|قطعة|باقات|باقة|بوكسات|بوكس|وردات|وردة)/u', $text, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/(?:العدد|الكمية|ابغى|احتاج)\s*(\d+)/u', $text, $m)) {
            return (int) $m[1];
        }

        // المثنى
        if (preg_match('/(باقتين|بوكسين|لوحتين|وردتين|قطعتين|علبتين)/u', $text)) {
            return 2;
        }

        // كلمات الأعداد العربية
        $wordMap = [
            'واحد' => 1, 'واحدة' => 1,
            'اثنين' => 2, 'اثنان' => 2, 'اثنتين' => 2,
            'ثلاث' => 3, 'ثلاثة' => 3,
            'اربع' => 4, 'اربعة' => 4,
            'خمس' => 5, 'خمسة' => 5,
            'ست' => 6, 'ستة' => 6,
            'سبع' => 7, 'سبعة' => 7,
            'ثمان' => 8, 'ثمانية' => 8,
            'تسع' => 9, 'تسعة' => 9,
            'عشر' => 10, 'عشرة' => 10,
            'دستة' => 12, 'دزينة' => 12,
        ];

        foreach ($wordMap as $word => $qty) {
            if (preg_match('/(?:^|\s)' . preg_quote($word, '/') . '(?:\s|$)/u', $text)) {
                return $qty;
            }
        }

        return 1;
    }

    protected function findPhone(string $text): ?string
    {
        if (preg_match('/(?:\+?966|00966|0)?5\d{8}/u', $text, $matches)) {
            return $matches[0];
        }

        if (preg_match('/(?:رقم(?:ي|ي)\s*)?0?5[\s.-]*\d[\s.-]*\d[\s.-]*\d[\s.-]*\d[\s.-]*\d[\s.-]*\d[\s.-]*\d[\s.-]*\d/u', $text, $matches)) {
            return preg_replace('/[\s.-]/', '', $matches[0]);
        }

        return null;
    }

    /**
     * استخراج تاريخ التسليم
     */
    protected function findDueDate(string $text, Carbon $today): ?array
    {
        $text = $this->normalizeArabic($text);

        if (preg_match('/(?:^|\s)اليوم(?:\s|$)/u', $text, $m)) {
            return [
                'date' => $today->toDateString(),
                'phrase' => trim($m[0]),
            ];
        }

        // 1. تاريخ ISO مباشر: 2026-11-30
        if (preg_match('/(\d{4})-(\d{1,2})-(\d{1,2})/', $text, $m)) {
            return [
                'date' => sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]),
                'phrase' => $m[0],
            ];
        }

        // 2. تعابير نسبية شائعة
        if (preg_match('/(بعد غد|بعد بكره|بعد بكرة)/u', $text, $m)) {
            return [
                'date' => $today->copy()->addDays(2)->toDateString(),
                'phrase' => $m[0],
            ];
        }
        if (preg_match('/(غدا|بكره|بكرة|باكر)/u', $text, $m)) {
            return [
                'date' => $today->copy()->addDays(1)->toDateString(),
                'phrase' => $m[0],
            ];
        }
        if (preg_match('/بعد\s*(\d+)\s*(ايام|يوم)/u', $text, $m)) {
            return [
                'date' => $today->copy()->addDays((int) $m[1])->toDateString(),
                'phrase' => $m[0],
            ];
        }
        if (preg_match('/بعد\s*(اسبوع)/u', $text, $m)) {
            return [
                'date' => $today->copy()->addDays(7)->toDateString(),
                'phrase' => $m[0],
            ];
        }

        // 3. أيام الأسبوع
        $weekdays = [
            'الاحد' => 0,
            'الاثنين' => 1,
            'الثلاثاء' => 2,
            'الاربعاء' => 3,
            'الخميس' => 4,
            'الجمعة' => 5, 'الجمعه' => 5,
            'السبت' => 6,
        ];

        foreach ($weekdays as $dayName => $dow) {
            if (preg_match('/(?:يوم\s*)?' . preg_quote($dayName, '/') . '(?:\s*(?:القادم|الجاي))?/u', $text, $m)) {
                $target = $today->copy();
                $diff = ($dow - $target->dayOfWeek + 7) % 7;
                if ($diff === 0) {
                    $diff = 7; // الأسبوع القادم
                }
                $target->addDays($diff);
                return [
                    'date' => $target->toDateString(),
                    'phrase' => $m[0],
                ];
            }
        }

        return null;
    }

    protected function cleanDescription(string $text): ?string
    {
        $description = trim(strip_tags($text));
        $customerName = $this->findCustomerName($description);
        if ($customerName !== null) {
            $description = str_replace($customerName, ' ', $description);
        }

        $patterns = [
            '/(?:اسم\s*(?:العميل|الزبون)|الاسم|العميل|العميلة)\s*[:：]?\s*[^,\n،;؛]+/u',
            '/(?:أنا|انا|إنا|اني|إني|انني|إنني|معك|معاي|معايا|اسمي|إسمي|اسمى|إسمى)\s+/u',
            '/(?:اريد|أريد|أرغب|ارغب|ابغى|أبغى|ابي|أبي|احتاج|أحتاج|لو\s*سمحت|من\s*فضلك)\s*[:：،,]?\s+/u',
            '/(?:[0-9٠-٩۰-۹]+\s*)?(?:باقة\s*(?:ورد(?:\s*دائمة)?)?|باقه\s*(?:ورد(?:\s*دائمه)?)?|باقات\s*(?:ورد)?|باقتين\s*(?:ورد)?|بوكيه|بوكي|بوكس(?:ات)?(?:\s*هدايا)?|صندوق\s*هدايا|وردة(?:\s*منفردة)?|ورده(?:\s*منفرده)?|وردات?)/u',
            '/(?:ليوم|لليوم|يوم|للتسليم|لتسليم|موعد\s*التسليم|التسليم|التوصيل)\s*(?:يوم\s*)?(?:ال)?(?:الأحد|الاحد|الإثنين|الاثنين|الثلاثاء|الأربعاء|الاربعاء|الخميس|الجمعة|الجمعه|السبت)(?:\s*(?:القادم|القادمة|الجاي|الجايه))?/u',
            '/(?:بعد\s*(?:غد|بكره|بكرة|أسبوع|اسبوع|\d+\s*(?:أيام|ايام|يوم))|اليوم|غداً|غدا|بكره|بكرة|باكر)/u',
            '/(?:\d{4}-\d{1,2}-\d{1,2}|\d{1,2}[\/-]\d{1,2}[\/-]\d{2,4})/u',
            '/(?:الوصف|وصف\s*الطلب|مواصفات\s*الطلب|ملاحظة|ملاحظات)\s*[:：]?\s*/u',
        ];
        $description = preg_replace($patterns, ' ', $description) ?? $description;
        $description = preg_replace('/[\s,،.;؛:!?؟\-–—]+/u', ' ', $description) ?? $description;
        $description = trim($description);

        return $description === '' ? null : mb_substr($description, 0, 300);
    }

    protected function normalizeArabic(string $text): string
    {
        $text = strtr($text, [
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ٱ' => 'ا',
            'ؤ' => 'و',
            'ئ' => 'ي',
            'ى' => 'ي',
            'ـ' => '',
            '٠' => '0',
            '١' => '1',
            '٢' => '2',
            '٣' => '3',
            '٤' => '4',
            '٥' => '5',
            '٦' => '6',
            '٧' => '7',
            '٨' => '8',
            '٩' => '9',
            '۰' => '0',
            '۱' => '1',
            '۲' => '2',
            '۳' => '3',
            '۴' => '4',
            '۵' => '5',
            '۶' => '6',
            '۷' => '7',
            '۸' => '8',
            '۹' => '9',
        ]);

        return preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $text) ?? $text;
    }

    protected function normalizeDueDate(string $value, Carbon $today): ?string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
            if (!$date || $date->format('Y-m-d') !== $value) {
                return null;
            }
            return $date->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * استخراج متقدم باستخدام Gemini API إذا توفر المفتاح
     */
    protected function extractWithGemini(string $text, Carbon $today, string $apiKey): ?array
    {
        try {
            $prompt = "الدور:\n"
                . "أنت مساعد متخصص في استخراج بيانات طلبات المتاجر الحرفية من المحادثات العربية.\n\n"
                . "السياق:\n"
                . "تاريخ اليوم هو {$today->toDateString()}. قد يحتوي النص على اسم عميل وطلب منتج وكمية وموعد تسليم.\n\n"
                . "المهمة:\n"
                . "استخرج اسم العميل، واسم المنتج، والكمية، وموعد التسليم، ووصف الطلب من النص.\n\n"
                . "القيود:\n"
                . "- اعتمد على المعلومات المذكورة في النص فقط، ولا تخترع اسماً أو منتجاً أو تاريخاً.\n"
                . "- حوّل موعد التسليم النسبي إلى تاريخ ميلادي اعتماداً على تاريخ اليوم.\n"
                . "- استخدم null للحقل غير المذكور، واجعل الكمية 1 إذا لم تُذكر.\n"
                . "- أعد في الوصف التفاصيل الإضافية فقط مثل اللون والتغليف والمناسبة، ولا تكرر نص الرسالة أو الاسم أو المنتج أو الكمية أو الموعد. أعد null إذا لم توجد تفاصيل إضافية.\n"
                . "- لا تضف أي شرح أو نص خارج JSON.\n\n"
                . "صيغة المخرج:\n"
                . "{\"customer_name\":string|null,\"product_name\":string|null,"
                . "\"quantity\":integer,\"due_date\":\"YYYY-MM-DD\"|null,\"description\":string|null}\n\n"
                . "المثال:\n"
                . "تاريخ اليوم: 2026-11-27\n"
                . "النص: أنا سارة العينة، أحتاج باقتين ورد دائمة لحفل التخرج بعد 3 أيام.\n"
                . "JSON: {\"customer_name\":\"سارة العينة\",\"product_name\":\"باقة ورد دائمة\","
                . "\"quantity\":2,\"due_date\":\"2026-11-30\","
                . "\"description\":\"لحفل التخرج\"}\n\n"
                . "النص المطلوب استخراجه:\n{$text}";

            $response = Http::timeout(5)->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$apiKey}", [
                'contents' => [
                    ['parts' => [['text' => $prompt]]]
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                ]
            ]);

            if ($response->successful()) {
                $json = $response->json();
                $content = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
                if ($content) {
                    $data = json_decode($content, true);
                    if ($data && is_array($data)) {
                        $dueDate = isset($data['due_date']) && $data['due_date']
                            ? $this->normalizeDueDate((string) $data['due_date'], $today)
                            : null;
                        $quantity = isset($data['quantity']) ? (int) $data['quantity'] : null;
                        $missing = [];
                        foreach (['customer_name' => 'اسم العميل', 'product_name' => 'نوع المنتج', 'due_date' => 'تاريخ موعد التسليم'] as $key => $label) {
                            if ($key === 'due_date' ? empty($dueDate) : empty($data[$key] ?? null)) {
                                $missing[] = $label;
                            }
                        }
                        return [
                            'success' => true,
                            'engine' => 'gemini-llm',
                            'fields' => [
                                'customer_name' => $data['customer_name'] ?? null,
                                'customer_phone' => $data['customer_phone'] ?? null,
                                'product_name' => $data['product_name'] ?? null,
                                'quantity' => $quantity && $quantity > 0 ? $quantity : 1,
                                'due_date' => $dueDate,
                                'description' => isset($data['description']) ? mb_substr(strip_tags((string) $data['description']), 0, 300) : null,
                            ],
                            'missing' => $missing,
                            'confidence' => empty($missing) ? 0.98 : 0.75,
                        ];
                    }
                }
            }
        } catch (Throwable $e) {
            // العودة التلقائية للمحرك القواعدي
        }

        return null;
    }
}
