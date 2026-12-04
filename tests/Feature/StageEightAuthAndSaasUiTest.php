<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Models\WebsiteSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageEightAuthAndSaasUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_builder_routes_while_public_sites_stay_accessible(): void
    {
        $business = Business::factory()->create([
            'name' => 'Public Bakery',
            'city' => 'Pune',
            'slug' => 'public-bakery-pune',
            'is_published' => true,
            'status' => Business::STATUS_PUBLISHED,
        ]);

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => 'Hero',
            'content' => [
                'headline' => 'Public Bakery',
                'subheadline' => 'Fresh bread daily.',
                'cta_text' => null,
            ],
            'sort_order' => 1,
        ]);

        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('businesses.index'))->assertRedirect(route('login'));
        $this->get(route('businesses.review', $business))->assertRedirect(route('login'));
        $this->get(route('businesses.editor', $business))->assertRedirect(route('login'));
        $this->post('/businesses', ['name' => 'Test', 'city' => 'Pune'])->assertRedirect(route('login'));

        // Public /site/{slug} works without logging in.
        $publicResponse = $this->get(route('site.public', $business->slug));
        $publicResponse->assertStatus(200);
        $publicResponse->assertSee('Public Bakery');
        $publicResponse->assertDontSee('app-sidebar');
    }

    public function test_split_screen_login_and_register_pages_render_without_oauth(): void
    {
        $login = $this->get(route('login'));
        $login->assertStatus(200);
        $login->assertSee('Turn your business details into a live website in minutes.');
        $login->assertSee('Zero Invented Facts');
        $login->assertSee('Reads PDFs &amp; Links', false);
        $login->assertSee('1-Click Public URL');
        $login->assertSee('Plus+Jakarta+Sans', false);
        $login->assertSee('Remember me');
        $login->assertSee('js-toggle-password');
        $login->assertDontSee('Sign in with Google');

        $register = $this->get(route('register'));
        $register->assertStatus(200);
        $register->assertSee('Create your SiteSnap account');
        $register->assertSee('Confirm password');
        $register->assertSee('data-target="password"', false);
        $register->assertSee('data-target="password_confirmation"', false);
        $register->assertDontSee('Google');
    }

    public function test_full_auth_register_create_editor_publish_public_and_logout_flow(): void
    {
        // 1. Register a new user
        $registerResponse = $this->post(route('register.store'), [
            'name' => 'Karan Sharma',
            'email' => 'karan@example.com',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ]);
        $registerResponse->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'karan@example.com')->firstOrFail();

        // 2. Home form shows SaaS sidebar with user initials & drag-drop upload zones
        $homePage = $this->get(route('home'));
        $homePage->assertStatus(200);
        $homePage->assertSee('Karan Sharma');
        $homePage->assertSee('karan@example.com');
        $homePage->assertSee('KS');
        $homePage->assertSee('upload-dropzone');

        // 3. Create business scoped to authenticated user
        $createResponse = $this->post(route('businesses.store'), [
            'name' => 'Sharma Sweets',
            'city' => 'Ambala',
            'notes' => 'Fresh sweets.',
        ]);

        $business = Business::query()->where('user_id', $user->id)->firstOrFail();
        $createResponse->assertRedirect(route('businesses.review', $business));

        WebsiteSection::create([
            'business_id' => $business->id,
            'section_key' => WebsiteSection::SECTION_HERO,
            'title' => 'Hero',
            'content' => ['headline' => 'Sharma Sweets Ambala', 'subheadline' => 'Fresh sweets.', 'cta_text' => null],
            'sort_order' => 1,
        ]);

        // 4. Open Editor & Publish
        $this->get(route('businesses.editor', $business))->assertStatus(200);
        $this->post(route('businesses.publish', $business), [
            'slug' => 'sharma-sweets-live',
        ])->assertRedirect(route('businesses.editor', $business));

        // 5. All Websites dashboard shows 3 summary cards and business card grid
        $dashboard = $this->get(route('businesses.index'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Total Websites');
        $dashboard->assertSee('Published Live');
        $dashboard->assertSee('Needs Review');
        $dashboard->assertSee('Sharma Sweets');
        $dashboard->assertSee('Open Editor');
        $dashboard->assertSee('View Live');

        // 6. Logout
        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();

        // 7. Public /site/{slug} still works as a guest after logout
        $this->get('/site/sharma-sweets-live')
            ->assertStatus(200)
            ->assertSee('Sharma Sweets Ambala');

        // 8. Re-login with Remember Me
        $loginResponse = $this->post(route('login.store'), [
            'email' => 'karan@example.com',
            'password' => 'SecretPass123!',
            'remember' => '1',
        ]);
        $loginResponse->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_users_cannot_access_or_modify_other_users_businesses(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $business = Business::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Owner Shop',
            'city' => 'Delhi',
            'slug' => 'owner-shop-delhi',
        ]);

        $this->actingAs($otherUser);

        $this->get(route('businesses.review', $business))->assertForbidden();
        $this->get(route('businesses.verify', $business))->assertForbidden();
        $this->get(route('businesses.editor', $business))->assertForbidden();
        $this->post(route('businesses.publish', $business))->assertForbidden();

        $dashboard = $this->get(route('businesses.index'));
        $dashboard->assertStatus(200);
        $dashboard->assertDontSee('Owner Shop');
    }

    public function test_email_structure_and_password_complexity_rules_are_enforced_and_rendered(): void
    {
        $login = $this->get(route('login'));
        $login->assertStatus(200);
        $login->assertSee('data-email-check="email-feedback"', false);

        $register = $this->get(route('register'));
        $register->assertStatus(200);
        $register->assertSee('data-email-check="email-feedback"', false);
        $register->assertSee('At least 8 characters');
        $register->assertSee('At least 1 uppercase letter (A-Z)');
        $register->assertSee('At least 1 lowercase letter (a-z)');
        $register->assertSee('At least 1 special character (!@#$%...)');

        // Reject email without domain TLD
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'user@nodomain',
            'password' => 'ValidPass!',
            'password_confirmation' => 'ValidPass!',
        ])->assertSessionHasErrors('email');

        // Reject missing uppercase
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test1@example.com',
            'password' => 'lowercase!',
            'password_confirmation' => 'lowercase!',
        ])->assertSessionHasErrors('password');

        // Reject missing lowercase
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test2@example.com',
            'password' => 'UPPERCASE!',
            'password_confirmation' => 'UPPERCASE!',
        ])->assertSessionHasErrors('password');

        // Reject missing special character
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test3@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('password');

        // Accept valid email and password meeting all criteria
        $this->post(route('register.store'), [
            'name' => 'Valid User',
            'email' => 'valid@example.com',
            'password' => 'ValidPass!',
            'password_confirmation' => 'ValidPass!',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
    }
}
