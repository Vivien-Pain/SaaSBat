<?php

namespace App\Security\Voter;

use App\Entity\Material;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class MaterialVoter extends Voter
{
    public const VIEW = 'MATERIAL_VIEW';
    public const EDIT = 'MATERIAL_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT], true)
            && $subject instanceof Material;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var Material $material */
        $material = $subject;

        return $material->getUser()?->getId() === $user->getId();
    }
}
