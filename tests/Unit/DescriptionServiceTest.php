<?php

namespace Tests\Unit;

use App\Services\DescriptionService;
use PHPUnit\Framework\TestCase;

class DescriptionServiceTest extends TestCase
{
    public function test_empty_competencies_return_no_descriptions(): void
    {
        $description = (new DescriptionService)->getDescription(collect());

        $this->assertSame([
            'description' => null,
            'description_skill' => null,
        ], $description);
    }
}
