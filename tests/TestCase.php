<?php

namespace Tests;

use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\FullDemoSeeder;

/**
 * Feature tests run against the MySQL database "campussetuerp_test" (see phpunit.xml).
 * The schema is migrated and the demo data seeded once; every test runs inside a transaction that is rolled back.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = FullDemoSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        Tenancy::flush();
        $this->withoutVite();
    }

    /** Log in as a demo user by the part of the e-mail before "@", e.g. "accountant" or "admin". */
    protected function loginAs(string $who): User
    {
        $email = str_contains($who, '@') ? $who : $who.'@campussetu.local';
        $user = User::where('email', $email)->firstOrFail();
        Tenancy::flush();
        $this->actingAs($user);
        Tenancy::flush();

        return $user;
    }
}
