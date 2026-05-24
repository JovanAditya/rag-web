<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RespondentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test the respondent entry page is accessible.
     */
    public function test_respondent_page_is_accessible(): void
    {
        $response = $this->get('/respondent');

        $response->assertStatus(200);
        $response->assertSee('SIAssist');
        $response->assertSee('Nama Lengkap');
        $response->assertSee('NIM');
    }

    /**
     * Test respondent registration when user does not exist.
     */
    public function test_respondent_registration_creates_user_and_logs_in(): void
    {
        $response = $this->post('/respondent', [
            'name' => 'John Doe',
            'nim' => '123456789',
        ]);

        // Check user is created
        $user = User::where('username', '123456789')->first();
        $this->assertNotNull($user);
        $this->assertEquals('John Doe', $user->name);
        $this->assertEquals('123456789', $user->nim_nidn);
        $this->assertEquals('responden@siassist', $user->email);
        $this->assertTrue($user->is_respondent);
        $this->assertEquals('user', $user->role);

        // Check authentication and redirect
        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/chat');
    }

    /**
     * Test respondent entry when user already exists with matching name.
     */
    public function test_respondent_entry_with_existing_user(): void
    {
        // Pre-create the user
        $existingUser = User::create([
            'username' => '987654321',
            'name' => 'Existing Student',
            'nim_nidn' => '987654321',
            'password' => bcrypt('res987654321'),
            'role' => 'user',
            'is_respondent' => true,
        ]);

        $response = $this->post('/respondent', [
            'name' => 'Existing Student',
            'nim' => '987654321',
        ]);

        // Assert no duplicate user was created, and existing user is logged in
        $userCount = User::where('username', '987654321')->count();
        $this->assertEquals(1, $userCount);

        // Check that it logs in as the existing user and redirects to /chat
        $this->assertAuthenticatedAs($existingUser);
        $response->assertRedirect('/chat');
    }

    /**
     * Test respondent entry when user already exists with non-matching name.
     */
    public function test_respondent_entry_with_existing_user_non_matching_name(): void
    {
        // Pre-create the user
        $existingUser = User::create([
            'username' => '987654321',
            'name' => 'Existing Student',
            'nim_nidn' => '987654321',
            'password' => bcrypt('res987654321'),
            'role' => 'user',
            'is_respondent' => true,
        ]);

        $response = $this->post('/respondent', [
            'name' => 'Different Name',
            'nim' => '987654321',
        ]);

        // Assert session has errors on the 'nim' field
        $response->assertSessionHasErrors(['nim']);
        $this->assertGuest();
    }

    /**
     * Test respondent logout redirects to /respondent.
     */
    public function test_respondent_logout_redirect(): void
    {
        $user = User::create([
            'username' => '123456789',
            'name' => 'John Doe',
            'nim_nidn' => '123456789',
            'password' => bcrypt('res123456789'),
            'role' => 'user',
            'is_respondent' => true,
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/respondent');
    }

    /**
     * Test normal user logout redirects to /login.
     */
    public function test_normal_user_logout_redirect(): void
    {
        $user = User::create([
            'username' => 'normaluser',
            'name' => 'Normal User',
            'password' => bcrypt('password'),
            'role' => 'user',
            'is_respondent' => false,
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    /**
     * Test admin can access edit page for respondent.
     */
    public function test_admin_can_access_edit_page_for_respondent(): void
    {
        $admin = User::create([
            'username' => 'adminuser',
            'name' => 'Admin User',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $respondent = User::create([
            'username' => '123456789',
            'name' => 'Respondent Student',
            'nim_nidn' => '123456789',
            'password' => bcrypt('res123456789'),
            'role' => 'user',
            'is_respondent' => true,
        ]);

        $response = $this->actingAs($admin)->get("/admin/users/{$respondent->id}/edit");

        $response->assertStatus(200);
        $response->assertSee('Edit Data Responden');
        $response->assertSee('Respondent Student');
    }

    /**
     * Test admin cannot access edit page for non-respondent.
     */
    public function test_admin_cannot_access_edit_page_for_non_respondent(): void
    {
        $admin = User::create([
            'username' => 'adminuser',
            'name' => 'Admin User',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $normalUser = User::create([
            'username' => 'normaluser',
            'name' => 'Normal User',
            'password' => bcrypt('password'),
            'role' => 'user',
            'is_respondent' => false,
        ]);

        $response = $this->actingAs($admin)->get("/admin/users/{$normalUser->id}/edit");

        $response->assertStatus(403);
    }

    /**
     * Test admin can update respondent name and nim.
     */
    public function test_admin_can_update_respondent_name_and_nim(): void
    {
        $admin = User::create([
            'username' => 'adminuser',
            'name' => 'Admin User',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $respondent = User::create([
            'username' => '123456789',
            'name' => 'Respondent Student',
            'nim_nidn' => '123456789',
            'password' => bcrypt('res123456789'),
            'role' => 'user',
            'is_respondent' => true,
        ]);

        $response = $this->actingAs($admin)->put("/admin/users/{$respondent->id}", [
            'name' => 'Updated Name',
            'nim' => '123456789', // NIM unchanged
        ]);

        $response->assertRedirect('/admin/users');
        
        $respondent->refresh();
        $this->assertEquals('Updated Name', $respondent->name);
        $this->assertEquals('123456789', $respondent->username);
        
        // Password should be unchanged, checking with original password
        $this->assertTrue(\Hash::check('res123456789', $respondent->password));
    }

    /**
     * Test admin updating respondent nim also updates their password.
     */
    public function test_admin_updating_respondent_nim_updates_password(): void
    {
        $admin = User::create([
            'username' => 'adminuser',
            'name' => 'Admin User',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $respondent = User::create([
            'username' => '123456789',
            'name' => 'Respondent Student',
            'nim_nidn' => '123456789',
            'password' => bcrypt('res123456789'),
            'role' => 'user',
            'is_respondent' => true,
        ]);

        $response = $this->actingAs($admin)->put("/admin/users/{$respondent->id}", [
            'name' => 'Respondent Student',
            'nim' => '999999999', // NIM changed
        ]);

        $response->assertRedirect('/admin/users');

        $respondent->refresh();
        $this->assertEquals('999999999', $respondent->username);
        $this->assertEquals('999999999', $respondent->nim_nidn);
        
        // Password must be updated to res+new_nim
        $this->assertTrue(\Hash::check('res999999999', $respondent->password));
    }
}
