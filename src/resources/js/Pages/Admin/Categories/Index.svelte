<script>
    import { router, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../../Layouts/AppLayout.svelte';
    import Pagination from '../../../Components/Pagination.svelte';

    let { categories } = $props();
    let editingId = $state(null);

    const form = useForm({
        name_id: '',
        name_en: '',
        description: '',
    });

    function startEdit(cat) {
        editingId = cat.id;
        $form.name_id = cat.name_id;
        $form.name_en = cat.name_en;
        $form.description = cat.description ?? '';
    }

    function cancelEdit() {
        editingId = null;
        $form.reset();
    }

    function submit(e) {
        e.preventDefault();
        if (editingId) {
            $form.put(`/admin/categories/${editingId}`, {
                preserveScroll: true,
                onSuccess: () => cancelEdit(),
            });
        } else {
            $form.post('/admin/categories', {
                preserveScroll: true,
                onSuccess: () => $form.reset(),
            });
        }
    }

    function destroyCategory(id) {
        if (confirm('Hapus kategori ini?')) {
            router.delete(`/admin/categories/${id}`, { preserveScroll: true });
        }
    }
</script>

<AppLayout title="Kelola Kategori — Admin">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="scms-card p-6">
            <h1 class="text-lg font-bold text-slate-900 mb-4">{editingId ? 'Edit Kategori Kegiatan' : 'Tambah Kategori Kegiatan'}</h1>
            <form onsubmit={submit} class="space-y-3.5">
                <div>
                    <label class="scms-label text-xs" for="name_id">Nama (Indonesia)</label>
                    <input id="name_id" type="text" bind:value={$form.name_id} required class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="name_en">Name (English)</label>
                    <input id="name_en" type="text" bind:value={$form.name_en} required class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="description">Deskripsi</label>
                    <textarea id="description" bind:value={$form.description} rows="2" class="scms-input"></textarea>
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="submit" disabled={$form.processing} class="scms-btn-primary flex-1 py-2">
                        {$form.processing ? 'Menyimpan...' : (editingId ? 'Update Kategori' : 'Simpan Kategori')}
                    </button>
                    {#if editingId}
                        <button type="button" onclick={cancelEdit} class="scms-btn-secondary py-2 px-3">Batal</button>
                    {/if}
                </div>
            </form>
        </div>

        <div class="lg:col-span-2 scms-card overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100">
                <h2 class="text-lg font-bold text-slate-900">Daftar Kategori Kegiatan</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="scms-table">
                    <thead>
                        <tr>
                            <th>Nama ID</th>
                            <th>Name EN</th>
                            <th>Kegiatan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#if categories.data && categories.data.length > 0}
                            {#each categories.data as category}
                                <tr>
                                    <td class="font-semibold text-slate-900">{category.name_id}</td>
                                    <td class="text-slate-700">{category.name_en}</td>
                                    <td class="tabular-nums text-slate-700">{category.events_count}</td>
                                    <td class="text-right space-x-3 whitespace-nowrap">
                                        <button type="button" onclick={() => startEdit(category)} class="text-xs font-semibold text-amber-800 hover:underline cursor-pointer">Edit</button>
                                        <button type="button" onclick={() => destroyCategory(category.id)} class="text-xs font-semibold text-rose-700 hover:underline cursor-pointer">Hapus</button>
                                    </td>
                                </tr>
                            {/each}
                        {:else}
                            <tr>
                                <td colspan="4" class="py-10 text-center text-slate-600 text-sm">Belum ada kategori kegiatan.</td>
                            </tr>
                        {/if}
                    </tbody>
                </table>
            </div>
            <div class="px-5 pb-5">
                <Pagination links={categories.links} />
            </div>
        </div>
    </div>
</AppLayout>
