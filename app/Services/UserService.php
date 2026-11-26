<?php

namespace App\Services;

use App\Models\User;

class UserService
{
    // #[\SensitiveParameter] membuat isi $data (termasuk password) tidak ikut tercetak di pesan error.
    public function create(#[\SensitiveParameter] array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function update(User $user, #[\SensitiveParameter] array $data): User
    {
        $user->name = $data['name'];
        $user->username = $data['username'];
        $user->role = $data['role'];
        $user->is_active = $data['is_active'];

        // Password hanya diganti kalau admin mengisi password baru.
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        return $user;
    }
}
