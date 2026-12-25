<?php

namespace App\Support\Navigation;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;

/**
 * Turns the definition in config/navigation.php into the menu tree for one person and one request:
 *  1. expands providers and drops everything the actor is not allowed to see,
 *  2. finds the single most specific item matching the current URL,
 *  3. flags it `active` and its ancestors `open`, so parents expand automatically.
 */
class MenuBuilder
{
    /** Added to the score of an explicit `active` route pattern so it beats any URL-prefix match. */
    private const PATTERN_BONUS = 10000;

    private Request $request;

    private ?array $best = null;   // ['path' => int[], 'score' => int]

    public function build(string $portal, ?Authenticatable $actor, Request $request): array
    {
        $this->request = $request;
        $this->best = null;

        $items = $this->resolve(config("navigation.{$portal}", []), $actor);
        $items = $this->dropEmptyHeadings($items);

        $this->scan($items, []);

        if ($this->best) {
            $this->mark($items, $this->best['path']);
        }

        return $items;
    }

    /** Expand providers, apply permission/role rules, compute URLs. */
    private function resolve(array $items, ?Authenticatable $actor): array
    {
        $resolved = [];

        foreach ($items as $item) {
            if (isset($item['provider'])) {
                array_push($resolved, ...$this->resolve(($item['provider'])::items(), $actor));

                continue;
            }

            if (($item['feature'] ?? null) === 'audit_logs' && ! config('dms.audit_logs.enabled')) {
                continue;
            }

            if (! $this->allowed($item, $actor)) {
                continue;
            }

            if (isset($item['heading'])) {
                $resolved[] = ['heading' => $item['heading']];

                continue;
            }

            $children = $this->resolve($item['children'] ?? [], $actor);
            $url = isset($item['route']) ? route($item['route'], $item['params'] ?? []) : ($item['url'] ?? null);

            // A parent whose children were all filtered out (and that links nowhere itself) is hidden.
            if ($url === null && $children === [] && isset($item['children'])) {
                continue;
            }

            $resolved[] = [
                'label'    => $item['label'],
                'icon'     => $item['icon'] ?? null,
                'image'    => $item['image'] ?? null,
                'url'      => $url,
                'patterns' => $item['active'] ?? [],
                'children' => $children,
                'active'   => false,
                'open'     => false,
            ];
        }

        return $resolved;
    }

    private function allowed(array $item, ?Authenticatable $actor): bool
    {
        $permissions = (array) ($item['can'] ?? []);
        $roles = (array) ($item['role'] ?? []);

        if ($permissions === [] && $roles === []) {
            return true;
        }

        if (! $actor || ! method_exists($actor, 'hasAnyRole')) {
            return false;   // permission/role rules only apply to HR users
        }

        foreach ($permissions as $permission) {
            if ($actor->can($permission)) {
                return true;
            }
        }

        return $roles !== [] && $actor->hasAnyRole($roles);
    }

    /** A heading is only shown if at least one real item follows it before the next heading. */
    private function dropEmptyHeadings(array $items): array
    {
        $result = [];

        foreach ($items as $i => $item) {
            if (isset($item['heading'])) {
                $next = $items[$i + 1] ?? null;
                if ($next === null || isset($next['heading'])) {
                    continue;
                }
            }
            $result[] = $item;
        }

        return $result;
    }

    /** Walk the tree and remember the best-scoring item for the current request. */
    private function scan(array $items, array $path): void
    {
        $current = '/' . trim($this->request->path(), '/');

        foreach ($items as $index => $item) {
            if (isset($item['heading'])) {
                continue;
            }

            $score = $this->score($item, $current);
            if ($score > 0 && (! $this->best || $score > $this->best['score'])) {
                $this->best = ['path' => [...$path, $index], 'score' => $score];
            }

            $this->scan($item['children'], [...$path, $index]);
        }
    }

    private function score(array $item, string $current): int
    {
        $score = 0;

        if ($item['patterns'] && $this->request->routeIs(...$item['patterns'])) {
            $score = self::PATTERN_BONUS;
        }

        if ($item['url']) {
            $path = '/' . trim((string) parse_url($item['url'], PHP_URL_PATH), '/');

            if ($path !== '/' && ($current === $path || str_starts_with($current, $path . '/'))) {
                $score = max($score, strlen($path));
            }
        }

        return $score;
    }

    private function mark(array &$items, array $path): void
    {
        $index = array_shift($path);

        if ($path === []) {
            $items[$index]['active'] = true;

            return;
        }

        $items[$index]['open'] = true;
        $this->mark($items[$index]['children'], $path);
    }
}
