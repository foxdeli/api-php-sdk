<?php

namespace Foxdeli\ApiPhpSdk\Endpoint;

abstract class AEndpoint implements IEndpoint
{
    abstract public function getUrl(): string ;

    abstract public function getHeaders(): array;

    abstract public function getBody(): string;

    public function getMethod(): string
    {
        return 'post';
    }

    /**
     * Encodes a request body, so that quotes, backslashes or control
     * characters in a value (a password, a token) cannot break the JSON.
     *
     * @param array<string, mixed> $data
     *
     * @throws \InvalidArgumentException when a value is not valid UTF-8
     */
    protected function encodeJson(array $data): string
    {
        $json = json_encode($data);
        if ($json === false) {
            throw new \InvalidArgumentException('Request body cannot be encoded as JSON: ' . json_last_error_msg());
        }
        return $json;
    }
}
