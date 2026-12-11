<script>
    import { Link, page } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';
    import Pagination from '../../Components/Pagination.svelte';

    let { stats, eventReports } = $props();
    const tr = $derived($page.props.translations ?? {});
</script>

<AppLayout title="Admin Dashboard">
    <div class="flex flex-wrap justify-between items-start sm:items-center gap-4 mb-7">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-slate-100">{tr.admin_dashboard_title ?? 'Dashboard Statistik Admin'}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">Ringkasan kegiatan, peserta, narasumber, dan laporan jumlah peserta per kegiatan.</p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <Link href="/admin/events/create" class="scms-btn-primary py-2">+ {tr.create_event ?? 'Tambah Kegiatan'}</Link>
            <a
                href="/admin/export/participants"
                class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800 transition-colors"
            >
                {tr.export_excel ?? 'Ekspor Excel (.xlsx)'}
            </a>
        </div>
    </div>

    <section aria-label="Ringkasan Statistik" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="scms-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">{tr.total_events ?? 'Total Kegiatan'}</p>
            <p class="text-3xl font-extrabold text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)] mt-1.5 tabular-nums">{stats.events_count}</p>
        </div>
        <div class="scms-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">Total Peserta</p>
            <p class="text-3xl font-extrabold text-emerald-700 mt-1.5 tabular-nums">{stats.participants_count}</p>
        </div>
        <div class="scms-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">Total Narasumber</p>
            <p class="text-3xl font-extrabold text-sky-800 mt-1.5 tabular-nums">{stats.speakers_count}</p>
        </div>
        <div class="scms-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-400">Menunggu Verifikasi</p>
            <p class="text-3xl font-extrabold text-amber-800 mt-1.5 tabular-nums">
                {stats.pending_registrations}
                <span class="block sm:inline text-xs font-medium text-slate-600 dark:text-slate-400 mt-0.5 sm:ml-1">daftar / {stats.pending_payments} bayar</span>
            </p>
        </div>
    </section>

    <section class="scms-card overflow-hidden mb-8" aria-labelledby="reports-heading">
        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800">
            <h2 id="reports-heading" class="text-lg font-bold text-slate-900 dark:text-slate-100">{tr.event_summary_report ?? 'Laporan Jumlah Peserta per Kegiatan'}</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="scms-table">
                <thead>
                    <tr>
                        <th>Kegiatan</th>
                        <th>Kategori</th>
                        <th>Total Daftar</th>
                        <th>Diterima</th>
                        <th>Hadir</th>
                        <th>Kuota</th>
                        <th class="text-right">Ekspor</th>
                    </tr>
                </thead>
                <tbody>
                    {#if eventReports.data && eventReports.data.length > 0}
                        {#each eventReports.data as ev}
                            <tr>
                                <td class="font-semibold text-slate-900 dark:text-slate-100">{ev.title}</td>
                                <td class="text-slate-700 dark:text-slate-300">{ev.category?.localized_name}</td>
                                <td class="tabular-nums text-slate-800 dark:text-slate-200">{ev.registrations_count}</td>
                                <td class="tabular-nums text-emerald-700 font-semibold">{ev.approved_count}</td>
                                <td class="tabular-nums text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)] font-semibold">{ev.attended_count}</td>
                                <td class="tabular-nums text-slate-700 dark:text-slate-300">{ev.quota}</td>
                                <td class="text-right">
                                    <a
                                        href="/admin/events/{ev.id}/export"
                                        class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold hover:bg-emerald-100 transition-colors"
                                    >
                                        Excel
                                    </a>
                                </td>
                            </tr>
                        {/each}
                    {:else}
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-600 dark:text-slate-400 text-sm">Belum ada laporan kegiatan.</td>
                        </tr>
                    {/if}
                </tbody>
            </table>
        </div>

        <div class="px-5 pb-5">
            <Pagination links={eventReports.links} />
        </div>
    </section>
</AppLayout>
