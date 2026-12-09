<?php

namespace App\EventListener;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\LocaleAwareInterface;

final class LocaleListener
{
    public function __construct(
        private readonly Security $security,
        private readonly LocaleAwareInterface $translator,
    ) {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 5)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return;
        }

        $locale = in_array($user->getLocale(), ['fr', 'en', 'es'], true) ? $user->getLocale() : 'fr';
        $event->getRequest()->setLocale($locale);
        $this->translator->setLocale($locale);
    }
}
