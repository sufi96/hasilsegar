<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Livewire\Concerns\RolePage;
use App\Models\ChatMessage;
use App\Models\Notice;
use App\Support\BusinessClock;
use Livewire\Attributes\On;
use Livewire\Component;

/** The Help and Updates buttons in the header. They open beside any page, so nobody loses their place. */
class Inbox extends Component
{
    use RolePage;

    public string $panel = '';

    public string $body = '';

    protected function roles(): array
    {
        return [Role::Farm, Role::Buyer, Role::Logistics];
    }

    public function open(string $panel): void
    {
        $this->panel = in_array($panel, ['chat', 'updates'], true) ? $panel : '';
    }

    /** From a page: open the chat with the order number already typed. */
    #[On('ask')]
    public function ask(string $about = ''): void
    {
        $this->panel = 'chat';
        $this->body = mb_substr($about, 0, 60);
    }

    public function close(): void
    {
        if ($this->panel === 'updates') {
            Notice::where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => app(BusinessClock::class)->now()]);
        }
        $this->reset('panel');
    }

    public function send(): void
    {
        $this->validate(['body' => 'required|string|max:1000'], [], ['body' => 'message']);
        ChatMessage::post(auth()->id(), false, trim($this->body));
        $this->reset('body');
    }

    public function render()
    {
        if ($this->panel === 'chat') {
            ChatMessage::markRead(auth()->id(), true);
        }

        return view('livewire.inbox', [
            'newChats' => ChatMessage::where(['thread_user_id' => auth()->id(), 'from_admin' => true])->whereNull('read_at')->count(),
            'newNotices' => Notice::where('user_id', auth()->id())->whereNull('read_at')->count(),
            'messages' => $this->panel === 'chat' ? ChatMessage::where('thread_user_id', auth()->id())->orderByDesc('id')->limit(100)->get()->reverse() : collect(),
            'notices' => $this->panel === 'updates' ? Notice::where('user_id', auth()->id())->orderByDesc('id')->limit(50)->get() : collect(),
        ]);
    }
}
