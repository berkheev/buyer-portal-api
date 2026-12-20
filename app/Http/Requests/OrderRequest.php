<?php

namespace App\Http\Requests;

use App\Demo\DemoScenario;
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
        return [
            'scenario' => config('demo.scenarios_enabled')
                ? ['nullable', 'string', Rule::enum(DemoScenario::class)]
                : ['prohibited'],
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

    public function scenario(): ?DemoScenario
    {
        $value = $this->validated('scenario');

        return is_string($value) ? DemoScenario::from($value) : null;
    }
}
