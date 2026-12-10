<?php

namespace App\Scrapers;

/**
 * Minimal robots.txt parser: supports User-agent groups, Allow / Disallow,
 * "*" wildcards and "$" anchors, and the longest-match rule.
 */
class RobotsTxt
{
    /** @var array<int, array{allow: bool, pattern: string}> */
    private array $rules = [];

    public function __construct(string $content, string $userAgent)
    {
        $agentToken = strtolower(strtok($userAgent, '/ ') ?: $userAgent);
        $groups = [];          // agent => rules
        $currentAgents = [];
        $lastWasAgent = false;

        foreach (preg_split('/\R/', $content) as $line) {
            $line = trim(preg_replace('/#.*/', '', $line));
            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }
            [$field, $value] = array_map('trim', explode(':', $line, 2));
            $field = strtolower($field);

            if ($field === 'user-agent') {
                if (! $lastWasAgent) {
                    $currentAgents = [];
                }
                $currentAgents[] = strtolower($value);
                $lastWasAgent = true;

                continue;
            }
            $lastWasAgent = false;

            if (in_array($field, ['allow', 'disallow'], true)) {
                foreach ($currentAgents as $agent) {
                    if ($value === '' && $field === 'disallow') {
                        $groups[$agent] ??= [];

                        continue; // "Disallow:" with no path allows everything
                    }
                    $groups[$agent][] = ['allow' => $field === 'allow', 'pattern' => $value];
                }
            }
        }

        $this->rules = $groups[$agentToken] ?? $groups['*'] ?? [];
    }

    public function isAllowed(string $pathWithQuery): bool
    {
        $best = null;
        $bestLength = -1;
        foreach ($this->rules as $rule) {
            if ($this->matches($rule['pattern'], $pathWithQuery)) {
                $length = strlen($rule['pattern']);
                if ($length > $bestLength || ($length === $bestLength && $rule['allow'])) {
                    $best = $rule;
                    $bestLength = $length;
                }
            }
        }

        return $best === null || $best['allow'];
    }

    private function matches(string $pattern, string $path): bool
    {
        $anchored = str_ends_with($pattern, '$');
        $pattern = rtrim($pattern, '$');
        $regex = '#^'.str_replace('\*', '.*', preg_quote($pattern, '#')).($anchored ? '$' : '').'#';

        return (bool) preg_match($regex, $path);
    }
}
