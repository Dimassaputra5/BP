<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Notification;
use App\Models\Paper;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Speaker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class CoreFlowsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'participant', string $email = 'user@fst.ac.id'): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
            'nim_nip' => '2201010099',
            'phone' => '081200001111',
            'institution' => 'FST',
        ]);
    }

    private function makeEvent(User $admin, array $overrides = []): Event
    {
        $category = Category::firstOrCreate(
            ['slug' => 'konferensi'],
            ['name_id' => 'Konferensi', 'name_en' => 'Conference']
        );

        return Event::create([
            'category_id' => $category->id,
            'created_by' => $admin->id,
            'title' => 'Konferensi Sains 2026',
            'slug' => 'konferensi-sains-'.uniqid(),
            'description' => 'Deskripsi kegiatan.',
            'event_type' => 'conference',
            'start_date' => now()->addDays(5),
            'end_date' => now()->addDays(5)->addHours(4),
            'location' => 'Auditorium FST',
            'registration_fee' => 100000,
            'quota' => 1,
            'status' => 'published',
            ...$overrides,
        ]);
    }

    public function test_rbac_blocks_participant_from_admin_routes(): void
    {
        $participant = $this->makeUser('participant', 'p1@fst.ac.id');

        $this->actingAs($participant)
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_draft_event_returns_404_for_guest_and_public_event_hides_creator_pii(): void
    {
        $admin = $this->makeUser('admin', 'secret-admin@fst.ac.id');
        $draft = $this->makeEvent($admin, ['status' => 'draft']);
        $published = $this->makeEvent($admin, [
            'status' => 'published',
            'is_online' => true,
            'meeting_url' => 'https://meet.fst.ac.id/secret-room-123',
        ]);

        $this->get('/events/'.$draft->slug)->assertNotFound();

        $response = $this->get('/events/'.$published->slug)->assertOk();
        $response->assertDontSee('secret-admin@fst.ac.id');
        $response->assertDontSee('081200001111');
        $response->assertDontSee('secret-room-123');
    }

    public function test_rejected_registration_does_not_block_quota_and_quota_is_enforced(): void
    {
        $admin = $this->makeUser('admin', 'admin@fst.ac.id');
        $p1 = $this->makeUser('participant', 'p1@fst.ac.id');
        $p2 = $this->makeUser('participant', 'p2@fst.ac.id');
        $p3 = $this->makeUser('participant', 'p3@fst.ac.id');
        $event = $this->makeEvent($admin, ['quota' => 1]);

        Registration::create([
            'event_id' => $event->id,
            'user_id' => $p1->id,
            'registration_code' => 'REG-REJECTED',
            'registration_status' => 'rejected',
            'attendance_status' => 'registered',
        ]);

        // p2 should succeed because p1 was rejected
        $this->actingAs($p2)->post('/events/'.$event->id.'/register')->assertRedirect('/dashboard');
        $this->assertDatabaseHas('registrations', ['event_id' => $event->id, 'user_id' => $p2->id]);

        // p3 should be blocked because active quota (1) is now full
        $this->actingAs($p3)->post('/events/'.$event->id.'/register')->assertSessionHas('error');
        $this->assertDatabaseMissing('registrations', ['event_id' => $event->id, 'user_id' => $p3->id]);
    }

    public function test_private_payment_and_paper_downloads_require_owner_or_admin(): void
    {
        Storage::fake('local');

        $admin = $this->makeUser('admin', 'admin@fst.ac.id');
        $owner = $this->makeUser('participant', 'owner@fst.ac.id');
        $other = $this->makeUser('participant', 'other@fst.ac.id');
        $event = $this->makeEvent($admin, ['quota' => 10]);

        $this->actingAs($owner)->post('/events/'.$event->id.'/register');
        $reg = Registration::where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($owner)->post("/registrations/{$reg->id}/payment", [
            'proof_file' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertSessionHas('success');

        $this->actingAs($owner)->post("/registrations/{$reg->id}/paper", [
            'title' => 'AI Paper',
            'abstract' => 'Abstract text.',
            'paper_file' => UploadedFile::fake()->create('paper.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $payment = Payment::where('registration_id', $reg->id)->firstOrFail();
        $paper = Paper::where('registration_id', $reg->id)->firstOrFail();

        $this->actingAs($other)->get("/payments/{$payment->id}/proof")->assertForbidden();
        $this->actingAs($other)->get("/papers/{$paper->id}/download")->assertForbidden();
        $this->actingAs($owner)->get("/payments/{$payment->id}/proof")->assertOk();
        $this->actingAs($admin)->get("/papers/{$paper->id}/download")->assertOk();
    }

    public function test_payment_verification_approves_registration_and_certificate_qr_verifies(): void
    {
        $admin = $this->makeUser('admin', 'admin@fst.ac.id');
        $participant = $this->makeUser('participant', 'peserta@fst.ac.id');
        $event = $this->makeEvent($admin, ['quota' => 10]);

        $this->actingAs($participant)->post('/events/'.$event->id.'/register');
        $reg = Registration::where('user_id', $participant->id)->firstOrFail();
        $payment = $reg->payment()->firstOrFail();

        $this->actingAs($admin)->patch("/admin/payments/{$payment->id}/verify", [
            'payment_status' => 'verified',
        ])->assertSessionHas('success');

        $reg->refresh();
        $this->assertSame('approved', $reg->registration_status);

        // Verified payment cannot be overwritten by re-uploading proof
        Storage::fake('local');
        $this->actingAs($participant)->post("/registrations/{$reg->id}/payment", [
            'proof_file' => UploadedFile::fake()->image('overwrite.jpg'),
        ])->assertSessionHas('error');
        $this->assertSame('verified', $payment->fresh()->payment_status);

        // Approved participant can view E-Ticket
        $this->actingAs($participant)
            ->get("/registrations/{$reg->id}/eticket")
            ->assertOk();

        $this->actingAs($admin)->post("/admin/registrations/{$reg->id}/certificate")
            ->assertSessionHas('success');

        $cert = $reg->certificate()->firstOrFail();
        $this->get("/verify-certificate/{$cert->verification_token}")->assertOk();

        // Certificate PDF download works
        $this->actingAs($participant)
            ->get("/certificates/{$cert->id}/download")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get('/admin/export/participants')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_admin_crud_and_active_category_deletion_guard(): void
    {
        Storage::fake('public');

        $admin = $this->makeUser('admin', 'admin-crud@fst.ac.id');

        // Category store & update
        $this->actingAs($admin)->post('/admin/categories', [
            'name_id' => 'Lokakarya',
            'name_en' => 'Workshop',
        ])->assertSessionHas('success');
        $category = Category::where('name_id', 'Lokakarya')->firstOrFail();

        $this->actingAs($admin)->put("/admin/categories/{$category->id}", [
            'name_id' => 'Lokakarya FST',
            'name_en' => 'FST Workshop',
        ])->assertSessionHas('success');

        // Event store with banner + reject meeting_url > 255 chars
        $this->actingAs($admin)->post('/admin/events', [
            'category_id' => $category->id,
            'title' => 'Workshop Laravel 13',
            'description' => 'Hands-on workshop.',
            'event_type' => 'workshop',
            'start_date' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(3)->addHours(3)->format('Y-m-d H:i:s'),
            'location' => 'Lab Komputer FST',
            'meeting_url' => 'https://meet.fst.ac.id/'.str_repeat('a', 250),
            'registration_fee' => 0,
            'quota' => 30,
            'status' => 'published',
        ])->assertSessionHasErrors('meeting_url');

        $this->actingAs($admin)->post('/admin/events', [
            'category_id' => $category->id,
            'title' => 'Workshop Laravel 13',
            'description' => 'Hands-on workshop.',
            'event_type' => 'workshop',
            'start_date' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'end_date' => now()->addDays(3)->addHours(3)->format('Y-m-d H:i:s'),
            'location' => 'Lab Komputer FST',
            'registration_fee' => 0,
            'quota' => 30,
            'status' => 'published',
            'banner' => UploadedFile::fake()->image('banner1.jpg'),
        ])->assertSessionHas('success');

        $event = Event::where('title', 'Workshop Laravel 13')->firstOrFail();
        $oldBanner = $event->banner_url;
        Storage::disk('public')->assertExists($oldBanner);

        // Active category cannot be deleted
        $this->actingAs($admin)->delete("/admin/categories/{$category->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Speaker store, update (cleans old photo), and schedule/committee
        $this->actingAs($admin)->post('/admin/speakers', [
            'name' => 'Dr. Budi Santoso',
            'institution' => 'FST',
            'position' => 'Dosen',
            'photo' => UploadedFile::fake()->image('sp1.jpg'),
        ])->assertSessionHas('success');
        $speaker = Speaker::where('name', 'Dr. Budi Santoso')->firstOrFail();
        $oldPhoto = $speaker->photo_url;

        $this->actingAs($admin)->put("/admin/speakers/{$speaker->id}", [
            'name' => 'Prof. Budi Santoso',
            'institution' => 'FST',
            'position' => 'Guru Besar',
            'photo' => UploadedFile::fake()->image('sp2.jpg'),
        ])->assertSessionHas('success');
        Storage::disk('public')->assertMissing($oldPhoto);

        $this->actingAs($admin)->post("/admin/events/{$event->id}/schedules", [
            'speaker_id' => $speaker->id,
            'session_title' => 'Sesi Pembukaan',
            'start_time' => now()->addDays(3)->format('Y-m-d H:i:s'),
            'end_time' => now()->addDays(3)->addHour()->format('Y-m-d H:i:s'),
        ])->assertSessionHas('success');

        $this->actingAs($admin)->post("/admin/events/{$event->id}/committees", [
            'name' => 'Siti Aminah',
            'committee_role' => 'moderator',
        ])->assertSessionHas('success');

        // Delete event cleans banner, then category can be deleted
        $this->actingAs($admin)->delete("/admin/events/{$event->id}")
            ->assertSessionHas('success');
        Storage::disk('public')->assertMissing($oldBanner);

        $this->actingAs($admin)->delete("/admin/categories/{$category->id}")
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_excel_export_sanitizes_formula_injection(): void
    {
        $admin = $this->makeUser('admin', 'admin-xlsx@fst.ac.id');
        $attacker = User::create([
            'name' => '=HYPERLINK("http://evil.test","Click")',
            'email' => 'attacker@fst.ac.id',
            'password' => Hash::make('password123'),
            'role' => 'participant',
            'nim_nip' => '2201010011',
            'phone' => '08123456789',
            'institution' => '+SUM(A1:A2)',
        ]);
        $event = $this->makeEvent($admin, ['quota' => 10]);

        $this->actingAs($attacker)->post('/events/'.$event->id.'/register');

        $response = $this->actingAs($admin)->get('/admin/export/participants')->assertOk();
        $content = $response->streamedContent();

        $tmpFile = tempnam(sys_get_temp_dir(), 'scms_xlsx_');
        file_put_contents($tmpFile, $content);
        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('\'=HYPERLINK("http://evil.test","Click")', $sheet->getCell('D2')->getValue());
            $this->assertSame('\'+SUM(A1:A2)', $sheet->getCell('H2')->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_meeting_url_hidden_on_dashboard_and_verify_certificate(): void
    {
        $admin = $this->makeUser('admin', 'admin-priv@fst.ac.id');
        $participant = $this->makeUser('participant', 'peserta-priv@fst.ac.id');
        $event = $this->makeEvent($admin, [
            'quota' => 10,
            'is_online' => true,
            'meeting_url' => 'https://meet.fst.ac.id/secret-dashboard-meet',
        ]);

        $this->actingAs($participant)->post('/events/'.$event->id.'/register');
        $reg = Registration::where('user_id', $participant->id)->firstOrFail();

        // Pending participant must not receive meeting_url in dashboard Inertia JSON
        $this->actingAs($participant)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('secret-dashboard-meet');

        // Approve & issue certificate, then verify public certificate page hides meeting_url
        $this->actingAs($admin)->patch("/admin/registrations/{$reg->id}/status", [
            'registration_status' => 'approved',
            'attendance_status' => 'attended',
        ])->assertSessionHas('success');

        $this->actingAs($admin)->post("/admin/registrations/{$reg->id}/certificate")
            ->assertSessionHas('success');
        $cert = $reg->certificate()->firstOrFail();

        $this->get("/verify-certificate/{$cert->verification_token}")
            ->assertOk()
            ->assertDontSee('secret-dashboard-meet');
    }

    public function test_login_is_rate_limited_after_too_many_attempts(): void
    {
        $this->makeUser('participant', 'throttle@fst.ac.id');

        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', [
                'email' => 'throttle@fst.ac.id',
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => 'throttle@fst.ac.id',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_non_conference_rejects_paper_upload_and_free_event_rejects_payment_upload(): void
    {
        Storage::fake('local');

        $admin = $this->makeUser('admin', 'admin-free@fst.ac.id');
        $participant = $this->makeUser('participant', 'peserta-free@fst.ac.id');
        $seminar = $this->makeEvent($admin, [
            'event_type' => 'seminar',
            'registration_fee' => 0,
            'quota' => 10,
        ]);

        $this->actingAs($participant)->post('/events/'.$seminar->id.'/register');
        $reg = Registration::where('user_id', $participant->id)->firstOrFail();

        $this->actingAs($participant)->post("/registrations/{$reg->id}/payment", [
            'proof_file' => UploadedFile::fake()->image('free.jpg'),
        ])->assertSessionHas('error');

        $this->actingAs($participant)->post("/registrations/{$reg->id}/paper", [
            'title' => 'Should Fail',
            'abstract' => 'Not a conference.',
            'paper_file' => UploadedFile::fake()->create('paper.pdf', 50, 'application/pdf'),
        ])->assertSessionHas('error');
    }

    public function test_update_status_preserves_rejection_reason_and_certificate_is_idempotent(): void
    {
        $admin = $this->makeUser('admin', 'admin-idem@fst.ac.id');
        $participant = $this->makeUser('participant', 'peserta-idem@fst.ac.id');
        $event = $this->makeEvent($admin, ['quota' => 10]);

        $this->actingAs($participant)->post('/events/'.$event->id.'/register');
        $reg = Registration::where('user_id', $participant->id)->firstOrFail();

        // Set rejection_reason first
        $this->actingAs($admin)->patch("/admin/registrations/{$reg->id}/status", [
            'registration_status' => 'rejected',
            'attendance_status' => 'absent',
            'rejection_reason' => 'Bukti transfer buram',
        ])->assertSessionHas('success');

        // Updating attendance without sending rejection_reason must preserve it
        $this->actingAs($admin)->patch("/admin/registrations/{$reg->id}/status", [
            'registration_status' => 'approved',
            'attendance_status' => 'attended',
        ])->assertSessionHas('success');

        $this->assertSame('Bukti transfer buram', $reg->fresh()->rejection_reason);

        // Issuing certificate twice must only create one certificate notification
        $this->actingAs($admin)->post("/admin/registrations/{$reg->id}/certificate")->assertSessionHas('success');
        $this->actingAs($admin)->post("/admin/registrations/{$reg->id}/certificate")->assertSessionHas('success');

        $certNotifCount = Notification::where('user_id', $participant->id)
            ->where('type', 'certificate')
            ->count();
        $this->assertSame(1, $certNotifCount);
    }

    public function test_admin_can_crud_participants_and_cannot_modify_admin_users(): void
    {
        $admin = $this->makeUser('admin', 'admin-part@fst.ac.id');

        // Store participant
        $this->actingAs($admin)->post('/admin/participants', [
            'name' => 'Mahasiswa Baru',
            'email' => 'mhs-baru@fst.ac.id',
            'password' => 'password123',
            'nim_nip' => '2401010001',
            'phone' => '081234567800',
            'institution' => 'FST UIN',
        ])->assertSessionHas('success');

        $participant = User::where('email', 'mhs-baru@fst.ac.id')->firstOrFail();
        $this->assertSame('participant', $participant->role);

        // Index with search
        $this->actingAs($admin)->get('/admin/participants?q=Mahasiswa')
            ->assertOk()
            ->assertSee('mhs-baru@fst.ac.id');

        // Update participant without changing password
        $this->actingAs($admin)->put("/admin/participants/{$participant->id}", [
            'name' => 'Mahasiswa Updated',
            'email' => 'mhs-baru@fst.ac.id',
            'nim_nip' => '2401010001',
            'phone' => '081234567800',
            'institution' => 'FST UIN',
        ])->assertSessionHas('success');
        $this->assertSame('Mahasiswa Updated', $participant->fresh()->name);

        // Cannot edit or delete admin user via participant endpoints
        $this->actingAs($admin)->put("/admin/participants/{$admin->id}", [
            'name' => 'Hacked',
            'email' => $admin->email,
            'nim_nip' => '000',
            'phone' => '000',
            'institution' => 'FST',
        ])->assertForbidden();
        $this->actingAs($admin)->delete("/admin/participants/{$admin->id}")->assertForbidden();

        // Delete participant without registrations
        $this->actingAs($admin)->delete("/admin/participants/{$participant->id}")
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $participant->id]);
    }

    public function test_locale_switch_updates_session_and_translations(): void
    {
        $this->get('/locale/en')->assertRedirect();
        $this->get('/')
            ->assertOk()
            ->assertSee('Academic Seminar');

        $this->get('/locale/id')->assertRedirect();
        $this->get('/')
            ->assertOk()
            ->assertSee('Platform Seminar');
    }

    public function test_send_reminders_command_creates_h1_notifications_without_duplicates(): void
    {
        $admin = $this->makeUser('admin', 'admin-rem@fst.ac.id');
        $participant = $this->makeUser('participant', 'peserta-rem@fst.ac.id');
        $event = $this->makeEvent($admin, [
            'start_date' => now()->addHours(12),
            'end_date' => now()->addHours(16),
            'quota' => 10,
        ]);

        Registration::create([
            'event_id' => $event->id,
            'user_id' => $participant->id,
            'registration_code' => 'REG-REM-01',
            'registration_status' => 'approved',
            'attendance_status' => 'registered',
        ]);

        Artisan::call('scms:send-reminders');
        Artisan::call('scms:send-reminders');

        $count = Notification::where('user_id', $participant->id)
            ->where('event_id', $event->id)
            ->where('type', 'reminder')
            ->count();

        $this->assertSame(1, $count);
    }

    public function test_settings_page_and_admin_app_settings_persistence(): void
    {
        $admin = $this->makeUser('admin', 'admin-set@fst.ac.id');
        $participant = $this->makeUser('participant', 'peserta-set@fst.ac.id');
        $settingsPath = storage_path('app/app_settings.json');
        @unlink($settingsPath);

        try {
            $this->actingAs($participant)->get('/settings')->assertOk();

            $this->actingAs($participant)->put('/settings/app', [
                'app_name' => 'Hacked',
                'institution_name' => 'Hacked',
                'contact_email' => 'hack@fst.ac.id',
                'auto_check_updates' => false,
            ])->assertForbidden();

            $this->actingAs($admin)->put('/settings/app', [
                'app_name' => 'SCMS FST Custom',
                'institution_name' => 'FST UIN',
                'contact_email' => 'panitia@fst.ac.id',
                'auto_check_updates' => false,
            ])->assertSessionHas('success');

            $this->assertFileExists($settingsPath);
            $saved = json_decode((string) file_get_contents($settingsPath), true);
            $this->assertSame('SCMS FST Custom', $saved['app_name']);
            $this->assertFalse($saved['auto_check_updates']);
        } finally {
            @unlink($settingsPath);
        }
    }

    public function test_settings_check_update_with_http_fake(): void
    {
        $user = $this->makeUser('participant', 'upd@fst.ac.id');

        Http::fake([
            'https://api.github.com/repos/Dimassaputra5/BP/releases/latest' => Http::sequence()
                ->push([
                    'tag_name' => 'v9.9.9',
                    'html_url' => 'https://github.com/Dimassaputra5/BP/releases/tag/v9.9.9',
                    'assets' => [
                        [
                            'name' => 'SCMS-FST-Windows-Setup.exe',
                            'browser_download_url' => 'https://github.com/Dimassaputra5/BP/releases/download/v9.9.9/SCMS-FST-Windows-Setup.exe',
                        ],
                    ],
                ], 200)
                ->push([
                    'tag_name' => 'v1.0.0',
                    'html_url' => 'https://github.com/Dimassaputra5/BP/releases/tag/v1.0.0',
                    'assets' => [],
                ], 200),
        ]);

        $this->actingAs($user)
            ->post('/settings/check-update')
            ->assertSessionHas('updateStatus', fn ($s) => ($s['status'] ?? null) === 'update_available' && ($s['latest_version'] ?? null) === '9.9.9');

        $this->actingAs($user)
            ->post('/settings/check-update')
            ->assertSessionHas('updateStatus', fn ($s) => ($s['status'] ?? null) === 'up_to_date');
    }

    public function test_quick_checkin_marks_approved_registration_attended_and_rejects_invalid(): void
    {
        $admin = $this->makeUser('admin', 'admin-ci@fst.ac.id');
        $participant = $this->makeUser('participant', 'peserta-ci@fst.ac.id');
        $event = $this->makeEvent($admin, ['quota' => 10]);

        $this->actingAs($participant)->post('/events/'.$event->id.'/register');
        $reg = Registration::where('user_id', $participant->id)->firstOrFail();

        // Pending registration cannot check in
        $this->actingAs($admin)->post('/admin/registrations/check-in', [
            'registration_code' => $reg->registration_code,
        ])->assertSessionHas('error');

        // Unknown code returns error
        $this->actingAs($admin)->post('/admin/registrations/check-in', [
            'registration_code' => 'REG-UNKNOWN',
        ])->assertSessionHas('error');

        // Approved registration can check in (case-insensitive)
        $reg->update(['registration_status' => 'approved']);
        $this->actingAs($admin)->post('/admin/registrations/check-in', [
            'registration_code' => strtolower($reg->registration_code),
        ])->assertSessionHas('success');

        $this->assertSame('attended', $reg->fresh()->attendance_status);
    }

    public function test_participant_can_change_password_and_rejects_wrong_current_password(): void
    {
        $participant = $this->makeUser('participant', 'pw@fst.ac.id');

        $this->actingAs($participant)->put('/profile/password', [
            'current_password' => 'wrong-pass',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($participant)->put('/profile/password', [
            'current_password' => 'password123',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('newpass123', $participant->fresh()->password));
    }

    public function test_admin_can_download_sqlite_backup_and_participant_is_forbidden(): void
    {
        $admin = $this->makeUser('admin', 'admin-bak@fst.ac.id');
        $participant = $this->makeUser('participant', 'peserta-bak@fst.ac.id');

        $this->actingAs($participant)->get('/settings/backup-db')->assertForbidden();

        $tmpDb = tempnam(sys_get_temp_dir(), 'scms_bak_');
        file_put_contents($tmpDb, 'SQLite format 3');
        $origDefault = config('database.default');
        $origDb = config('database.connections.sqlite.database');

        try {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $tmpDb]);
            $response = $this->actingAs($admin)->get('/settings/backup-db')->assertOk();
            $this->assertStringContainsString('.sqlite', (string) $response->headers->get('content-disposition'));
        } finally {
            config(['database.default' => $origDefault, 'database.connections.sqlite.database' => $origDb]);
            @unlink($tmpDb);
        }
    }
}
