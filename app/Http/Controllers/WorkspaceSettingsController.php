<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkspaceSettingsController extends Controller
{
    public function edit(): View
    {
        $workspace = auth()->user()->workspace;

        abort_unless($workspace, 404);

        return view('workspace-settings.edit', compact('workspace'));
    }

    public function update(Request $request): RedirectResponse
    {
        $workspace = auth()->user()->workspace;

        abort_unless($workspace, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'brand_name' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
            'remove_logo' => ['nullable', 'boolean'],
            'primary_color' => ['nullable', 'regex:/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i'],
            'accent_color' => ['nullable', 'regex:/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i'],

            'company_email' => ['nullable', 'email', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:255'],
            'company_website' => ['nullable', 'string', 'max:255'],

            'company_address' => ['nullable', 'string', 'max:255'],
            'company_city' => ['nullable', 'string', 'max:255'],
            'company_country' => ['nullable', 'string', 'max:255'],

            'email_signature' => ['nullable', 'string', 'max:2000'],
            'proposal_footer' => ['nullable', 'string', 'max:2000'],

            'default_currency' => ['required', Rule::in(array_keys(Money::CURRENCIES))],
            'default_language' => ['required', 'in:en,ar'],
            'default_tax_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'default_validity_days' => ['required', 'integer', 'min:1', 'max:90'],
            'show_branding_on_public_pages' => ['nullable', 'boolean'],
            'show_branding_on_pdf' => ['nullable', 'boolean'],
        ]);

        $workspace->update([
            ...Arr::except($validated, ['logo', 'remove_logo']),
            'show_branding_on_public_pages' => $request->boolean('show_branding_on_public_pages'),
            'show_branding_on_pdf' => $request->boolean('show_branding_on_pdf'),
        ]);

        $this->updateLogo($request, $workspace);

        return redirect()
            ->route('workspace-settings.edit')
            ->with('success', 'Workspace settings updated successfully.');
    }

    private function updateLogo(Request $request, Workspace $workspace): void
    {
        if (! $request->hasFile('logo') && ! $request->boolean('remove_logo')) {
            return;
        }

        $previous = $workspace->logo_path;

        $workspace->update(['logo_path' => $request->file('logo')?->store('workspace-logos', 'public')]);

        if ($previous) {
            Storage::disk('public')->delete($previous);
        }
    }
}
