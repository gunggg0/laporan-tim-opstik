<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_filter_create_edit_change_roles_and_delete_other_users(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'superadmin',
            'full_name' => 'Super Admin',
        ]);

        User::factory()->pimpinan()->create([
            'username' => 'kapus_ti',
            'full_name' => 'Kepala Pusat',
        ]);

        User::factory()->anggota()->create([
            'username' => 'budi_anggota',
            'full_name' => 'Budi Anggota',
        ]);

        // Index + search + role filter
        $this->actingAs($admin)
            ->get('/users')
            ->assertOk()
            ->assertSee('Kelola Anggota')
            ->assertSee('Member')
            ->assertSee('superadmin')
            ->assertSee('kapus_ti')
            ->assertSee('budi_anggota');

        $this->actingAs($admin)
            ->get('/users?search=kapus_ti&role=pimpinan')
            ->assertOk()
            ->assertSee('kapus_ti')
            ->assertDontSee('budi_anggota');

        // Store new user as anggota
        $this->actingAs($admin)
            ->post('/users', [
                'username' => 'personel_baru',
                'full_name' => 'Personel Baru OpsTIK',
                'email' => 'personel@opstik.local',
                'role' => 'anggota',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $created = User::query()->where('username', 'personel_baru')->firstOrFail();
        $this->assertSame('anggota', $created->role);
        $this->assertTrue(Hash::check('rahasia123', $created->password));

        // Update user: promote anggota -> pimpinan without changing password
        $this->actingAs($admin)
            ->put("/users/{$created->id}", [
                'username' => 'personel_baru',
                'full_name' => 'Personel Jadi Pimpinan',
                'email' => 'pimpinan.baru@opstik.local',
                'role' => 'pimpinan',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $created->refresh();
        $this->assertSame('pimpinan', $created->role);
        $this->assertSame('Personel Jadi Pimpinan', $created->full_name);
        $this->assertTrue(Hash::check('rahasia123', $created->password));

        // Update user: promote pimpinan -> admin and reset password
        $this->actingAs($admin)
            ->put("/users/{$created->id}", [
                'username' => 'personel_baru',
                'full_name' => 'Personel Jadi Admin',
                'email' => 'admin.baru@opstik.local',
                'role' => 'admin',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $created->refresh();
        $this->assertSame('admin', $created->role);
        $this->assertTrue(Hash::check('passwordbaru123', $created->password));

        // Delete other user
        $this->actingAs($admin)
            ->delete("/users/{$created->id}")
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }

    public function test_admin_cannot_demote_or_delete_self(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'admin_utama',
            'full_name' => 'Admin Utama',
            'email' => 'admin.utama@opstik.local',
        ]);

        foreach (['anggota', 'pimpinan'] as $targetRole) {
            $this->actingAs($admin)
                ->from('/users')
                ->put("/users/{$admin->id}", [
                    'username' => 'admin_utama',
                    'full_name' => 'Admin Utama',
                    'email' => 'admin.utama@opstik.local',
                    'role' => $targetRole,
                ])
                ->assertRedirect('/users')
                ->assertSessionHasErrors('role');

            $this->assertDatabaseHas('users', [
                'id' => $admin->id,
                'role' => 'admin',
            ]);
        }

        $this->actingAs($admin)
            ->from('/users')
            ->delete("/users/{$admin->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
        ]);
    }

    public function test_anggota_and_pimpinan_receive_403_on_user_management_routes(): void
    {
        $anggota = User::factory()->anggota()->create();
        $pimpinan = User::factory()->pimpinan()->create();
        $target = User::factory()->anggota()->create(['username' => 'target_user']);

        foreach ([$anggota, $pimpinan] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get('/users')->assertForbidden();

            $this->actingAs($nonAdmin)->post('/users', [
                'username' => 'ilegal_user',
                'full_name' => 'User Ilegal',
                'role' => 'anggota',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])->assertForbidden();

            $this->actingAs($nonAdmin)->put("/users/{$target->id}", [
                'username' => 'target_user',
                'full_name' => 'Diubah Ilegal',
                'role' => 'admin',
            ])->assertForbidden();

            $this->actingAs($nonAdmin)->delete("/users/{$target->id}")->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['username' => 'ilegal_user']);
        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'role' => 'anggota',
        ]);
    }

    public function test_kelola_anggota_navigation_is_visible_only_for_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $anggota = User::factory()->anggota()->create();
        $pimpinan = User::factory()->pimpinan()->create();

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('Kelola Anggota');

        $this->actingAs($anggota)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Kelola Anggota');

        $this->actingAs($pimpinan)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Kelola Anggota');
    }
}
