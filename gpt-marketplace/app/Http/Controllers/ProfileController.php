<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show($username)
    {
        $user = User::where('username', $username)->firstOrFail();
        
        // SEO Meta
        seo()->title($user->name . ' - Freelancer Profile');
        seo()->description($user->bio ?? 'View profile of ' . $user->name);

        $gigs = $user->gigs()->where('status', 'active')->get();
        $reviews = $user->receivedReviews()->with('user')->latest()->paginate(10);

        return view('profiles.show', compact('user', 'gigs', 'reviews'));
    }

    public function edit()
    {
        return view('profile.edit');
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|max:50|unique:users,username,' . $user->id,
            'email' => 'required|email|unique:users,email,' . $user->id,
            'bio' => 'nullable|string|max:500',
            'skills' => 'nullable|array',
            'avatar' => 'nullable|image|max:2048',
            'country' => 'nullable|string|max:2',
        ]);

        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
            // Optimize avatar image here
            $user->avatar = $avatarPath;
        }

        $user->update($request->except(['avatar']));

        return back()->with('success', 'Profile updated successfully');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return back()->with('success', 'Password updated successfully');
    }
}

// Admin Chat Controller for moderation
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $query = ChatMessage::with(['user']);

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $messages = $query->orderBy('created_at', 'desc')->paginate(50);
        $users = User::select('id', 'name', 'username')->get();

        return view('admin.chat.index', compact('messages', 'users'));
    }

    public function muteUser(Request $request, User $user)
    {
        $request->validate([
            'duration_minutes' => 'required|integer|min:1|max:10080',
        ]);

        $user->update([
            'chat_muted_until' => now()->addMinutes($request->duration_minutes),
        ]);

        return back()->with('success', "User muted for {$request->duration_minutes} minutes");
    }

    public function unmuteUser(User $user)
    {
        $user->update(['chat_muted_until' => null]);
        return back()->with('success', 'User unmuted');
    }

    public function deleteMessage(ChatMessage $message)
    {
        $message->delete();
        return back()->with('success', 'Message deleted');
    }

    public function banUserFromChat(User $user)
    {
        $user->update(['chat_banned' => true]);
        return back()->with('success', 'User banned from chat');
    }
}
