<?php

namespace App\Modules\Identity\Console;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdministrator extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Cria uma conta de administrador de forma interativa';

    public function handle(): int
    {
        $name = $this->ask('Nome');
        $email = Str::lower(trim((string) $this->ask('E-mail')));
        $password = $this->secret('Senha (mínimo de 16 caracteres)', false);
        $confirmation = $this->secret('Confirme a senha', false);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            ['name' => 'required|string|max:255', 'email' => 'required|email|max:255', 'password' => 'required|string|min:16']
        );

        if ($validator->fails() || ! is_string($password) || strlen($password) > 72 || $password !== $confirmation) {
            $this->error('Confira o nome, o e-mail e a senha. A senha deve ter pelo menos 16 caracteres e até 72 bytes, com confirmação igual.');

            return self::FAILURE;
        }

        try {
            $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
            $user->forceFill(['role' => 'admin'])->save();
        } catch (UniqueConstraintViolationException) {
            $this->error('Já existe uma conta com esse e-mail.');

            return self::FAILURE;
        }

        $this->info('Conta administrativa criada.');

        return self::SUCCESS;
    }
}
