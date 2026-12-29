<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;

uses()->group('audit', 'review-1');

it('never auto-merges an update to a GitHub Action', function () {
    $workflow = Yaml::parseFile(__DIR__ . '/../../.github/workflows/dependabot-auto-merge.yml');

    $mergeSteps = collect($workflow['jobs'])
        ->flatMap(fn (array $job): array => $job['steps'])
        ->filter(fn (array $step): bool => str_contains($step['run'] ?? '', 'gh pr merge'));

    expect($mergeSteps)->not->toBeEmpty()
        ->and($mergeSteps->every(fn (array $step): bool => str_contains($step['if'] ?? '', "package-ecosystem != 'github_actions'")))->toBeTrue();
});
