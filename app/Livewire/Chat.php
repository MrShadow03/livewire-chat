<?php

namespace App\Livewire;

use App\Models\User;
use App\Models\Message;
use Livewire\Component;
use App\Events\MessageSent;
use Livewire\Attributes\On;
use App\Models\Conversation;
// You can remove the unused imports like On and Computed for now
// use Livewire\Attributes\On;
// use Livewire\Attributes\Computed;

class Chat extends Component
{
    public $users;
    public ?Conversation $selectedConversation = null;
    public $messages;
    public $body;

    /**
     * Runs once when the component is initialized.
     */
    public function mount()
    {
        $this->users = User::where('id', '!=', auth()->id())->get();
        $this->messages = collect();
    }

    #[On('echo:chat,MessageSent')]
    public function handleMessageSent(Message $message)
    {
        if ($this->selectedConversation && $message->conversation_id === $this->selectedConversation->id) {
            $this->messages->push($message);
            $this->dispatch('scrollToBottom'); // Dispatch an event to scroll to the bottom
        }
    }

    public function selectConversation(User $user)
    {
        $conversation = Conversation::where(function ($query) use ($user) {
            $query->where('sender_id', auth()->id())->where('receiver_id', $user->id);
        })->orWhere(function ($query) use ($user) {
            $query->where('sender_id', $user->id)->where('receiver_id', auth()->id());
        })->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'sender_id' => auth()->id(),
                'receiver_id' => $user->id,
            ]);
        }

        $this->selectedConversation = $conversation;
        $this->loadMessages();
    }
    
    public function sendMessage()
    {
        // $this->validate(['body' => 'required']);

        if (!$this->selectedConversation) return;

        $message = Message::create([
            'conversation_id' => $this->selectedConversation->id,
            'user_id' => auth()->id(),
            'body' => $this->body,
        ]);

        $this->messages->push($message);
        $this->reset('body');

        broadcast(new MessageSent($message))->toOthers();

        $this->dispatch('scrollToBottom'); 
    }

    /**
     * This method will be called by wire:poll.
     */
    public function loadMessages()
    {
        if ($this->selectedConversation) {
             $this->messages = Message::where('conversation_id', $this->selectedConversation->id)->get();
             $this->dispatch('scrollToBottom');
        }
    }

    /**
     * The render method is now clean and only returns the view.
     */
    public function render()
    {
        // if ($this->selectedConversation) {
        //     $this->loadMessages();
        // }
        
        return view('livewire.chat')->layout('layouts.app');
    }
}