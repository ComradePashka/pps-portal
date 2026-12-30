<?php

namespace Tests\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Mindtwo\LaravelIdentity\Contracts\SessionIdResolver;
use RuntimeException;
use Tests\TestCase;

/**
 * Keeps cookies per host, as a real browser does with independent domains.
 */
class Browser
{
    /** @var array<string, array<string, string>> */
    public array $cookies = [];

    public string $url = '';

    public function __construct(private readonly TestCase $test) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function request(string $method, string $url, array $data = []): TestResponse
    {
        app('session')->forgetDrivers();
        app()->forgetInstance('session.store');
        app()->forgetInstance('redirect');
        app()->forgetInstance(SessionIdResolver::class);
        Auth::forgetGuards();

        // Controllers are cached on their route and would keep the last guard.
        foreach (Route::getRoutes() as $route) {
            $route->flushController();
        }

        $host = parse_url($url, PHP_URL_HOST);
        $response = $this->test->call($method, $url, $data, $this->cookies[$host] ?? []);
        $this->url = $url;

        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->isCleared()) {
                unset($this->cookies[$host][$cookie->getName()]);
            } else {
                $this->cookies[$host][$cookie->getName()] = (string) $cookie->getValue();
            }
        }

        return $response;
    }

    public function get(string $url): TestResponse
    {
        return $this->request('GET', $url);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function post(string $url, array $data = []): TestResponse
    {
        return $this->request('POST', $url, $data);
    }

    /**
     * Follow redirects, across hosts, until a page is shown.
     */
    public function follow(TestResponse $response): TestResponse
    {
        for ($i = 0; $i < 10; $i++) {
            if (! $response->isRedirection()) {
                return $response;
            }

            $response = $this->get((string) $response->headers->get('Location'));
        }

        throw new RuntimeException('Too many redirects.');
    }

    /**
     * The name shown for the signed-in user, or null for a guest.
     */
    public function userOn(string $home): ?string
    {
        $page = $this->get($home)->assertOk()->viewData('page');

        return $page['props']['user']['name'] ?? null;
    }
}
