<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Symfony\Component\Yaml\Yaml;

uses()->group('audit', 'review-1');

function workflows(): Collection
{
    return collect(glob(__DIR__ . '/../../.github/workflows/*.yml'))
        ->mapWithKeys(fn (string $path): array => [basename($path) => Yaml::parseFile($path)]);
}

function workflowTriggers(array $workflow): array
{
    $on = $workflow['on'] ?? $workflow[true] ?? [];

    return match (true) {
        is_string($on) => [$on],
        array_is_list($on) => $on,
        default => array_keys($on),
    };
}

function workflowSteps(array $workflow): Collection
{
    return collect($workflow['jobs'] ?? [])->flatMap(fn (array $job): array => $job['steps'] ?? []);
}

it('runs no workflow on pull_request_target, where a pull request meets a write token', function () {
    $privileged = workflows()
        ->filter(fn (array $workflow): bool => in_array('pull_request_target', workflowTriggers($workflow), true))
        ->keys()
        ->all();

    expect($privileged)->toBe([]);
});

it('lets no workflow merge a pull request by itself', function () {
    $merging = workflows()
        ->filter(fn (array $workflow): bool => workflowSteps($workflow)->contains(
            fn (array $step): bool => str_contains($step['run'] ?? '', 'gh pr merge') || str_contains($step['uses'] ?? '', 'automerge')
        ))
        ->keys()
        ->all();

    expect($merging)->toBe([]);
});

it('pins every action to a commit', function () {
    $unpinned = workflows()
        ->flatMap(fn (array $workflow): Collection => workflowSteps($workflow)->pluck('uses')->filter())
        ->reject(fn (string $uses): bool => preg_match('/@[0-9a-f]{40}$/', $uses) === 1)
        ->values()
        ->all();

    expect($unpinned)->toBe([]);
});
