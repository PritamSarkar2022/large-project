<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index()
    {
        $messages = ChatMessage::with('user')->latest()->paginate(50);
        return view('admin.chat.index', compact('messages'));
    }

    public function destroy(ChatMessage $message)
    {
        $message->delete();

        return back()->with('success', 'Message deleted successfully.');
    }

    public function mute(User $user)
    {
        $user->update(['is_chat_muted' => true]);

        return back()->with('success', 'User muted from chat.');
    }

    public function unmute(User $user)
    {
        $user->update(['is_chat_muted' => false]);

        return back()->with('success', 'User unmuted from chat.');
    }

    public function ban(User $user)
    {
        $user->update([
            'account_status' => 'banned',
            'ban_reason' => 'Chat violation',
        ]);

        return back()->with('success', 'User banned successfully.');
    }
}
