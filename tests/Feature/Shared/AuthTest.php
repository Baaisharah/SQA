<?php
namespace Tests\Feature\Shared;
use Tests\TestCase;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
// 🧪 🔐 Authentication and role checks: guests are blocked everywhere, staff cannot delete batches.
class AuthTest extends TestCase
{
    protected bool $signedIn = false;

    public function test_guests_are_redirected_to_login_from_every_screen(): void
    {
        foreach (['dashboard', 'module1.suppliers.index', 'module1.purchase-orders.create', 'module1.purchase-orders.index', 'module1.purchase-orders.receiving', 'module2.batches.index', 'module3.materials.index', 'module3.materials.create', 'module3.materials.adjustments'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }
    public function test_guest_cannot_change_dessert_data_even_by_direct_requests(): void
    {
        $this->fixtures();
        $this->post(route('module2.batches.store'), $this->batchData())->assertRedirect(route('login'));
        $this->postJson(route('module2.batches.adjust', 29), ['operation' => 'sold', 'quantity' => 1])->assertUnauthorized();
        $this->deleteJson(route('module2.batches.destroy', 29))->assertUnauthorized();
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29, 'quantity' => 10]);
        $this->assertDatabaseCount('dessert_batches', 1);
        $this->assertDatabaseCount('wastage_logs', 0);
    }
    public function test_valid_login_opens_the_dashboard_and_logout_closes_the_session(): void
    {
        $this->makeUser('admin');
        $this->post(route('login.store'), ['email' => 'admin@example.test', 'password' => 'Password#2026'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->get(route('module2.batches.index'))->assertOk()->assertSee('Sign out');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('module2.batches.index'))->assertRedirect(route('login'));
    }
    public function test_wrong_password_unknown_user_and_empty_fields_are_rejected(): void
    {
        $this->makeUser('admin');
        $this->post(route('login.store'), ['email' => 'admin@example.test', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => 'nobody@example.test', 'password' => 'Password#2026'])->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => '', 'password' => ''])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }
    public function test_repeated_failed_logins_are_throttled(): void
    {
        $this->makeUser('admin');
        for ($i = 0; $i < 5; $i++) { $this->post(route('login.store'), ['email' => 'admin@example.test', 'password' => 'bad'.$i]); }
        $this->post(route('login.store'), ['email' => 'admin@example.test', 'password' => 'Password#2026'])->assertStatus(429);
        $this->assertGuest();
    }
    public function test_passwords_are_stored_hashed(): void
    {
        $user = $this->makeUser('staff');
        $stored = DB::table('users')->where('id', $user->id)->value('password');
        $this->assertNotSame('Password#2026', $stored);
        $this->assertTrue(Hash::check('Password#2026', $stored));
    }
    public function test_staff_can_add_and_adjust_but_cannot_delete_batches(): void
    {
        $this->fixtures();
        $this->actingAs($this->makeUser('staff'));
        $this->post(route('module2.batches.store'), $this->batchData())->assertSessionHasNoErrors();
        $this->post(route('module2.batches.adjust', 29), ['operation' => 'sold', 'quantity' => 2])->assertSessionHasNoErrors();
        $this->deleteJson(route('module2.batches.destroy', 29))->assertForbidden();
        $this->assertDatabaseHas('dessert_batches', ['batch_id' => 29, 'quantity' => 8]);
        $this->get(route('module2.batches.index'))->assertOk()->assertDontSee('Delete Choco Jars');
    }
    public function test_admin_can_delete_batches_and_sees_the_delete_button(): void
    {
        $this->fixtures();
        $this->actingAs($this->makeUser('admin'));
        $this->get(route('module2.batches.index'))->assertOk()->assertSee('Delete Choco Jars');
        $this->delete(route('module2.batches.destroy', 29))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('dessert_batches', 0);
    }
    public function test_create_user_command_validates_role_and_password(): void
    {
        $this->artisan('suka:create-user', ['email' => 'new@example.test', '--role' => 'staff', '--password' => 'LongEnough#1', '--name' => 'Counter'])->assertExitCode(0);
        $this->assertDatabaseHas('users', ['email' => 'new@example.test', 'role' => 'staff', 'name' => 'Counter']);
        $this->artisan('suka:create-user', ['email' => 'bad@example.test', '--role' => 'owner', '--password' => 'LongEnough#1'])->assertExitCode(1);
        $this->artisan('suka:create-user', ['email' => 'short@example.test', '--role' => 'staff', '--password' => 'short'])->assertExitCode(1);
        $this->assertDatabaseMissing('users', ['email' => 'bad@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'short@example.test']);
    }
}
