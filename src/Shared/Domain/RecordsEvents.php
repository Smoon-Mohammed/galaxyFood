<?php

namespace App\Shared\Domain;

/**
 * Un agrégat note les faits qui viennent de lui arriver (les post-its orange de l'atelier 2).
 * Le cas d'usage les publie une fois l'agrégat enregistré, et les autres contextes y réagissent.
 */
trait RecordsEvents
{
    /** @var list<object> */
    private array $recordedEvents = [];

    private function record(object $event): void
    {
        $this->recordedEvents[] = $event;
    }

    /** @return list<object> */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }
}
