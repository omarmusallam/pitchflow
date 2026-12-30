<?php

namespace App\Http\Requests;

use App\Models\Proposal;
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
            'title' => ['required', 'string', 'max:255'],
            'intro_message' => ['nullable', 'string', 'max:10000'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:today', 'before:2100-01-01'],
            'discount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.Proposal::MAX_AMOUNT],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
