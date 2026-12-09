<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        $this->travelTo(now()->setDate(2026, 12, 9));
        $this->seed();
    }

    public function test_seed_has_exact_quota_rows_and_preserves_department_links(): void
    {
        $first = DB::table('departments')->pluck('token', 'name');
        $this->seed();
        $this->assertSame($first->all(), DB::table('departments')->pluck('token', 'name')->all());
        $this->assertSame(23, $first->count());
        $this->assertSame(168, (int) DB::table('departments')->sum('quota'));
        $this->assertDatabaseHas('departments', ['name' => 'Teknologi Maklumat', 'quota' => 6]);
    }

    public function test_invitation_shows_department_and_rejects_unknown_token(): void
    {
        $this->get($this->invitation(3))->assertOk()->assertSee('Pejabat Timbalan Setiausaha')
            ->assertSee('og:image')->assertSee('Pengesahan kehadiran');
        $this->get('/jemputan/'.str_repeat('f', 48))->assertNotFound();
    }

    public function test_staff_cannot_register_twice_even_with_another_department_link(): void
    {
        $this->submit(1, 'abc-01')->assertStatus(303);
        $this->submit(1, 'ABC-01')->assertStatus(303);
        $this->submit(2, 'abc-01')->assertStatus(303);
        $this->assertDatabaseCount('rsvps', 1);
        $this->assertDatabaseHas('rsvps', ['department_id' => 1, 'staff_no' => 'ABC-01', 'status' => 'pending']);
    }

    public function test_pic_cannot_exceed_quota_and_released_seat_can_be_reused(): void
    {
        $this->submit(3, 'A1')->assertStatus(303);
        $this->submit(3, 'A2')->assertStatus(303);
        $first = DB::table('rsvps')->where('staff_no', 'A1')->value('id');
        $second = DB::table('rsvps')->where('staff_no', 'A2')->value('id');
        $this->actingAs(User::factory()->create(['role' => 'pic', 'department_id' => 3]));
        $this->post(route('decide', $first), ['decision' => 'approved'])->assertStatus(303);
        $this->post(route('decide', $first), ['decision' => 'approved'])->assertStatus(303);
        $this->post(route('decide', $second), ['decision' => 'approved'])->assertSessionHasErrors('decision');
        $this->assertDatabaseHas('rsvps', ['id' => $second, 'status' => 'pending']);
        $this->post(route('decide', $first), ['decision' => 'rejected'])->assertStatus(303);
        $this->post(route('decide', $second), ['decision' => 'approved'])->assertStatus(303);
        $this->assertDatabaseHas('rsvps', ['id' => $second, 'status' => 'approved']);
    }

    public function test_management_is_restricted_to_authorized_roles_and_departments(): void
    {
        $this->submit(2, 'OTHER')->assertStatus(303);
        $id = DB::table('rsvps')->value('id');
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'pic', 'department_id' => 1]));
        $this->get(route('dashboard', ['department' => 2]))->assertOk()->assertDontSee('OTHER');
        $this->post(route('decide', $id), ['decision' => 'approved'])->assertForbidden();
        $this->get(route('export'))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertSee('OTHER');
        $this->assertStringContainsString('OTHER', $this->get(route('export'))->assertOk()->streamedContent());
    }

    public function test_directory_requires_matching_department_and_signed_post_to_verify(): void
    {
        DB::table('staff')->insert(['staff_no' => 'MBIP-01', 'department_id' => 1, 'name' => 'Nama Rasmi', 'email' => 'staff@example.test']);
        $this->submit(2, 'MBIP-01')->assertSessionHasErrors('staff_no');
        $this->submit(1, 'MBIP-01')->assertStatus(303);
        $id = DB::table('rsvps')->value('id');
        $this->assertDatabaseHas('rsvps', ['id' => $id, 'name' => 'Nama Rasmi', 'status' => 'unverified']);
        $this->actingAs(User::factory()->create(['role' => 'pic', 'department_id' => 1]));
        $this->post(route('decide', $id), ['decision' => 'approved'])->assertSessionHasErrors('decision');
        $this->post(route('verify', $id))->assertForbidden();
        $mail = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('staff@example.test', $mail->getTo()[0]->getAddress());
        $link = trim(last(explode("\n", $mail->getTextBody())));
        $this->get($link)->assertOk();
        $this->assertDatabaseHas('rsvps', ['id' => $id, 'status' => 'unverified']);
        $this->post($link)->assertStatus(303);
        $this->assertDatabaseHas('rsvps', ['id' => $id, 'status' => 'pending']);
    }

    private function invitation(int $department): string
    {
        return route('invitation', DB::table('departments')->where('id', $department)->value('token'));
    }

    private function submit(int $department, string $staffNumber)
    {
        return $this->post($this->invitation($department), ['name' => 'Nama Ujian', 'staff_no' => $staffNumber, 'attendance' => 'yes']);
    }
}
