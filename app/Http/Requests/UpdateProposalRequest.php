<?php

namespace App\Http\Requests;

use App\Models\Proposal;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('proposal')->workspace_id === auth()->user()->workspace->id;
    }

    public function rules(): array
    {
        $workspace = auth()->user()->workspace;
        $proposal = $this->route('proposal');
        $keepsDate = $this->input('valid_until') === $proposal->valid_until?->toDateString();

        return [
            'client_id' => [
                'required',
                'integer',
                // An archived client can stay on a proposal, but not be newly chosen.
                Rule::exists('clients', 'id')->where(function ($query) use ($workspace, $proposal) {
                    $query->where('workspace_id', $workspace->id)
                        ->where(fn ($query) => $query->whereNull('deleted_at')->orWhere('id', $proposal->client_id));
                }),
            ],
            'title' => ['required', 'string', 'max:255'],
            'intro_message' => ['nullable', 'string', 'max:10000'],
            'valid_until' => ['nullable', 'date', 'before:2100-01-01', ...($keepsDate ? [] : ['after_or_equal:today'])],
            'discount' => [
                ...((float) $proposal->subtotal > 0 ? ['lte:'.$proposal->subtotal] : []),
                'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.Proposal::MAX_AMOUNT],
            'currency' => ['required', Rule::in(array_keys(Money::CURRENCIES))],
            'language' => ['required', 'in:en,ar'],
            'tax_rate' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return ['discount.lte' => 'The discount cannot be higher than the subtotal.'];
    }
}
