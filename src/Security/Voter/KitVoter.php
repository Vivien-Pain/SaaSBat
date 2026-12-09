<?php

namespace App\Security\Voter;

use App\Entity\Kit;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class KitVoter extends Voter
{
    public const VIEW = 'KIT_VIEW';
    public const EDIT = 'KIT_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT], true)
            && $subject instanceof Kit;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var Kit $kit */
        $kit = $subject;

        return $kit->getUser()?->getId() === $user->getId();
    }
}
