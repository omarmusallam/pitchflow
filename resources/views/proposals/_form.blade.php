@csrf

@error('proposal')
    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
        {{ $message }}
    </div>
@enderror

<div class="grid gap-6">
    @isset($starters)
        <div>
            <label for="template" class="mb-2 block text-sm font-semibold text-slate-700">Start From</label>
            <select name="template" id="template" class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Blank proposal</option>
                <optgroup label="Ready-made">
                    @foreach ($starters as $key => $name)
                        <option value="starter:{{ $key }}" @selected(old('template', request('template')) === 'starter:'.$key)>{{ $name }}</option>
                    @endforeach
                </optgroup>
                @if ($templates->isNotEmpty())
                    <optgroup label="Your templates">
                        @foreach ($templates as $template)
                            <option value="own:{{ $template->id }}" @selected(old('template', request('template')) === 'own:'.$template->id)>{{ $template->name }}</option>
                        @endforeach
                    </optgroup>
                @endif
            </select>
            <x-input-error :messages="$errors->get('template')" class="mt-2" />
        </div>
    @endisset

    <div>
        <label for="title" class="mb-2 block text-sm font-semibold text-slate-700">Proposal Title</label>
        <input type="text" name="title" id="title" value="{{ old('title', $proposal->title ?? '') }}"
            class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            placeholder="Website Redesign Proposal" required>
        @error('title')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <div>
            <label for="client_id" class="mb-2 block text-sm font-semibold text-slate-700">Client</label>
            <select name="client_id" id="client_id"
                class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                required>
                <option value="">Select client</option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id', $proposal->client_id ?? '') == $client->id)>
                        {{ $client->name }}{{ $client->company ? ' — ' . $client->company : '' }}{{ $client->trashed() ? ' (archived)' : '' }}
                    </option>
                @endforeach
            </select>
            @error('client_id')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

    </div>

    <div>
        <label for="intro_message" class="mb-2 block text-sm font-semibold text-slate-700">Intro Message</label>
        <textarea name="intro_message" id="intro_message" rows="5"
            class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            placeholder="Thank you for the opportunity. This proposal outlines the scope, timeline, and investment for your project...">{{ old('intro_message', $proposal->intro_message ?? '') }}</textarea>
        @error('intro_message')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <div>
            <label for="valid_until" class="mb-2 block text-sm font-semibold text-slate-700">Valid Until</label>
            <input type="date" name="valid_until" id="valid_until"
                value="{{ old('valid_until', (isset($proposal) ? $proposal->valid_until : $defaultValidUntil)?->format('Y-m-d')) }}"
                class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('valid_until')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="discount" class="mb-2 block text-sm font-semibold text-slate-700">Discount</label>
            <input type="number" step="0.01" min="0" name="discount" id="discount"
                value="{{ old('discount', $proposal->discount ?? 0) }}"
                class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            @error('discount')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-6 md:grid-cols-3">
        <div>
            <label for="language" class="mb-2 block text-sm font-semibold text-slate-700">Client Language</label>
            <select name="language" id="language" class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach (['en' => 'English', 'ar' => 'العربية'] as $code => $label)
                    <option value="{{ $code }}" @selected(old('language', $proposal->language ?? $workspace->default_language) === $code)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-2 text-xs text-slate-500">Used on the client page, in the PDF and in the email.</p>
            <x-input-error :messages="$errors->get('language')" class="mt-2" />
        </div>

        <div>
            <label for="currency" class="mb-2 block text-sm font-semibold text-slate-700">Currency</label>
            <select name="currency" id="currency" class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach (\App\Support\Money::CURRENCIES as $code => $label)
                    <option value="{{ $code }}" @selected(old('currency', $proposal->currency ?? $workspace->default_currency) === $code)>{{ $code }} — {{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-2 text-xs text-slate-500">Changing it later does not convert the prices.</p>
            <x-input-error :messages="$errors->get('currency')" class="mt-2" />
        </div>

        <div>
            <label for="tax_rate" class="mb-2 block text-sm font-semibold text-slate-700">Tax Rate (%)</label>
            <input type="number" step="0.01" min="0" max="100" name="tax_rate" id="tax_rate"
                value="{{ old('tax_rate', (float) ($proposal->tax_rate ?? $workspace->default_tax_rate)) }}" class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <p class="mt-2 text-xs text-slate-500">Added after the discount. Use 0 for no tax.</p>
            <x-input-error :messages="$errors->get('tax_rate')" class="mt-2" />
        </div>
    </div>

    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-5 py-4">
        <p class="text-sm font-semibold text-slate-900">Pricing totals are calculated automatically</p>
        <p class="mt-1 text-sm leading-6 text-slate-500">
            Subtotal and final total are generated from proposal pricing items. Add or edit pricing items after saving
            the proposal.
        </p>
    </div>

    <div>
        <label for="notes" class="mb-2 block text-sm font-semibold text-slate-700">Internal Notes
            <span class="font-normal text-slate-500">(only you can see these)</span></label>
        <textarea name="notes" id="notes" rows="5"
            class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            placeholder="Optional internal notes about this proposal...">{{ old('notes', $proposal->notes ?? '') }}</textarea>
        @error('notes')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="mt-8 flex flex-wrap items-center gap-3">
    <button type="submit"
        class="inline-flex items-center rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
        {{ $submitLabel }}
    </button>

    <a href="{{ route('proposals.index') }}"
        class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
        Cancel
    </a>
</div>
