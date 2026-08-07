<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class ChatController extends Controller
{
    public function index()
    {
        $messages = Cache::remember('chat_messages', 60, function () {
            return ChatMessage::with('user')
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get()
                ->reverse();
        });

        $onlineUsers = Cache::remember('online_users', 300, function () {
            // Simple implementation - in production use Redis or database tracking
            return User::where('last_seen_at', '>', now()->subMinutes(5))
                ->select('id', 'name', 'username', 'avatar')
                ->limit(20)
                ->get();
        });

        return view('chat.index', compact('messages', 'onlineUsers'));
    }

    public function fetchMessages()
    {
        $lastId = request('last_id', 0);
        
        $messages = ChatMessage::with('user')
            ->where('id', '>', $lastId)
            ->orderBy('created_at', 'asc')
            ->limit(50)
            ->get();

        return response()->json([
            'messages' => $messages,
            'count' => $messages->count(),
        ]);
    }

    public function send(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        if (Auth::user()->is_banned || Auth::user()->is_frozen) {
            return response()->json(['error' => 'You are not allowed to send messages'], 403);
        }

        // Check if user is muted
        if (Auth::user()->chat_muted_until && Auth::user()->chat_muted_until > now()) {
            return response()->json(['error' => 'You are muted from chat'], 403);
        }

        $message = ChatMessage::create([
            'user_id' => Auth::id(),
            'message' => strip_tags($request->message),
            'ip_address' => $request->ip(),
        ]);

        $message->load('user');

        // Clear cache
        Cache::forget('chat_messages');

        // Update user last seen
        Auth::user()->update(['last_seen_at' => now()]);
        Cache::forget('online_users');

        return response()->json([
            'success' => true,
            'message' => $message,
        ]);
    }

    public function delete(ChatMessage $message)
    {
        // Only admin or message owner can delete
        if (!Auth::user()->hasRole('admin') && $message->user_id !== Auth::id()) {
            abort(403);
        }

        $message->delete();
        Cache::forget('chat_messages');

        return response()->json(['success' => true]);
    }

    public function typing()
    {
        // Broadcast typing event (AJAX polling alternative)
        Cache::put('typing_' . Auth::id(), true, 10);
        
        return response()->json(['success' => true]);
    }

    public function getTypingUsers()
    {
        $typingUsers = [];
        $users = User::where('last_seen_at', '>', now()->subMinutes(1))->get();
        
        foreach ($users as $user) {
            if (Cache::get('typing_' . $user->id)) {
                $typingUsers[] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                ];
            }
        }

        return response()->json(['typing_users' => $typingUsers]);
    }
}
