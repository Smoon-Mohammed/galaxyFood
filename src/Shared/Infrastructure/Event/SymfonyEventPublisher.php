<?php

namespace App\Shared\Infrastructure\Event;

use App\Shared\Application\EventPublisher;
use Psr\EventDispatcher\EventDispatcherInterface;

/** Adaptateur : les réactions sont immédiates, dans la même transaction que le fait qui les provoque. */
final class SymfonyEventPublisher implements EventPublisher
{
    public function __construct(private readonly EventDispatcherInterface $dispatcher)
    {
    }

    public function publish(array $events): void
    {
        foreach ($events as $event) {
            $this->dispatcher->dispatch($event);
        }
    }
}
