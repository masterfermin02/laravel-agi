<?php

declare(strict_types=1);

namespace Fperdomo\LaravelAgi\Commands;

use Fperdomo\LaravelAgi\AgiFactory;
use Fperdomo\LaravelAgi\AgiRouter;
use Fperdomo\PhpAgi\Agi;
use Illuminate\Console\Command;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;
use Symfony\Component\VarDumper\VarDumper;
use Throwable;

/**
 * Handles one call. STDOUT is the channel to Asterisk, so nothing here may
 * print to it: messages go to STDERR.
 */
final class RunCommand extends Command
{
    protected $signature = 'agi:run
        {script? : The AGI script to run; defaults to the one in the FastAGI URL}
        {arguments?* : Values passed to the handler}';

    protected $description = 'Handle one Asterisk AGI call over STDIN and STDOUT';

    public function handle(AgiFactory $factory, AgiRouter $router): int
    {
        // Asterisk would read an echo or dump() in a handler as a command.
        ob_start(static function (string $output): string {
            fwrite(STDERR, $output);

            return '';
        }, 1);

        // Laravel's dumper writes to STDOUT itself, past the buffer above.
        $cloner = new VarCloner;
        $dumper = new CliDumper('php://stderr');
        $previousDumper = VarDumper::setHandler(static fn (mixed $value) => $dumper->dump($cloner->cloneVar($value)));

        try {
            $agi = $factory->make();
            $this->laravel->instance(Agi::class, $agi);

            [$script, $parameters] = $this->resolveScript($agi);

            $router->dispatch($script, $agi, $parameters);

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);

            $this->getOutput()->getErrorStyle()->writeln(sprintf('AGI error: %s', $e->getMessage()));

            return self::FAILURE;
        } finally {
            VarDumper::setHandler($previousDumper);
            ob_end_clean();
        }
    }

    /**
     * @return array{string, array<int|string, mixed>}
     */
    private function resolveScript(Agi $agi): array
    {
        $script = $this->argument('script');

        if (is_string($script)) {
            return [$script, (array) $this->argument('arguments')];
        }

        // For agi://host/ivr/menu?lang=es, Asterisk sends "ivr/menu?lang=es".
        [$script, $query] = explode('?', $agi->request['agi_network_script'] ?? '', 2) + [1 => ''];
        parse_str($query, $parameters);

        return [$script, $parameters];
    }
}
