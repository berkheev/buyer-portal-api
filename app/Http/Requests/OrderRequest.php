<?php

namespace App\Http\Requests;

use App\Demo\DemoScenario;
use App\Models\Order;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Запрос страницы заявки или её счёта.
 *
 * Права проверять не нужно: доступ даёт ключ в URL, по которому заявка и нашлась.
 * Валидируем только необязательный демо-сценарий.
 */
final class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if (! config('demo.scenarios_enabled')) {
            return ['scenario' => ['prohibited']];
        }

        return [
            'scenario' => [
                'nullable',
                'string',
                Rule::enum(DemoScenario::class),
                // Сценарий — вымышленный срез. Настоящую заявку им подменять нельзя.
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $this->isDemoOrder()) {
                        $fail('Демо-сценарии доступны только для демо-заявки.');
                    }
                },
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'scenario.prohibited' => 'Демо-сценарии выключены.',
            'scenario.enum' => 'Неизвестный демо-сценарий.',
        ];
    }

    private function isDemoOrder(): bool
    {
        $order = $this->route('order');

        return $order instanceof Order
            && hash_equals((string) config('demo.order_access_key'), (string) $order->access_key);
    }

    public function scenario(): ?DemoScenario
    {
        $value = $this->validated('scenario');

        return is_string($value) ? DemoScenario::from($value) : null;
    }
}
