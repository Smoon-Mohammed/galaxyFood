<?php

namespace App\Shared\Application;

/** Port : annoncer des faits du métier aux contextes que cela intéresse. */
interface EventPublisher
{
    /** @param list<object> $events */
    public function publish(array $events): void;
}
