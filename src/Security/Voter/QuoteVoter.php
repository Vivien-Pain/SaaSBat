<?php

namespace App\Security\Voter;

use App\Entity\Quote;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class QuoteVoter extends Voter
{
    public const VIEW = 'QUOTE_VIEW';
    public const EDIT = 'QUOTE_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT], true)
            && $subject instanceof Quote;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User || null === $user->getCompany()) {
            return false;
        }

        /** @var Quote $quote */
        $quote = $subject;

        return $quote->getProject()?->getClient()?->getCompany()?->getId() === $user->getCompany()->getId();
    }
}
