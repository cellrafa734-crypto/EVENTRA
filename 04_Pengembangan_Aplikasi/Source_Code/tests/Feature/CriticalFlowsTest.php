<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\EventRegistration;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CriticalFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_test_database_is_isolated_in_memory_sqlite(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_public_pages_render_successfully(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('events.index'))->assertOk();
        $this->get(route('facilities.public'))->assertOk();
        $this->get(route('about'))->assertOk();
    }

    public function test_super_admin_and_campus_admin_can_sign_in_with_username_or_email(): void
    {
        $super = User::factory()->superAdmin()->create(['password' => 'Password123']);
        $campus = Campus::factory()->create();
        $admin = User::factory()->adminKampus()->create(['campus_id' => $campus->id, 'password' => 'Password123']);

        $this->post(route('super.login.store'), ['login' => $super->username, 'password' => 'Password123'])
            ->assertRedirect(route('super.dashboard'));
        $this->post(route('logout'));
        $this->post(route('login.store'), ['login' => $admin->email, 'password' => 'Password123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertTrue(Hash::check('Password123', $admin->fresh()->password));
    }

    public function test_student_can_sign_in_and_roles_cannot_open_other_role_pages(): void
    {
        $campus = Campus::factory()->create();
        $student = User::factory()->create(['campus_id' => $campus->id, 'password' => 'Password123']);

        $this->post(route('login.store'), ['login' => $student->username, 'password' => 'Password123'])
            ->assertRedirect(route('student.dashboard'));
        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('super.dashboard'))->assertForbidden();
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $super = User::factory()->superAdmin()->create();
        $this->actingAs($super)->get(route('super.dashboard'))->assertOk();

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_campus_registration_stores_documents_privately_and_creates_admin(): void
    {
        Storage::fake('local');

        $this->post(route('register.campus.store'), [
            'name' => 'Kampus Uji Registrasi', 'username' => 'kampusuji', 'email' => 'registrasi@kampus.test',
            'phone' => '0274123456', 'address' => 'Jalan Pendidikan 1', 'city' => 'Yogyakarta',
            'responsible_person' => 'Nama Penanggung Jawab', 'identity_document' => UploadedFile::fake()->create('izin.pdf', 30, 'application/pdf'),
            'password' => 'Password123', 'password_confirmation' => 'Password123', 'agree' => '1',
        ])->assertRedirect(route('login'));

        $campus = Campus::where('email', 'registrasi@kampus.test')->firstOrFail();
        $admin = User::where('email', 'registrasi@kampus.test')->firstOrFail();
        $this->assertSame('pending', $campus->status);
        $this->assertFalse($admin->is_active);
        Storage::disk('local')->assertExists($campus->identity_document);
        Storage::disk('public')->assertMissing($campus->identity_document);
    }

    public function test_student_registration_is_scoped_to_an_approved_campus(): void
    {
        $campus = Campus::factory()->create(['status' => 'approved']);

        $this->post(route('register.student.store'), [
            'campus_id' => $campus->id, 'name' => 'Mahasiswa Uji', 'nim' => 'NIM-TEST-1',
            'study_program' => 'Informatika', 'username' => 'mhsuji', 'email' => 'mhsuji@kampus.test',
            'phone' => '081234567890', 'password' => 'Password123', 'password_confirmation' => 'Password123',
        ])->assertRedirect(route('student.dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'mhsuji@kampus.test', 'campus_id' => $campus->id, 'role' => 'mahasiswa']);
    }

    public function test_super_admin_approval_activates_campus_admin(): void
    {
        $campus = Campus::factory()->pending()->create();
        $admin = User::factory()->adminKampus()->inactive()->create(['campus_id' => $campus->id]);
        $super = User::factory()->superAdmin()->create();

        $this->actingAs($super)->post(route('super.campuses.approve', $campus))->assertRedirect(route('super.campuses.show', $campus));

        $this->assertSame('approved', $campus->fresh()->status);
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertDatabaseHas('notifications', ['user_id' => $admin->id, 'type' => 'campus']);
    }

    public function test_only_super_admin_can_access_private_campus_document(): void
    {
        Storage::fake('local');
        $campus = Campus::factory()->create(['status' => 'approved', 'identity_document' => 'campus-documents/private.pdf']);
        Storage::disk('local')->put($campus->identity_document, '%PDF-1.4 private test file');
        [, $admin] = $this->makeCampusAdmin();
        $super = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get(route('super.campuses.document', $campus))->assertForbidden();
        $this->actingAs($super)->get(route('super.campuses.document', $campus))->assertOk();
    }

    public function test_admin_can_create_and_publish_an_event(): void
    {
        [$campus, $admin] = $this->makeCampusAdmin();
        $category = EventCategory::create(['name' => 'Seminar', 'slug' => 'seminar', 'icon' => 'bi-mic', 'is_active' => true]);
        $date = today()->addDays(10);

        $this->actingAs($admin)->post(route('admin.events.store'), [
            'title' => 'Seminar Uji EVENTRA', 'description' => 'Deskripsi acara uji.', 'category_id' => $category->id,
            'location' => 'Aula Utama', 'event_date' => $date->toDateString(), 'start_time' => '09:00', 'end_time' => '12:00',
            'quota' => 10, 'registration_deadline' => $date->copy()->subDay()->setTime(23, 59)->toDateTimeString(),
        ])->assertRedirect(route('admin.events.index'));

        $event = Event::where('title', 'Seminar Uji EVENTRA')->firstOrFail();
        $this->assertSame('draft', $event->status);
        $this->actingAs($admin)->post(route('admin.events.publish', $event))->assertSessionHas('success');
        $this->assertSame('published', $event->fresh()->status);
    }

    public function test_event_poster_upload_is_stored_on_public_disk(): void
    {
        Storage::fake('public');
        [, $admin] = $this->makeCampusAdmin();
        $category = $this->category();
        $date = today()->addDays(10);

        $this->actingAs($admin)->post(route('admin.events.store'), [
            'title' => 'Event dengan Poster Uji', 'description' => 'Deskripsi acara uji.', 'category_id' => $category->id,
            'location' => 'Aula Utama', 'event_date' => $date->toDateString(), 'start_time' => '09:00', 'end_time' => '12:00',
            'quota' => 10, 'registration_deadline' => $date->copy()->subDay()->setTime(23, 59)->toDateTimeString(),
            'poster' => UploadedFile::fake()->image('poster.jpg'),
        ])->assertRedirect(route('admin.events.index'));

        $event = Event::where('title', 'Event dengan Poster Uji')->firstOrFail();
        Storage::disk('public')->assertExists($event->poster);
    }

    public function test_facility_photo_upload_is_stored_on_public_disk(): void
    {
        Storage::fake('public');
        [, $admin] = $this->makeCampusAdmin();

        $this->actingAs($admin)->post(route('admin.facilities.store'), [
            'name' => 'Fasilitas dengan Foto Uji', 'type' => 'aula', 'capacity' => 100,
            'location' => 'Gedung A', 'status' => 'available',
            'photo' => UploadedFile::fake()->image('facility.jpg'),
        ])->assertRedirect(route('admin.facilities.index'));

        $facility = Facility::where('name', 'Fasilitas dengan Foto Uji')->firstOrFail();
        Storage::disk('public')->assertExists($facility->photo);
    }

    public function test_facility_booking_rejects_overlaps_but_allows_adjacent_slots(): void
    {
        [$campus, $admin] = $this->makeCampusAdmin();
        $facility = Facility::create(['campus_id' => $campus->id, 'name' => 'Aula Uji', 'type' => 'aula', 'capacity' => 100, 'location' => 'Gedung A', 'status' => 'available']);
        $date = today()->addDays(2)->toDateString();
        $base = ['facility_id' => $facility->id, 'title' => 'Pemakaian Aula', 'use_date' => $date, 'notes' => null];

        $this->actingAs($admin)->post(route('admin.schedules.store'), $base + ['start_time' => '09:00', 'end_time' => '12:00'])
            ->assertRedirect(route('admin.schedules.index'));
        $this->actingAs($admin)->from(route('admin.schedules.create'))->post(route('admin.schedules.store'), $base + ['start_time' => '11:30', 'end_time' => '13:00'])
            ->assertSessionHasErrors('start_time');
        $this->actingAs($admin)->post(route('admin.schedules.store'), $base + ['start_time' => '12:00', 'end_time' => '13:00'])
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseCount('facility_schedules', 2);
    }

    public function test_student_registration_respects_quota_and_ticket_ownership(): void
    {
        [$campus] = $this->makeCampusAdmin();
        $category = EventCategory::create(['name' => 'Seminar', 'slug' => 'seminar', 'icon' => 'bi-mic', 'is_active' => true]);
        $event = Event::factory()->create(['campus_id' => $campus->id, 'category_id' => $category->id, 'created_by' => User::factory()->adminKampus()->create(['campus_id' => $campus->id])->id, 'quota' => 1]);
        $student = User::factory()->create(['campus_id' => $campus->id]);
        $anotherStudent = User::factory()->create(['campus_id' => $campus->id]);

        $this->actingAs($student)->post(route('student.events.register', $event))->assertRedirect(route('student.events.show', $event));
        $registration = EventRegistration::where('event_id', $event->id)->where('user_id', $student->id)->firstOrFail();
        $this->actingAs($student)->get(route('student.registrations.ticket', $registration))->assertOk();
        $this->actingAs($anotherStudent)->get(route('student.registrations.ticket', $registration))->assertNotFound();
        $this->actingAs($anotherStudent)->from(route('student.events.show', $event))->post(route('student.events.register', $event))->assertSessionHasErrors('event');

        $this->assertDatabaseCount('event_registrations', 1);
    }

    public function test_participant_csv_export_includes_utf8_bom_and_filtered_participant(): void
    {
        [$campus, $admin] = $this->makeCampusAdmin();
        $category = EventCategory::create(['name' => 'Seminar', 'slug' => 'seminar', 'icon' => 'bi-mic', 'is_active' => true]);
        $creator = User::factory()->adminKampus()->create(['campus_id' => $campus->id]);
        $event = Event::factory()->create(['campus_id' => $campus->id, 'category_id' => $category->id, 'created_by' => $creator->id]);
        $student = User::factory()->create(['campus_id' => $campus->id, 'name' => 'Peserta Uji', 'nim' => 'NIM-CSV-1']);
        $registration = EventRegistration::create(['event_id' => $event->id, 'user_id' => $student->id, 'ticket_code' => 'EVT-CSV0001', 'status' => 'registered', 'registered_at' => now()]);

        $response = $this->actingAs($admin)->get(route('admin.events.participants.export', $event));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Peserta Uji', $content);
        $this->assertSame($event->id, $registration->event_id);
    }

    public function test_seeding_does_not_reset_existing_super_admin_password(): void
    {
        $admin = User::factory()->superAdmin()->create(['email' => 'superadmin@eventra.test', 'password' => 'OriginalPassword123']);

        $this->seed(\Database\Seeders\SuperAdminSeeder::class);

        $this->assertTrue(Hash::check('OriginalPassword123', $admin->fresh()->password));
        $this->assertSame(1, User::where('email', 'superadmin@eventra.test')->count());
    }

    private function makeCampusAdmin(): array
    {
        $campus = Campus::factory()->create(['status' => 'approved']);
        $admin = User::factory()->adminKampus()->create(['campus_id' => $campus->id]);

        return [$campus, $admin];
    }
}
