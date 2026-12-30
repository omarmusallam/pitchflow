@if ($proposal->status === 'draft')
    <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
        This proposal is still a draft, so your client cannot open the public link yet. Send the proposal first.
    </div>
@endif
