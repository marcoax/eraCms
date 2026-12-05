<?php

namespace App\eraCms\Admin\Requests;

use App\eraCms\Tools\ErrorCodes;
use App\Models\PriceRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Creates (no route id) or updates (route id) a product's Price Rule.
 *
 * A quantity tier needs from >= 1, to >= from or empty, and a 0-100 percentage with at
 * most one decimal, and must not overlap the product's other tiers. A 3x2 takes no
 * fields. A product grants either tiers or one 3x2. On update the type and the product are the rule's own.
 */
class PriceRuleRequest extends FormRequest
{
    private ?PriceRule $priceRule = null;

    public function authorize(): true
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = $this->editedRule()
            ? ['is_active' => ['required', 'boolean']]
            : [
                'code' => ['required', 'string', Rule::exists('products', 'code')],
                'type' => ['required', Rule::in(PriceRule::TYPES)],
                'is_active' => ['sometimes', 'boolean'],
            ];

        if ($this->ruleType() === PriceRule::QUANTITY_TIER) {
            $rules += [
                'from_quantity' => ['required', 'integer', 'min:1'],
                'to_quantity' => ['nullable', 'integer', 'gte:from_quantity'],
                'amount' => ['required', 'numeric', 'decimal:0,1', 'between:0,100'],
            ];
        }

        return $rules;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Collection<int, PriceRule> $siblings */
                $siblings = PriceRule::query()
                    ->where('code', $this->productCode())
                    ->when($this->editedRule(), fn ($query, PriceRule $rule) => $query->whereKeyNot($rule->getKey()))
                    ->get();

                if ($siblings->contains(fn (PriceRule $sibling): bool => $sibling->type !== $this->ruleType() || $sibling->type === PriceRule::THREE_FOR_TWO)) {
                    $validator->errors()->add('type', __('product_rules.single_type'));

                    return;
                }

                if ($this->ruleType() === PriceRule::QUANTITY_TIER && $siblings->contains(fn (PriceRule $sibling): bool => $this->overlaps($sibling))) {
                    $validator->errors()->add('from_quantity', __('product_rules.overlapping_tier'));
                }
            },
        ];
    }

    private function overlaps(PriceRule $tier): bool
    {
        $from = (int) $this->input('from_quantity');
        $to = $this->input('to_quantity');

        return ($to === null || $tier->from_quantity <= (int) $to)
            && ($tier->to_quantity === null || $from <= $tier->to_quantity);
    }

    private function editedRule(): ?PriceRule
    {
        if ($this->route('id') === null) {
            return null;
        }

        /** @var PriceRule $priceRule */
        $priceRule = $this->priceRule ?? PriceRule::findOrFail((int) $this->route('id'));

        return $this->priceRule = $priceRule;
    }

    private function ruleType(): ?string
    {
        $type = $this->editedRule()->type ?? $this->input('type');

        return is_string($type) ? $type : null;
    }

    private function productCode(): ?string
    {
        $code = $this->editedRule()->code ?? $this->input('code');

        return is_string($code) ? $code : null;
    }

    protected function failedValidation(Validator $validator): void
    {
        $message = __('api.errors.invalid_data');

        $response = response()->json([
            'status' => 'KO',
            'error_code' => (string) ErrorCodes::InvalidParameters,
            'msg' => $message,
            'error' => $validator->errors()->first(),
            'message' => $message,
            'server_time' => date('Y-m-d H:i:s'),
            'data' => null,
        ], Response::HTTP_UNPROCESSABLE_ENTITY);

        throw new HttpResponseException($response);
    }
}
