<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OfferwallProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class OfferwallController extends Controller
{
    public function index()
    {
        $providers = OfferwallProvider::orderBy('name')->get();
        return view('admin.offerwalls.index', compact('providers'));
    }

    public function create()
    {
        return view('admin.offerwalls.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'iframe_url' => 'required|url',
            'api_key' => 'nullable|string',
            'api_secret' => 'nullable|string',
            'commission_percent' => 'required|numeric|min:0|max:100',
            'hold_days' => 'required|integer|min:0|max:60',
            'active' => 'boolean',
        ]);

        OfferwallProvider::create($request->all());
        Cache::forget('offerwall_providers');

        return redirect()->route('admin.offerwalls.index')
            ->with('success', 'Offerwall provider added successfully');
    }

    public function edit(OfferwallProvider $provider)
    {
        return view('admin.offerwalls.edit', compact('provider'));
    }

    public function update(Request $request, OfferwallProvider $provider)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'iframe_url' => 'required|url',
            'api_key' => 'nullable|string',
            'api_secret' => 'nullable|string',
            'commission_percent' => 'required|numeric|min:0|max:100',
            'hold_days' => 'required|integer|min:0|max:60',
            'active' => 'boolean',
        ]);

        $provider->update($request->all());
        Cache::forget('offerwall_providers');

        return redirect()->route('admin.offerwalls.index')
            ->with('success', 'Offerwall provider updated successfully');
    }

    public function destroy(OfferwallProvider $provider)
    {
        $provider->delete();
        Cache::forget('offerwall_providers');

        return back()->with('success', 'Offerwall provider deleted');
    }

    public function toggle(OfferwallProvider $provider)
    {
        $provider->update(['active' => !$provider->active]);
        Cache::forget('offerwall_providers');

        return back()->with('success', 'Provider status updated');
    }
}

// Staff Management Controller
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StaffController extends Controller
{
    public function index()
    {
        $staff = User::role('staff|admin')->with(['roles'])->paginate(20);
        return view('admin.staff.index', compact('staff'));
    }

    public function create()
    {
        $roles = Role::where('name', '!=', 'user')->get();
        return view('admin.staff.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:roles,name',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'username' => 'staff_' . Str::random(8),
            'is_verified' => true,
        ]);

        $user->syncRoles($request->roles);

        // Send invitation email (implement mail queue)
        // Mail::to($user->email)->send(new StaffInvitation($user));

        return redirect()->route('admin.staff.index')
            ->with('success', 'Staff member created successfully');
    }

    public function edit(User $staff)
    {
        if (!$staff->hasRole('staff|admin')) {
            abort(403);
        }

        $roles = Role::where('name', '!=', 'user')->get();
        return view('admin.staff.edit', compact('staff', 'roles'));
    }

    public function update(Request $request, User $staff)
    {
        if (!$staff->hasRole('staff|admin')) {
            abort(403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $staff->id,
            'password' => 'nullable|min:8',
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:roles,name',
        ]);

        $staff->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        if ($request->filled('password')) {
            $staff->password = Hash::make($request->password);
            $staff->save();
        }

        $staff->syncRoles($request->roles);

        return redirect()->route('admin.staff.index')
            ->with('success', 'Staff member updated successfully');
    }

    public function destroy(User $staff)
    {
        if (!$staff->hasRole('staff|admin')) {
            abort(403);
        }

        if ($staff->id === auth()->id()) {
            return back()->withErrors(['error' => 'Cannot delete your own account']);
        }

        $staff->delete();

        return back()->with('success', 'Staff member deleted');
    }
}
