<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Review;
use App\Models\ScamCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowcaseAndDirectoryFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_showcase_is_flagged_as_demo_and_created_once(): void
    {
        $this->artisan('sample:showcase')->assertSuccessful();
        $this->assertDatabaseCount('reviews', 0);
        $this->artisan('sample:showcase --apply')->assertSuccessful();
        $this->artisan('sample:showcase --apply')->assertSuccessful();
        $this->assertDatabaseCount('reviews', 12);
        $this->assertSame(0, Business::where('is_demo', false)->count() + Review::where('is_demo', false)->count() + ScamCase::where('is_demo', false)->count());
        $this->getJson('/api/scam-cases')->assertOk()->assertJsonPath('data.data.0.is_demo', true);
    }

    public function test_showcase_needs_an_explicit_setting_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('sample:showcase --apply')->assertFailed();
        $this->assertDatabaseCount('businesses', 0);
    }

    public function test_directory_file_restores_only_sourced_listings(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'dir');
        file_put_contents($path, json_encode([
            ['slug' => 'a-osm', 'name' => 'A', 'category' => 'Products', 'source_ref' => 'osm:node/1', 'verified' => true, 'user_id' => 9, 'rating' => 5],
            ['slug' => 'b', 'name' => 'No source', 'category' => 'Products'],
        ]));
        $this->artisan('directory:import-file', ['path' => $path])->assertSuccessful();
        $this->assertDatabaseCount('businesses', 0);
        $this->artisan('directory:import-file', ['path' => $path, '--apply' => true])->assertSuccessful();
        $this->artisan('directory:import-file', ['path' => $path, '--apply' => true])->assertSuccessful();
        unlink($path);
        $this->assertDatabaseCount('businesses', 1);
        $this->assertDatabaseHas('businesses', ['slug' => 'a-osm', 'verified' => false, 'user_id' => null, 'rating' => 0]);
    }
}
