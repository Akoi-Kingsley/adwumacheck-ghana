<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\User;
use Database\Seeders\AdwumaCheckDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAdminVettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_registration_normalizes_ghana_phone_number(): void
    {
        $response = $this->post('/register', [
            'name' => 'Akosua Nyarko',
            'email' => 'akosua@example.com',
            'phone' => '024 555 0199',
            'role' => User::ROLE_CUSTOMER,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'akosua@example.com',
            'phone' => '+233245550199',
            'role' => User::ROLE_CUSTOMER,
        ]);
    }

    public function test_artisan_registration_creates_pending_profile_and_admin_can_approve_or_reject(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        // Register a new artisan
        $registerResponse = $this->post('/register', [
            'name' => 'Samuel Nkrumah',
            'email' => 'samuel.artisan@example.com',
            'phone' => '055 888 7766',
            'role' => User::ROLE_ARTISAN,
            'trade' => 'Plumbing & Water Systems',
            'primary_area' => 'Apeosika',
            'ghana_card_number' => 'GHA-755112233-4',
            'bio' => 'Reliable plumber around UCC Apeosika.',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $registerResponse->assertRedirect(route('jobs.index'));

        $profile = ArtisanProfile::query()->where('ghana_card_number', 'GHA-755112233-4')->firstOrFail();
        $this->assertSame(ArtisanProfile::STATUS_PENDING, $profile->vetting_status);
        $this->assertSame('Cape Coast & Central Region', $profile->corridor);

        // Non-admin artisan cannot access /admin
        $this->get('/admin')->assertForbidden();

        // Still not shown on public directory while pending
        $this->post('/logout');
        $this->get('/')->assertDontSee('Samuel Nkrumah');

        // Admin reviews and approves
        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('admin-sidebar')
            ->assertSee('Operations Dashboard')
            ->assertSee('Applications &amp; Overview', false)
            ->assertSee('New Artisan Applications')
            ->assertSee('ID Under Review')
            ->assertSee('Ghana Card ID')
            ->assertSee('Safe Payment Holds')
            ->assertSee('24-Hour Support &amp; Warranty', false)
            ->assertSee('Artisan MoMo Payouts')
            ->assertSee('Back to Public Directory')
            ->assertDontSee('Pending Ghana Card Check')
            ->assertDontSee('Escrow Audit Ledger')
            ->assertSee('GHA-755112233-4')
            ->assertSee('Samuel Nkrumah');

        $this->actingAs($admin)
            ->post(route('admin.artisans.approve', $profile))
            ->assertRedirect();

        $profile->refresh();
        $this->assertSame(ArtisanProfile::STATUS_VERIFIED, $profile->vetting_status);

        // Now visible on public directory
        $this->get('/')->assertSee('Samuel Nkrumah');

        // Admin can also reject another pending artisan
        $pendingOther = ArtisanProfile::query()->where('vetting_status', ArtisanProfile::STATUS_PENDING)->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.artisans.reject', $pendingOther))
            ->assertRedirect();

        $pendingOther->refresh();
        $this->assertSame(ArtisanProfile::STATUS_REJECTED, $pendingOther->vetting_status);

        // Log out admin so the public directory check has a clean guest session
        $this->post('/logout');
        $this->get('/')->assertDontSee($pendingOther->user->name);
    }

    public function test_non_admin_customer_cannot_access_admin_console(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

        $this->actingAs($customer)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_login_and_register_views_hide_demo_credentials_and_use_plain_english(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign In')
            ->assertDontSee('Local Demo Logins')
            ->assertDontSee('Demo Credentials')
            ->assertDontSee('Password123!')
            ->assertDontSee('customer@adwumacheck.gh')
            ->assertDontSee('kwesi.plumbing@adwumacheck.gh');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Your Full Name')
            ->assertSee('Phone Number (MoMo)')
            ->assertSee('Email Address')
            ->assertSee('Account Type')
            ->assertSee('I want to hire an artisan')
            ->assertSee('I am an artisan offering services')
            ->assertSee('Create Password')
            ->assertSee('Confirm Password')
            ->assertSee('Create Account')
            ->assertDontSee('Local Demo Logins')
            ->assertDontSee('Demo Credentials')
            ->assertDontSee('Password123!')
            ->assertDontSee('customer@adwumacheck.gh');
    }
}
