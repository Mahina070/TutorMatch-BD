<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('TutorMatch BD')
            ->assertSee('Browse verified tutors');
    }

    public function test_student_and_tutor_menus_offer_notifications_and_tutor_review_dashboard(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('id="s6"', false)
            ->assertSee('data-requirement', false)
            ->assertSee('student-notification-count')
            ->assertSee('tutor-notification-count')
            ->assertSee('data-notification-menu', false)
            ->assertSee('data-pane="p3"', false)
            ->assertDontSee('id="notices"', false)
            ->assertDontSee('id="notices2"', false)
            ->assertDontSee('>Reviews</a>', false);
    }
}
