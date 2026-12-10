<?php

namespace App\Http\Requests\Payments;

use App\Models\CreditPack;
use App\Models\Studio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CreditPackRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Studio $studio */
        $studio = $this->route('studio');
        $creditPack = $this->route('creditPack');

        return [
            'name' => [
                'required',
                'string',
                'max:60',
                Rule::unique('credit_packs', 'name')
                    ->where('studio_id', $studio->id)
                    ->ignore($creditPack instanceof CreditPack ? $creditPack->id : null),
            ],
            'credits' => ['required', 'integer', 'min:1', 'max:100'],
            // Pounds as typed, like "55" or "55.50". Turned into pence without floats.
            'price' => ['required', 'string', 'regex:/^\d{1,4}(\.\d{1,2})?$/'],
            'active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'price.regex' => __('Enter a price in pounds, like 12 or 12.50.'),
        ];
    }

    /**
     * @return array{name: string, credits: int, price_pence: int, active: bool}
     */
    public function packAttributes(): array
    {
        return [
            'name' => $this->string('name')->trim()->toString(),
            'credits' => $this->integer('credits'),
            'price_pence' => $this->pricePence(),
            'active' => $this->boolean('active', true),
        ];
    }

    private function pricePence(): int
    {
        [$pounds, $pence] = array_pad(explode('.', $this->string('price')->toString()), 2, '0');

        return (int) $pounds * 100 + (int) str_pad($pence, 2, '0');
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('price')) {
                    return;
                }

                if ($this->pricePence() < 30) {
                    $validator->errors()->add('price', __('The price must be at least £0.30.'));
                }
            },
        ];
    }
}
