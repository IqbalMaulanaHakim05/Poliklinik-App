<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilePasswordTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create(['nama' => 'Pengguna', 'email' => $role.'@example.test', 'password' => 'old-password', 'role' => $role, 'remember_token' => 'old-token']);
    }

    public function test_every_role_can_change_own_password_and_login_with_the_new_password(): void
    {
        foreach (['admin', 'dokter', 'pasien'] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee('Password Lama')->assertSee('Konfirmasi Password Baru');
            $this->put(route('profile.password'), [
                'current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password', 'role' => 'admin',
            ])->assertRedirect(route('profile.edit'))->assertSessionHas('success', 'Password berhasil diganti.');
            $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
            $this->assertFalse(Hash::check('old-password', $user->fresh()->password));
            $this->assertNotSame('old-token', $user->fresh()->remember_token);
            $this->assertSame($role, $user->fresh()->role);
            $this->post(route('logout'));
            $this->post('/login', ['email' => $user->email, 'password' => 'old-password'])->assertSessionHasErrors('email');
            $this->post('/login', ['email' => $user->email, 'password' => 'new-password'])->assertRedirect('/'.$role.'/dashboard');
            $this->post(route('logout'));
        }
    }

    public function test_wrong_current_password_confirmation_and_weak_password_do_not_change_the_account(): void
    {
        $user = $this->user('pasien');
        $this->actingAs($user);
        foreach ([
            ['incorrect', 'new-password', 'new-password', 'current_password'],
            ['old-password', 'new-password', 'different', 'password_confirmation'],
            ['old-password', 'short', 'short', 'password'],
            ['old-password', 'old-password', 'old-password', 'password'],
        ] as [$old, $new, $confirmation, $field]) {
            $this->from(route('profile.edit'))->put(route('profile.password'), [
                'current_password' => $old, 'password' => $new, 'password_confirmation' => $confirmation,
            ])->assertRedirect(route('profile.edit'))->assertSessionHasErrors($field);
            $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
            $this->assertNull(session()->getOldInput('current_password'));
            $this->assertNull(session()->getOldInput('password'));
        }
    }

    public function test_guests_cannot_open_or_submit_the_password_form(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->put(route('profile.password'), [])->assertRedirect(route('login'));
    }
}
