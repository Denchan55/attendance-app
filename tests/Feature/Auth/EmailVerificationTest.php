<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;


class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;
    /**
     * テストケース　ID16-1
     */
    public function test_会員登録後に認証メールが送信される(): void
    {
        Notification::fake();

        $this->post('/register',[
            'name'=> 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123'
        ]);

        $user = User::where('email','test@example.com')->first();

        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
