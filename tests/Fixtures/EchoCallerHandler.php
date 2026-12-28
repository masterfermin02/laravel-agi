<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Tests\Fixtures;

use Fperdomo\LaravelAgi\Contracts\AgiHandler;
use Fperdomo\PhpAgi\Agi;
use Illuminate\Contracts\Config\Repository;

final readonly class EchoCallerHandler implements AgiHandler
{
    public function __construct(private Repository $config) {}

    public function handle(Agi $agi, array $parameters): void
    {
        $agi->setVariable('APP', $this->config->get('app.name'));
        $agi->setVariable('CALLER', $agi->request['agi_callerid'] ?? '');
        $agi->setVariable('PARAMS', json_encode($parameters));
    }
}
