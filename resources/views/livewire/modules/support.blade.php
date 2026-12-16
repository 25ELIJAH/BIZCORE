<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-semibold">Support</h1><p class="text-sm text-slate-500">Report a problem, ask a question or request a feature.</p></div>
        <button type="button" wire:click="create" class="btn-primary">New ticket</button>
    </div>
    <x-ui.pills :current="$filter" :options="['all' => 'All tickets'] + $statuses" />
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                <th class="px-4 py-3">Subject</th><th class="px-4 py-3">From</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Priority</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Last activity</th><th class="px-4 py-3"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($tickets as $t)
                    <tr wire:key="ticket-{{ $t->id }}">
                        <td class="px-4 py-3 font-medium">{{ $t->subject }}</td>
                        <td class="px-4 py-3">{{ $t->user?->name ?? 'Former user' }}</td>
                        <td class="px-4 py-3">{{ $types[$t->type] }}</td>
                        <td class="px-4 py-3">{{ $priorities[$t->priority] }}</td>
                        <td class="px-4 py-3"><span class="badge bg-slate-100 text-slate-700">{{ $statuses[$t->status] }}</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ $t->updated_at->diffForHumans() }}</td>
                        <td class="px-4 py-3 text-right"><button type="button" wire:click="open({{ $t->id }})" class="text-indigo-600 hover:underline">Open</button></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-slate-500">No tickets here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $tickets->links() }}</div>

    @if ($showForm)
        <x-ui.modal title="New ticket">
            <form wire:submit="save" class="space-y-4">
                <x-ui.field label="Subject" name="form.subject"><input id="form.subject" type="text" wire:model="form.subject" class="input"></x-ui.field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.field label="Type" name="form.type"><select id="form.type" wire:model="form.type" class="input">@foreach ($types as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-ui.field>
                    <x-ui.field label="Priority" name="form.priority"><select id="form.priority" wire:model="form.priority" class="input">@foreach ($priorities as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></x-ui.field>
                </div>
                <x-ui.field label="Details" name="form.body"><textarea id="form.body" wire:model="form.body" rows="5" class="input"></textarea></x-ui.field>
                <div class="flex justify-end gap-2"><button type="button" wire:click="closeModal" class="btn-secondary">Cancel</button><button type="submit" class="btn-primary">Send ticket</button></div>
            </form>
        </x-ui.modal>
    @endif

    @if ($ticket)
        <x-ui.modal :title="$ticket->subject">
            <div class="space-y-3">
                @foreach ($ticket->messages as $m)
                    <div wire:key="msg-{{ $m->id }}" class="rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-xs text-slate-500">{{ $m->user?->name ?? 'Former user' }} · {{ $m->created_at->format('d M Y, H:i') }}</p>
                        <p class="mt-1 whitespace-pre-line text-sm">{{ $m->body }}</p>
                    </div>
                @endforeach
            </div>
            <form wire:submit="send" class="mt-4 space-y-2">
                <x-ui.field label="Reply" name="reply"><textarea id="reply" wire:model="reply" rows="3" class="input"></textarea></x-ui.field>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        @can('manage-company')
                            <select wire:change="setStatus($event.target.value)" aria-label="Ticket status" class="input !w-auto">
                                @foreach ($statuses as $k => $l)<option value="{{ $k }}" @selected($ticket->status === $k)>{{ $l }}</option>@endforeach
                            </select>
                        @endcan
                    </div>
                    <button type="submit" class="btn-primary">Send reply</button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</div>
