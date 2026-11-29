<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeder base: categorias e usuários iniciais.
     * Dados de demonstração (produtos, vendas...) ficam no DemoDataSeeder e só rodam
     * quando solicitados: `php artisan db:seed --class=DemoDataSeeder`.
     *
     * Senhas: definidas por ADMIN_PASSWORD / OPERATOR_PASSWORD no .env; se ausentes,
     * é gerada uma senha aleatória exibida UMA vez no terminal. Nunca há senha padrão fixa.
     */
    public function run(): void
    {
        foreach (['Bebidas', 'Mercearia', 'Limpeza', 'Higiene e Beleza', 'Hortifruti', 'Papelaria', 'Utilidades', 'Frios e Laticínios'] as $name) {
            Category::firstOrCreate(['name' => $name]);
        }

        $this->makeUser('Administrador', env('ADMIN_EMAIL', 'admin@exemplo.com'), User::ROLE_ADMIN, env('ADMIN_PASSWORD'));
        $this->makeUser('Operador', env('OPERATOR_EMAIL', 'operador@exemplo.com'), User::ROLE_OPERATOR, env('OPERATOR_PASSWORD'));

        if (app()->environment('local') && env('SEED_DEMO_DATA', false)) {
            $this->call(DemoDataSeeder::class);
        }
    }

    private function makeUser(string $name, string $email, string $role, ?string $password): void
    {
        if (User::where('email', $email)->exists()) {
            $this->command?->warn("Usuário {$email} já existe; senha mantida.");

            return;
        }

        $generated = $password === null || $password === '';
        $password = $generated ? Str::password(16, symbols: false) : $password;

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = $role;
        $user->active = true;
        $user->email_verified_at = now();
        $user->save();

        $this->command?->info("Usuário {$role} criado: {$email}" . ($generated ? " | senha gerada (anote agora): {$password}" : ' | senha definida no .env'));
    }
}
