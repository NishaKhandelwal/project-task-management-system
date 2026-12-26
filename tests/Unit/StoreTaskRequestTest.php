<?php

namespace Tests\Unit;

use App\Http\Requests\StoreTaskRequest;
use PHPUnit\Framework\TestCase;

class StoreTaskRequestTest extends TestCase
{
    public function test_an_update_without_a_title_validates_only_the_status(): void
    {
        $request = StoreTaskRequest::create('/tasks/1', 'PUT', ['status' => 'Completed']);

        $this->assertSame(['status'], array_keys($request->rules()));
    }
}
