<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
<<<<<<< HEAD
<<<<<<< HEAD
=======
     * Kolom mengikuti ERD v1.8 §2 (docs/ERD.md).
     *
     * TODO(ERD): daftar nilai `account_type` belum tertulis lengkap. Yang
     * terkonfirmasi hanya 'coordinator' (CHECK `validator_account_type` di
     * similarity_checks, Route API v3 §A3). Samakan dengan CHECK di migrasi
     * `users` begitu daftar nilainya ditetapkan.
     *
>>>>>>> refs/rewritten/main
=======
>>>>>>> refs/rewritten/main-2
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
<<<<<<< HEAD
<<<<<<< HEAD
            'name' => fake()->name(),
            'username' => Str::lower(fake()->unique()->userName()),
=======
            'username' => Str::lower(fake()->unique()->userName()),
            'name' => fake()->name(),
            'account_type' => 'student',
>>>>>>> refs/rewritten/main
=======
            'name' => fake()->name(),
            'username' => Str::lower(fake()->unique()->userName()),
>>>>>>> refs/rewritten/main-2
            'password' => static::$password ??= Hash::make('password'),
            'study_program_id' => null,
            'class' => null,
            'is_active' => true,
            'must_change_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

<<<<<<< HEAD
<<<<<<< HEAD
=======
    public function lecturer(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => 'lecturer',
            'class' => null,
        ]);
    }

    public function coordinator(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => 'coordinator',
            'class' => null,
        ]);
    }

    public function baaf(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_type' => 'baaf',
            'study_program_id' => null,
            'class' => null,
        ]);
    }

>>>>>>> refs/rewritten/main
=======
>>>>>>> refs/rewritten/main-2
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn (array $attributes) => [
            'must_change_password' => true,
        ]);
    }
}
