<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Conversation;
// Broadcast::routes();

// Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
//     return (int) $user->id === (int) $id;
// });

// Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
//     $conversation = Conversation::findOrFail($conversationId);
//     return $user->id === $conversation->sender_id || $user->id === $conversation->receiver_id;
// });