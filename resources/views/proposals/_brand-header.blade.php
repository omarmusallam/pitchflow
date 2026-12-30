{{-- Who the proposal comes from. Expects $workspace. --}}
<div class="flex flex-wrap items-center gap-4">
    @if ($workspace->logoUrl())
        <img src="{{ $workspace->logoUrl() }}" alt=""
            class="h-14 w-auto max-w-[200px] rounded-xl bg-white object-contain p-2">
    @endif

    <p dir="auto" class="text-xl font-bold tracking-tight text-white rtl:tracking-normal">{{ $workspace->displayName() }}</p>
</div>
