<script>
    import { page, router, useForm } from '@inertiajs/svelte';
    import { PencilSimple, Trash } from 'phosphor-svelte';
    import AppLayout from '../../../Layouts/AppLayout.svelte';
    import ConfirmModal from '../../../Components/ConfirmModal.svelte';
    import Pagination from '../../../Components/Pagination.svelte';

    let { categories } = $props();
    const tr = $derived($page.props.translations ?? {});
    let editingId = $state(null);
    let deleteTarget = $state(null);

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

    function confirmDelete() {
        if (!deleteTarget) return;
        router.delete(`/admin/categories/${deleteTarget.id}`, {
            preserveScroll: true,
            onFinish: () => (deleteTarget = null),
        });
    }
</script>

<AppLayout title="Kelola Kategori | Admin">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="scms-card p-6">
            <h1 class="text-lg font-bold text-slate-900 dark:text-slate-100 mb-4">{editingId ? (tr.edit_category ?? 'Edit Kategori Kegiatan') : (tr.add_category ?? 'Tambah Kategori Kegiatan')}</h1>
            <form onsubmit={submit} class="space-y-3.5">
                <div>
                    <label class="scms-label text-xs" for="name_id">Nama (Indonesia)</label>
                    <input id="name_id" type="text" bind:value={$form.name_id} required aria-invalid={Boolean($form.errors.name_id)} aria-describedby={$form.errors.name_id ? 'name_id-error' : undefined} class="scms-input" />
                    {#if $form.errors.name_id}<p id="name_id-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.name_id}</p>{/if}
                </div>
                <div>
                    <label class="scms-label text-xs" for="name_en">Name (English)</label>
                    <input id="name_en" type="text" bind:value={$form.name_en} required aria-invalid={Boolean($form.errors.name_en)} aria-describedby={$form.errors.name_en ? 'name_en-error' : undefined} class="scms-input" />
                    {#if $form.errors.name_en}<p id="name_en-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.name_en}</p>{/if}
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
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">{tr.category_list ?? 'Daftar Kategori Kegiatan'}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="scms-table">
                    <thead>
                        <tr>
                            <th>Nama ID</th>
                            <th>Name EN</th>
                            <th>Kegiatan</th>
                            <th class="text-right">{tr.actions ?? 'Aksi'}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#if categories.data && categories.data.length > 0}
                            {#each categories.data as category}
                                <tr>
                                    <td class="font-semibold text-slate-900 dark:text-slate-100">{category.name_id}</td>
                                    <td class="text-slate-700 dark:text-slate-300">{category.name_en}</td>
                                    <td class="tabular-nums text-slate-700 dark:text-slate-300">{category.events_count}</td>
                                    <td class="text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button
                                                type="button"
                                                onclick={() => startEdit(category)}
                                                title="Edit"
                                                aria-label="Edit {category.name_id}"
                                                class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] p-2 rounded-lg text-amber-800 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors cursor-pointer"
                                            >
                                                <PencilSimple size={16} weight="bold" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                onclick={() => (deleteTarget = category)}
                                                title="Hapus"
                                                aria-label="Hapus {category.name_id}"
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
                                <td colspan="4" class="py-10 text-center text-slate-600 dark:text-slate-400 text-sm">{tr.no_categories ?? 'Belum ada kategori kegiatan.'}</td>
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

    <ConfirmModal
        open={Boolean(deleteTarget)}
        title="Hapus Kategori"
        message={deleteTarget ? `Hapus kategori "${deleteTarget.name_id}"?` : ''}
        confirmLabel="Hapus"
        onConfirm={confirmDelete}
        onCancel={() => (deleteTarget = null)}
    />
</AppLayout>
