<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateADM extends Command
{
    protected $signature = 'createadm';

    protected $description = 'Create a ADM (ADMIN_NAME, ADMIN_EMAIL and ADMIN_PASSWORD, or interactive prompt)';

    public function handle(): int
    {
        $data = [
            'name' => env('ADMIN_NAME') ?: 'Admin',
            'email' => env('ADMIN_EMAIL') ?: $this->ask('E-mail do administrador'),
            'password' => env('ADMIN_PASSWORD') ?: $this->secret('Senha do administrador (mínimo de 12 caracteres)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(12)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = new User;
        $admin->email = $data['email'];
        $admin->name = $data['name'];
        $admin->password = Hash::make($data['password']);
        $admin->save();

        $this->info('Administrador criado.');

        return self::SUCCESS;
    }
}
