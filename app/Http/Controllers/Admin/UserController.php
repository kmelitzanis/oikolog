<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('name')->paginate(30);
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'currency_code' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'locale' => ['nullable', 'string', 'in:en,el'],
            'is_admin' => ['nullable', 'boolean'],
        ]);

        $data['password'] = Hash::make($data['password']);
        $data['is_admin'] = $request->boolean('is_admin');

        User::create($data);
        return redirect()->route('admin.users.index')->with('success', __('messages.saved_done'));
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
            'currency_code' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'locale' => ['nullable', 'string', 'in:en,el'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_admin' => ['nullable', 'boolean'],
        ]);

        // The form has always had this box; it was ignored on save. Nobody
        // takes the role from themselves, which could leave no admin at all.
        $data['is_admin'] = $user->is($request->user()) || $request->boolean('is_admin');

        $passwordChanged = !empty($data['password']);
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password'], $data['password_confirmation']);
        }

        $user->update($data);

        if ($passwordChanged) {
            // As when people change it themselves: older sign-ins end.
            $user->tokens()->delete();
            $user->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)])->save();
        }

        return redirect()->route('admin.users.index')->with('success', __('messages.saved_done'));
    }

    public function destroy(Request $request, User $user)
    {
        // Deleting yourself from here would lock the admin area for good.
        abort_if($user->is($request->user()), 403, __('messages.cannot_delete_self'));
        abort_if($user->email === config('app.admin_email'), 403, __('messages.cannot_delete_admin'));
        $user->delete();
        return redirect()->route('admin.users.index')->with('success', __('messages.deleted_done'));
    }
}

