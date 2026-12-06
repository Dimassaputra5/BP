<script>
    import { Link, router } from '@inertiajs/svelte';
    import AppLayout from '../../../Layouts/AppLayout.svelte';
    import Pagination from '../../../Components/Pagination.svelte';
    import { formatCurrency, formatDateTime } from '../../../utils/format';

    let { events } = $props();

    function destroyEvent(id) {
        if (confirm('Hapus kegiatan ini?')) {
            router.delete(`/admin/events/${id}`, { preserveScroll: true });
        }
    }
</script>

<AppLayout title="Kelola Kegiatan — Admin">
    <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">Kelola Kegiatan</h1>
            <p class="text-sm text-slate-600 mt-0.5">Buat, sunting, dan atur rundown serta panitia setiap kegiatan akademik.</p>
        </div>
        <Link href="/admin/events/create" class="scms-btn-primary py-2">+ Buat Kegiatan</Link>
    </div>

    <div class="scms-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="scms-table">
                <thead>
                    <tr>
                        <th>Judul Kegiatan</th>
                        <th>Tipe / Kategori</th>
                        <th>Tanggal</th>
                        <th>Biaya</th>
                        <th>Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    {#if events.data && events.data.length > 0}
                        {#each events.data as event}
                            <tr>
                                <td class="font-semibold text-slate-900">{event.title}</td>
                                <td class="text-xs">
                                    <span class="font-semibold uppercase text-slate-800">{event.event_type}</span>
                                    <span class="block text-slate-600 mt-0.5">{event.category?.localized_name}</span>
                                </td>
                                <td class="text-xs text-slate-700 tabular-nums whitespace-nowrap">{formatDateTime(event.start_date)}</td>
                                <td class="text-xs font-medium text-slate-800 tabular-nums whitespace-nowrap">{formatCurrency(event.registration_fee)}</td>
                                <td>
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase border {event.status === 'published' || event.status === 'ongoing'
                                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                        : event.status === 'cancelled'
                                            ? 'bg-rose-50 text-rose-800 border-rose-200'
                                            : 'bg-slate-100 text-slate-700 border-slate-200'}">
                                        {event.status}
                                    </span>
                                </td>
                                <td class="text-right space-x-3 text-xs whitespace-nowrap">
                                    <Link href="/admin/events/{event.id}/manage" class="text-indigo-700 font-semibold hover:underline">Rundown &amp; Panitia</Link>
                                    <Link href="/admin/events/{event.id}/edit" class="text-amber-800 font-semibold hover:underline">Edit</Link>
                                    <button type="button" onclick={() => destroyEvent(event.id)} class="text-rose-700 font-semibold hover:underline cursor-pointer">Hapus</button>
                                </td>
                            </tr>
                        {/each}
                    {:else}
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-600 text-sm">Belum ada kegiatan yang dibuat.</td>
                        </tr>
                    {/if}
                </tbody>
            </table>
        </div>
        <div class="px-5 pb-5">
            <Pagination links={events.links} />
        </div>
    </div>
</AppLayout>
