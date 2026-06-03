<?php

namespace App\Service;

use App\Entity\Login;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class LoginPasswordService
{
    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function hashPlainPassword(Login $login): void
    {
        if (!$login->getPlainPassword()) {
            return;
        }

        $login->setPassword($this->passwordHasher->hashPassword($login, $login->getPlainPassword()));
        $login->setPlainPassword(null);
    }
}
