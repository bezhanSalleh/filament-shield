<?php

declare(strict_types=1);

use BezhanSalleh\FilamentShield\Commands\InstallCommand;
use BezhanSalleh\FilamentShield\Commands\SetupCommand;
use BezhanSalleh\FilamentShield\Commands\SuperAdminCommand;
use Symfony\Component\Console\Input\InputOption;

uses()->group('audit', 'audit-9');

function tenantOptionOf(string $command): InputOption
{
    return app($command)->getDefinition()->getOption('tenant');
}

it('takes a tenant model class on shield:setup', function () {
    expect(tenantOptionOf(SetupCommand::class)->acceptValue())->toBeTrue()
        ->and(tenantOptionOf(SetupCommand::class)->getDescription())->toBe('Tenant model');
});

it('takes no value on shield:install, where the option is a switch', function () {
    expect(tenantOptionOf(InstallCommand::class)->acceptValue())->toBeFalse();
});

it('takes a team id on shield:super-admin', function () {
    expect(tenantOptionOf(SuperAdminCommand::class)->acceptValue())->toBeTrue()
        ->and(tenantOptionOf(SuperAdminCommand::class)->getDescription())->toStartWith('Team/Tenant ID');
});

it('keeps the option name the same on the three commands', function (string $command) {
    expect(app($command)->getDefinition()->hasOption('tenant'))->toBeTrue();
})->with([SetupCommand::class, InstallCommand::class, SuperAdminCommand::class]);
