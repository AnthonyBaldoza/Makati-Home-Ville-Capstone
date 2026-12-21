<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

/**
 * The security topics in one place: XSS, SQL injection, CSRF tokens in forms,
 * and which role may reach which routes.
 */
class SecurityTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    // ---------------- XSS: Blade escapes output ----------------

    public function test_html_in_an_announcement_is_escaped_and_not_run(): void
    {
        $admin = $this->makeUser('HOA Admin');
        $announcement = $admin->announcements()->create([
            'title' => '<script>alert("xss")</script>', #Gumagawa ng announcement na may malicious-looking HTML.
            'body' => '<img src=x onerror=alert(1)>',
        ]);

        $page = $this->actingAs($this->makeUser())->get(route('announcements.show', $announcement));

        $page->assertOk();
        $page->assertDontSee('<script>alert("xss")</script>', false);   // the raw tag is not in the page
        $page->assertDontSee('<img src=x onerror=alert(1)>', false);
        $page->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false); // it is shown as text
    }

    public function test_html_in_a_complaint_title_is_escaped_in_the_list(): void
    {
        $resident = $this->makeUser();
        $resident->complaints()->create(['title' => '<b onmouseover=alert(1)>hover</b>', 'description' => 'x']); #Gumagawa ng complaint na may HTML event handler.

        $this->actingAs($resident)->get(route('complaints.index'))
            ->assertDontSee('<b onmouseover=alert(1)>', false) #Hindi dapat lumabas ang raw HTML tag.
            ->assertSee('&lt;b onmouseover=alert(1)&gt;', false); #Dapat escaped ang HTML.                                                                  
    }

    public function test_a_name_with_html_is_escaped_in_the_navigation(): void
    {
        $user = $this->makeUser('Resident', ['name' => '<i>Mallory</i>']);

        $this->actingAs($user)->get(route('notifications.index'))
            ->assertDontSee('<i>Mallory</i>', false)
            ->assertSee('&lt;i&gt;Mallory&lt;/i&gt;', false);
    }

    // ---------------- SQL injection: queries use bindings ----------------

    public function test_sql_in_a_text_field_is_stored_as_plain_text(): void
    {
        $resident = $this->makeUser();
        $payload = "'); DROP TABLE users; --";

        $this->actingAs($resident)->post(route('complaints.store'), ['title' => $payload, 'description' => 'x']);

        $this->assertTrue(Schema::hasTable('users'));                          // checking the users table if nothing was dropped
        $this->assertDatabaseHas('complaints', ['title' => $payload]);         // dapt ordinary text lng ang malicious input, saved exactly as typed
    }

    public function test_sql_in_the_login_form_does_not_log_anyone_in(): void
    {
        $this->makeUser('Resident', ['email' => 'juan@example.com']);

        $this->post('/login', ['email' => "' OR '1'='1", 'password' => "' OR '1'='1", 'role' => 'Resident'])
            ->assertSessionHasErrors('email');

        $this->assertGuest(); #Chine-check kung hindi authenticated ang user.
    }

    public function test_sql_in_the_login_password_does_not_bypass_the_check(): void
    {
        $this->makeUser('Resident', ['email' => 'juan@example.com']);

        $this->post('/login', ['email' => 'juan@example.com', 'password' => "x' OR '1'='1", 'role' => 'Resident'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_sql_in_a_url_id_is_bound_as_a_value_and_returns_no_data(): void
    {
        // The id is sent to Postgres as a bound parameter, never glued into the SQL.
        // "1 OR 1=1" is therefore compared as ONE value (and refused as a bad bigint),
        // so it can never match every row.
        $owner = $this->makeUser();
        $secret = 'zq'.bin2hex(random_bytes(6)); // random, so the error page's code excerpt can't contain it
        $owner->complaints()->create(['title' => $secret, 'description' => 'x']);

        config(['app.debug' => false]); // like production: the error page must not show queries or code

        $response = $this->actingAs($this->makeUser())->get('/complaints/1%20OR%201=1');

        $this->assertNotSame(200, $response->getStatusCode());
        $response->assertDontSee($secret);
    }

    // ---------------- CSRF: every form carries a token ----------------

    #[DataProvider('pagesWithForms')] #Para ma-test ang maraming forms gamit ang iisang test method.
    public function test_forms_contain_a_csrf_token(string $routeName, string $role): void
    {
        $user = $this->makeUser($role);

        $this->actingAs($user)->get(route($routeName))
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    public static function pagesWithForms(): array
    {
        return [
            'new complaint' => ['complaints.create', 'Resident'],
            'new announcement' => ['announcements.create', 'HOA Admin'],
            'profile' => ['profile.edit', 'Resident'],
            'new reservation' => ['reservations.create', 'Resident'],
        ];
    }

    public function test_the_login_and_register_forms_contain_a_csrf_token(): void
    {
        $this->get('/login')->assertOk()->assertSee('name="_token"', false);
        $this->get('/register')->assertOk()->assertSee('name="_token"', false);
    }

    // ---------------- Roles: who may reach admin-only routes ----------------

    #[DataProvider('nonAdminRoles')]
    public function test_admin_only_routes_are_closed_to_other_roles(string $role): void
    {
        $user = $this->makeUser($role);
        $author = $this->makeUser('HOA Admin');
        $announcement = $author->announcements()->create(['title' => 'T', 'body' => 'B']);
        $complaint = $this->makeUser()->complaints()->create(['title' => 'C', 'description' => 'D']);

        $this->actingAs($user);

        $this->get(route('announcements.create'))->assertForbidden();
        $this->post(route('announcements.store'), ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->get(route('announcements.edit', $announcement))->assertForbidden();
        $this->put(route('announcements.update', $announcement), ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->delete(route('announcements.destroy', $announcement))->assertForbidden();
        $this->put(route('complaints.status', $complaint), ['status' => 'Resolved'])->assertForbidden();
    }

    public static function nonAdminRoles(): array
    {
        return ['resident' => ['Resident'], 'facility staff' => ['Facility Staff']];
    }

    public function test_the_admin_can_reach_the_admin_only_pages(): void
    {
        $admin = $this->makeUser('HOA Admin');

        $this->actingAs($admin)->get(route('announcements.create'))->assertOk();
    }

    public function test_the_staff_dashboard_shows_only_to_staff(): void
    {
        $this->actingAs($this->makeUser('HOA Admin'))->get('/')->assertOk()->assertSee('Dashboard');
        $this->actingAs($this->makeUser('Facility Staff'))->get('/')->assertOk()->assertSee('Dashboard');
        $this->actingAs($this->makeUser('Resident'))->get('/')->assertOk()->assertDontSee('Reservations to review');
    }

    public function test_the_dashboard_hides_complaint_numbers_from_facility_staff(): void
    {
        // Only the HOA Admin may see every complaint, so Facility Staff must not see the totals
        $this->actingAs($this->makeUser('Facility Staff'))->get('/')->assertDontSee('Complaints by status');
        $this->actingAs($this->makeUser('HOA Admin'))->get('/')->assertSee('Complaints by status'); 
    }

    public function test_passwords_are_never_in_the_serialized_user(): void
    {
        // #[Hidden] keeps the password out of JSON and array output
        $array = $this->makeUser()->toArray(); #Ginagawang array ang User model.

        $this->assertArrayNotHasKey('password', $array); 
        $this->assertArrayNotHasKey('remember_token', $array);
    }
}