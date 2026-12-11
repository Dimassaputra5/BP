<script>
    import { Link, page } from '@inertiajs/svelte';
    import { formatDateTime } from '../../utils/format';

    let { registration, qrDataUri } = $props();
    const tr = $derived($page.props.translations ?? {});
</script>

<svelte:head>
    <title>E-Ticket | {registration.registration_code}</title>
</svelte:head>

<main class="min-h-screen bg-slate-100 dark:bg-slate-950 p-4 sm:p-8 flex items-start sm:items-center justify-center print:bg-white print:p-0">
    <div class="w-full max-w-xl bg-white dark:bg-slate-900 rounded-2xl shadow-[0_8px_24px_-8px_rgba(15,23,42,0.12)] border border-slate-200 dark:border-slate-800 overflow-hidden print:border-slate-200 dark:border-slate-700 print:bg-white print:shadow-none">
        <header class="bg-indigo-950 text-white px-6 py-5 flex flex-wrap justify-between items-center gap-3">
            <div>
                <h1 class="text-lg sm:text-xl font-extrabold tracking-tight text-white">{tr.eticket_title ?? 'E-Ticket / Kartu Peserta'}</h1>
                <p class="text-xs text-indigo-200 mt-0.5">Fakultas Sains dan Teknologi | SCMS</p>
            </div>
            <span class="font-mono text-xs sm:text-sm font-semibold bg-white/15 border border-white/20 px-3 py-1.5 rounded-lg">
                {registration.registration_code}
            </span>
        </header>

        <div class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-6 items-center">
            <dl class="sm:col-span-2 space-y-3 text-sm">
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{tr.event_label ?? 'Kegiatan'}</dt>
                    <dd class="text-base font-bold text-slate-900 dark:text-slate-100 mt-0.5">{registration.event?.title}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{tr.participant_name ?? 'Nama Peserta'}</dt>
                    <dd class="font-semibold text-slate-900 dark:text-slate-100 mt-0.5">{registration.user?.name}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">NIM / NIP &amp; Institusi</dt>
                    <dd class="text-slate-700 dark:text-slate-300 mt-0.5 tabular-nums">{registration.user?.nim_nip ?? '-'} | {registration.user?.institution ?? '-'}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{tr.schedule_and_location ?? 'Jadwal & Lokasi'}</dt>
                    <dd class="text-slate-700 dark:text-slate-300 mt-0.5 tabular-nums">{formatDateTime(registration.event?.start_date)} WIB &bull; {registration.event?.location}</dd>
                </div>
            </dl>

            <div class="text-center border-t sm:border-t-0 sm:border-l border-slate-100 dark:border-slate-800 pt-4 sm:pt-0 sm:pl-4">
                <img
                    src={qrDataUri}
                    alt="QR Code E-Ticket {registration.registration_code}"
                    width="144"
                    height="144"
                    class="mx-auto w-36 h-36 border border-slate-200 dark:border-slate-700 rounded-xl p-1.5 bg-white"
                />
                <p class="text-xs text-slate-600 dark:text-slate-400 mt-2">{tr.show_at_checkin ?? 'Tunjukkan saat registrasi ulang'}</p>
            </div>
        </div>

        <footer class="bg-slate-50 dark:bg-slate-800/70 border-t border-slate-200 dark:border-slate-700/80 dark:border-slate-700 px-6 py-3.5 flex justify-between items-center print:hidden">
            <Link href="/dashboard" class="text-xs font-semibold text-slate-700 dark:text-slate-200 hover:underline">
                &larr; {tr.back_to_dashboard ?? 'Kembali ke Dashboard'}
            </Link>
            <button type="button" onclick={() => window.print()} class="scms-btn-primary py-2 px-4 text-xs">
                {tr.print_or_save_pdf ?? 'Cetak / Simpan PDF'}
            </button>
        </footer>
    </div>
</main>
