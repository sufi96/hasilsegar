<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RolePage;
use App\Models\ChatMessage;
use App\Models\Complaint;
use App\Models\User;
use App\Services\Complaints;
use Livewire\Component;

class Support extends Component
{
    use RolePage;

    public $threadId = null;

    public string $body = '';

    public function open(int $userId): void
    {
        $this->threadId = $userId;
        $this->reset('body');
    }

    public function send(): void
    {
        $this->validate(['body' => 'required|string|max:1000'], [], ['body' => 'reply']);
        abort_unless(ChatMessage::where('thread_user_id', $this->threadId)->exists(), 404);
        ChatMessage::post((int) $this->threadId, true, trim($this->body));
        $this->reset('body');
    }

    public function decide(int $complaintId, bool $refund, Complaints $complaints): void
    {
        $complaint = Complaint::findOrFail($complaintId);
        $this->attempt(fn () => $complaints->decide($complaint, $refund), $refund ? 'Refund approved. The buyer and farm are told in Chat.' : 'Report rejected. The buyer is told in Chat.');
    }

    public function render()
    {
        $unread = ChatMessage::where('from_admin', false)->whereNull('read_at')->selectRaw('thread_user_id, count(*) as n')->groupBy('thread_user_id')->pluck('n', 'thread_user_id');
        $latest = ChatMessage::selectRaw('thread_user_id, max(id) as last')->groupBy('thread_user_id')->pluck('last', 'thread_user_id');
        $threads = User::with('farm', 'buyer')->whereIn('id', $latest->keys())->get()->sortByDesc(fn ($u) => [$unread[$u->id] ?? 0 ? 1 : 0, $latest[$u->id]])->values();
        $this->threadId = $threads->firstWhere('id', $this->threadId)?->id;
        if ($this->threadId) {
            ChatMessage::markRead($this->threadId, false);
        }

        return view('livewire.admin.support', ['threads' => $threads, 'unread' => $unread,
            'messages' => $this->threadId ? ChatMessage::where('thread_user_id', $this->threadId)->orderByDesc('id')->limit(100)->get()->reverse() : collect(),
            'complaints' => Complaint::with('item.order.buyer', 'item.farm', 'item.crop')->orderByRaw("status = 'open' desc")->orderByDesc('id')->limit(30)->get()]);
    }
}
