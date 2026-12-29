<?php

declare(strict_types=1);
use Illuminate\Console\Command;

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
    ->toExtend(Command::class);

arch('traits and concerns stay traits')
    ->expect(['BezhanSalleh\FilamentShield\Traits', 'BezhanSalleh\FilamentShield\Concerns'])
    ->toBeTraits();

arch('contracts stay interfaces')
    ->expect('BezhanSalleh\FilamentShield\Contracts')
    ->toBeInterfaces();

arch('source reads the permission config directly so every supported spatie version works')
    ->expect('BezhanSalleh\FilamentShield')
    ->not->toUse('Spatie\Permission\Support\Config');
