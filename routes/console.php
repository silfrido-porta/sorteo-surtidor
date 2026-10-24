<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

/*
| Crear o actualizar un usuario del panel:
|   php artisan sorteo:admin correo@empresa.com.py "Nombre Apellido"
| La contraseña se pide por consola (no queda en el historial).
| Siempre deja al usuario como Administrador activo: sirve para recuperar el acceso.
| Los revisores se crean desde el panel, en Usuarios.
*/
Artisan::command('sorteo:admin {email} {name}', function (string $email, string $name) {
    $password = $this->secret('Contraseña (mínimo 12 caracteres)');
    $confirm = $this->secret('Repetí la contraseña');

    $validator = Validator::make(
        ['email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
        ['email' => 'required|email', 'password' => 'required|string|min:12|confirmed'],
    );

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $user = User::updateOrCreate(['email' => strtolower($email)], ['name' => $name, 'password' => $password, 'role' => User::ADMIN, 'active' => true]);
    $this->info(($user->wasRecentlyCreated ? 'Usuario creado: ' : 'Usuario actualizado: ').$user->email);

    return 0;
})->purpose('Crear o actualizar un usuario del panel de administración');
