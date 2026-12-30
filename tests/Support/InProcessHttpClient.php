<?php

namespace Tests\Support;

use App\Support\Site;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Sends the Brand's back-channel requests to the issuer inside the same test
 * application, so tests cover the real token endpoint.
 */
class InProcessHttpClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    /** @var (callable(RequestInterface, ResponseInterface): ResponseInterface)|null */
    public $tamper = null;

    public function __construct(private readonly Application $app) {}

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $outer = $this->app->make('request');
        $site = $this->app->make(Site::class);
        $body = (string) $request->getBody();
        parse_str($body, $parameters);

        $server = [];
        foreach ($request->getHeaders() as $name => $values) {
            $key = strtoupper(str_replace('-', '_', $name));
            $server[in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true) ? $key : "HTTP_{$key}"] = implode(', ', $values);
        }

        if (preg_match('/^Basic (.+)$/', $request->getHeaderLine('Authorization'), $match) === 1) {
            [$server['PHP_AUTH_USER'], $server['PHP_AUTH_PW']] = explode(':', base64_decode($match[1]), 2);
        }

        $inner = Request::create((string) $request->getUri(), $request->getMethod(), $parameters, [], [], $server, $body);
        $result = $this->app->make(Kernel::class)->handle($inner);

        $this->app->instance('request', $outer);
        $this->app->instance(Site::class, $site);
        Facade::clearResolvedInstance('request');

        $response = new Response($result->getStatusCode(), $result->headers->all(), (string) $result->getContent());

        return $this->tamper === null ? $response : ($this->tamper)($request, $response);
    }
}
