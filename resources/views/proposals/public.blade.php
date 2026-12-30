@php
    $workspace = $proposal->workspace;
    $showBranding = $workspace->show_branding_on_public_pages;
    $colors = $showBranding
        ? $workspace->brandColors()
        : ['primary' => \App\Models\Workspace::DEFAULT_PRIMARY_COLOR, 'accent' => \App\Models\Workspace::DEFAULT_ACCENT_COLOR];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $proposal->title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-100 text-slate-900 antialiased">
    <div class="min-h-screen py-10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            @if ($isPreview)
                <div dir="ltr" class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
                    <a href="{{ route('proposals.show', $proposal) }}"
                        class="inline-flex items-center rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                        ← Back to Proposal
                    </a>

                    <button onclick="window.print()"
                        class="inline-flex items-center rounded-2xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                        Print Preview
                    </button>
                </div>
            @endif

            @if (session('public_success'))
                <div
                    class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                    {{ session('public_success') }}
                </div>
            @endif

            @if (session('public_notice'))
                <div
                    class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-700">
                    {{ session('public_notice') }}
                </div>
            @endif

            <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-sm">
                <div class="h-2"
                    style="background: linear-gradient(90deg, {{ $colors['primary'] }}, {{ $colors['accent'] }})"></div>

                <div
                    class="border-b border-slate-200 bg-gradient-to-r from-slate-950 via-slate-900 to-indigo-950 px-8 py-10 text-white sm:px-12">
                    <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
                        <div class="max-w-3xl">
                            @if ($showBranding)
                                <div class="mb-6">
                                    @include('proposals._brand-header')
                                </div>
                            @endif

                            <p class="text-sm font-semibold uppercase tracking-[0.24em] rtl:tracking-normal text-indigo-300">{{ __('client.proposal') }}</p>

                            <h1 dir="auto" class="mt-4 text-4xl font-bold tracking-tight rtl:tracking-normal">
                                {{ $proposal->title }}
                            </h1>

                            <p dir="auto" class="mt-4 max-w-2xl whitespace-pre-line text-base leading-7 text-slate-300">{{ $proposal->intro_message ?: __('client.default_intro') }}</p>
                        </div>

                        <div class="rounded-3xl border border-white/10 bg-white/5 p-6 backdrop-blur">
                            <p class="text-xs uppercase tracking-wide rtl:tracking-normal text-slate-300">{{ __('client.prepared_for') }}</p>
                            <h2 dir="auto" class="mt-2 text-2xl font-bold">
                                {{ $proposal->client?->name ?? __('client.unknown_client') }}
                            </h2>
                            @if ($proposal->client?->company)
                                <p dir="auto" class="mt-2 text-sm text-slate-300">{{ $proposal->client->company }}</p>
                            @endif

                            @if ($proposal->valid_until)
                                <p class="mt-4 text-sm text-indigo-200">
                                    {{ __('client.valid_until', ['date' => $proposal->valid_until->translatedFormat('j F Y')]) }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="grid gap-0 lg:grid-cols-3">
                    <div class="lg:col-span-2 border-b border-slate-200 p-8 sm:p-12 lg:border-b-0 lg:border-e">
                        @if ($proposal->sections->count())
                            <div class="space-y-10">
                                @foreach ($proposal->sections as $section)
                                    <section>
                                        <div class="mb-4">
                                            <p class="text-xs font-semibold uppercase tracking-[0.22em] rtl:tracking-normal text-slate-400">
                                                {{ $section->typeLabel() }}
                                            </p>
                                            <h2 dir="auto" class="mt-2 text-2xl font-bold tracking-tight rtl:tracking-normal text-slate-900">
                                                {{ $section->title }}
                                            </h2>
                                        </div>

                                        <div dir="auto" class="prose prose-slate max-w-none whitespace-pre-line leading-8">{{ $section->content }}</div>
                                    </section>
                                @endforeach
                            </div>
                        @else
                            <div
                                class="rounded-3xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
                                <p class="text-sm text-slate-600">{{ __('client.no_sections') }}</p>
                            </div>
                        @endif
                    </div>

                    <aside class="bg-slate-50/70 p-8 sm:p-10">
                        <div class="space-y-8">
                            @if ($proposal->isAwaitingDecision() && ! $isOwner)
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.22em] rtl:tracking-normal text-slate-400">{{ __('client.decision') }}</p>

                                    <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                                        <p class="text-sm leading-6 text-slate-600">{{ __('client.decision_help') }}</p>

                                        @if ($errors->any())
                                            <p class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                                                {{ $errors->first() }}
                                            </p>
                                        @endif

                                        <form action="{{ route('proposals.public.accept', $proposal->public_token) }}"
                                            method="POST" class="mt-5">
                                            @csrf
                                            <input type="hidden" name="version" value="{{ $proposal->contentFingerprint() }}">

                                            <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">{{ __('client.your_name') }}</label>
                                            <input type="text" name="name" id="name" value="{{ old('name') }}"
                                                maxlength="120" autocomplete="name" required
                                                class="w-full rounded-2xl border-slate-200 px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                            <p class="mt-2 text-xs leading-5 text-slate-500">{{ __('client.accept_note') }}</p>

                                            <button type="submit"
                                                class="mt-4 w-full rounded-2xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition">
                                                {{ __('client.accept') }}
                                            </button>
                                        </form>

                                        <details class="mt-3">
                                            <summary
                                                class="cursor-pointer list-none rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-center text-sm font-semibold text-red-700 shadow-sm hover:bg-red-100 transition">
                                                {{ __('client.reject') }}
                                            </summary>

                                            <form action="{{ route('proposals.public.reject', $proposal->public_token) }}"
                                                method="POST" class="mt-4">
                                                @csrf
                                                <input type="hidden" name="version" value="{{ $proposal->contentFingerprint() }}">

                                                <label for="reason" class="mb-2 block text-sm font-semibold text-slate-700">{{ __('client.reason') }}</label>
                                                <textarea name="reason" id="reason" rows="3" maxlength="2000"
                                                    class="w-full rounded-2xl border-slate-200 px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-red-500 focus:ring-red-500">{{ old('reason') }}</textarea>

                                                <button type="submit"
                                                    class="mt-3 w-full rounded-2xl bg-red-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-red-700 transition">
                                                    {{ __('client.confirm_reject') }}
                                                </button>
                                            </form>
                                        </details>
                                    </div>
                                </div>
                            @elseif (! $proposal->isFinalized())
                                <div @if ($isOwner) dir="ltr" @endif
                                    class="rounded-3xl border border-amber-200 bg-amber-50 p-5 text-sm font-medium leading-6 text-amber-800">
                                    @if ($isOwner && $proposal->status === 'draft')
                                        This is a draft. Your client cannot open this page until you send the proposal.
                                    @elseif ($isOwner)
                                        This is how your client sees the proposal. Only the client can accept or reject it here.
                                    @else
                                        {{ __('client.expired', ['date' => $proposal->valid_until->translatedFormat('j F Y')]) }}
                                    @endif
                                </div>
                            @else
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.22em] rtl:tracking-normal text-slate-400">{{ __('client.status') }}</p>

                                    <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                                        @if ($proposal->status === 'accepted')
                                            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-4">
                                                <p class="text-sm font-semibold text-emerald-700">
                                                    {{ $proposal->decisionSummary() ?? __('client.statuses.accepted') }}
                                                </p>
                                            </div>
                                        @elseif ($proposal->status === 'rejected')
                                            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-4">
                                                <p class="text-sm font-semibold text-red-700">
                                                    {{ $proposal->decisionSummary() ?? __('client.statuses.rejected') }}
                                                </p>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.22em] rtl:tracking-normal text-slate-400">{{ __('client.summary') }}</p>

                                <div class="mt-5 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm">
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm text-slate-500">{{ __('client.status') }}</span>

                                        @php
                                            $publicStatusClasses = match ($proposal->status) {
                                                'accepted' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                                'rejected' => 'border-red-200 bg-red-50 text-red-700',
                                                'sent' => 'border-blue-200 bg-blue-50 text-blue-700',
                                                'viewed' => 'border-amber-200 bg-amber-50 text-amber-700',
                                                default => 'border-slate-200 bg-slate-50 text-slate-700',
                                            };
                                        @endphp

                                        <span
                                            class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $publicStatusClasses }}">
                                            {{ __('client.statuses.'.$proposal->status) }}
                                        </span>
                                    </div>

                                    <div class="mt-6 space-y-4">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm text-slate-500">{{ __('client.subtotal') }}</span>
                                            <span class="text-sm font-semibold text-slate-900">
                                                {{ $proposal->money($proposal->subtotal) }}
                                            </span>
                                        </div>

                                        <div class="flex items-center justify-between">
                                            <span class="text-sm text-slate-500">{{ __('client.discount') }}</span>
                                            <span class="text-sm font-semibold text-slate-900">
                                                {{ $proposal->money($proposal->discount) }}
                                            </span>
                                        </div>

                                        @if ((float) $proposal->tax_rate > 0)
                                            <div class="flex items-center justify-between">
                                                <span class="text-sm text-slate-500">{{ __('client.tax', ['rate' => (float) $proposal->tax_rate]) }}</span>
                                                <span class="text-sm font-semibold text-slate-900">{{ $proposal->money($proposal->tax_total) }}</span>
                                            </div>
                                        @endif

                                        <div class="border-t border-slate-200 pt-4 flex items-center justify-between">
                                            <span class="text-sm font-semibold text-slate-700">{{ __('client.total') }}</span>
                                            <span class="text-2xl font-bold text-slate-900">
                                                {{ $proposal->money($proposal->total) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.22em] rtl:tracking-normal text-slate-400">{{ __('client.pricing') }}</p>

                                @if ($proposal->items->count())
                                    <div class="mt-5 space-y-4">
                                        @foreach ($proposal->items as $item)
                                            <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                                                <div class="flex items-start justify-between gap-4">
                                                    <div>
                                                        <h3 dir="auto" class="font-semibold text-slate-900">
                                                            {{ $item->name }}
                                                        </h3>
                                                        <p dir="auto" class="mt-1 text-sm leading-6 text-slate-500">
                                                            {{ $item->description }}
                                                        </p>
                                                    </div>

                                                    <div class="shrink-0 text-end">
                                                        <p class="text-xs uppercase tracking-wide rtl:tracking-normal text-slate-400">
                                                            {{ __('client.quantity') }}: {{ $item->displayQuantity() }}
                                                        </p>
                                                        <p class="mt-2 font-semibold text-slate-900">
                                                            {{ $proposal->money($item->total) }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div
                                        class="mt-5 rounded-3xl border border-dashed border-slate-300 bg-white px-5 py-8 text-center">
                                        <p class="text-sm text-slate-600">{{ __('client.no_items') }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </aside>
                </div>

                @include('proposals._brand-footer')
            </div>
        </div>
    </div>
</body>

</html>
