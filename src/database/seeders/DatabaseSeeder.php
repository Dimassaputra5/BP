<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventCommittee;
use App\Models\EventReview;
use App\Models\EventSchedule;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Speaker;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@fst.ac.id'],
            [
                'name' => 'Admin Panitia FST',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'nim_nip' => '198501012010011001',
                'phone' => '081234567890',
                'institution' => 'Fakultas Sains dan Teknologi',
                'locale' => 'id',
            ]
        );

        $participant1 = User::updateOrCreate(
            ['email' => 'peserta@fst.ac.id'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password123'),
                'role' => 'participant',
                'nim_nip' => '2201010001',
                'phone' => '081298765432',
                'institution' => 'Universitas Negeri — Prodi Teknik Informatika',
                'locale' => 'id',
            ]
        );

        $participant2 = User::updateOrCreate(
            ['email' => 'siti@fst.ac.id'],
            [
                'name' => 'Siti Rahmawati',
                'password' => Hash::make('password123'),
                'role' => 'participant',
                'nim_nip' => '2201010002',
                'phone' => '081355667788',
                'institution' => 'Universitas Negeri — Prodi Sistem Informasi',
                'locale' => 'en',
            ]
        );

        $categoriesData = [
            ['slug' => 'seminar-nasional', 'name_id' => 'Seminar Nasional', 'name_en' => 'National Seminar', 'description' => 'Seminar akademik berskala nasional.'],
            ['slug' => 'seminar-internasional', 'name_id' => 'Seminar Internasional', 'name_en' => 'International Seminar', 'description' => 'Seminar akademik berskala internasional.'],
            ['slug' => 'workshop', 'name_id' => 'Workshop', 'name_en' => 'Workshop', 'description' => 'Pelatihan praktik dan hands-on teknologi.'],
            ['slug' => 'webinar', 'name_id' => 'Webinar', 'name_en' => 'Webinar', 'description' => 'Seminar daring interaktif melalui platform online.'],
            ['slug' => 'konferensi-ilmiah', 'name_id' => 'Konferensi Ilmiah', 'name_en' => 'Scientific Conference', 'description' => 'Konferensi ilmiah dengan penerimaan makalah (Call for Papers).'],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }

        $speaker1 = Speaker::updateOrCreate(
            ['name' => 'Prof. Dr. Hendra Wijaya, M.Kom.'],
            [
                'institution' => 'Institut Teknologi Nusantara',
                'position' => 'Guru Besar Kecerdasan Buatan',
                'short_bio' => 'Peneliti senior di bidang AI, Machine Learning, dan Transformasi Digital Pendidikan Tinggi.',
            ]
        );

        $speaker2 = Speaker::updateOrCreate(
            ['name' => 'Dr. Maya Kusuma, S.T., M.Sc.'],
            [
                'institution' => 'Fakultas Sains dan Teknologi',
                'position' => 'Kepala Laboratorium Rekayasa Perangkat Lunak',
                'short_bio' => 'Aktif meneliti arsitektur cloud-native, DevOps, dan keamanan aplikasi web modern.',
            ]
        );

        $speaker3 = Speaker::updateOrCreate(
            ['name' => 'Rizky Pratama, M.T.'],
            [
                'institution' => 'Tech Innovators Indonesia',
                'position' => 'Principal Software Architect',
                'short_bio' => 'Praktisi industri dengan pengalaman 12+ tahun membangun sistem skala besar.',
            ]
        );

        $event1 = Event::updateOrCreate(
            ['slug' => 'icst-2026-international-conference-science-technology'],
            [
                'category_id' => $categories['konferensi-ilmiah']->id,
                'created_by' => $admin->id,
                'title' => 'ICST 2026: International Conference on Science and Technology',
                'theme' => 'Sustainable AI and Digital Innovation for Smart Campus',
                'description' => 'Konferensi ilmiah tahunan Fakultas Sains dan Teknologi yang mempertemukan akademisi, peneliti, mahasiswa, dan praktisi industri untuk mempresentasikan riset terbaru serta mempublikasikan makalah ilmiah.',
                'event_type' => 'conference',
                'start_date' => now()->addDays(14)->setTime(8, 30),
                'end_date' => now()->addDays(14)->setTime(16, 30),
                'location' => 'Auditorium Utama Fakultas Sains dan Teknologi',
                'is_online' => false,
                'registration_fee' => 150000,
                'quota' => 250,
                'status' => 'published',
            ]
        );

        $event2 = Event::updateOrCreate(
            ['slug' => 'workshop-fullstack-laravel-docker-2026'],
            [
                'category_id' => $categories['workshop']->id,
                'created_by' => $admin->id,
                'title' => 'Workshop Full-Stack Web Modern dengan Laravel 13 & Docker',
                'theme' => 'Membangun Aplikasi Skalabel dan Terisolasi untuk Industri',
                'description' => 'Pelatihan praktik langsung membangun aplikasi web full-stack menggunakan Laravel 13, Tailwind CSS v4, MySQL 8.4, dan orkestrasi container Docker.',
                'event_type' => 'workshop',
                'start_date' => now()->addDays(7)->setTime(9, 0),
                'end_date' => now()->addDays(7)->setTime(15, 0),
                'location' => 'Lab Komputasi Terpadu Lt. 3 FST',
                'is_online' => false,
                'registration_fee' => 50000,
                'quota' => 60,
                'status' => 'published',
            ]
        );

        $event3 = Event::updateOrCreate(
            ['slug' => 'webinar-keamanan-siber-akademik-2026'],
            [
                'category_id' => $categories['webinar']->id,
                'created_by' => $admin->id,
                'title' => 'Webinar Nasional: Keamanan Siber di Era Generative AI',
                'theme' => 'Melindungi Infrastruktur Digital dan Data Akademik',
                'description' => 'Webinar gratis terbuka untuk mahasiswa dan dosen mengenai ancaman siber modern, mitigasi OWASP Top 10, dan tata kelola keamanan data.',
                'event_type' => 'webinar',
                'start_date' => now()->subDays(5)->setTime(13, 0),
                'end_date' => now()->subDays(5)->setTime(16, 0),
                'location' => 'Zoom Meeting (Online)',
                'is_online' => true,
                'meeting_url' => 'https://zoom.us/j/example-webinar-fst',
                'registration_fee' => 0,
                'quota' => 500,
                'status' => 'completed',
            ]
        );

        // Schedules & Committees
        if ($event1->schedules()->count() === 0) {
            EventSchedule::create([
                'event_id' => $event1->id,
                'speaker_id' => $speaker1->id,
                'session_title' => 'Keynote Speech: Future of Sustainable AI',
                'description' => 'Paparan utama tentang riset AI berkelanjutan di perguruan tinggi.',
                'start_time' => $event1->start_date->copy()->setTime(9, 0),
                'end_time' => $event1->start_date->copy()->setTime(10, 30),
                'moderator_name' => 'Dr. Andi Firmansyah',
                'room_or_link' => 'Main Hall A',
                'sort_order' => 1,
            ]);
            EventSchedule::create([
                'event_id' => $event1->id,
                'speaker_id' => $speaker2->id,
                'session_title' => 'Parallel Session: Software Engineering & Cloud',
                'description' => 'Presentasi makalah terpilih bidang Rekayasa Perangkat Lunak.',
                'start_time' => $event1->start_date->copy()->setTime(11, 0),
                'end_time' => $event1->start_date->copy()->setTime(13, 0),
                'moderator_name' => 'Dewi Lestari, M.Kom.',
                'room_or_link' => 'Room B-201',
                'sort_order' => 2,
            ]);
            EventCommittee::create(['event_id' => $event1->id, 'name' => 'Dr. Andi Firmansyah', 'committee_role' => 'chair', 'institution' => 'FST']);
            EventCommittee::create(['event_id' => $event1->id, 'name' => 'Dewi Lestari, M.Kom.', 'committee_role' => 'moderator', 'institution' => 'FST']);
            EventCommittee::create(['event_id' => $event1->id, 'name' => 'Himpunan Mahasiswa Informatika', 'committee_role' => 'committee', 'institution' => 'FST']);
        }

        if ($event2->schedules()->count() === 0) {
            EventSchedule::create([
                'event_id' => $event2->id,
                'speaker_id' => $speaker3->id,
                'session_title' => 'Hands-on Laravel 13 & Docker Compose',
                'description' => 'Setup environment virtual, migrasi database, dan deployment lokal.',
                'start_time' => $event2->start_date->copy()->setTime(9, 30),
                'end_time' => $event2->start_date->copy()->setTime(12, 0),
                'moderator_name' => 'Panitia Lab RPL',
                'room_or_link' => 'Lab Komputasi Lt. 3',
                'sort_order' => 1,
            ]);
        }

        if ($event3->schedules()->count() === 0) {
            EventSchedule::create([
                'event_id' => $event3->id,
                'speaker_id' => $speaker2->id,
                'session_title' => 'Cybersecurity Best Practices for Campus Apps',
                'description' => 'Studi kasus pengamanan aplikasi web kampus.',
                'start_time' => $event3->start_date->copy()->setTime(13, 15),
                'end_time' => $event3->start_date->copy()->setTime(15, 30),
                'moderator_name' => 'Admin Panitia FST',
                'room_or_link' => 'Zoom Room 1',
                'sort_order' => 1,
            ]);
        }

        // Sample completed registration + certificate + review for demo
        $regCompleted = Registration::firstOrCreate(
            ['event_id' => $event3->id, 'user_id' => $participant1->id],
            [
                'registration_code' => 'REG-'.strtoupper(Str::random(8)),
                'registration_status' => 'approved',
                'attendance_status' => 'attended',
                'verified_by' => $admin->id,
                'verified_at' => now()->subDays(6),
                'registered_at' => now()->subDays(7),
            ]
        );

        Payment::firstOrCreate(
            ['registration_id' => $regCompleted->id],
            [
                'amount' => 0,
                'payment_status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now()->subDays(6),
                'notes' => 'Gratis / Free event',
            ]
        );

        Certificate::firstOrCreate(
            ['registration_id' => $regCompleted->id],
            [
                'certificate_number' => 'FST/CERT/2026/0001',
                'verification_token' => hash('sha256', 'demo-cert-'.$regCompleted->id),
                'issued_at' => now()->subDays(4),
                'issued_by' => $admin->id,
            ]
        );

        EventReview::firstOrCreate(
            ['event_id' => $event3->id, 'user_id' => $participant1->id],
            [
                'rating' => 5,
                'comment' => 'Materi keamanan siber sangat relevan dan mudah dipahami!',
            ]
        );

        Notification::firstOrCreate(
            ['user_id' => $participant1->id, 'event_id' => $event3->id, 'type' => 'certificate'],
            [
                'title' => 'Sertifikat Digital Telah Terbit',
                'message' => 'Sertifikat untuk kegiatan "Webinar Nasional: Keamanan Siber di Era Generative AI" sudah dapat diunduh.',
                'is_read' => false,
            ]
        );

        // Sample pending paid registration for conference
        $regPending = Registration::firstOrCreate(
            ['event_id' => $event1->id, 'user_id' => $participant2->id],
            [
                'registration_code' => 'REG-'.strtoupper(Str::random(8)),
                'registration_status' => 'pending',
                'attendance_status' => 'registered',
                'registered_at' => now()->subDay(),
            ]
        );

        Payment::firstOrCreate(
            ['registration_id' => $regPending->id],
            [
                'amount' => $event1->registration_fee,
                'payment_status' => 'unpaid',
            ]
        );
    }
}
