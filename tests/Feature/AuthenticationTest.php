<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function registrationData(): array
    {
        return ['nama' => 'Pasien Uji', 'alamat' => 'Alamat pengujian', 'no_ktp' => '9999999999999001', 'no_hp' => '080000000001', 'email' => 'test@example.test', 'password' => 'password123', 'password_confirmation' => 'password123'];
    }

    public function test_registration_creates_patient_with_hashed_password(): void
    {
        $this->post('/register', $this->registrationData() + ['role' => 'admin'])->assertRedirect('/login')->assertSessionHas('success');
        $user = User::where('email', 'test@example.test')->firstOrFail();
        $this->assertSame('pasien', $user->role);
        $this->assertNotEmpty($user->no_rm);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->get('/login')->assertSee('Registrasi berhasil! Silakan login.');
    }

    public function test_registration_rejects_mismatched_confirmation(): void
    {
        $data = $this->registrationData();
        $data['password_confirmation'] = 'different';
        $this->post('/register', $data)->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_patient_medical_record_numbers_are_generated_and_legacy_blanks_are_repaired(): void
    {
        $patient = User::create(['nama' => 'Pasien', 'email' => 'patient@example.test', 'password' => 'password123', 'role' => 'pasien']);
        $this->assertNotEmpty($patient->fresh()->no_rm);

        // Simulate an account created by the old seeder without a medical record number.
        User::query()->whereKey($patient->id)->update(['no_rm' => null]);
        $this->actingAs($patient->fresh())->get(route('pasien.daftar'))->assertOk();
        $number = $patient->fresh()->no_rm;
        $this->assertNotEmpty($number);
        $this->get(route('pasien.daftar'))->assertOk()->assertSee($number);
        $this->assertSame($number, $patient->fresh()->no_rm);

        $existing = User::create(['nama' => 'Pasien Lama', 'email' => 'existing@example.test', 'password' => 'password123', 'role' => 'pasien', 'no_rm' => '202601-099']);
        $this->actingAs($existing)->get(route('pasien.daftar'))->assertOk()->assertSee('202601-099');
        $this->assertSame('202601-099', $existing->fresh()->no_rm);

        $doctor = User::create(['nama' => 'Dokter', 'email' => 'doctor@example.test', 'password' => 'password123', 'role' => 'dokter']);
        $this->assertNull($doctor->fresh()->no_rm);
    }

    public function test_registration_rejects_duplicate_email_and_identity(): void
    {
        $this->post('/register', $this->registrationData());
        $this->post('/register', $this->registrationData())->assertSessionHasErrors(['email', 'no_ktp']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_redirects_each_role_and_blocks_other_dashboards(): void
    {
        foreach (['admin', 'dokter', 'pasien'] as $role) {
            $user = User::create(['nama' => $role, 'email' => $role.'@example.test', 'password' => Hash::make('password123'), 'role' => $role]);
            $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertRedirect('/'.$role.'/dashboard');
            $this->assertAuthenticatedAs($user);
            $this->get('/'.$role.'/dashboard')->assertOk();
            $this->get('/dashboard')->assertRedirect('/'.$role.'/dashboard');
            foreach (array_diff(['admin', 'dokter', 'pasien'], [$role]) as $otherRole) {
                $this->get('/'.$otherRole.'/dashboard')->assertForbidden();
            }
            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $this->post('/login', ['email' => 'unknown@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['admin', 'dokter', 'pasien'] as $role) {
            $this->get('/'.$role.'/dashboard')->assertRedirect('/login');
        }
    }
}
