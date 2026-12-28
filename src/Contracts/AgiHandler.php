<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Contracts;

use Fperdomo\PhpAgi\Agi;

interface AgiHandler
{
    /**
     * Handle the call.
     *
     * @param  array<int|string, mixed>  $parameters  The FastAGI query string values, or the arguments given to agi:run.
     */
    public function handle(Agi $agi, array $parameters): void;
}
