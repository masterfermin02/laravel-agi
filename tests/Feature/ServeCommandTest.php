<?php

declare(strict_types=1);

/**
 * Open a call to the server and send its headers, as Asterisk does.
 *
 * @return resource
 */
function call(int $port, string $script)
{
    $call = stream_socket_client('tcp://127.0.0.1:'.$port, timeout: 5);
    stream_set_timeout($call, 10);
    fwrite($call, "agi_network: yes\nagi_network_script: {$script}\nagi_callerid: 100\n\n");

    return $call;
}

beforeEach(function (): void {
    $this->server = startFixture('artisan', ['agi:serve', '--port=0', '--max-connections=2']);
});

afterEach(function (): void {
    if (proc_get_status($this->server['process'])['running']) {
        proc_terminate($this->server['process'], SIGKILL);
    }
});

it('serves calls at the same time and hangs up when each one ends', function (): void {
    $first = call($this->server['port'], 'caller?call=1');
    $second = call($this->server['port'], 'caller?call=2');

    // The second call ends while the first one is still waiting for a reply.
    foreach ([$second, $first] as $call) {
        expect(fgets($call))->toBe("SET VARIABLE APP \"Fixture\"\n");
        fwrite($call, "200 result=1\n");
        expect(fgets($call))->toBe("SET VARIABLE CALLER \"100\"\n");
        fwrite($call, "200 result=1\n");
        expect(fgets($call))->toStartWith('SET VARIABLE PARAMS');
        fwrite($call, "200 result=1\n");
        expect(fgets($call))->toBeFalse()->and(feof($call))->toBeTrue();
    }
});

it('refuses calls over the limit', function (): void {
    $active = [call($this->server['port'], 'caller'), call($this->server['port'], 'caller')];
    array_map(fgets(...), $active);

    $refused = @call($this->server['port'], 'caller');

    expect(@fgets($refused))->toBeFalse()
        ->and(stream_get_meta_data($refused)['timed_out'])->toBeFalse();
});

it('finishes active calls and frees the port when it is stopped', function (): void {
    $call = call($this->server['port'], 'noisy');
    expect(fgets($call))->toBe("ANSWER\n");

    proc_terminate($this->server['process'], SIGTERM);
    usleep(1_500_000);

    expect(proc_get_status($this->server['process'])['running'])->toBeTrue()
        ->and(@stream_socket_client('tcp://127.0.0.1:'.$this->server['port'], timeout: 1))->toBeFalse();

    fwrite($call, "200 result=0\n");

    expect(waitForExit($this->server))->toBe(0);
});

it('ends active calls when it is stopped twice', function (): void {
    $call = call($this->server['port'], 'noisy');
    fgets($call);

    proc_terminate($this->server['process'], SIGTERM);
    usleep(1_500_000);
    proc_terminate($this->server['process'], SIGTERM);

    expect(waitForExit($this->server))->toBe(0)
        ->and(fgets($call))->toBeFalse();
});
