<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\User;
use Database\Seeders\AdwumaCheckDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_homepage_displays_only_verified_artisans_without_login(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('AdwumaCheck Ghana');
        $response->assertSee('ADWUMA');
        $response->assertSee('CHECK');
        $response->assertDontSee('SAFE PAY');
        $response->assertDontSee('admin-sidebar');
        $response->assertSee('Trusted Local Artisans, Safe Payment.');
        $response->assertSee('Where are you?');
        $response->assertSee('What needs fixing?');
        $response->assertSee('Available Today');
        $response->assertSee('ID Checked');
        $response->assertSee('From GHS');
        $response->assertSee('Book Now');
        $response->assertSee('How Safe Payment Works');
        $response->assertSee('Choose an ID-Checked Artisan');
        $response->assertSee('Money Held Safely');
        $response->assertSee('Give Your 4-Digit Finish Code');
        $response->assertSee('Support WhatsApp');
        $response->assertDontSee('Price Guide &amp; What&apos;s Included', false);

        // Detailed "Price Guide & What's Included" checklist lives on /book/{artisan}
        $plumber = ArtisanProfile::query()->verified()->firstOrFail();
        $this->get(route('book.create', $plumber))
            ->assertOk()
            ->assertSee('Price Guide &amp; What&apos;s Included', false)
            ->assertSee('Extra Materials Request');

        // Seeded verified artisans appear
        $response->assertSee('Kwesi Boateng');
        $response->assertSee('Nii Lante Lamptey');
        $response->assertSee('Kojo Baidoo');

        // Pending artisans are excluded from public directory
        $response->assertDontSee('Bright Cobbinah');
        $response->assertDontSee('Daniel Ofori');
    }

    public function test_directory_filters_by_corridor_area_and_trade(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        // Filter by Cape Coast & Central Region hub
        $corridorResponse = $this->get('/?location='.urlencode('corridor:Cape Coast & Central Region'));
        $corridorResponse->assertOk();
        $corridorResponse->assertSee('Kwesi Boateng');
        $corridorResponse->assertSee('Ekow Essien');
        $corridorResponse->assertDontSee('Nii Lante Lamptey');

        // Filter by specific area + trade
        $exactResponse = $this->get('/?location='.urlencode('East Legon').'&trade='.urlencode('AC, Fridge & Home Appliance Repair'));
        $exactResponse->assertOk();
        $exactResponse->assertSee('Nii Lante Lamptey');
        $exactResponse->assertDontSee('Kwesi Boateng');

        // Filter by newly added Kumasi hub + Generator & Inverter Repair trade
        $kumasiResponse = $this->get('/?location='.urlencode('KNUST / Ayeduase').'&trade='.urlencode('Generator & Inverter Repair'));
        $kumasiResponse->assertOk();
        $kumasiResponse->assertSee('Kwadwo Asamoah');
        $kumasiResponse->assertDontSee('Kwesi Boateng');
    }

    public function test_demo_seeder_is_idempotent_and_covers_all_sixteen_trades(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);
        $this->seed(AdwumaCheckDemoSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => strtolower((string) config('adwuma.admin_email')),
            'role' => User::ROLE_ADMIN,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'customer@adwumacheck.gh',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $verifiedProfiles = ArtisanProfile::query()->verified()->get();
        $this->assertCount(32, $verifiedProfiles);

        $seededTrades = $verifiedProfiles->pluck('trade')->unique()->sort()->values()->all();
        $configuredTrades = collect(array_keys(config('adwuma.trades')))->sort()->values()->all();
        $this->assertCount(16, $configuredTrades);
        $this->assertSame($configuredTrades, $seededTrades);

        $corridorsCovered = $verifiedProfiles->pluck('corridor')->unique()->sort()->values()->all();
        $this->assertSame([
            'Cape Coast & Central Region',
            'Eastern, Volta & Northern Hubs',
            'Greater Accra & Tema',
            'Kumasi & Ashanti Region',
            'Sekondi-Takoradi & Western',
        ], $corridorsCovered);
    }
}
