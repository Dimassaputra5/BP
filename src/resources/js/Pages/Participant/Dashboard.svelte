<script>
    import { Link, page, router } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import Pagination from '../../Components/Pagination.svelte';
    import { formatCurrency, formatDateTime } from '../../utils/format';

    let { registrations, unreadCount = 0 } = $props();
    const tr = $derived($page.props.translations ?? {});
    let uploadingPaymentId = $state(null);
    let uploadingPaperId = $state(null);

    function uploadPayment(e, regId) {
        e.preventDefault();
        const formEl = e.currentTarget;
        const formData = new FormData(formEl);
        if (uploadingPaymentId === regId) return;
        router.post(`/registrations/${regId}/payment`, formData, { forceFormData: true, preserveScroll: true, onStart: () => (uploadingPaymentId = regId), onFinish: () => (uploadingPaymentId = null), onSuccess: () => formEl.reset() });
    }

    function uploadPaper(e, regId) {
        e.preventDefault();
        const formEl = e.currentTarget;
        const formData = new FormData(formEl);
        if (uploadingPaperId === regId) return;
        router.post(`/registrations/${regId}/paper`, formData, { forceFormData: true, preserveScroll: true, onStart: () => (uploadingPaperId = regId), onFinish: () => (uploadingPaperId = null), onSuccess: () => formEl.reset() });
    }
</script>

<AppLayout title={tr.my_events ?? 'Kegiatan Saya'}>
    <div class="flex flex-wrap items-start sm:items-center justify-between gap-4 mb-7">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-slate-100">{tr.my_events ?? 'Kegiatan Saya'} &amp; {tr.history ?? 'Riwayat'}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">Kelola pendaftaran, bukti pembayaran, makalah konferensi, e-ticket, dan sertifikat digital Anda.</p>
        </div>
        <Link href="/notifications" class="scms-btn-secondary py-2">
            <span>{tr.notifications ?? 'Notifikasi'}</span>
            {#if unreadCount > 0}
                <span class="px-2 py-0.5 rounded-full bg-rose-700 text-white text-xs font-bold tabular-nums">{unreadCount}</span>
            {/if}
        </Link>
    </div>

    <div class="space-y-5">
        {#if registrations.data && registrations.data.length > 0}
            {#each registrations.data as reg (reg.id)}
                <article class="scms-card p-5 sm:p-6">
                    <div class="flex flex-wrap justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-4">
                        <div class="min-w-0">
                            <span class="text-xs font-mono font-medium text-slate-600 dark:text-slate-400">{reg.registration_code}</span>
                            <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                                <Link href="/events/{reg.event?.slug}" class="hover:text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)] transition-colors">{reg.event?.title}</Link>
                            </h2>
                            <p class="text-xs text-slate-600 dark:text-slate-400 mt-1 tabular-nums">
                                {formatDateTime(reg.event?.start_date)} WIB &bull; {reg.event?.location}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2 items-start text-xs font-semibold uppercase">
                            <span class="px-2.5 py-1 rounded-full border {reg.registration_status === 'approved'
                                ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                : reg.registration_status === 'rejected'
                                    ? 'bg-rose-50 text-rose-800 border-rose-200'
                                    : 'bg-amber-50 text-amber-900 border-amber-200'}">
                                Daftar: {reg.registration_status}
                            </span>
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                Hadir: {reg.attendance_status}
                            </span>
                            {#if reg.payment}
                                <span class="px-2.5 py-1 rounded-full border {reg.payment.payment_status === 'verified'
                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                    : 'bg-indigo-50 text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)] border-indigo-200'}">
                                    Bayar: {reg.payment.payment_status}
                                </span>
                            {/if}
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                        {#if Number(reg.event?.registration_fee) <= 0 && reg.registration_status === 'pending'}
                            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/35 border border-emerald-200 dark:border-emerald-800/60 text-xs text-emerald-950 dark:text-emerald-200">
                                <p class="font-bold text-emerald-900 dark:text-emerald-100">Kegiatan Gratis</p>
                                <p class="mt-1 text-emerald-800 dark:text-emerald-300 leading-relaxed">Tidak perlu upload bukti pembayaran, pendaftaran Anda sedang menunggu verifikasi panitia.</p>
                            </div>
                        {/if}

                        {#if Number(reg.event?.registration_fee) > 0 && reg.payment && reg.payment.payment_status !== 'verified'}
                            <form onsubmit={(e) => uploadPayment(e, reg.id)} class="p-4 rounded-xl bg-amber-50/90 dark:bg-amber-950/35 border border-amber-200 dark:border-amber-800/60 space-y-3">
                                <p class="text-xs font-bold text-amber-950 dark:text-amber-200 tabular-nums">
                                    {tr.upload_payment ?? 'Upload Bukti Pembayaran'} ({formatCurrency(reg.event?.registration_fee)})
                                </p>
                                {#if reg.payment.payment_status === 'pending_verification'}
                                    <div class="text-xs text-amber-950 bg-amber-100/80 border border-amber-200/80 rounded-lg px-3 py-2 flex flex-wrap items-center justify-between gap-2">
                                        <span>Bukti pembayaran sudah dikirim &amp; menunggu verifikasi. Anda dapat mengunggah ulang untuk mengganti.</span>
                                        {#if reg.payment.proof_file_url}
                                            <a href="/payments/{reg.payment.id}/proof" target="_blank" rel="noopener noreferrer" class="font-semibold underline text-amber-950">Lihat Bukti</a>
                                        {/if}
                                    </div>
                                {/if}
                                <div>
                                    <label for="proof_file_{reg.id}" class="block text-xs font-semibold text-amber-950 mb-1">
                                        File Bukti Pembayaran <span class="font-normal text-amber-900 dark:text-amber-200">(JPG, PNG, WEBP, atau PDF, maks. 5 MB)</span>
                                    </label>
                                    <input
                                        id="proof_file_{reg.id}"
                                        type="file"
                                        name="proof_file"
                                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                                        required
                                        class="block w-full text-xs text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900 border border-amber-300 rounded-lg p-1.5 cursor-pointer file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-amber-700 file:text-white hover:file:bg-amber-800 file:cursor-pointer"
                                    />
                                </div>
                                <div>
                                    <label for="payment_notes_{reg.id}" class="block text-xs font-semibold text-amber-950 mb-1">Catatan Transfer (opsional)</label>
                                    <input
                                        id="payment_notes_{reg.id}"
                                        type="text"
                                        name="notes"
                                        placeholder="Contoh: Transfer BCA a.n. Budi"
                                        class="w-full rounded-lg border border-amber-300 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 placeholder:text-slate-400"
                                    />
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-lg bg-amber-700 text-white text-xs font-semibold hover:bg-amber-800 transition-colors cursor-pointer">
                                    Kirim Bukti Bayar
                                </button>
                            </form>
                        {/if}

                        {#if reg.event?.event_type === 'conference'}
                            <form onsubmit={(e) => uploadPaper(e, reg.id)} class="p-4 rounded-xl bg-sky-50/80 border border-sky-200 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-sky-950">
                                        {tr.upload_paper ?? 'Upload Makalah (PDF)'}
                                        {#if reg.paper}
                                            <span class="ml-1.5 px-2 py-0.5 rounded-full bg-sky-200/80 text-sky-950 uppercase">{reg.paper.review_status}</span>
                                        {/if}
                                    </p>
                                    {#if reg.paper?.file_url}
                                        <a href="/papers/{reg.paper.id}/download" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-sky-900 underline hover:text-sky-950">
                                            Unduh Makalah Terkirim
                                        </a>
                                    {/if}
                                </div>
                                <div>
                                    <label for="paper_title_{reg.id}" class="block text-xs font-semibold text-sky-950 mb-1">Judul Makalah Ilmiah</label>
                                    <input
                                        id="paper_title_{reg.id}"
                                        type="text"
                                        name="title"
                                        value={reg.paper?.title ?? ''}
                                        placeholder="Judul Makalah Ilmiah"
                                        required
                                        class="w-full rounded-lg border border-sky-300 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 placeholder:text-slate-400"
                                    />
                                </div>
                                <div>
                                    <label for="paper_abstract_{reg.id}" class="block text-xs font-semibold text-sky-950 mb-1">Abstrak Singkat</label>
                                    <textarea
                                        id="paper_abstract_{reg.id}"
                                        name="abstract"
                                        rows="2"
                                        placeholder="Abstrak singkat..."
                                        required
                                        class="w-full rounded-lg border border-sky-300 bg-white dark:bg-slate-900 px-3 py-2 text-xs text-slate-900 dark:text-slate-100 placeholder:text-slate-400"
                                    >{reg.paper?.abstract ?? ''}</textarea>
                                </div>
                                <div>
                                    <label for="paper_file_{reg.id}" class="block text-xs font-semibold text-sky-950 mb-1">
                                        File Makalah Ilmiah <span class="font-normal text-sky-900 dark:text-sky-200">(PDF, maks. 10 MB)</span>
                                    </label>
                                    <input
                                        id="paper_file_{reg.id}"
                                        type="file"
                                        name="paper_file"
                                        accept=".pdf"
                                        required
                                        class="block w-full text-xs text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900 border border-sky-300 rounded-lg p-1.5 cursor-pointer file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-sky-700 file:text-white hover:file:bg-sky-800 file:cursor-pointer"
                                    />
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-lg bg-sky-700 text-white text-xs font-semibold hover:bg-sky-800 transition-colors cursor-pointer">
                                    Upload Makalah PDF
                                </button>
                            </form>
                        {/if}
                    </div>

                    {#if reg.registration_status === 'approved' || reg.certificate}
                        <div class="mt-4 pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-2.5">
                            {#if reg.registration_status === 'approved'}
                                <Link href="/registrations/{reg.id}/eticket" class="scms-btn-primary py-2 text-xs">
                                    {tr.print_eticket ?? 'Cetak E-Ticket'}
                                </Link>
                            {/if}

                            {#if reg.certificate}
                                <a href="/certificates/{reg.certificate.id}/download" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800 transition-colors">
                                    {tr.download_certificate ?? 'Unduh Sertifikat (PDF)'}
                                </a>
                                <Link href="/verify-certificate/{reg.certificate.verification_token}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg border border-emerald-300 bg-emerald-50/50 text-emerald-800 text-xs font-semibold hover:bg-emerald-100 transition-colors">
                                    Verifikasi QR
                                </Link>
                            {/if}
                        </div>
                    {/if}
                </article>
            {/each}
        {:else}
            <div class="scms-card p-12 text-center">
                <p class="text-base font-semibold text-slate-800 dark:text-slate-200 mb-1">Anda belum mendaftar pada kegiatan apa pun.</p>
                <p class="text-sm text-slate-600 dark:text-slate-400 mb-4">Temukan seminar, workshop, webinar, dan konferensi akademik terbaru di Fakultas Sains dan Teknologi.</p>
                <Link href="/" class="scms-btn-primary py-2 text-sm">
                    Jelajahi Kegiatan <span aria-hidden="true">&rarr;</span>
                </Link>
            </div>
        {/if}
    </div>

    <Pagination links={registrations.links} />
</AppLayout>
