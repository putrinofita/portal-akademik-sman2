<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LetterAttachment;
use App\Models\LetterRequest;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoDataSeeder::class);
    }

    public function test_demo_user_can_login_and_logout(): void
    {
        $response = $this->post(route('login.store'), [
            'email' => 'tu@demo.local',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Mode Demo / Data Simulasi');

        $this->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->role(UserRole::Tu)->create([
            'email' => 'nonaktif@demo.local',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_rbac_blocks_unauthorized_role_routes(): void
    {
        $student = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();
        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk();
        $this->actingAs($student)
            ->get(route('admin.users.index'))
            ->assertForbidden();
        $this->actingAs($student)
            ->get(route('tu.dashboard'))
            ->assertForbidden();
        $this->actingAs($student)
            ->get(route('headmaster.dashboard'))
            ->assertForbidden();

        $admin = User::query()->where('email', 'admin@demo.local')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('tu.dashboard'))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('operator.dashboard'))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('headmaster.dashboard'))
            ->assertOk();
        $this->actingAs($admin)
            ->get(route('curriculum.dashboard'))
            ->assertOk();
    }

    public function test_policies_prevent_idor_for_students(): void
    {
        $siswa1 = User::query()->where('email', 'siswa1@demo.local')->firstOrFail();
        $siswa2 = User::query()->where('email', 'siswa2@demo.local')->firstOrFail();
        $tu = User::query()->where('email', 'tu@demo.local')->firstOrFail();

        $reqSiswa1 = LetterRequest::query()->where('tracking_code', 'SKSA-2026-0001')->firstOrFail();
        $reqSiswa2 = LetterRequest::query()->where('tracking_code', 'SKSA-2026-0005')->firstOrFail();
        $studentOther = Student::query()->where('nisn', '0081112234')->firstOrFail();

        $attachmentSiswa1 = LetterAttachment::query()->create([
            'letter_request_id' => $reqSiswa1->id,
            'doc_type' => 'surat_undangan',
            'disk' => 'local',
            'path' => 'requests/demo/undangan.pdf',
            'original_name' => 'undangan.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
        ]);

        $this->assertTrue(Gate::forUser($siswa1)->allows('view', $reqSiswa1));
        $this->assertFalse(Gate::forUser($siswa1)->allows('view', $reqSiswa2));
        $this->assertFalse(Gate::forUser($siswa1)->allows('view', $studentOther));
        $this->assertTrue(Gate::forUser($siswa1)->allows('download', $attachmentSiswa1));
        $this->assertFalse(Gate::forUser($siswa2)->allows('download', $attachmentSiswa1));
        $this->assertTrue(Gate::forUser($tu)->allows('download', $attachmentSiswa1));
    }

    public function test_inactive_student_dashboard_displays_warning(): void
    {
        $siswa2 = User::query()->where('email', 'siswa2@demo.local')->firstOrFail();

        $this->actingAs($siswa2)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Tidak Aktif')
            ->assertSee('diblokir');
    }
}
