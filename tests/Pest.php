<?php

declare(strict_types=1);

use Studeo\ForumLivewire\Tests\ProductionTestCase;
use Studeo\ForumLivewire\Tests\TestCase;

uses(TestCase::class)->in('Feature');
uses(ProductionTestCase::class)->in('Production');
