<?php

namespace Tests\Feature;

use App\Models\Recette;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    private array $originalEnvironment = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['ADMIN_EMAIL', 'ADMIN_PASSWORD'] as $key) {
            $this->originalEnvironment[$key] = [
                'env' => $_ENV[$key] ?? null,
                'server' => $_SERVER[$key] ?? null,
                'process' => getenv($key),
                'has_env' => array_key_exists($key, $_ENV),
                'has_server' => array_key_exists($key, $_SERVER),
            ];
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->originalEnvironment as $key => $original) {
            if ($original['has_env']) {
                $_ENV[$key] = $original['env'];
            } else {
                unset($_ENV[$key]);
            }

            if ($original['has_server']) {
                $_SERVER[$key] = $original['server'];
            } else {
                unset($_SERVER[$key]);
            }

            if ($original['process'] === false) {
                putenv($key);
            } else {
                putenv($key.'='.$original['process']);
            }
        }

        parent::tearDown();
    }

    public function test_it_skips_admin_creation_when_credentials_are_missing_or_empty(): void
    {
        $this->setEnvironmentVariable('ADMIN_EMAIL', null);
        $this->setEnvironmentVariable('ADMIN_PASSWORD', Str::random(40));

        $this->seed(AdminSeeder::class);
        $this->assertSame(0, User::query()->count());

        $this->setEnvironmentVariable('ADMIN_EMAIL', fake()->unique()->safeEmail());
        $this->setEnvironmentVariable('ADMIN_PASSWORD', '');

        $this->seed(AdminSeeder::class);
        $this->assertSame(0, User::query()->count());
    }

    public function test_it_creates_one_manager_without_demo_data_and_is_idempotent(): void
    {
        $email = fake()->unique()->safeEmail();
        $password = Str::random(40);

        $this->setEnvironmentVariable('ADMIN_EMAIL', $email);
        $this->setEnvironmentVariable('ADMIN_PASSWORD', $password);

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $user = User::query()->where('courriel', $email)->firstOrFail();

        $this->assertSame(User::ROLE_MANAGER, $user->role);
        $this->assertTrue(Hash::check($password, $user->motdepasse));
        $this->assertSame(1, User::query()->count());
        $this->assertSame(0, Recette::query()->count());
    }

    private function setEnvironmentVariable(string $key, ?string $value): void
    {
        if ($value === null) {
            unset($_ENV[$key], $_SERVER[$key]);
            putenv($key);

            return;
        }

        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv($key.'='.$value);
    }
}
