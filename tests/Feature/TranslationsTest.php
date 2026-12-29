<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

uses()->group('audit', 'audit-11');

function shieldTranslationKeys(string $locale): array
{
    return array_keys(Arr::dot(require __DIR__ . "/../../resources/lang/{$locale}/filament-shield.php"));
}

function shieldLocales(): array
{
    return array_map('basename', glob(__DIR__ . '/../../resources/lang/*', GLOB_ONLYDIR));
}

it('ships English with every label the package asks for', function () {
    $used = collect(File::allFiles(__DIR__ . '/../../src'))
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all("/filament-shield::filament-shield\.([a-z0-9_.]+[a-z0-9_])'/i", $file->getContents(), $matches);

            return $matches[1];
        })
        ->unique()
        ->values();

    expect($used)->not->toBeEmpty()
        ->and($used->diff(shieldTranslationKeys('en'))->values()->all())->toBe([]);
});

it('defines no label English does not have', function (string $locale) {
    expect(array_values(array_diff(shieldTranslationKeys($locale), shieldTranslationKeys('en'))))->toBe([]);
})->with(shieldLocales());

it('shows a label for every key in every locale, falling back to English', function (string $locale) {
    $english = Arr::dot(require __DIR__ . '/../../resources/lang/en/filament-shield.php');
    $own = Arr::dot(require __DIR__ . "/../../resources/lang/{$locale}/filament-shield.php");

    app()->setLocale($locale);

    foreach ($english as $key => $label) {
        expect(__("filament-shield::filament-shield.{$key}"))->toBe($own[$key] ?? $label);
    }
})->with(shieldLocales());

it('falls back to the English team labels where a locale lacks them', function () {
    app()->setLocale('fr');

    expect(shieldTranslationKeys('fr'))->not->toContain('column.team')
        ->and(__('filament-shield::filament-shield.column.team'))->toBe('Team')
        ->and(__('filament-shield::filament-shield.column.team.global'))->toBe('Global')
        ->and(__('filament-shield::filament-shield.field.team.placeholder'))->toBe('Select a team ...');
});
