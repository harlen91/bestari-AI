<?php

namespace App\Livewire\Subscriber;

use App\Actions\PurgeManuscriptAction;
use App\Models\ReviewSession;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Dashboard Reviewer | Bestari.ai')]
class Dashboard extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public ?string $confirmPurgeId = null;

    public string $feedbackMessage = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function confirmPurge(string $sessionId): void
    {
        $session = ReviewSession::findOrFail($sessionId);
        Gate::authorize('purge', $session);
        $this->confirmPurgeId = $session->id;
    }

    public function cancelPurge(): void
    {
        $this->confirmPurgeId = null;
    }

    public function executePurge(PurgeManuscriptAction $purgeAction): void
    {
        if (! $this->confirmPurgeId) {
            return;
        }

        $session = ReviewSession::findOrFail($this->confirmPurgeId);
        Gate::authorize('purge', $session);

        $purgeAction->execute($session);

        $this->confirmPurgeId = null;
        $this->feedbackMessage = "Berkas naskah {$session->manuscript_code} telah dihapus permanen dari server. Laporan reviu tetap tersimpan.";
    }

    public function render()
    {
        $user = auth()->user()->loadMissing('subscriptionPlan');

        $query = ReviewSession::query()
            ->where('user_id', $user->id)
            ->with('journalRubric')
            ->latest();

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('manuscript_code', 'like', $term)
                    ->orWhere('discipline', 'like', $term);
            });
        }

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        $sessions = $query->paginate(10);

        return view('livewire.subscriber.dashboard', [
            'user' => $user,
            'sessions' => $sessions,
            'confirmPurgeSession' => $this->confirmPurgeId ? ReviewSession::find($this->confirmPurgeId) : null,
        ]);
    }
}
