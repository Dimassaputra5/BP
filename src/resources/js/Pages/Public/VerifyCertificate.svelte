<script>
    import { Link, page } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import { formatDateTime } from '../../utils/format';

    let { certificate = null, token = '' } = $props();
    const tr = $derived($page.props.translations ?? {});
</script>

<AppLayout title={tr.verify_certificate ?? 'Validasi Sertifikat'}>
    <div class="max-w-xl mx-auto scms-card p-6 sm:p-8 text-center mt-4">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100 mb-4">{tr.verify_certificate ?? 'Validasi Keaslian Sertifikat'}</h1>

        {#if certificate}
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 font-semibold text-sm mb-6">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
                {tr.cert_verified_badge ?? 'Sertifikat Terverifikasi & Asli'}
            </div>

            <dl class="text-left divide-y divide-slate-100 dark:divide-slate-800 border-y border-slate-200 dark:border-slate-700 text-sm">
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600 dark:text-slate-400">{tr.cert_number ?? 'Nomor Sertifikat'}</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100 text-right">{certificate.certificate_number}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600 dark:text-slate-400">{tr.participant_name ?? 'Nama Peserta'}</dt>
                    <dd class="font-semibold text-slate-900 dark:text-slate-100 text-right">{certificate.registration?.user?.name}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600 dark:text-slate-400">{tr.nim_nip ?? 'NIM / NIP'}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 tabular-nums text-right">{certificate.registration?.user?.nim_nip ?? '-'}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600 dark:text-slate-400">{tr.institution ?? 'Institusi'}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 text-right">{certificate.registration?.user?.institution ?? '-'}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600 dark:text-slate-400">{tr.event_label ?? 'Kegiatan'}</dt>
                    <dd class="font-semibold text-slate-900 dark:text-slate-100 text-right max-w-xs">{certificate.registration?.event?.title}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600 dark:text-slate-400">{tr.issue_date ?? 'Tanggal Terbit'}</dt>
                    <dd class="text-slate-800 dark:text-slate-200 tabular-nums text-right">{formatDateTime(certificate.issued_at)}</dd>
                </div>
            </dl>
        {:else}
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 font-semibold text-sm mb-4">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                </svg>
                {tr.cert_not_found_badge ?? 'Sertifikat Tidak Ditemukan'}
            </div>
            <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                Token verifikasi <code class="font-mono text-xs bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-slate-800 dark:text-slate-200">{token}</code> tidak terdaftar dalam sistem kami.
            </p>
        {/if}

        <div class="mt-6">
            <Link href="/" class="text-sm font-semibold scms-accent-link hover:underline">
                &larr; {tr.back_to_home ?? 'Kembali ke Beranda'}
            </Link>
        </div>
    </div>
</AppLayout>
