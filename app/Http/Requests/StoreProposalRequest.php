<?php

namespace App\Http\Requests;

use App\Models\Proposal;
use App\Support\Money;
use App\Support\StarterTemplates;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $workspace = auth()->user()->workspace;

        return [
            'client_id' => [
                'required',
                'integer',
                Rule::exists('clients', 'id')->where(function ($query) use ($workspace) {
                    $query->where('workspace_id', $workspace->id)->whereNull('deleted_at');
                }),
            ],
            'template' => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail) {
                if ($this->templateContent() === null) {
                    $fail('Please choose a template from the list.');
                }
            }],
            'title' => ['required', 'string', 'max:255'],
            'intro_message' => ['nullable', 'string', 'max:10000'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:today', 'before:2100-01-01'],
            'discount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.Proposal::MAX_AMOUNT],
            'currency' => ['required', Rule::in(array_keys(Money::CURRENCIES))],
            'language' => ['required', 'in:en,ar'],
            'tax_rate' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /**
     * Templates are named "starter:website" or "own:5".
     *
     * @return array<string, mixed>|null
     */
    public function templateContent(): ?array
    {
        [$source, $key] = array_pad(explode(':', (string) $this->input('template'), 2), 2, '');

        return match (true) {
            $source === 'starter' && array_key_exists($key, StarterTemplates::names()) => StarterTemplates::content($key, $this->input('language') === 'ar' ? 'ar' : 'en'),
            $source === 'own' => auth()->user()->workspace->templates()->find($key)?->content,
            default => null,
        };
    }
}
