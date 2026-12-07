<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicSelectedListThrottleTest extends TestCase
{
    public function test_selected_list_pdf_route_is_throttled_per_ip(): void
    {
        $route = Route::getRoutes()->getByName('admission.selected-list.pdf');

        $this->assertNotNull($route);
        $this->assertContains('throttle:5,1', $route->middleware());
    }
}
