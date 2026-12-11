<script>
    import { page, router } from '@inertiajs/svelte';
    import AppLayout from '../../../Layouts/AppLayout.svelte';
    import Pagination from '../../../Components/Pagination.svelte';

    let { registrations, events = [], filters = {} } = $props();
    const tr = $derived($page.props.translations ?? {});
    let busyKey = $state(null);

    let q = $state(filters.q ?? '');
    let event_id = $state(filters.event_id ?? '');
    let status = $state(filters.status ?? '');

    function applyFilter(e) {
        e.preventDefault();
        router.get('/admin/registrations', { q, event_id, status }, { preserveState: true, replace: true });
    }

    function updateStatus(e, regId) {
        e.preventDefault();
        const fd = new FormData(e.currentTarget);
        router.patch(
            `/admin/registrations/${regId}/status`,
            {
                registration_status: fd.get('registration_status'),
                attendance_status: fd.get('attendance_status'),
            },
            { preserveScroll: true, onStart: () => (busyKey = `status-${regId}`), onFinish: () => (busyKey = null) });
    }

    function verifyPayment(paymentId, paymentStatus) {
        router.patch(`/admin/payments/${paymentId}/verify`, { payment_status: paymentStatus }, { preserveScroll: true, onStart: () => (busyKey = `pay-${paymentId}`), onFinish: () => (busyKey = null) });
    }

    function reviewPaper(e, paperId) {
        e.preventDefault();
        const fd = new FormData(e.currentTarget);
        router.patch(`/admin/papers/${paperId}/review`, { review_status: fd.get('review_status') }, { preserveScroll: true, onStart: () => (busyKey = `paper-${paperId}`), onFinish: () => (busyKey = null) });
    }

    function issueCertificate(regId) {
        router.post(`/admin/registrations/${regId}/certificate`, {}, { preserveScroll: true, onStart: () => (busyKey = `cert-${regId}`), onFinish: () => (busyKey = null) });
    }

    let checkInCode = $state('');
    function submitCheckIn(e) {
        e.preventDefault();
        if (!checkInCode.trim()) return;
        router.post('/admin/registrations/check-in', { registration_code: checkInCode }, {
            preserveScroll: true,
            onSuccess: () => (checkInCode = ''),
        });
    }
</script>

<AppLayout title="Kelola Pendaftaran & Verifikasi | Admin">
    <div class="flex flex-wrap justify-between items-start sm:items-center gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-slate-100">{tr.registrations_page_title ?? 'Pendaftaran, Pembayaran, Makalah & Sertifikat'}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-0.5">{tr.registrations_page_subtitle ?? 'Verifikasi peserta, bukti transfer, review makalah, dan penerbitan sertifikat QR.'}</p>
        </div>
        <a
            href="/admin/export/participants"
            class="inline-flex items-center px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800 transition-colors"
        >
            {tr.export_excel ?? 'Ekspor Excel (.xlsx)'}
        </a>
    </div>

    <form
        onsubmit={submitCheckIn}
        aria-label={tr.quick_checkin ?? 'Check-in Cepat E-Ticket'}
        class="scms-card p-4 mb-4 flex flex-wrap sm:flex-nowrap items-center gap-3"
    >
        <label for="checkin_code" class="text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-300 shrink-0">
            {tr.quick_checkin ?? 'Check-in Cepat E-Ticket'}
        </label>
        <input
            id="checkin_code"
            type="text"
            bind:value={checkInCode}
            placeholder={tr.checkin_placeholder ?? 'Masukkan kode registrasi (mis. REG-XXXXXXXX)'}
            required
            class="scms-input font-mono uppercase flex-1"
        />
        <button type="submit" class="scms-btn-primary py-2 px-4 shrink-0">
            {tr.checkin_btn ?? 'Tandai Hadir'}
        </button>
    </form>

    <form
        onsubmit={applyFilter}
        aria-label="Filter Pendaftaran"
        class="scms-card p-4 sm:p-5 mb-6 grid grid-cols-1 md:grid-cols-4 gap-3 items-end"
    >
        <div>
            <label for="reg-filter-q" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Pencarian Peserta</label>
            <input id="reg-filter-q" type="text" bind:value={q} placeholder="Cari kode, nama, email, NIM..." class="scms-input" />
        </div>
        <div>
            <label for="reg-filter-event" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kegiatan</label>
            <select id="reg-filter-event" bind:value={event_id} class="scms-input">
                <option value="">Semua Kegiatan</option>
                {#each events as ev}
                    <option value={String(ev.id)}>{ev.title}</option>
                {/each}
            </select>
        </div>
        <div>
            <label for="reg-filter-status" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Status Pendaftaran</label>
            <select id="reg-filter-status" bind:value={status} class="scms-input">
                <option value="">Semua Status</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
            </select>
        </div>
        <button type="submit" class="scms-btn-primary py-2">Filter</button>
    </form>

    <div class="space-y-4">
        {#if registrations.data && registrations.data.length > 0}
            {#each registrations.data as reg (reg.id)}
                <article class="scms-card p-5 space-y-4">
                    <div class="flex flex-wrap justify-between items-start gap-3 border-b border-slate-100 dark:border-slate-800 pb-3.5">
                        <div class="min-w-0">
                            <span class="font-mono text-xs font-medium text-slate-600 dark:text-slate-400">{reg.registration_code}</span>
                            <h2 class="font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                                {reg.user?.name}
                                <span class="font-normal text-xs text-slate-600 dark:text-slate-400 tabular-nums">({reg.user?.nim_nip ?? '-'} | {reg.user?.email})</span>
                            </h2>
                            <p class="text-xs text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)] font-semibold mt-0.5">{reg.event?.title}</p>
                        </div>

                        <form onsubmit={(e) => updateStatus(e, reg.id)} class="flex flex-wrap items-center gap-2">
                            <select
                                name="registration_status"
                                aria-label="Status pendaftaran {reg.user?.name}"
                                value={reg.registration_status}
                                class="rounded-lg border border-slate-300 bg-white dark:bg-slate-900 min-h-[36px] px-2.5 py-2 text-xs text-slate-900 dark:text-slate-100"
                            >
                                {#each ['pending', 'approved', 'rejected'] as st}
                                    <option value={st}>Daftar: {st[0].toUpperCase() + st.slice(1)}</option>
                                {/each}
                            </select>
                            <select
                                name="attendance_status"
                                aria-label="Status kehadiran {reg.user?.name}"
                                value={reg.attendance_status}
                                class="rounded-lg border border-slate-300 bg-white dark:bg-slate-900 min-h-[36px] px-2.5 py-2 text-xs text-slate-900 dark:text-slate-100"
                            >
                                {#each ['registered', 'attended', 'absent'] as att}
                                    <option value={att}>Hadir: {att[0].toUpperCase() + att.slice(1)}</option>
                                {/each}
                            </select>
                            <button type="submit" class="px-3.5 py-1.5 rounded-lg scms-btn-primary text-xs transition-colors cursor-pointer">
                                Update
                            </button>
                        </form>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 space-y-2">
                            <p class="font-bold text-slate-900 dark:text-slate-100">
                                Pembayaran: <span class="uppercase text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)]">{reg.payment?.payment_status ?? '-'}</span>
                            </p>
                            {#if reg.payment?.proof_file_url}
                                <a href="/payments/{reg.payment.id}/proof" target="_blank" rel="noopener noreferrer" class="text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)] font-semibold underline block hover:text-indigo-900">
                                    Lihat Bukti Transfer
                                </a>
                            {/if}
                            {#if reg.payment && reg.payment.payment_status === 'pending_verification'}
                                <div class="flex gap-2 pt-1">
                                    <button type="button" onclick={() => verifyPayment(reg.payment.id, 'verified')} class="min-h-[36px] px-3 py-2 rounded-lg bg-emerald-700 text-white font-semibold hover:bg-emerald-800 transition-colors cursor-pointer">
                                        Verifikasi
                                    </button>
                                    <button type="button" onclick={() => verifyPayment(reg.payment.id, 'rejected')} class="min-h-[36px] px-3 py-2 rounded-lg bg-rose-700 text-white font-semibold hover:bg-rose-800 transition-colors cursor-pointer">
                                        Tolak
                                    </button>
                                </div>
                            {/if}
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 space-y-2">
                            <p class="font-bold text-slate-900 dark:text-slate-100">Makalah Konferensi</p>
                            {#if reg.paper}
                                <p class="font-semibold text-slate-800 dark:text-slate-200">{reg.paper.title}</p>
                                <a href="/papers/{reg.paper.id}/download" target="_blank" rel="noopener noreferrer" class="text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)] font-semibold underline block hover:text-indigo-900">
                                    Unduh PDF Makalah
                                </a>
                                <form onsubmit={(e) => reviewPaper(e, reg.paper.id)} class="flex gap-2 items-center pt-1">
                                    <select
                                        name="review_status"
                                        aria-label="Status review makalah {reg.paper.title}"
                                        value={reg.paper.review_status}
                                        class="rounded-lg border border-slate-300 bg-white dark:bg-slate-900 min-h-[36px] px-2.5 py-2 text-xs text-slate-900 dark:text-slate-100"
                                    >
                                        {#each ['submitted', 'under_review', 'accepted', 'revision', 'rejected'] as ps}
                                            <option value={ps}>{ps[0].toUpperCase() + ps.slice(1)}</option>
                                        {/each}
                                    </select>
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-sky-700 text-white font-semibold hover:bg-sky-800 transition-colors cursor-pointer">
                                        Simpan
                                    </button>
                                </form>
                            {:else}
                                <p class="text-slate-600 dark:text-slate-400">Belum ada makalah.</p>
                            {/if}
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 space-y-2">
                            <p class="font-bold text-slate-900 dark:text-slate-100">Sertifikat Digital</p>
                            {#if reg.certificate}
                                <p class="font-mono text-emerald-800 font-semibold">{reg.certificate.certificate_number}</p>
                                <a href="/certificates/{reg.certificate.id}/download" class="inline-flex min-h-[36px] px-3 py-2 rounded-lg bg-emerald-700 text-white font-semibold hover:bg-emerald-800 transition-colors">
                                    Unduh PDF
                                </a>
                            {:else if reg.registration_status === 'approved'}
                                <button type="button" onclick={() => issueCertificate(reg.id)} class="px-3.5 py-1.5 rounded-lg scms-btn-primary text-xs transition-colors cursor-pointer">
                                    Terbitkan Sertifikat + QR
                                </button>
                            {:else}
                                <p class="text-slate-600 dark:text-slate-400">Setujui pendaftaran dulu untuk menerbitkan sertifikat.</p>
                            {/if}
                        </div>
                    </div>
                </article>
            {/each}
        {:else}
            <div class="scms-card p-10 text-center text-slate-600 dark:text-slate-400 text-sm">
                Tidak ada data pendaftaran yang sesuai dengan filter.
            </div>
        {/if}
    </div>

    <Pagination links={registrations.links} />
</AppLayout>
