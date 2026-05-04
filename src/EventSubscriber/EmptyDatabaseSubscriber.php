<?php

namespace App\EventSubscriber;

use App\Repository\UserRepository;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;

class EmptyDatabaseSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private UserRepository $userRepository,
        private RouterInterface $router
    ) {}

    public function onKernelRequest(RequestEvent $event): void
    {
        // 1. Only run on the main request (ignore background image loads, etc.)
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $routeName = $request->attributes->get('_route');

        // 2. Ignore the setup route itself and Symfony's debug toolbar routes
        if (in_array($routeName, ['app_setup', '_wdt', '_profiler'])) {
            return;
        }

        try {
            // 3. If there are exactly 0 users in the database, redirect to setup
            if ($this->userRepository->count([]) === 0) {
                $url = $this->router->generate('app_setup');
                $event->setResponse(new RedirectResponse($url));
            }
        } catch (\Throwable $e) {
            // If the database tables haven't been created yet, just ignore and let Symfony load normally
            return;
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => 'onKernelRequest',
        ];
    }
}