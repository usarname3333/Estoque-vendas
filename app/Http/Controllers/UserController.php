<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', ['users' => User::orderBy('name')->paginate(15)]);
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User(['role' => User::ROLE_OPERATOR, 'active' => true])]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->role = $data['role'];       // atribuídos explicitamente: não são mass-assignable
        $user->active = $data['active'];
        $user->save();

        AuditLog::record($request->user(), 'user.created', $user, ['email' => $user->email, 'role' => $user->role]);

        return redirect()->route('users.index')->with('success', 'Usuário criado.');
    }

    public function edit(User $user): View
    {
        return view('users.form', ['user' => $user]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if ($user->is($request->user()) && ($data['role'] !== User::ROLE_ADMIN || ! $data['active'])) {
            return back()->withInput()->with('error', 'Você não pode remover seu próprio acesso de administrador nem desativar a própria conta.');
        }

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->role = $data['role'];
        $user->active = $data['active'];
        $user->save();

        AuditLog::record($request->user(), 'user.updated', $user, ['email' => $user->email, 'role' => $user->role, 'active' => $user->active]);

        return redirect()->route('users.index')->with('success', 'Usuário atualizado.');
    }
}
