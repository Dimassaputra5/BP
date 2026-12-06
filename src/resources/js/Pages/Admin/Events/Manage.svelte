<script>
    import { Link, router, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../../Layouts/AppLayout.svelte';
    import { formatDateTime, formatTime } from '../../../utils/format';

    let { event, speakers = [] } = $props();

    const scheduleForm = useForm({
        session_title: '',
        speaker_id: '',
        start_time: '',
        end_time: '',
        moderator_name: '',
        room_or_link: '',
    });

    const committeeForm = useForm({
        name: '',
        committee_role: 'committee',
        institution: '',
    });

    function addSchedule(e) {
        e.preventDefault();
        $scheduleForm.post(`/admin/events/${event.id}/schedules`, {
            preserveScroll: true,
            onSuccess: () => $scheduleForm.reset(),
        });
    }

    function addCommittee(e) {
        e.preventDefault();
        $committeeForm.post(`/admin/events/${event.id}/committees`, {
            preserveScroll: true,
            onSuccess: () => $committeeForm.reset('name', 'institution'),
        });
    }

    function deleteSchedule(id) {
        router.delete(`/admin/schedules/${id}`, { preserveScroll: true });
    }

    function deleteCommittee(id) {
        router.delete(`/admin/committees/${id}`, { preserveScroll: true });
    }
</script>

<AppLayout title="Rundown & Panitia — {event.title}">
    <div class="mb-6 flex flex-wrap justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">{event.title}</h1>
            <p class="text-sm text-slate-600 mt-0.5">Kelola Jadwal / Rundown Sesi, Narasumber, Moderator, dan Panitia.</p>
        </div>
        <Link href="/admin/events" class="text-sm font-semibold text-indigo-700 hover:underline">&larr; Kembali ke Kegiatan</Link>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <section class="scms-card p-6 space-y-5" aria-labelledby="manage-rundown-heading">
            <h2 id="manage-rundown-heading" class="text-lg font-bold text-slate-900">Jadwal &amp; Rundown Kegiatan</h2>
            <form onsubmit={addSchedule} class="space-y-3 border-b border-slate-100 pb-5">
                <div>
                    <label for="session_title" class="block text-xs font-semibold text-slate-700 mb-1">Judul Sesi</label>
                    <input id="session_title" type="text" bind:value={$scheduleForm.session_title} placeholder="Contoh: Keynote Session — AI in Science" required class="scms-input" />
                </div>
                <div>
                    <label for="speaker_id" class="block text-xs font-semibold text-slate-700 mb-1">Narasumber (opsional)</label>
                    <select id="speaker_id" bind:value={$scheduleForm.speaker_id} class="scms-input">
                        <option value="">-- Pilih Narasumber (opsional) --</option>
                        {#each speakers as speaker}
                            <option value={String(speaker.id)}>{speaker.name} ({speaker.institution})</option>
                        {/each}
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="start_time" class="block text-xs font-semibold text-slate-700 mb-1">Waktu Mulai</label>
                        <input id="start_time" type="datetime-local" bind:value={$scheduleForm.start_time} required class="scms-input text-xs tabular-nums" />
                    </div>
                    <div>
                        <label for="end_time" class="block text-xs font-semibold text-slate-700 mb-1">Waktu Selesai</label>
                        <input id="end_time" type="datetime-local" bind:value={$scheduleForm.end_time} required class="scms-input text-xs tabular-nums" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="moderator_name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Moderator</label>
                        <input id="moderator_name" type="text" bind:value={$scheduleForm.moderator_name} placeholder="Nama Moderator" class="scms-input" />
                    </div>
                    <div>
                        <label for="room_or_link" class="block text-xs font-semibold text-slate-700 mb-1">Ruangan / Link</label>
                        <input id="room_or_link" type="text" bind:value={$scheduleForm.room_or_link} placeholder="Ruangan / Link" class="scms-input" />
                    </div>
                </div>
                <button type="submit" disabled={$scheduleForm.processing} class="scms-btn-primary py-2 text-xs">
                    {$scheduleForm.processing ? 'Menambahkan...' : '+ Tambah Sesi'}
                </button>
            </form>

            <div class="space-y-2.5">
                {#if event.schedules && event.schedules.length > 0}
                    {#each event.schedules as schedule}
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex justify-between items-start gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900">{schedule.session_title}</p>
                                <p class="text-slate-600 mt-0.5 tabular-nums">
                                    {formatDateTime(schedule.start_time)} - {formatTime(schedule.end_time)} | {schedule.speaker?.name ?? 'Tanpa Narasumber'}
                                </p>
                            </div>
                            <button type="button" onclick={() => deleteSchedule(schedule.id)} class="shrink-0 font-semibold text-rose-700 hover:underline cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    {/each}
                {:else}
                    <p class="text-sm text-slate-600 text-center py-4">Belum ada sesi rundown yang ditambahkan.</p>
                {/if}
            </div>
        </section>

        <section class="scms-card p-6 space-y-5" aria-labelledby="manage-committee-heading">
            <h2 id="manage-committee-heading" class="text-lg font-bold text-slate-900">Panitia &amp; Moderator</h2>
            <form onsubmit={addCommittee} class="space-y-3 border-b border-slate-100 pb-5">
                <div>
                    <label for="committee_name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Panitia / Moderator</label>
                    <input id="committee_name" type="text" bind:value={$committeeForm.name} placeholder="Nama lengkap & gelar" required class="scms-input" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="committee_role" class="block text-xs font-semibold text-slate-700 mb-1">Peran</label>
                        <select id="committee_role" bind:value={$committeeForm.committee_role} class="scms-input">
                            <option value="chair">Ketua Panitia</option>
                            <option value="moderator">Moderator</option>
                            <option value="committee">Panitia</option>
                        </select>
                    </div>
                    <div>
                        <label for="committee_institution" class="block text-xs font-semibold text-slate-700 mb-1">Institusi / Prodi</label>
                        <input id="committee_institution" type="text" bind:value={$committeeForm.institution} placeholder="Institusi / Prodi" class="scms-input" />
                    </div>
                </div>
                <button type="submit" disabled={$committeeForm.processing} class="scms-btn-primary py-2 text-xs">
                    {$committeeForm.processing ? 'Menambahkan...' : '+ Tambah Panitia'}
                </button>
            </form>

            <div class="space-y-2.5">
                {#if event.committees && event.committees.length > 0}
                    {#each event.committees as member}
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex justify-between items-center gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900">{member.name}</p>
                                <p class="text-slate-600 uppercase mt-0.5">{member.committee_role}{member.institution ? ` — ${member.institution}` : ''}</p>
                            </div>
                            <button type="button" onclick={() => deleteCommittee(member.id)} class="shrink-0 font-semibold text-rose-700 hover:underline cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    {/each}
                {:else}
                    <p class="text-sm text-slate-600 text-center py-4">Belum ada panitia atau moderator yang ditambahkan.</p>
                {/if}
            </div>
        </section>
    </div>
</AppLayout>
