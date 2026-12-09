<?php

namespace App\Controller\Trait;

use App\Entity\User;

trait UserContextTrait
{
    private function currentUserWithCompany(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User || null === $user->getCompany()) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function currentArtisan(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
