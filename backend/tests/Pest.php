<?php

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Pest bootstrap
|--------------------------------------------------------------------------
|
| Pest is not installed in composer.json yet (see docs/CONVENTIONS.md).
| This file is ready for the day pestphp/pest is added; until then the
| feature tests are standard PHPUnit classes that extend Tests\TestCase.
|
*/

uses(TestCase::class)->in('Feature', 'Unit');
