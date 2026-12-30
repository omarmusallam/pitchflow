<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">Reusable content</p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Templates</h2>
                <p class="mt-2 text-sm text-slate-500">Start new proposals from content you already wrote.</p>
            </div>

            <a href="{{ route('proposals.create') }}"
                class="inline-flex items-center rounded-2xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">New Proposal</a>
        </div>
    </x-slot>

    <x-flash />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 rounded-3xl border border-slate-200 bg-white p-8 shadow-sm lg:col-span-2">
            <h3 class="text-xl font-bold text-slate-900">Your templates</h3>
            <x-input-error :messages="$errors->get('name')" class="mt-3" />

            @forelse ($templates as $template)
                <div class="mt-5 rounded-2xl border border-slate-200 p-5">
                    <form action="{{ route('templates.update', $template) }}" method="POST" class="flex flex-wrap items-center gap-3">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="name" value="{{ $template->name }}" dir="auto" maxlength="255" required aria-label="Template name"
                            class="min-w-0 flex-1 rounded-2xl border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-900 focus:border-indigo-500 focus:ring-indigo-500">
                        <button type="submit" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">Rename</button>
                    </form>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-slate-500">
                        <span>{{ count($template->content['sections']) }} sections, {{ count($template->content['items']) }} pricing items</span>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('proposals.create', ['template' => 'own:'.$template->id]) }}"
                                class="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 font-semibold text-indigo-700 hover:bg-indigo-100 transition">Use</a>
                            <form action="{{ route('templates.destroy', $template) }}" method="POST"
                                onsubmit="return confirm('Delete this template? This cannot be undone.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 font-semibold text-red-700 hover:bg-red-100 transition">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <p class="mt-4 leading-7 text-slate-600">You have no templates yet. Open a proposal you like and choose "Save as Template".</p>
            @endforelse
        </div>

        <div class="h-fit rounded-3xl border border-slate-200 bg-white p-8 shadow-sm">
            <h3 class="text-xl font-bold text-slate-900">Ready-made</h3>
            <p class="mt-2 text-sm leading-6 text-slate-500">Available in English and Arabic. You enter the prices.</p>

            @foreach ($starters as $key => $name)
                <a href="{{ route('proposals.create', ['template' => 'starter:'.$key]) }}"
                    class="mt-4 flex items-center justify-between rounded-2xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition">
                    {{ $name }} <span class="text-indigo-700">Use</span>
                </a>
            @endforeach
        </div>
    </div>
</x-app-layout>
