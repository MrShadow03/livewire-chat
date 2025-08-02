<div class="flex h-[calc(100vh-4rem)]">
    <!-- User List -->
    <div class="w-1/4 bg-gray-100 border-r border-gray-200 overflow-y-auto">
        <h2 class="p-4 text-lg font-semibold border-b">Users</h2>
        <ul>
            @foreach($users as $user)
                <li wire:click="selectConversation({{ $user->id }})"
                    class="p-4 cursor-pointer hover:bg-gray-200 {{ $selectedConversation && $selectedConversation->receiver_id == $user->id ? 'bg-blue-200' : '' }}">
                    {{ $user->name }}
                </li>
            @endforeach
        </ul>
    </div>

    <!-- Chat Area -->
    <div class="w-3/4 flex flex-col">
        @if($selectedConversation)
            <!-- Header -->
            <div class="p-4 border-b bg-white">
                <h2 class="text-lg font-semibold">{{ $selectedConversation->receiver_id == auth()->id() ? $selectedConversation->sender->name : $selectedConversation->receiver->name }}</h2>
            </div>

            <!-- Messages -->
            <!-- Let's add wire:poll to refresh messages every 2 seconds -->
            <div id="msgContainer" class="flex-1 p-4 overflow-y-auto bg-gray-50">
                @foreach($messages as $message)
                    <div class="flex mb-4 {{ $message->user_id == auth()->id() ? 'justify-end' : 'justify-start' }}">
                        <div class="p-3 rounded-lg max-w-lg {{ $message->user_id == auth()->id() ? 'bg-blue-500 text-white' : 'bg-gray-300 text-black' }}">
                            <p>{{ $message->body }}</p>
                            <p class="text-xs text-right mt-1 {{ $message->user_id == auth()->id() ? 'text-blue-200' : 'text-gray-500' }}">
                                {{ $message->created_at->format('h:i A') }}
                            </p>
                        </div>
                    </div>
                @endforeach
                @if ($typing)
                    <div class="typing-indicator">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                @endif
            </div>

            <!-- Message Input -->
            <div class="p-4 bg-white border-t">
                <form wire:submit.prevent="sendMessage">
                    <div class="flex">
                        <input
                            wire:model.live="body"
                            wire:focus="sendTypingState(true)"
                            wire:blur="sendTypingState(false)"
                            type="text"
                            placeholder="Type a message..."
                            class="flex-1 p-2 border rounded-l-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                            autocomplete="off">
                        <button type="submit" class="bg-blue-500 text-white p-2 rounded-r-md hover:bg-blue-600">Send</button>
                    </div>
                    @error('body') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                </form>
            </div>
        @else
            <div class="flex-1 flex items-center justify-center text-gray-400">
                Select a user to start a conversation
            </div>
        @endif
    </div>
</div>

@script
<script>
    Livewire.on('scrollToBottom', () => {
        console.log('Scrolling to bottom');
        setTimeout(() => {
            const chatContainer = document.querySelector('#msgContainer');
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }, 0);
    });
</script>
@endscript
