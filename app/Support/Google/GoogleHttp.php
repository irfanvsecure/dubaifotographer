<?php

namespace App\Support\Google;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;

/** The HTTP client every Google call goes through. Tests bind one with a fake handler. */
class GoogleHttp
{
    public function __construct(private ?HandlerStack $handler = null) {}

    /** $httpErrors: google/auth and gax expect exceptions, google/apiclient reads the status itself */
    public function client(bool $httpErrors = true): Client
    {
        return new Client(array_filter(['handler' => $this->handler]) + [
            'http_errors' => $httpErrors,
            'connect_timeout' => 10,
            'timeout' => 30,
        ]);
    }
}
