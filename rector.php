<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\LevelSetList;
use Rector\CodeQuality\Rector\If_\ExplicitNullableObjectInstanceRector;
use Rector\Instanceof_\Rector\Ternary\FlipNegatedTernaryInstanceofRector;
use Rector\DeadCode\Rector\MethodCall\RemoveNullArgOnNullDefaultParamRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\CodingStyle\Rector\ArrowFunction\ArrowFunctionDelegatingCallToFirstClassCallableRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    // Pinned to the php84 set, matching the ^8.4.1 floor. The pin is the point rather
    // than the level: it stops anything 8.5-only slipping in from a developer's newer
    // runtime, which CI on 8.5 would happily accept and an 8.4 install would not.
    //
    // Note laranail/package-tools deliberately stays on php83 — its floor is lower. Do
    // not copy this line between the two packages without checking the floor.
    ->withSets([LevelSetList::UP_TO_PHP_84])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
    )
    ->withSkip([
        // Rewrites `$endedAt === null` into `! $endedAt instanceof DateTimeImmutable`.
        // Equivalent, and markedly harder to read on the nullable timestamps that carry this
        // package's whole lifecycle state. The ternary form that follows from it goes with it.
        //
        // This rule was `CodeQuality\Rector\Identical\FlipTypeControlToUseExclusiveTypeRector`
        // before rector 2.8 renamed it, and both names were listed here so the skip held across
        // the whole allowed range. Rector 2.9 deleted the old name, and a `withSkip()` entry
        // naming a class that does not exist makes Rector refuse the run, so only one name can
        // be carried now. Measured against each release: 2.7.0 has the old name only, 2.8.0 has
        // both, 2.9.2 has the new one only -- which is why `composer.json` floors
        // `rector/rector` at `^2.8`. Below that floor this entry would name nothing and the
        // Rector job would refuse to start.
        ExplicitNullableObjectInstanceRector::class,
        FlipNegatedTernaryInstanceofRector::class,

        // rector 2.8 adds `: never` to arrow functions that only throw. Every such closure here
        // is a test thunk handed to the failure policy, and the return type adds nothing a reader
        // of `throw` does not already see.
        AddArrowFunctionReturnTypeRector::class,

        // Collapses `fn () => $this->check()` into a first-class callable. Every
        // entry in the policy's check list has to be a thunk, and converting only
        // the no-argument ones leaves that list in two styles at once — which reads
        // worse than the uniform closures, and is the whole reason the list is
        // legible as a sequence of rules. Also the point of the short-circuit tests,
        // where the closure is what proves later checks never run.
        ArrowFunctionDelegatingCallToFirstClassCallableRector::class,

        // Strips an explicit `null` that matches the parameter default. In these
        // tests the explicit null *is* the case under test — "no redirect was
        // requested", "no max_duration was set" — so removing it deletes the
        // assertion's meaning.
        RemoveNullArgOnNullDefaultParamRector::class => [
            __DIR__ . '/tests',
        ],
    ]);
