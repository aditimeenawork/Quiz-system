<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_landing_page_links(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Go to Admin Panel');
        $response->assertSee('Go to User Quiz Section');
        $response->assertSee(route('admin.login'));
        $response->assertSee(route('user.login'));
    }

    public function test_login_pages_redirect_without_authentication(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Admin Login')
            ->assertSee('does not authenticate users');

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@example.com',
            'password' => 'anything',
        ])->assertRedirect(route('admin.quizzes.index'));

        $this->get(route('user.login'))
            ->assertOk()
            ->assertSee('User Login')
            ->assertSee('Your name')
            ->assertSee('does not authenticate users');

        $this->post(route('user.login.submit'), [
            'name' => 'Learner',
            'email' => 'user@example.com',
            'password' => 'anything',
        ])->assertRedirect(route('quizzes.index'));

        $this->assertSame('Learner', session('quiz_user_name'));
        $this->assertSame('user@example.com', session('quiz_user_email'));
    }

    public function test_fake_logout_routes_return_to_landing_page(): void
    {
        $this->post(route('admin.logout'))
            ->assertRedirect(route('landing'));

        $this->post(route('user.logout'))
            ->assertRedirect(route('landing'));
    }
}
