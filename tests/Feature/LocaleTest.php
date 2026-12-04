<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_switch_to_bengali(): void
    {
        $this->post('/language', ['locale' => 'bn'])->assertRedirect();

        $this->assertSame('bn', session('locale'));

        // The new language is applied on the following request.
        $this->get('/')->assertOk()->assertSee('নোটিশ বোর্ড');
    }

    public function test_invalid_locale_is_rejected(): void
    {
        $response = $this->from('/')->post('/language', ['locale' => 'fr']);

        $response->assertRedirect('/');
        $response->assertSessionHasErrors('locale');
        $this->assertNotSame('fr', session('locale'));
    }

    public function test_bengali_strings_are_rendered_on_public_page(): void
    {
        $this->withSession(['locale' => 'bn'])
            ->get('/')
            ->assertOk()
            ->assertSee('নোটিশ বোর্ড')
            ->assertSee('ভাষা');
    }

    public function test_auth_error_message_is_bengali(): void
    {
        $this->withSession(['locale' => 'bn'])->post('/login', [
            'login' => 'wrong@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors([
            'login' => 'এই তথ্যগুলো আমাদের রেকর্ডের সাথে মিলছে না।',
        ]);
    }

    public function test_validation_messages_are_bengali(): void
    {
        // /register is the public admission form, not Fortify registration.
        $this->withSession(['locale' => 'bn'])
            ->post('/register', [])
            ->assertSessionHasErrors(['student_name_en', 'guardian_phone']);

        $this->assertStringContainsString(
            'ক্ষেত্রটি আবশ্যক।',
            session('errors')->first('student_name_en')
        );
    }
}
