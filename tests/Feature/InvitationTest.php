<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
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

    public function test_shared_invitation_replaces_department_links_and_rejects_unknown_tokens(): void
    {
        $this->get($this->invitation(3))->assertRedirect(route('shared'));
        $this->get(route('shared'))->assertOk()->assertSee('5 Rejab 1448')->assertSee('Pengesahan kehadiran');
        $this->get('/jemputan/'.str_repeat('f', 48))->assertNotFound();
    }

    public function test_authoritative_directory_and_quota_with_duplicate_and_decline(): void
    {
        config(['services.mystaff.key' => 'unit-test']);
        Http::fake(fn ($request) => Http::response(['data' => ['no_pekerja' => basename($request->url()),
            'nama' => 'Nama Rasmi', 'jabatan' => 'Pejabat Timbalan Setiausaha']]));
        $this->postJson(route('lookup'), ['staff_no' => 'A01'])->assertExactJson(['name' => 'Nama Rasmi', 'department' => 'Pejabat Timbalan Setiausaha']);
        $yes = ['attendance' => 'yes', 'name' => 'Nama lain', 'department_id' => 1];
        $this->post(route('shared'), $yes + ['staff_no' => 'a01'])->assertStatus(303)->assertSessionHas('show_programme', true);
        $this->post(route('shared'), $yes + ['staff_no' => 'A01'])->assertStatus(303);
        $this->post(route('shared'), $yes + ['staff_no' => 'A02'])->assertSessionHasErrors('attendance');
        $this->post(route('shared'), ['staff_no' => 'A03', 'attendance' => 'no'])->assertSessionHas('show_programme', false);
        $this->assertDatabaseCount('rsvps', 2);
        $this->assertDatabaseHas('rsvps', ['staff_no' => 'A01', 'name' => 'Nama Rasmi', 'department_id' => 3, 'status' => 'approved']);
        $this->getJson(route('quotas'))->assertJsonFragment(['name' => 'Pejabat Timbalan Setiausaha', 'quota' => 1, 'used' => 1]);
        Http::assertSent(fn ($request) => $request->hasHeader('X-API-Key', 'unit-test'));
    }

    public function test_pic_cannot_exceed_quota_and_released_seat_can_be_reused(): void
    {
        $this->existing(3, 'A1');
        $this->existing(3, 'A2');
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
        $this->existing(2, 'OTHER');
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

    public function test_vip_invite_and_downloadable_report(): void
    {
        $guest = DB::table('vip_guests')->first();
        $this->get(route('vip', $guest->token))->assertSee($guest->name);
        $this->post(route('vip', $guest->token), ['attendance' => 'yes'])->assertStatus(303);
        $this->post(route('vip', $guest->token), ['attendance' => 'no'])->assertStatus(303);
        $this->assertDatabaseHas('vip_guests', ['id' => $guest->id, 'attendance' => 'yes']);
        $this->assertDatabaseCount('rsvps', 0);
        $this->actingAs(User::factory()->create(['role' => 'pic', 'department_id' => 1]))->get(route('report'))->assertForbidden();
        $pdf = $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('report'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_checkin_requires_event_day_signed_qr_and_confirmed_seat(): void
    {
        $this->existing(1, 'A1');
        $link = URL::signedRoute('checkin');
        $this->post($link, ['staff_no' => 'A1'])->assertForbidden();
        $this->travelTo(now()->setDate(2026, 12, 15)->startOfDay());
        $this->post(route('checkin'), ['staff_no' => 'A1'])->assertForbidden();
        $this->post($link, ['staff_no' => 'A1'])->assertSessionHasErrors('staff_no');
        DB::table('rsvps')->update(['status' => 'approved']);
        $this->post($link, ['staff_no' => 'A1'])->assertStatus(303);
        $stamp = DB::table('rsvps')->value('checked_in_at');
        $this->assertNotNull($stamp);
        $this->travel(2)->minutes();
        $this->post($link, ['staff_no' => 'A1'])->assertStatus(303);
        $this->assertSame($stamp, DB::table('rsvps')->value('checked_in_at'));
    }

    public function test_api_failure_does_not_allocate_a_seat(): void
    {
        config(['services.mystaff.key' => 'unit-test']);
        Http::fake(['*' => Http::response([], 403)]);
        $this->post(route('shared'), ['staff_no' => 'A01', 'attendance' => 'yes'])->assertSessionHasErrors('staff_no');
        $this->assertDatabaseCount('rsvps', 0);
    }

    private function invitation(int $department): string
    {
        return route('invitation', DB::table('departments')->where('id', $department)->value('token'));
    }

    private function existing(int $department, string $number): void
    {
        DB::table('rsvps')->insert(['department_id' => $department, 'staff_no' => $number,
            'name' => 'Nama Ujian', 'requested_status' => 'pending', 'status' => 'pending']);
    }
}
