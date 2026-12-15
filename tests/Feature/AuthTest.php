<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\MakesUsers;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use MakesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp(); #ihanda ang testing environment bago ang bawat test
        $this->seedRoles(); #Magse-seed ng roles gamit ang seedRoles()
    }

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'role' => 'Resident',
            'name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'block' => '4',
            'lot' => '12',
            'mobile_number' => '09171234567',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides); #Para mapalitan ang specific fields nang hindi inuulit ang buong registration data.
    }

    // ---------------- Registration ----------------

    public function test_a_resident_can_register_and_is_logged_in(): void
    {
        $this->post('/register', $this->registrationData())->assertRedirect('/');

        $this->assertAuthenticated();

        $user = User::where('email', 'maria@example.com')->firstOrFail();
        $this->assertSame('Resident', $user->role->name); #Tine-test kung Resident talaga ang role.
        $this->assertSame('4', $user->block);
    }

    public function test_the_password_is_stored_hashed(): void
    {
        $this->post('/register', $this->registrationData());

        $user = User::where('email', 'maria@example.com')->firstOrFail();

        $this->assertNotSame('password123', $user->password); #Sinisigurong hindi plain text ang password
        $this->assertTrue(Hash::check('password123', $user->password)); #Sinisigurong ang original password ay tumutugma sa stored hash.
    }

    public function test_staff_registration_needs_the_correct_access_code(): void
    {
        config(['hoa.codes.Facility Staff' => 'STAFF-2026']); #Nagse-set ng expected access code para sa test.
        $staff = $this->registrationData(['role' => 'Facility Staff', 'block' => null, 'lot' => null]);

        $this->post('/register', $staff + ['access_code' => 'wrong']) #Maling code ang ipinapasa.
            ->assertSessionHasErrors('access_code');
        $this->assertGuest(); #Dapat hindi naka-login.
        $this->assertDatabaseMissing('users', ['email' => 'maria@example.com']); #Dapat walang account na nagawa.

        $this->post('/register', $staff + ['access_code' => 'STAFF-2026'])->assertRedirect('/'); #Redirect sa dashboard
        $this->assertSame('Facility Staff', User::where('email', 'maria@example.com')->first()->role->name);
    }

    public function test_staff_registration_is_closed_when_no_code_is_configured(): void
    {
        config(['hoa.codes.HOA Admin' => null]);

        $this->post('/register', $this->registrationData(['role' => 'HOA Admin', 'access_code' => '']))
            ->assertSessionHasErrors('access_code');

        $this->assertDatabaseMissing('users', ['email' => 'maria@example.com']);
    }

    public function test_extra_form_fields_cannot_change_the_role(): void
    {
        // Mass assignment: the role comes from the validated role name, never from a posted role_id
        $adminId = Role::where('name', 'HOA Admin')->value('id');

        $this->post('/register', $this->registrationData(['role_id' => $adminId]));

        $this->assertSame('Resident', User::where('email', 'maria@example.com')->first()->role->name);
    }

    #[DataProvider('invalidRegistrations')] #Nagbibigay ng iba't ibang invalid input scenarios sa isang test method.
    public function test_registration_rejects_invalid_input(array $overrides, string $errorField): void
    {
        $this->post('/register', $this->registrationData($overrides))->assertSessionHasErrors($errorField);

        $this->assertGuest();
    }

    public static function invalidRegistrations(): array 
    {
        return [
            'mobile not starting with 09' => [['mobile_number' => '12345678901'], 'mobile_number'],
            'mobile too short' => [['mobile_number' => '0917123'], 'mobile_number'],
            'password too short' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
            'password not confirmed' => [['password_confirmation' => 'different123'], 'password'],
            'bad email' => [['email' => 'not-an-email'], 'email'],
            'resident without block' => [['block' => null], 'block'],
            'unknown role' => [['role' => 'Super User'], 'role'],
        ];
    }

    public function test_an_email_can_only_be_used_once(): void
    {
        $this->makeUser('Resident', ['email' => 'maria@example.com']);

        $this->post('/register', $this->registrationData())->assertSessionHasErrors('email');
    }

    // ---------------- Login and logout ----------------

    public function test_login_works_with_the_right_email_password_and_role(): void
    {
        $user = $this->makeUser('Resident', ['email' => 'juan@example.com']);

        $this->post('/login', ['email' => 'juan@example.com', 'password' => 'password', 'role' => 'Resident']) #Tine-test kung successful ang 
            ->assertRedirect('/');                                                                              #login gamit ang tamang credentials

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_when_the_chosen_role_does_not_match_the_account(): void
    {
        $this->makeUser('Resident', ['email' => 'juan@example.com']);

        $this->post('/login', ['email' => 'juan@example.com', 'password' => 'password', 'role' => 'HOA Admin']) 
            ->assertSessionHasErrors('email');                    #Kapag Resident ang account, dapat mag-fail gawa ng di match sa kanyang account

        $this->assertGuest();
    }

    public function test_a_wrong_password_and_an_unknown_email_give_the_same_message(): void
    {
        $this->makeUser('Resident', ['email' => 'juan@example.com']);

        $wrongPassword = $this->post('/login', ['email' => 'juan@example.com', 'password' => 'nope', 'role' => 'Resident']);
        $unknownEmail = $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'password', 'role' => 'Resident']);

        // Exactly the same text, so an attacker cannot tell which emails have an account
        $wrongPassword->assertSessionHasErrors(['email' => 'Invalid email, password, or role.']);
        $unknownEmail->assertSessionHasErrors(['email' => 'Invalid email, password, or role.']);
    }

    public function test_logout_ends_the_session(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_to_five_tries_a_minute(): void
    {
        $this->makeUser('Resident', ['email' => 'juan@example.com']);
        $attempt = ['email' => 'juan@example.com', 'password' => 'wrong', 'role' => 'Resident'];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', $attempt)->assertSessionHasErrors('email');
        }

        $this->post('/login', $attempt)->assertStatus(429);
    }

    // ---------------- Guests ----------------

    #[DataProvider('protectedPages')]
    public function test_guests_are_sent_to_the_login_page(string $url): void
    {
        $this->get($url)->assertRedirect('/login');
    }

    public static function protectedPages(): array
    {
        return [
            'announcements' => ['/announcements'],
            'complaints' => ['/complaints'],
            'new complaint' => ['/complaints-create'],
            'reservations' => ['/reservations'],
            'reservation calendar feed' => ['/reservations-calendar/feed'],
            'community events' => ['/community-events'],
            'profile' => ['/profile'],
            'notifications' => ['/notifications'],
            'chat threads' => ['/reservation-chat/threads'],
        ];
    }
}