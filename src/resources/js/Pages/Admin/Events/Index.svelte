<script>
    import { Link, page, router } from '@inertiajs/svelte';
    import { PencilSimple, SlidersHorizontal, Trash } from 'phosphor-svelte';
    import AppLayout from '../../../Layouts/AppLayout.svelte';
    import ConfirmModal from '../../../Components/ConfirmModal.svelte';
    import Pagination from '../../../Components/Pagination.svelte';
    import { formatCurrency, formatDateTime } from '../../../utils/format';

    let { events } = $props();
    const tr = $derived($page.props.translations ?? {});
    let deleteTarget = $state(null);

    function confirmDelete() {
        if (!deleteTarget) return;
        router.delete(`/admin/events/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => (deleteTarget = null),
        });
    }
</script>

<AppLayout title="Kelola Kegiatan | Admin">
    <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-slate-100">{tr.manage_events ?? 'Kelola Kegiatan'}</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-0.5">{tr.manage_events_subtitle ?? 'Buat, sunting, dan atur rundown serta panitia setiap kegiatan akademik.'}</p>
        </div>
        <Link href="/admin/events/create" class="scms-btn-primary py-2">+ {tr.create_event ?? 'Buat Kegiatan'}</Link>
    </div>

    <div class="scms-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="scms-table">
                <thead>
                    <tr>
                        <th>{tr.event_title ?? 'Judul Kegiatan'}</th>
                        <th>{tr.type_category ?? 'Tipe / Kategori'}</th>
                        <th>{tr.date ?? 'Tanggal'}</th>
                        <th>{tr.fee ?? 'Biaya'}</th>
                        <th>{tr.status ?? 'Status'}</th>
                        <th class="text-right">{tr.actions ?? 'Aksi'}</th>
                    </tr>
                </thead>
                <tbody>
                    {#if events.data && events.data.length > 0}
                        {#each events.data as event}
                            <tr>
                                <td class="font-semibold text-slate-900 dark:text-slate-100">{event.title}</td>
                                <td class="text-xs">
                                    <span class="font-semibold uppercase text-slate-800 dark:text-slate-200">{event.event_type}</span>
                                    <span class="block text-slate-600 dark:text-slate-400 mt-0.5">{event.category?.localized_name}</span>
                                </td>
                                <td class="text-xs text-slate-700 dark:text-slate-300 tabular-nums whitespace-nowrap">{formatDateTime(event.start_date)}</td>
                                <td class="text-xs font-medium text-slate-800 dark:text-slate-200 tabular-nums whitespace-nowrap">{formatCurrency(event.registration_fee)}</td>
                                <td>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase border {event.status === 'published' || event.status === 'ongoing'
                                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                        : event.status === 'cancelled'
                                            ? 'bg-rose-50 text-rose-800 border-rose-200'
                                            : 'bg-slate-100 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700'}">
                                        {event.status}
                                    </span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <Link
                                            href="/admin/events/{event.id}/manage"
                                            title="Rundown & Panitia"
                                            aria-label="Rundown & Panitia {event.title}"
                                            class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] p-2 rounded-lg text-[var(--scms-accent-text,#4338ca)] dark:text-[var(--scms-accent-text-dark,#a5b4fc)] hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                        >
                                            <SlidersHorizontal size={16} weight="bold" aria-hidden="true" />
                                        </Link>
                                        <Link
                                            href="/admin/events/{event.id}/edit"
                                            title="Edit"
                                            aria-label="Edit {event.title}"
                                            class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] p-2 rounded-lg text-amber-800 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors"
                                        >
                                            <PencilSimple size={16} weight="bold" aria-hidden="true" />
                                        </Link>
                                        <button
                                            type="button"
                                            onclick={() => (deleteTarget = event)}
                                            title="Hapus"
                                            aria-label="Hapus {event.title}"
                                            class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] p-2 rounded-lg text-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors cursor-pointer"
                                        >
                                            <Trash size={16} weight="bold" aria-hidden="true" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    {:else}
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-600 dark:text-slate-400 text-sm">{tr.no_events_created ?? 'Belum ada kegiatan yang dibuat.'}</td>
                        </tr>
                    {/if}
                </tbody>
            </table>
        </div>
        <div class="px-5 pb-5">
            <Pagination links={events.links} />
        </div>
    </div>

    <ConfirmModal
        open={Boolean(deleteTarget)}
        title="Hapus Kegiatan"
        message={deleteTarget ? `Hapus kegiatan "${deleteTarget.title}"? Tindakan ini tidak dapat dibatalkan.` : ''}
        confirmLabel="Hapus"
        onConfirm={confirmDelete}
        onCancel={() => (deleteTarget = null)}
    />
</AppLayout>
