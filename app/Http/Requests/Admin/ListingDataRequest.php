<?php

namespace App\Http\Requests\Admin;

use App\Domain\Catalog\Presenters\ProductCardPresenter;
use App\Domain\Catalog\Support\Needs;
use App\Domain\Quality\ListingData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Prices, facts and editors' views proposed for a listing. Every price and fact needs a source and a date. */
class ListingDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $source = ['string', 'max:2048', function (string $attribute, mixed $value, \Closure $fail) {
            if (ProductCardPresenter::safeUrl((string) $value) === null) {
                $fail('Enter a full address that starts with https:// or http://.');
            }
        }];
        $date = ['date_format:Y-m-d', 'before_or_equal:today'];
        $priced = 'required_if:pricing_rules.*.kind,flat,per_seat';

        return [
            'pricing_rules' => ['present', 'array', 'max:20'],
            'pricing_rules.*.plan' => ['required', 'string', 'max:120'],
            'pricing_rules.*.kind' => ['required', Rule::in(['free', 'flat', 'per_seat', 'custom'])],
            'pricing_rules.*.interval' => ['nullable', $priced, Rule::in(['month', 'year'])],
            'pricing_rules.*.amount' => ['nullable', $priced, 'string', 'regex:/^\d{1,7}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0{1,2})?$/'],
            'pricing_rules.*.currency' => ['nullable', $priced, Rule::in(config('quality.currencies'))],
            'pricing_rules.*.min_seats' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'pricing_rules.*.max_seats' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'pricing_rules.*.source_url' => ['required', ...$source],
            'pricing_rules.*.checked_at' => ['required', ...$date],

            'facts' => ['present', 'array'],
            'facts.*.key' => ['required', 'distinct', Rule::in(array_keys(Needs::labels()))],
            'facts.*.supported' => ['required', 'boolean'],
            'facts.*.note' => ['nullable', 'string', 'max:160'],
            'facts.*.source_url' => ['required', ...$source],
            'facts.*.checked_at' => ['required', ...$date],

            'editorial' => ['present', 'array'],
            'editorial.best_for' => ['nullable', 'string', 'max:300'],
            'editorial.pros' => ['array', 'max:8'],
            'editorial.pros.*' => ['required', 'string', 'max:200'],
            'editorial.cons' => ['array', 'max:8'],
            'editorial.cons.*' => ['required', 'string', 'max:200'],
            'editorial.faq' => ['array', 'max:12'],
            'editorial.faq.*.question' => ['required', 'string', 'max:200', 'distinct'],
            'editorial.faq.*.answer' => ['required', 'string', 'max:1500'],

            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'pricing_rules.*.plan' => 'plan name', 'pricing_rules.*.interval' => 'billing period', 'pricing_rules.*.amount' => 'price',
            'pricing_rules.*.currency' => 'currency', 'pricing_rules.*.source_url' => 'source', 'pricing_rules.*.checked_at' => 'date checked',
            'pricing_rules.*.min_seats' => 'smallest team', 'pricing_rules.*.max_seats' => 'largest team',
            'facts.*.source_url' => 'source', 'facts.*.checked_at' => 'date checked', 'facts.*.note' => 'note',
            'editorial.faq.*.question' => 'question', 'editorial.faq.*.answer' => 'answer',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required_if' => 'Enter the :attribute, or choose "Custom price".',
            'pricing_rules.*.amount.regex' => 'Enter a price such as 12 or 12.50.',
            'pricing_rules.*.amount.not_regex' => 'A price of zero is a free plan.',
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $v) {
            $seen = [];
            foreach ((array) $this->input('pricing_rules', []) as $i => $r) {
                $key = mb_strtolower(trim((string) ($r['plan'] ?? ''))).'|'.($r['interval'] ?? '');
                if (isset($seen[$key])) {
                    $v->errors()->add("pricing_rules.{$i}.plan", 'This plan is already listed for the same billing period.');
                }
                $seen[$key] = true;
                if (is_numeric($r['min_seats'] ?? null) && is_numeric($r['max_seats'] ?? null) && $r['max_seats'] < $r['min_seats']) {
                    $v->errors()->add("pricing_rules.{$i}.max_seats", 'The largest team cannot be smaller than the smallest.');
                }
            }
        }];
    }

    /** @return array<string, mixed> in the form of ListingData::of() */
    public function sections(): array
    {
        $in = $this->validated();
        $int = fn (mixed $v): ?int => $v === null ? null : (int) $v;
        $view = array_filter([
            'best_for' => $in['editorial']['best_for'] ?? null,
            'pros' => array_values($in['editorial']['pros'] ?? []),
            'cons' => array_values($in['editorial']['cons'] ?? []),
            'faq' => array_values($in['editorial']['faq'] ?? []),
        ]);
        $live = $this->route('product')->editorial;
        if ($view !== []) {
            // A view keeps its date until its text changes.
            $kept = $live !== null && ListingData::same(array_filter(array_diff_key($live, ['reviewed_at' => 1])), $view);
            $view['reviewed_at'] = $kept ? $live['reviewed_at'] ?? null : now()->toDateString();
        }

        return [
            'pricing_rules' => array_map(function (array $r) use ($int) {
                $priced = in_array($r['kind'], ['flat', 'per_seat'], true);
                [$whole, $cents] = explode('.', ($r['amount'] ?? '0').'.', 3);

                return [
                    'plan' => trim($r['plan']), 'kind' => $r['kind'],
                    'interval' => $priced ? $r['interval'] : null,
                    'amount_minor' => $priced ? (int) $whole * 100 + (int) str_pad($cents, 2, '0') : null,
                    'currency' => $priced ? $r['currency'] : null,
                    'min_seats' => $int($r['min_seats'] ?? null), 'max_seats' => $int($r['max_seats'] ?? null),
                    'source_url' => $r['source_url'], 'checked_at' => $r['checked_at'],
                ];
            }, array_values($in['pricing_rules'])),
            'facts' => collect($in['facts'])->mapWithKeys(fn (array $f) => [$f['key'] => [
                'supported' => (bool) $f['supported'], 'note' => $f['note'] ?? null, 'source_url' => $f['source_url'], 'checked_at' => $f['checked_at'],
            ]])->all(),
            'editorial' => $view === [] ? null : $view,
        ];
    }
}
