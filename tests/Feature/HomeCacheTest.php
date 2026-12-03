<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class HomeCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_data_is_cached_when_ttl_is_on(): void
    {
        putenv('HOME_CACHE_TTL=120');
        $_ENV['HOME_CACHE_TTL'] = '120';
        try {
            $this->get('/')->assertOk();
            $this->assertTrue(Cache::has('home:data'));
            $this->get('/')->assertOk();
        } finally {
            putenv('HOME_CACHE_TTL=0');
            $_ENV['HOME_CACHE_TTL'] = '0';
        }
    }
}
