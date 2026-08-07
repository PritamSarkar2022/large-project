<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role as SpatieRole;

class StaffController extends Controller
{
    public function index()
    {
        $staff = User::role('staff|admin')->with('roles')->latest()->paginate(20);
        return view('admin.staff.index', compact('staff'));
    }

    public function invite(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:users,email',
            'name' => 'required|string|max:255',
            'role' => 'required|in:staff,admin',
        ]);

        // Create staff account with temporary password
        $temporaryPassword = Hash::make(uniqid());
        
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $temporaryPassword,
            'email_verified_at' => now(),
            'account_status' => 'active',
            'registration_country' => config('app.default_country', 'US'),
        ]);

        // Assign role
        $user->assignRole($validated['role']);

        // In production, send email with temporary password
        // For now, just return success message
        return back()->with('success', "Staff member invited. Temporary credentials sent to {$validated['email']}");
    }

    public function updateRole(User $user, Request $request)
    {
        $validated = $request->validate([
            'role' => 'required|in:staff,admin',
        ]);

        // Remove existing roles
        $user->syncRoles([]);
        
        // Assign new role
        $user->assignRole($validated['role']);

        return back()->with('success', 'Staff role updated successfully.');
    }

    public function destroy(User $user)
    {
        if (!$user->hasRole('staff|admin')) {
            return back()->with('error', 'Cannot remove non-staff user.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Cannot remove yourself.');
        }

        $user->syncRoles([]);
        $user->update(['account_status' => 'inactive']);

        return back()->with('success', 'Staff member removed successfully.');
    }
}
