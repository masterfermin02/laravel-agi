<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Commands;

use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'make:agi-handler', description: 'Create a new AGI handler class')]
final class MakeAgiHandlerCommand extends GeneratorCommand
{
    protected $name = 'make:agi-handler';

    protected $description = 'Create a new AGI handler class';

    protected $type = 'AGI handler';

    protected function getStub(): string
    {
        return __DIR__.'/../../stubs/agi-handler.stub';
    }

    /**
     * @param  string  $rootNamespace
     */
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Agi';
    }
}
