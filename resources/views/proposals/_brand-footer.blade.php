{{-- Closing text and contact details. Expects $workspace and $showBranding. --}}
@if ($workspace->proposal_footer || ($showBranding && $workspace->contactLines()))
    <footer class="border-t border-slate-200 px-8 py-8 text-center sm:px-12">
        @if ($workspace->proposal_footer)
            <p dir="auto" class="whitespace-pre-line text-sm leading-7 text-slate-600">{{ $workspace->proposal_footer }}</p>
        @endif

        @if ($showBranding && $workspace->contactLines())
            <div class="mt-3 flex flex-wrap justify-center gap-x-6 gap-y-1 text-sm text-slate-500">
                @foreach ($workspace->contactLines() as $line)
                    <span dir="auto">{{ $line }}</span>
                @endforeach
            </div>
        @endif
    </footer>
@endif
