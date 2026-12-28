# Laravel AGI

Build Asterisk telephony applications in Laravel. This package wraps [fperdomo/php-agi](https://github.com/masterfermin02/php-agi) and adds:

- **AGI handlers**: classes or closures, resolved from the container and mapped in `routes/agi.php`.
- **A FastAGI server**: `php artisan agi:serve`.
- **An AMI client**: the `Ami` facade sends actions, and `php artisan ami:listen` turns Asterisk events into Laravel events.
- **A fake for tests**: `FakeAgi` runs your handlers without Asterisk.

## Requirements

- PHP 8.4 or higher with `ext-sockets`, plus `ext-pcntl` for graceful shutdowns
- Laravel 12 or 13

## Installation

```bash
composer require fperdomo/laravel-agi
php artisan vendor:publish --tag=agi-routes
php artisan vendor:publish --tag=agi-config   # optional
```

## Handling calls

Create a handler:

```bash
php artisan make:agi-handler SupportMenu
```

```php
namespace App\Agi;

use App\Models\Customer;
use Fperdomo\LaravelAgi\Contracts\AgiHandler;
use Fperdomo\PhpAgi\Agi;

class SupportMenu implements AgiHandler
{
    public function handle(Agi $agi, array $parameters): void
    {
        $customer = Customer::firstWhere('phone', $agi->request['agi_callerid']);

        $agi->answer();
        $agi->setVariable('CUSTOMER_ID', $customer?->id ?? '');

        $choice = $agi->getData('support-menu', 5000, 1)['result'];
        $agi->setVariable('QUEUE', $choice === '1' ? 'sales' : 'support');
    }
}
```

Give it a script name in `routes/agi.php`:

```php
use App\Agi\SupportMenu;
use Fperdomo\LaravelAgi\Facades\AgiRoute;

AgiRoute::script('support', SupportMenu::class);
```

Asterisk can then run it in either of two ways.

### FastAGI

Start the server:

```bash
php artisan agi:serve
```

Then call it from `extensions.conf`. Query string values arrive in `$parameters`:

```ini
exten => 100,1,Set(AGISIGHUP=no)
 same => n,AGI(agi://127.0.0.1:4573/support?lang=es)
 same => n,Queue(${QUEUE})
```

`AGISIGHUP=no` matters when a handler keeps working after the caller hangs up. Without it, Asterisk writes `HANGUP` into the connection, php-agi reads that as the reply to the current command, and every later reply is off by one.

Each call runs in its own PHP process, so a call that waits or fails does not affect the others. It also means that each call boots Laravel first. Calls over `FASTAGI_MAX_CONNECTIONS` (50 by default) are refused, and the dialplan continues.

FastAGI has no authentication. The server listens on `127.0.0.1` by default; if Asterisk is on another machine, bind to a private address and restrict the port with a firewall.

### AGI

When Laravel and Asterisk share a machine, Asterisk can run Artisan directly. Extra arguments arrive in `$parameters`:

```ini
exten => 100,1,AGI(/var/www/app/artisan,agi:run,support,es)
```

`artisan` must be executable, and the user that Asterisk runs as needs write access to `storage`.

### Errors and output

An exception in a handler is reported to your Laravel log and ends the script. Asterisk then continues with the next dialplan step, and with FastAGI it still sets `AGISTATUS` to `SUCCESS`, so set a channel variable when the dialplan needs to know that a handler finished.

`echo` and `dump()` are safe in handlers: their output goes to STDERR, not to Asterisk.

## Asterisk Manager Interface (AMI)

Set the credentials of a `manager.conf` user:

```dotenv
AMI_HOST=127.0.0.1
AMI_PORT=5038
AMI_USER=laravel
AMI_SECRET=secret
```

### Sending actions

```php
use Fperdomo\LaravelAgi\Facades\Ami;

Ami::send('Originate', [
    'Channel' => 'PJSIP/100',
    'Context' => 'default',
    'Exten' => '200',
    'Priority' => 1,
    'Variable' => ['ORDER_ID=42', 'LANG=es'],
    'Async' => 'true',
]);
```

The methods of php-agi's `AgiAsteriskManager` work too, such as `Ami::Ping()`, `Ami::Command('core show channels')` and `Ami::Hangup($channel)`.

The client connects on first use and reconnects when the connection was lost. It throws an `AmiException` when Asterisk cannot be reached, rejects the login or does not reply. It also refuses values that contain line breaks, because they could add fields to an action.

### Receiving events

```bash
php artisan ami:listen
```

```php
use Fperdomo\LaravelAgi\Events\AmiEventReceived;
use Illuminate\Support\Facades\Event;

Event::listen(function (AmiEventReceived $event) {
    if ($event->name === 'Hangup') {
        logger('Call ended', ['channel' => $event->payload['Channel']]);
    }
});
```

Listeners run one at a time inside the command, so queue any slow work. The command exits with an error when it loses Asterisk, so run it under a process manager that restarts it.

## Running in production

Example Supervisor configuration:

```ini
[program:agi-serve]
command=php /var/www/app/artisan agi:serve
user=www-data
autorestart=true
stopwaitsecs=3600

[program:ami-listen]
command=php /var/www/app/artisan ami:listen
user=www-data
autorestart=true
```

On `SIGTERM`, `agi:serve` stops accepting calls and waits for the active ones to end. Set `stopwaitsecs` to longer than your longest call. New calls use new code as soon as you deploy it, because each one starts a new process.

## Testing your handlers

```php
use App\Agi\SupportMenu;
use Fperdomo\LaravelAgi\Testing\FakeAgi;

it('sends callers who press 1 to sales', function () {
    $agi = (new FakeAgi(['agi_callerid' => '8095550100']))
        ->reply('GET DATA support-menu', result: 1);

    app(SupportMenu::class)->handle($agi, []);

    $agi->assertSent('ANSWER')
        ->assertSent('SET VARIABLE QUEUE "sales"');
});
```

## Contributing

```bash
composer install
composer test   # Pint, PHPStan and Pest
```

## License

MIT. See [LICENSE.md](LICENSE.md).
