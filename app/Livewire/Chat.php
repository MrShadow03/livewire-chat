<?php

namespace App\Livewire;

use App\Models\User;
use App\Models\Message;
use Livewire\Component;
use App\Events\MessageSent;
use App\Events\UserTyping;
use Livewire\Attributes\On;
use App\Models\Conversation;

class Chat extends Component
{
    public $users;
    public ?Conversation $selectedConversation = null;
    public $conversationId = null;
    public $messages;
    public $body;
    public $typing = false;

    public function mount()
    {
        $this->users = User::where('id', '!=', auth()->id())->get();
        $this->messages = collect();
        $latestConversation = Conversation::where('sender_id', auth()->id())
                                          ->orWhere('receiver_id', auth()->id())
                                          ->latest('updated_at')->first();
        if ($latestConversation) {
            $this->selectConversation($latestConversation->receiver_id == auth()->id()
                ? $latestConversation->sender
                : $latestConversation->receiver
            );
        }
    }

    protected function getListeners() {
        if (!$this->selectedConversation) {
            return [];
        }
        return [
            "echo-private:chats,MessageSent" => 'handleMessageSent',
            "echo-private:typing-state,UserTyping" => 'handleTypingIndicator',
        ];
    }

    // #[On('echo-private:chats.{conversationId},MessageSent')]
    public function handleMessageSent(Message $message) {
        if ($this->selectedConversation && $message->conversation_id === $this->selectedConversation->id) {
            $this->messages->push($message);
            $this->dispatch('scrollToBottom');
        }
    }

    public function handleTypingIndicator($payload) {
        if ($this->selectedConversation && $payload['conversation_id'] === $this->selectedConversation->id) {
            $this->typing = $payload['state'];
            $payload['state'] && $this->dispatch('scrollToBottom');
        }
    }

    public function selectConversation(User $user) {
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

        $this->conversationId = $conversation->id;
        $this->selectedConversation = $conversation;
        $this->loadMessages();
    }

    public function sendMessage() {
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

    public function sendTypingState($state){
        broadcast(new UserTyping($state, $this->conversationId))->toOthers();
    }

    public function loadMessages() {
        if ($this->selectedConversation) {
             $this->messages = Message::where('conversation_id', $this->selectedConversation->id)->get();
             $this->dispatch('scrollToBottom');
        }
    }

    public function render() {
        return view('livewire.chat')->layout('layouts.app');
    }
}
