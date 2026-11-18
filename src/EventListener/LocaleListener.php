<?php

namespace App\EventListener;

use App\Entity\User;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\LocaleAwareInterface;

final class LocaleListener
{
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 5)]
    public function onKernelRequest(RequestEvent $event, Security $security, LocaleAwareInterface $translator): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $security->getUser();
        if (!$user instanceof User) {
            return;
        }

        $locale = in_array($user->getLocale(), ['fr', 'en', 'es'], true) ? $user->getLocale() : 'fr';
        $event->getRequest()->setLocale($locale);
        $translator->setLocale($locale);
    }
}
