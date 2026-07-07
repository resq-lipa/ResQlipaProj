<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PasswordResetFlowTest extends TestCase
{
    public function test_reset_password_requires_a_reasonable_combination(): void
    {
        $validator = Validator::make([
            'password' => 'password',
            'password_confirmation' => 'password',
        ], [
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
            ],
        ]);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_reset_password_accepts_letters_and_numbers(): void
    {
        $validator = Validator::make([
            'password' => 'Password2',
            'password_confirmation' => 'Password2',
        ], [
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
            ],
        ]);

        $this->assertFalse($validator->fails());
    }
}
