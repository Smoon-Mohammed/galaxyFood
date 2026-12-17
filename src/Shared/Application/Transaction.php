<?php

namespace App\Shared\Application;

/** Port : plusieurs enregistrements réussissent ensemble, ou aucun. */
interface Transaction
{
    /**
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     */
    public function run(callable $operation): mixed;
}
