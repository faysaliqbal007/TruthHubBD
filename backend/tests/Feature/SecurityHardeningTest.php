<?php

namespace Tests\Feature;

use App\Models\AdminBoundary;
use App\Models\Business;
use App\Models\User;
use App\Services\LocationResolverService;
use App\Services\MalwareScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private array $before = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Storage::fake('public');
        $this->mock(MalwareScanner::class)->shouldReceive('scan')->andReturnNull();
        $this->before = $this->uploads();
    }

    protected function tearDown(): void
    {
        File::delete(array_diff($this->uploads(), $this->before));
        parent::tearDown();
    }

    private function uploads(): array
    {
        return is_dir(public_path('uploads')) ? array_map(fn ($f) => $f->getPathname(), File::allFiles(public_path('uploads'))) : [];
    }

    private function newExtensions(): array
    {
        return array_values(array_map(fn ($p) => pathinfo($p, PATHINFO_EXTENSION), array_diff($this->uploads(), $this->before)));
    }

    /** A genuine 1x1 GIF followed by PHP code: passes image checks, dangerous if stored as .php/.html. */
    private function polyglot(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7').'<?php echo 1;');
    }

    public function test_organization_photo_never_keeps_an_executable_extension(): void
    {
        $this->actingAs(User::factory()->create())->post('/api/businesses', [
            'name' => 'Polyglot Shop', 'category' => 'Products', 'profile_image_consent' => '1',
            'profile_image' => $this->polyglot('logo.php'),
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->assertSame(['gif'], $this->newExtensions());
    }

    public function test_avatar_extension_comes_from_the_image_content(): void
    {
        $this->actingAs(User::factory()->create())->post('/api/profile', [
            '_method' => 'PATCH', 'name' => 'Avatar User', 'avatar' => $this->polyglot('me.php.gif'),
        ], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame(['gif'], $this->newExtensions());
    }

    public function test_staff_cannot_store_non_images_through_the_organization_editor(): void
    {
        $business = Business::create(['name' => 'Edit Me', 'slug' => 'edit-me', 'category' => 'Products', 'status' => 'approved']);
        $this->actingAs(User::factory()->create(['role' => 'moderator']));
        $url = '/api/admin/businesses/'.$business->id.'/edit';
        $this->post($url, ['file' => UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')], ['Accept' => 'application/json'])->assertUnprocessable();
        $svg = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');
        $this->postJson($url, ['image' => $svg])->assertUnprocessable();
        $this->assertSame([], $this->newExtensions());
    }

    public function test_restricted_user_login_returns_the_reason_instead_of_crashing(): void
    {
        $user = User::factory()->create(['password' => 'Correct-Horse-1', 'is_restricted' => true, 'restricted_reason' => 'Spam reviews']);
        $this->postJson('/login', ['email' => $user->email, 'password' => 'Correct-Horse-1'])
            ->assertForbidden()->assertJsonPath('message', 'Spam reviews');
        $this->assertGuest();
    }

    public function test_restricted_user_cannot_log_in_with_google(): void
    {
        $user = User::factory()->create(['is_restricted' => true]);
        $this->googleReturns($user->email);
        $this->get('/auth/google/callback')->assertRedirectContains('/login?oauth=restricted');
        $this->assertGuest();
    }

    public function test_google_login_discards_a_password_set_before_the_email_was_verified(): void
    {
        $user = User::factory()->create(['password' => 'Attacker-Pass-1', 'email_verified_at' => null]);
        $this->googleReturns($user->email);
        $this->get('/auth/google/callback')->assertRedirectContains('oauth=success');
        $this->assertFalse(Hash::check('Attacker-Pass-1', (string) $user->fresh()->password));
    }

    public function test_codes_are_invalidated_after_five_wrong_guesses(): void
    {
        $user = User::factory()->create(['verification_code' => '123456', 'verification_code_expires_at' => now()->addMinutes(15)]);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => Hash::make('123456'), 'created_at' => now()]);
        $attempt = fn (string $code, int $ip) => $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$ip])->postJson('/api/reset-password', [
            'email' => $user->email, 'code' => $code, 'password' => 'New-Password-1', 'password_confirmation' => 'New-Password-1',
        ]);
        // A different IP each time, so the per-IP route throttle does not hide the result.
        foreach (range(1, 5) as $i) $attempt('00000'.$i, $i)->assertUnprocessable();
        $attempt('123456', 9)->assertUnprocessable();
        $this->assertFalse(Hash::check('New-Password-1', (string) $user->fresh()->password));
    }

    public function test_default_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        (new \Database\Seeders\DatabaseSeeder())->run();
    }

    public function test_quick_search_does_not_use_up_the_login_allowance(): void
    {
        $user = User::factory()->create(['password' => 'Correct-Horse-1']);
        foreach (range(1, 12) as $i) $this->getJson('/api/search/omni?q=shop'.$i)->assertOk();
        $this->postJson('/login', ['email' => $user->email, 'password' => 'Correct-Horse-1'])->assertOk();
    }

    public function test_dhaka_city_address_resolves_to_its_district_and_thana(): void
    {
        $division = AdminBoundary::create(['code' => 'dhaka', 'admin_level' => 1, 'admin_type' => 'division', 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা']);
        $district = AdminBoundary::create(['code' => 'dhaka-district', 'admin_level' => 2, 'admin_type' => 'district', 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'parent_id' => $division->id]);
        AdminBoundary::create(['code' => 'dhanmondi', 'admin_level' => 3, 'admin_type' => 'police-thana', 'name_en' => 'Dhanmondi', 'name_bn' => 'ধানমন্ডি', 'parent_id' => $district->id]);
        Http::fake(['*' => Http::response([['lat' => '23.74', 'lon' => '90.37', 'display_name' => 'Lalmatia', 'address' => [
            'state' => 'ঢাকা বিভাগ', 'county' => 'ঢাকা মহানগর', 'state_district' => 'ঢাকা জেলা', 'suburb' => 'লালমাটিয়া', 'residential' => 'ধানমন্ডি আবাসিক এলাকা',
        ]]])]);
        $result = app(LocationResolverService::class)->search('Lalmatia Block D')[0];
        $this->assertSame(['dhaka', 'dhaka-district', 'dhanmondi'], [$result['division_id'], $result['district_id'], $result['upazila_id']]);
    }

    private function googleReturns(string $email): void
    {
        $google = Mockery::mock(\Laravel\Socialite\Contracts\User::class);
        $google->shouldReceive('getEmail')->andReturn($email);
        $google->shouldReceive('getId')->andReturn('google-123');
        $google->shouldReceive('getName')->andReturn('Google User');
        $google->shouldReceive('getAvatar')->andReturn(null);
        Socialite::shouldReceive('driver->user')->andReturn($google);
    }
}
