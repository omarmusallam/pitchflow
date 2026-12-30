<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Proposal assistant</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Draft from a Client Request</h2>
                <p class="mt-2 text-sm text-slate-500">Paste what your client wrote. You get a first draft to review, never a finished proposal.</p>
            </div>
        </div>
    </x-slot>

    <x-flash />

    @unless ($isConfigured)
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
            The assistant is not set up on this installation yet. You can still start from a template.
            <a href="{{ route('proposals.create') }}" class="underline">Create a proposal</a>
        </div>
    @endunless

    <div class="max-w-4xl rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
        @if ($clients->isEmpty())
            <p class="text-slate-700">Add your client first, then come back here.</p>
            <a href="{{ route('clients.create') }}"
                class="mt-5 inline-flex items-center rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">New Client</a>
        @else
            <form action="{{ route('assistant.store') }}" method="POST" class="grid gap-6"
                onsubmit="const b = this.querySelector('button[type=submit]'); b.disabled = true; b.textContent = 'Writing your draft… this can take a minute';">
                @csrf

                <div class="grid gap-6 md:grid-cols-3">
                    <div>
                        <label for="client_id" class="mb-2 block text-sm font-semibold text-slate-700">Client</label>
                        <select name="client_id" id="client_id" required class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Select client</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected(old('client_id') == $client->id)>{{ $client->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('client_id')" class="mt-2" />
                    </div>

                    <div>
                        <label for="language" class="mb-2 block text-sm font-semibold text-slate-700">Proposal Language</label>
                        <select name="language" id="language" class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (['en' => 'English', 'ar' => 'العربية'] as $code => $label)
                                <option value="{{ $code }}" @selected(old('language', $workspace->default_language) === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="currency" class="mb-2 block text-sm font-semibold text-slate-700">Currency</label>
                        <select name="currency" id="currency" class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (\App\Support\Money::CURRENCIES as $code => $label)
                                <option value="{{ $code }}" @selected(old('currency', $workspace->default_currency) === $code)>{{ $code }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="brief" class="mb-2 block text-sm font-semibold text-slate-700">Request of the Client</label>
                    <textarea name="brief" id="brief" dir="auto" rows="12" required minlength="30" maxlength="8000"
                        placeholder="Paste the email, the chat or your notes from the call..." class="w-full rounded-2xl border-slate-200 bg-white px-4 py-3 text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('brief') }}</textarea>
                    <x-input-error :messages="$errors->get('brief')" class="mt-2" />
                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        This text is sent to an external AI provider. Remove passwords, personal data and anything your client asked you to keep private.
                        The assistant only uses prices that are written in the request. You enter all others yourself.
                    </p>
                </div>

                <div>
                    <button type="submit" @disabled(! $isConfigured)
                        class="inline-flex items-center rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition disabled:cursor-not-allowed disabled:opacity-60">
                        Write a Draft
                    </button>
                </div>
            </form>
        @endif
    </div>
</x-app-layout>
