<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllocationTest extends TestCase
{
    use RefreshDatabase;
    protected $seed = true;

    public function test_only_a_total_of_100_is_saved(): void
    {
        $user = User::first();
        $this->actingAs($user)->post('/portal/investments', ['capital' => 200000, 'percent' => [1 => 50]])->assertSessionHasErrors('percent');
        $this->assertNull($user->plan()->first());
        $this->post('/portal/investments', ['capital' => 200000, 'percent' => [1 => 60, 2 => 40]])->assertSessionHasNoErrors();
        $this->assertEquals(22.5, $user->plan()->first()->weightedReturn());
    }

    public function test_every_page_loads_and_guests_are_redirected(): void
    {
        $this->get('/portal')->assertRedirect('/portal/login');
        $this->get('/portal/login')->assertOk();
        $this->actingAs(User::first());
        foreach (['/portal', '/portal/investments', '/portal/projects', '/portal/projects/1', '/portal/analytics', '/portal/profile'] as $url) $this->get($url)->assertOk();
    }
}
