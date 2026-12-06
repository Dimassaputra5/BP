<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Paper;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
}
