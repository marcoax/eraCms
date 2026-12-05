<?php

namespace Tests\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

trait UserHelper
{
    public function createUser(array $parameters = [])
    {
        return User::factory()->create($parameters);
    }

    public function createCompany($parameters)
    {
        return Company::factory()->create($parameters);
    }

    public function createUserAndCompany($company_parameters)
    {
        $company = $this->createCompany($company_parameters);
        $user = $this->createUser(['company_code' => $company->code]);
        Auth::loginUsingId($user->id);

        return $user;
    }

    public function createUserAndCompanySimple($company_parameters)
    {
        $company = $this->createCompany($company_parameters);
        $user = $this->createUser(['company_code' => $company->code]);
        $user = $this->createUser(['company_code' => $company->code]);

        return $company;
    }

    public function createUserAndLog()
    {
        $user = $this->createUser();
        Auth::loginUsingId($user->id);

        return $user;
    }

    protected function getUserRegistrationData(): array
    {
        $password = 'PinoScotto@2001';

        $data['firstname'] = $this->faker->firstName;
        $data['lastname'] = $this->faker->lastName;
        $data['password'] = $password;
        $data['password_confirmation'] = $password;
        $data['email'] = $this->faker->email;

        return $data;
    }
}
