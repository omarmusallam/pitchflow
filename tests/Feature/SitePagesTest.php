<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_open_and_link_to_each_other(): void
    {
        $this->get('/')->assertOk()->assertSee(route('privacy'))->assertSee('Example data');
        $this->get('/privacy')->assertOk()->assertSee('Proposal assistant');
        $this->get('/terms')->assertOk();
        $this->get('/register')->assertOk()->assertSee(route('terms'));
    }

    public function test_errors_have_a_friendly_page(): void
    {
        config(['app.debug' => false]);
        Route::get('/broken', fn () => throw new \RuntimeException('secret detail'));

        $this->get('/missing-page')->assertNotFound()->assertSee('We could not find this page');
        $this->get('/broken')->assertServerError()->assertSee('Something went wrong on our side')->assertDontSee('secret detail');
    }
}
