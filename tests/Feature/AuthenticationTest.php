<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AdmissionOnOff;
use App\Models\SchoolClass;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk()->assertSee('Welcome back');
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk()->assertSee('Admission Application');
    }

    public function test_guest_can_submit_an_admission_application(): void
    {
        $payload = $this->openAdmissionAndBuildPayload();

        $this->post('/register', $payload)
            ->assertRedirectContains('/admission/receipt/')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('admission_applications', [
            'student_name_en' => 'Jahanara Begum',
            'guardian_phone' => '01712345678',
            'status' => AdmissionApplication::STATUS_PENDING,
        ]);

        $this->assertGuest();
    }

    public function test_admission_requires_core_fields(): void
    {
        $this->post('/register', [])->assertSessionHasErrors([
            'academic_year_id',
            'school_class_id',
            'preferred_shift_id',
            'student_name_bn',
            'student_name_en',
            'guardian_name',
            'guardian_phone',
            'father_name_bn',
            'mother_name_bn',
        ]);

        $this->assertDatabaseCount('admission_applications', 0);
    }

    public function test_admission_rejects_an_invalid_guardian_phone(): void
    {
        $payload = $this->openAdmissionAndBuildPayload();
        $payload['guardian_phone'] = '12345';

        $this->post('/register', $payload)->assertSessionHasErrors('guardian_phone');

        $this->assertDatabaseCount('admission_applications', 0);
    }

    public function test_admission_rejects_an_invalid_date_of_birth(): void
    {
        $payload = $this->openAdmissionAndBuildPayload();
        $payload['date_of_birth'] = '2099-01-01';

        $this->post('/register', $payload)->assertSessionHasErrors('date_of_birth');
    }

    public function test_users_can_authenticate_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'teacher@example.com',
            'password' => 'Str0ng!Passphrase2026',
        ]);

        $this->post('/login', [
            'login' => 'teacher@example.com',
            'password' => 'Str0ng!Passphrase2026',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_users_cannot_authenticate_with_an_invalid_password(): void
    {
        User::factory()->create(['email' => 'teacher@example.com']);

        $this->from('/login')->post('/login', [
            'login' => 'teacher@example.com',
            'password' => 'wrong-password',
        ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_authenticated_users_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_authenticated_users_are_redirected_away_from_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect('/dashboard');
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $payload = [
            'login' => 'nobody@example.com',
            'password' => 'wrong-password',
        ];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', $payload)->assertSessionHasErrors('login');
        }

        $this->post('/login', $payload)->assertStatus(429);
    }

    /**
     * @return array<string, mixed>
     */
    private function openAdmissionAndBuildPayload(): array
    {
        AdmissionOnOff::firstOrCreate(
            ['id' => 1],
            ['is_on' => true, 'deadline' => null]
        );

        $year = AcademicYear::create([
            'academic_year_name' => '2026-2027',
            'year' => 2026,
            'is_current' => true,
        ]);

        $schoolClass = SchoolClass::create([
            'school_class_name' => 'Class 6',
            'numeric_value' => 6,
        ]);

        $shift = Shift::create(['shift_name' => 'Morning']);

        return [
            'academic_year_id' => $year->id,
            'school_class_id' => $schoolClass->id,
            'preferred_shift_id' => $shift->id,
            'student_name_bn' => 'জাহানারা বেগম',
            'student_name_en' => 'Jahanara Begum',
            'gender' => 'female',
            'date_of_birth' => '2015-05-10',
            'religion' => 'islam',
            'present_address' => 'Village Care Center, Mymensingh',
            'guardian_name' => 'Abdul Karim',
            'guardian_relation' => 'father',
            'guardian_phone' => '01712345678',
            'father_name_bn' => 'আব্দুল করিম',
            'father_name_en' => 'Abdul Karim',
            'mother_name_bn' => 'মারিয়া বেগম',
            'mother_name_en' => 'Maria Begum',
        ];
    }
}
