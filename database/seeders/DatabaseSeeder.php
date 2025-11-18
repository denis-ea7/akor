<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Models\UserCompany;
use App\Models\UserCompanyRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function () {
            $this->seedRoles();
            $company = Company::firstOrCreate(['name' => 'А-Кор']);

            $admin = User::updateOrCreate(
                ['email' => 'admin@admin.com'],
                [
                    'first_name' => 'Иван',
                    'last_name' => 'Иванов',
                    'password' => 'admin',
                ]
            );

            $company->update(['created_by_user_id' => $admin->id]);

            $membership = UserCompany::firstOrCreate([
                'user_id' => $admin->id,
                'company_id' => $company->id,
            ]);

            UserCompanyRole::firstOrCreate([
                'user_company_id' => $membership->id,
                'role_id' => Role::SERVICE_ADMIN,
            ]);
        });
    }

    private function seedRoles(): void
    {
        $roles = [
            Role::SERVICE_ADMIN => ['name' => 'администратор сервиса', 'slug' => 'service-admin'],
            Role::COMPANY_OWNER => ['name' => 'владелец организации', 'slug' => 'company-owner'],
            Role::COMPANY_ADMIN => ['name' => 'администратор организации', 'slug' => 'company-admin'],
            Role::COMPANY_USER => ['name' => 'пользователь организации', 'slug' => 'company-user'],
        ];

        foreach ($roles as $id => $meta) {
            Role::updateOrCreate(['id' => $id], $meta);
        }
    }
}
