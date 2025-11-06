<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneAuthTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_shows_the_phone_login_form()
    {
        $this->get('/login-phone')->assertStatus(200);
    }

    /** @test */
    public function it_creates_user_and_prepares_otp_in_wa_me_mode()
    {
        config(['whatsapp.mode' => 'wa_me', 'whatsapp.receiver' => '5491122334455']);

        $resp = $this->post('/login-phone', [
            'phone' => '+5491112345678',
        ]);

        $resp->assertRedirect('/verify-otp');
        $this->assertDatabaseHas('users', ['phone' => '+5491112345678']);
    }
}
