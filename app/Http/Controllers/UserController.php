<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;

class UserController extends Controller
{
    // Show list of users
    public function index()
    {
        $search = request()->input('search');
        // Exclude users with role 'admin'
        $users = User::with('role')
            ->whereHas('role', function($query) {
                $query->where('name', '<>', 'admin'); // exclude admin
            })
            ->when($search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10); 

        // Add encrypted ID
        $users->getCollection()->transform(function ($user) {
            $user->encrypted_id = Crypt::encryptString($user->id);
            return $user;
        });

        $totalCashier = User::whereHas('role', function($query) {
            $query->where('name', 'cashier');
        })->count();

        $totalAdmin = User::whereHas('role', function($query) {
            $query->where('name', 'admin');
        })->count();
        
        $totalSupervisor = User::whereHas('role', function($query) {
            $query->where('name', 'supervisor');
        })->count();

        $totalCrew = User::whereHas('role', function($query) {
            $query->where('name', 'crew');
        })->count();

        return Inertia::render('users/Index', [
            'users' => $users,
            'totalCashier' => $totalCashier,
            'totalSupervisor' => $totalSupervisor,
            'totalAdmin' => $totalAdmin,
            'totalCrew' => $totalCrew,
            'filters' => request()->only('search'),

        ]);
    }

    public function showadmin()
    {
        // Exclude users with role 'admin'
        $users = User::with('role')
            ->whereHas('role', function($query) {
                $query->where('name', 'admin'); // exclude admin
            })
            ->latest()
            ->paginate(10); 

        // Add encrypted ID
        $users->getCollection()->transform(function ($user) {
            $user->encrypted_id = Crypt::encryptString($user->id);
            return $user;
        });

        $totalCashier = User::whereHas('role', function($query) {
            $query->where('name', 'cashier');
        })->count();

        $totalAdmin = User::whereHas('role', function($query) {
            $query->where('name', 'admin');
        })->count();
        
        $totalSupervisor = User::whereHas('role', function($query) {
            $query->where('name', 'supervisor');
        })->count();

        $totalCrew = User::whereHas('role', function($query) {
            $query->where('name', 'crew');
        })->count();

        return Inertia::render('users/Index', [
            'users' => $users,
            'totalCashier' => $totalCashier,
            'totalSupervisor' => $totalSupervisor,
            'totalAdmin' => $totalAdmin,
            'totalCrew' => $totalCrew
        ]);
    }

    // Show create user form
    public function create()
    {
        $roles = Role::all();
        return Inertia::render('users/Create', [
            'roles' => $roles
        ]);
    }

    // Store new user
    public function store(Request $request)
    {   
        $role = Role::find($request->role_id);
        $isCrew = $request->role_id === 'crew';
        
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
        'required',
        'email',
        'unique:users,email',
        function ($attribute, $value, $fail) {
            $allowedDomains = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com'];
            $domain = substr(strrchr($value, "@"), 1);
            if (!in_array(strtolower($domain), $allowedDomains)) {
                $fail('Please use a valid email domain (Gmail, Yahoo, Outlook, or Hotmail).');
            }
        }
    ],
            
            'role_id' => 'required|exists:roles,id',
        ]);

        if (!$isCrew) {
            $rules['password'] = 'required|min:6';
        }

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
            'role_id' => $request->role_id,
        ];

        if ($isCrew) {
            // Generate random unguessable password for crew members
            $userData['password'] = Hash::make(Str::random(32));
        } else {
            $userData['password'] = Hash::make($request->password);
        }

        User::create($userData);

        return redirect()->route('users.index')->with('success', 'User created successfully');
    }

    // Show edit form
    public function edit(User $user)
    {
        $roles = Role::all();
        return Inertia::render('users/Edit', [
            'user' => $user,
            'roles' => $roles
        ]);
    }

    // Update user
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => "required|email|unique:users,email,{$user->id}",
            'password' => 'nullable|string|min:6|confirmed',
            'role_id' => 'required|exists:roles,id',
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->role_id = $request->role_id;

        if ($request->password) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return redirect()->route('users.index')->with('success', 'User updated successfully');
    }

    // Delete user
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        $protectedEmails = ['admin@example.com'];

        if (in_array($user->email, $protectedEmails)) {
            return redirect()->route('users.index')
                ->with('error', 'This user cannot be deleted.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'User deleted successfully.');
    }
}
