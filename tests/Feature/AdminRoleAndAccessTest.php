<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoleAndAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user', bool $active = true): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => $active,
        ]);
    }

    private function attachProfile(User $user): void
    {
        UserProfile::create([
            'user_id' => $user->id,
            'gender' => 'pria',
            'height_cm' => 170,
            'current_weight_kg' => 65,
            'target_weight_kg' => 62,
            'fitness_level' => 'beginner',
            'activity_level' => 'light',
            'goal_type' => 'lose_weight',
        ]);
    }

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_superadmin_login_redirects_to_admin_dashboard(): void
    {
        $superadmin = $this->makeUser('superadmin');

        $response = $this->post('/login', [
            'email' => $superadmin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($superadmin);
    }

    public function test_regular_user_login_redirects_to_user_dashboard(): void
    {
        $user = $this->makeUser('user');

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_sees_panel_admin_link_on_member_pages(): void
    {
        $admin = $this->makeUser('admin');
        $this->attachProfile($admin);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Panel Admin');
    }

    public function test_regular_user_does_not_see_panel_admin_link(): void
    {
        $user = $this->makeUser('user');
        $this->attachProfile($user);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Panel Admin');
    }

    public function test_superadmin_can_change_user_role_and_validate_input(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $user = $this->makeUser('user');
        $admin = $this->makeUser('admin');

        $this->actingAs($superadmin)
            ->patch(route('admin.users.role', $user), ['role' => 'admin'])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('admin', $user->fresh()->role);

        $this->actingAs($superadmin)
            ->patch(route('admin.users.role', $user), ['role' => 'user'])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('user', $user->fresh()->role);

        // Role di luar user/admin ditolak
        $this->actingAs($superadmin)
            ->patch(route('admin.users.role', $user), ['role' => 'superadmin'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('user', $user->fresh()->role);

        // Superadmin tidak dapat mengubah peran sendiri
        $this->actingAs($superadmin)
            ->patch(route('admin.users.role', $superadmin), ['role' => 'user'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('superadmin', $superadmin->fresh()->role);

        // Peran superadmin lain juga tidak dapat diubah
        $otherSuperadmin = $this->makeUser('superadmin');
        $this->actingAs($superadmin)
            ->patch(route('admin.users.role', $otherSuperadmin), ['role' => 'admin'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('superadmin', $otherSuperadmin->fresh()->role);

        // Pastikan admin biasa tetap tidak bisa diubah perannya oleh non-superadmin
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_regular_admin_cannot_change_roles(): void
    {
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user');

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $user), ['role' => 'admin'])
            ->assertStatus(403);
        $this->assertSame('user', $user->fresh()->role);

        $this->actingAs($user)
            ->patch(route('admin.users.role', $user), ['role' => 'admin'])
            ->assertStatus(403);
        $this->assertSame('user', $user->fresh()->role);
    }

    public function test_status_toggle_protects_admin_and_superadmin_accounts(): void
    {
        $admin = $this->makeUser('admin');
        $otherAdmin = $this->makeUser('admin');
        $superadmin = $this->makeUser('superadmin');
        $user = $this->makeUser('user');

        // Admin biasa tidak bisa menonaktifkan admin lain maupun superadmin
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle', $otherAdmin))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertTrue($otherAdmin->fresh()->is_active);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle', $superadmin))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertTrue($superadmin->fresh()->is_active);

        // Superadmin dapat menonaktifkan admin, tetapi bukan superadmin
        $this->actingAs($superadmin)
            ->patch(route('admin.users.toggle', $otherAdmin))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse($otherAdmin->fresh()->is_active);

        $otherSuperadmin = $this->makeUser('superadmin');
        $this->actingAs($superadmin)
            ->patch(route('admin.users.toggle', $otherSuperadmin))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertTrue($otherSuperadmin->fresh()->is_active);

        // Admin tetap dapat menonaktifkan pengguna biasa
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle', $user))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_admin_users_page_shows_role_controls_only_for_superadmin(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $admin = $this->makeUser('admin');
        $user = $this->makeUser('user');

        $this->actingAs($superadmin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('name="role"', false);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertDontSee('name="role"', false);

        $this->assertNotNull($user->id);
    }
}
