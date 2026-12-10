<?php

namespace App\Scrapers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Polite HTTP client used by every scraper:
 *  - sends an honest User-Agent,
 *  - waits between requests,
 *  - checks robots.txt before fetching,
 *  - retries temporary failures, and stops when the site refuses access.
 */
class HttpFetcher
{
    /** @var array<string, RobotsTxt> */
    private array $robots = [];

    private float $lastRequestAt = 0;

    public function get(string $url, array $query = []): Response
    {
        $fullUrl = $query ? $url.(str_contains($url, '?') ? '&' : '?').http_build_query($query) : $url;

        if (config('scraper.respect_robots_txt') && ! $this->allowedByRobots($fullUrl)) {
            throw new ScraperException("robots.txt does not allow fetching {$fullUrl}");
        }

        $attempts = 1 + max(0, (int) config('scraper.retries'));
        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            $this->throttle();
            try {
                $response = $this->client()->get($fullUrl);
            } catch (ConnectionException $e) {
                if ($attempt === $attempts) {
                    throw new ScraperException("Could not connect to {$fullUrl}: {$e->getMessage()}", 0, $e);
                }
                $this->backoff($attempt);

                continue;
            }

            if ($response->successful()) {
                return $response;
            }
            if (in_array($response->status(), [401, 403], true)) {
                throw new ScraperException("The site refused access (HTTP {$response->status()}) for {$fullUrl}. Try again later.");
            }
            if ($response->status() === 404) {
                throw new ScraperException("Page not found (HTTP 404): {$fullUrl}");
            }
            if ($attempt < $attempts && ($response->status() === 429 || $response->serverError())) {
                $retryAfter = (int) $response->header('Retry-After');
                $this->backoff($attempt, $retryAfter);

                continue;
            }

            throw new ScraperException("HTTP {$response->status()} for {$fullUrl}");
        }

        throw new ScraperException("Giving up on {$fullUrl}");
    }

    private function client()
    {
        return Http::withUserAgent(config('scraper.user_agent'))
            ->timeout((int) config('scraper.timeout'))
            ->accept('application/json, text/html;q=0.9, */*;q=0.8');
    }

    private function allowedByRobots(string $url): bool
    {
        $parts = parse_url($url);
        $origin = $parts['scheme'].'://'.$parts['host'];
        $path = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');

        if (! isset($this->robots[$origin])) {
            $content = '';
            try {
                $this->throttle();
                $response = $this->client()->get($origin.'/robots.txt');
                if ($response->successful()) {
                    $content = $response->body();
                }
            } catch (ConnectionException) {
                // No robots.txt reachable: treat as "everything allowed", like browsers and crawlers do.
            }
            $this->robots[$origin] = new RobotsTxt($content, config('scraper.user_agent'));
        }

        return $this->robots[$origin]->isAllowed($path);
    }

    private function throttle(): void
    {
        $delay = max(0, (int) config('scraper.delay_ms')) / 1000;
        $wait = $this->lastRequestAt + $delay - microtime(true);
        if ($wait > 0) {
            usleep((int) ($wait * 1_000_000));
        }
        $this->lastRequestAt = microtime(true);
    }

    private function backoff(int $attempt, int $retryAfterSeconds = 0): void
    {
        $seconds = $retryAfterSeconds > 0 ? min($retryAfterSeconds, 60) : 2 ** $attempt;
        if (config('scraper.delay_ms') > 0) {
            sleep($seconds);
        }
    }
}
