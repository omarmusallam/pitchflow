<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-medium text-slate-500">Proposal management</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
                Create Proposal
            </h2>
            <p class="mt-2 text-sm text-slate-500">
                Draft a new client proposal with pricing, validity, and internal notes.
            </p>
        </div>
    </x-slot>

    <div class="max-w-5xl">
        <a href="{{ route('assistant.create') }}"
            class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-indigo-200 bg-indigo-50 px-6 py-5 transition hover:bg-indigo-100">
            <span>
                <span class="block font-semibold text-indigo-950">Did your client send a request?</span>
                <span class="mt-1 block text-sm text-indigo-900">Let the assistant turn it into a first draft.</span>
            </span>
            <span class="text-sm font-semibold text-indigo-700">Open the assistant</span>
        </a>

        <div class="rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
            <form action="{{ route('proposals.store') }}" method="POST">
                @include('proposals._form', ['submitLabel' => 'Create Proposal'])
            </form>
        </div>
    </div>
</x-app-layout>
