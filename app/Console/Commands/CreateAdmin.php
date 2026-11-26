<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Services\UserService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Membuat akun admin (pemilik toko)';

    public function handle(UserService $userService): int
    {
        $data = [
            'name' => $this->ask('Nama'),
            'username' => strtolower(trim((string) $this->ask('Username'))),
            'password' => $this->secret('Password (minimal 8 karakter)'),
            'password_confirmation' => $this->secret('Ulangi password'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $userService->create([
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => $data['password'],
            'role' => Role::Admin,
        ]);

        $this->info("Admin {$data['username']} berhasil dibuat. Silakan login.");

        return self::SUCCESS;
    }
}
