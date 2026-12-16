<?php

namespace App\Livewire\Modules;

use App\Models\SupportTicket;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Problems and feature requests. People see their own tickets; company administrators see all of the company's. */
#[Layout('layouts.app')]
#[Title('Support')]
class Support extends Component
{
    use WithPagination;

    public const STATUSES = ['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'];

    public const TYPES = ['problem' => 'Problem', 'feature' => 'Feature request', 'question' => 'Question'];

    public const PRIORITIES = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'];

    #[Url]
    public string $filter = 'all';

    public bool $showForm = false;

    public array $form = [];

    public ?int $openId = null;

    public string $reply = '';

    public function mount(): void
    {
        $this->authorize('dashboard.view');
    }

    public function updating(string $property): void
    {
        if ($property === 'filter') {
            $this->resetPage();
        }
    }

    private function visible()
    {
        return SupportTicket::query()->when(! Gate::allows('manage-company'), fn ($q) => $q->where('user_id', Auth::id()));
    }

    public function create(): void
    {
        $this->authorize('dashboard.view');
        $this->resetValidation();
        $this->form = ['subject' => '', 'type' => 'problem', 'priority' => 'medium', 'body' => ''];
        $this->showForm = true;
    }

    public function closeModal(): void
    {
        $this->showForm = false;
        $this->openId = null;
        $this->reply = '';
    }

    public function save(): void
    {
        $this->authorize('dashboard.view');
        $data = $this->validate([
            'form.subject' => ['required', 'string', 'max:255'],
            'form.type' => ['required', Rule::in(array_keys(self::TYPES))],
            'form.priority' => ['required', Rule::in(array_keys(self::PRIORITIES))],
            'form.body' => ['required', 'string', 'max:5000'],
        ], [], ['form.subject' => 'subject', 'form.body' => 'details'])['form'];

        DB::transaction(function () use ($data) {
            $ticket = SupportTicket::create(['user_id' => Auth::id(), 'subject' => $data['subject'], 'type' => $data['type'], 'priority' => $data['priority'], 'status' => 'open']);
            $ticket->messages()->create(['user_id' => Auth::id(), 'body' => $data['body']]);
        });
        $this->showForm = false;
    }

    public function open(int $id): void
    {
        $this->authorize('dashboard.view');
        $this->openId = $this->visible()->findOrFail($id)->id;
        $this->reply = '';
        $this->resetValidation();
    }

    public function send(): void
    {
        $this->authorize('dashboard.view');
        $this->validate(['reply' => ['required', 'string', 'max:5000']]);
        $ticket = $this->visible()->findOrFail($this->openId);
        $ticket->messages()->create(['user_id' => Auth::id(), 'body' => $this->reply]);
        $ticket->touch();
        $this->reply = '';
    }

    public function setStatus(string $status): void
    {
        $this->authorize('manage-company');
        abort_unless(isset(self::STATUSES[$status]), 422);
        $this->visible()->findOrFail($this->openId)->update(['status' => $status]);
    }

    public function render()
    {
        return view('livewire.modules.support', [
            'tickets' => $this->visible()->with('user:id,name')
                ->when(isset(self::STATUSES[$this->filter]), fn ($q) => $q->where('status', $this->filter))
                ->latest('updated_at')->paginate(15),
            'ticket' => $this->openId ? $this->visible()->with(['messages' => fn ($q) => $q->oldest('id'), 'messages.user:id,name'])->find($this->openId) : null,
            'statuses' => self::STATUSES,
            'types' => self::TYPES,
            'priorities' => self::PRIORITIES,
        ]);
    }
}
