<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', [
            'users' => User::orderByDesc('active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('create', $this->rules($request) + [
            'password' => ['required', 'string', 'min:12'],
        ]);

        $user = User::create($data + ['active' => true]);
        ActivityLog::record('user_saved', $user, ['correo' => $user->email, 'rol' => $user->roleLabel()]);

        return back()->with('success', 'Usuario creado. Pasale la contraseña por un medio seguro.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate($this->rules($request, $user) + [
            'password' => ['nullable', 'string', 'min:12'],
        ]);
        $data['active'] = $request->boolean('active');

        // Nadie puede quitarse el rol ni desactivarse: así siempre queda al menos un administrador.
        if ($user->is($request->user()) && ($data['role'] !== User::ADMIN || ! $data['active'])) {
            return back()->with('error', 'No podés quitarte el rol de Administrador ni desactivar tu propio usuario.');
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);
        ActivityLog::record('user_saved', $user, array_filter([
            'correo' => $user->email,
            'rol' => $user->roleLabel(),
            'activo' => $user->active,
            'contraseña' => isset($data['password']) ? 'cambiada' : null,
        ], fn ($value) => $value !== null));

        return back()->with('success', 'Usuario actualizado.');
    }

    /** El login compara el correo en minúsculas, así que se guarda igual. */
    private function rules(Request $request, ?User $user = null): array
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ];
    }
}
