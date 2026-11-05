<?php

declare(strict_types=1);

arch()->preset()->php();

arch()->preset()->security();

arch('source declares strict types')
    ->expect('BezhanSalleh\FilamentShield')
    ->toUseStrictTypes();

arch('source does not read the environment directly')
    ->expect('BezhanSalleh\FilamentShield')
    ->not->toUse(['env', 'getenv']);

arch('commands extend the console command')
    ->expect('BezhanSalleh\FilamentShield\Commands')
    ->classes()
    ->toExtend(Illuminate\Console\Command::class);

arch('traits and concerns stay traits')
    ->expect(['BezhanSalleh\FilamentShield\Traits', 'BezhanSalleh\FilamentShield\Concerns'])
    ->toBeTraits();

arch('contracts stay interfaces')
    ->expect('BezhanSalleh\FilamentShield\Contracts')
    ->toBeInterfaces();
