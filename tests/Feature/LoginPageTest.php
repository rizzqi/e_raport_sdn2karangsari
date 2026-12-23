<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_branding_and_form(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Selamat Datang');
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="_token"', false);
    }

    public function test_production_seed_creates_accounts_without_default_password_and_skips_demo_students(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $snapshot = $this->overrideEnv(['SEED_DEFAULT_PASSWORD' => null]);

        try {
            $this->artisan('db:seed', ['--force' => true, '--no-interaction' => true])
                ->expectsOutputToContain('admin@sdn2karangsari.sch.id')
                ->assertSuccessful()
                ->run();

            $admin = User::where('email', 'admin@sdn2karangsari.sch.id')->firstOrFail();
            $originalHash = $admin->password;

            $this->artisan('db:seed', ['--force' => true, '--no-interaction' => true])
                ->doesntExpectOutputToContain('admin@sdn2karangsari.sch.id')
                ->assertSuccessful()
                ->run();
        } finally {
            $this->restoreEnv($snapshot);
        }

        $expectedEmails = [
            'admin@sdn2karangsari.sch.id',
            'kepsek@sdn2karangsari.sch.id',
            'wali1@sdn2karangsari.sch.id',
            'wali2@sdn2karangsari.sch.id',
            'wali3@sdn2karangsari.sch.id',
            'wali4@sdn2karangsari.sch.id',
            'wali5@sdn2karangsari.sch.id',
            'wali6@sdn2karangsari.sch.id',
            'agama@sdn2karangsari.sch.id',
            'pjok@sdn2karangsari.sch.id',
        ];

        foreach ($expectedEmails as $email) {
            $user = User::where('email', $email)->first();

            $this->assertNotNull($user, "Expected seeded user {$email} to exist.");
            $this->assertFalse(Hash::check('password', $user->password), "Seeded user {$email} must not use default password in production.");
        }

        $this->assertSame($originalHash, $admin->fresh()->password);
        $this->assertSame(0, Siswa::count());
    }

    public function test_production_seed_uses_seed_default_password_when_valid(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $snapshot = $this->overrideEnv(['SEED_DEFAULT_PASSWORD' => 'CustomS3cure!Pass']);

        try {
            $this->artisan('db:seed', ['--force' => true, '--no-interaction' => true])
                ->doesntExpectOutputToContain('admin@sdn2karangsari.sch.id')
                ->assertSuccessful()
                ->run();
        } finally {
            $this->restoreEnv($snapshot);
        }

        $admin = User::where('email', 'admin@sdn2karangsari.sch.id')->firstOrFail();

        $this->assertTrue(Hash::check('CustomS3cure!Pass', $admin->password));
    }

    public function test_production_seed_ignores_seed_default_password_when_literal_password(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $snapshot = $this->overrideEnv(['SEED_DEFAULT_PASSWORD' => 'password']);

        try {
            $this->artisan('db:seed', ['--force' => true, '--no-interaction' => true])
                ->expectsOutputToContain('admin@sdn2karangsari.sch.id')
                ->assertSuccessful()
                ->run();
        } finally {
            $this->restoreEnv($snapshot);
        }

        $admin = User::where('email', 'admin@sdn2karangsari.sch.id')->firstOrFail();

        $this->assertFalse(Hash::check('password', $admin->password));
    }

    public function test_testing_seed_keeps_default_password_for_admin(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@sdn2karangsari.sch.id')->firstOrFail();

        $this->assertTrue(Hash::check('password', $admin->password));
    }

    public function test_demo_accounts_config_is_false_in_production_even_when_env_enables_it(): void
    {
        $snapshot = $this->overrideEnv([
            'APP_ENV' => 'production',
            'APP_DEMO_ACCOUNTS' => 'true',
        ]);

        try {
            $config = require config_path('app.php');
        } finally {
            $this->restoreEnv($snapshot);
        }

        $this->assertFalse($config['demo_accounts']);
    }

    /**
     * Override environment variables across getenv, $_ENV, and $_SERVER.
     *
     * @param  array<string, string|null>  $values
     * @return array<string, array{getenv: string|false, has_env: bool, env: mixed, has_server: bool, server: mixed}>
     */
    private function overrideEnv(array $values): array
    {
        $snapshot = [];

        foreach ($values as $key => $value) {
            $snapshot[$key] = [
                'getenv' => getenv($key),
                'has_env' => array_key_exists($key, $_ENV),
                'env' => $_ENV[$key] ?? null,
                'has_server' => array_key_exists($key, $_SERVER),
                'server' => $_SERVER[$key] ?? null,
            ];

            if ($value === null) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }

        return $snapshot;
    }

    /**
     * Restore environment variables captured by overrideEnv.
     *
     * @param  array<string, array{getenv: string|false, has_env: bool, env: mixed, has_server: bool, server: mixed}>  $snapshot
     */
    private function restoreEnv(array $snapshot): void
    {
        foreach ($snapshot as $key => $state) {
            if ($state['getenv'] === false) {
                putenv($key);
            } else {
                putenv("{$key}={$state['getenv']}");
            }

            if ($state['has_env']) {
                $_ENV[$key] = $state['env'];
            } else {
                unset($_ENV[$key]);
            }

            if ($state['has_server']) {
                $_SERVER[$key] = $state['server'];
            } else {
                unset($_SERVER[$key]);
            }
        }
    }
}
