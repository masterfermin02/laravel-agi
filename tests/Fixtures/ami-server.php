<?php

declare(strict_types=1);

// A small stand-in for Asterisk's manager interface. It accepts the secret
// "secret", and echoes the fields of each action back in the response.
//
// Extra actions: "Drop" replies and then closes the connection; "Silent"
// never replies.

$server = stream_socket_server('tcp://127.0.0.1:0');
echo 'Listening on '.stream_socket_get_name($server, false)."\n";

$send = static function ($client, array $fields): void {
    $lines = array_map(static fn (string $key, string $value): string => "{$key}: {$value}\r\n", array_keys($fields), $fields);
    fwrite($client, implode('', $lines)."\r\n");
};

for ($number = 1; $client = @stream_socket_accept($server, 30); $number++) {
    fwrite($client, "Asterisk Call Manager/9.0.0\r\n");

    $fields = [];

    while (($line = fgets($client)) !== false) {
        $line = rtrim($line, "\r\n");

        if ($line !== '') {
            [$key, $value] = explode(': ', $line, 2) + [1 => ''];
            $fields[$key] = isset($fields[$key]) ? $fields[$key].'|'.$value : $value;

            continue;
        }

        $action = strtolower($fields['Action']);
        $reply = ['Response' => 'Success', 'ActionID' => $fields['ActionID']];

        if ($action === 'login' && $fields['Secret'] !== 'secret') {
            $send($client, ['Response' => 'Error', 'ActionID' => $fields['ActionID'], 'Message' => 'Authentication failed']);
            break;
        }

        if ($action !== 'silent') {
            unset($fields['ActionID']);
            $send($client, $reply + ['Connection' => (string) $number, 'Received' => json_encode($fields), 'Message' => 'Done']);
        }

        if ($action === 'login') {
            $send($client, ['Event' => 'FullyBooted', 'Status' => 'Fully Booted']);
            $send($client, ['Event' => 'Hangup', 'Channel' => 'PJSIP/100-00000001', 'Cause' => '16']);
        }

        $fields = [];

        if (in_array($action, ['drop', 'logoff'], true)) {
            break;
        }
    }

    fclose($client);
}
