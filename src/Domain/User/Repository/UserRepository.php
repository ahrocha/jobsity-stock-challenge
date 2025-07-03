<?php

namespace App\Domain\User\Repository;

use App\Model\User;
use App\Domain\User\Exception\UserNotFoundException;

final class UserRepository
{
    /**
     * Checks if a user exists by their email.
     *
     * @param string $email
     * @return bool True if the user exists, false otherwise.
     */
    public function existsByEmail(string $email): bool
    {
        return User::where('email', $email)->exists();
    }

    /**
     * Creates a new user in the database.
     *
     * @param array $userData User data to be saved, typically including 'email' and 'password'.
     * @return User The created User instance.
     */

    public function createUser(array $userData): User
    {
        return User::create($userData);
    }

    /**
     * Finds a user by their ID.
     *
     * @param int $userId The ID of the user to find.
     * @return User|null The User instance if found, null otherwise.
     */
    public function findUserById(int $userId): ?User
    {
        return User::find($userId);
    }

    /**
     * Finds a user by their email address.
     *
     * @param string $email
     * @return object|null The user object if found, null otherwise.
     */
    public function findUserByEmail(string $email): ?object
    {
        return User::where('email', $email)->first();
    }
}