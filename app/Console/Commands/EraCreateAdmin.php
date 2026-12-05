<?php

namespace App\Console\Commands;

use App\eraCms\Tools\PasswordRules;
use App\Models\AdminUser;
use App\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class EraCreateAdmin extends Command
{
    /**
     * @var string
     */
    protected $signature = 'eracms:create-admin';

    /**
     * @var string
     */
    protected $description = 'Create the First Administrator with the su role';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->getLaravel()->isProduction()) {
            $this->error('eracms:create-admin cannot run in a production environment.');

            return self::FAILURE;
        }

        if (AdminUser::query()->exists()) {
            $this->error('An administrator already exists. Create additional administrators from the admin panel.');

            return self::FAILURE;
        }

        $firstName = $this->ask('First name');
        $lastName = $this->ask('Last name');
        $email = $this->ask('First Administrator email');
        $role = Role::where('name', 'su')->first();
        $locale = 'en';
        if (! $role) {
            $this->error('The "su" role is missing. Run eracms:seed first.');

            return self::FAILURE;
        }

        $password = $this->secret('First Administrator password');
        $passwordConfirmation = $this->secret('Confirm password');

        $validator = Validator::make([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,

        ], [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'password' => PasswordRules::required(),
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $validated = $validator->validated();

        DB::transaction(function () use ($role, $validated, $locale): void {

            $admin = new AdminUser([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'locale' => $locale,
                'is_active' => 1,
            ]);
            $admin->password = $validated['password'];
            $admin->save();
            $admin->saveRoles([$role->id]);
        });

        $this->info("First Administrator {$validated['email']} created.");

        return self::SUCCESS;
    }
}
