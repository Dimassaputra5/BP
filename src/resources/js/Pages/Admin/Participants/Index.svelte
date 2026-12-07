<script>
    import { page, router, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../../Layouts/AppLayout.svelte';
    import Pagination from '../../../Components/Pagination.svelte';

    let { participants, filters = {} } = $props();
    const tr = $derived($page.props.translations ?? {});
    let editingId = $state(null);
    let q = $state(filters.q ?? '');

    const form = useForm({
        name: '',
        email: '',
        password: '',
        nim_nip: '',
        phone: '',
        institution: '',
    });

    function applyFilter(e) {
        e.preventDefault();
        router.get('/admin/participants', { q }, { preserveState: true, replace: true });
    }

    function startEdit(p) {
        editingId = p.id;
        $form.name = p.name;
        $form.email = p.email;
        $form.password = '';
        $form.nim_nip = p.nim_nip ?? '';
        $form.phone = p.phone ?? '';
        $form.institution = p.institution ?? '';
    }

    function cancelEdit() {
        editingId = null;
        $form.reset();
    }

    function submit(e) {
        e.preventDefault();
        if (editingId) {
            $form.put(`/admin/participants/${editingId}`, {
                preserveScroll: true,
                onSuccess: () => cancelEdit(),
            });
        } else {
            $form.post('/admin/participants', {
                preserveScroll: true,
                onSuccess: () => $form.reset(),
            });
        }
    }

    function destroyParticipant(id) {
        if (confirm(tr.confirm_delete_participant ?? 'Hapus data peserta ini?')) {
            router.delete(`/admin/participants/${id}`, { preserveScroll: true });
        }
    }
</script>

<AppLayout title="{tr.manage_participants ?? 'Kelola Peserta'} — Admin">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="scms-card p-6">
            <h1 class="text-lg font-bold text-slate-900 mb-4">
                {editingId ? (tr.edit_participant ?? 'Edit Peserta') : (tr.add_participant ?? 'Tambah Peserta')}
            </h1>
            <form onsubmit={submit} class="space-y-3.5">
                <div>
                    <label class="scms-label text-xs" for="p_name">{tr.full_name ?? 'Nama Lengkap'}</label>
                    <input id="p_name" type="text" bind:value={$form.name} required class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="p_email">{tr.email ?? 'Email'}</label>
                    <input id="p_email" type="email" bind:value={$form.email} required class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="p_password">
                        {tr.password ?? 'Kata Sandi'}
                        {#if editingId}
                            <span class="font-normal text-slate-500">({tr.leave_blank_password ?? 'kosongkan jika tidak diubah'})</span>
                        {/if}
                    </label>
                    <input id="p_password" type="password" bind:value={$form.password} required={!editingId} minlength="8" class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="p_nim_nip">{tr.nim_nip ?? 'NIM / NIP'}</label>
                    <input id="p_nim_nip" type="text" bind:value={$form.nim_nip} required class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="p_phone">{tr.phone ?? 'No. Telepon'}</label>
                    <input id="p_phone" type="text" bind:value={$form.phone} required class="scms-input" />
                </div>
                <div>
                    <label class="scms-label text-xs" for="p_institution">{tr.institution ?? 'Institusi'}</label>
                    <input id="p_institution" type="text" bind:value={$form.institution} required class="scms-input" />
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="submit" disabled={$form.processing} class="scms-btn-primary flex-1 py-2">
                        {$form.processing ? (tr.saving ?? 'Menyimpan...') : (editingId ? (tr.update ?? 'Perbarui') : (tr.save ?? 'Simpan'))}
                    </button>
                    {#if editingId}
                        <button type="button" onclick={cancelEdit} class="scms-btn-secondary py-2 px-3">{tr.cancel ?? 'Batal'}</button>
                    {/if}
                </div>
            </form>
        </div>

        <div class="lg:col-span-2 scms-card overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold text-slate-900">{tr.participants_list ?? 'Daftar Peserta'}</h2>
                <form onsubmit={applyFilter} class="flex gap-2">
                    <label class="sr-only" for="search_participant">{tr.search ?? 'Cari'}</label>
                    <input id="search_participant" type="text" bind:value={q} placeholder={tr.search_participant_placeholder ?? 'Cari nama, email, NIM...'} class="scms-input w-56" />
                    <button type="submit" class="scms-btn-primary px-4 py-2">{tr.filter ?? 'Filter'}</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="scms-table">
                    <thead>
                        <tr>
                            <th>{tr.full_name ?? 'Nama'}</th>
                            <th>{tr.nim_nip ?? 'NIM / NIP'}</th>
                            <th>{tr.institution ?? 'Institusi'}</th>
                            <th>{tr.registrations ?? 'Pendaftaran'}</th>
                            <th class="text-right">{tr.actions ?? 'Aksi'}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#if participants.data && participants.data.length > 0}
                            {#each participants.data as participant (participant.id)}
                                <tr>
                                    <td>
                                        <p class="font-semibold text-slate-900">{participant.name}</p>
                                        <p class="text-xs text-slate-500">{participant.email}</p>
                                    </td>
                                    <td class="font-mono text-xs text-slate-700">{participant.nim_nip ?? '-'}</td>
                                    <td class="text-slate-700">{participant.institution ?? '-'}</td>
                                    <td class="tabular-nums text-slate-700">{participant.registrations_count}</td>
                                    <td class="text-right space-x-3 whitespace-nowrap">
                                        <button type="button" onclick={() => startEdit(participant)} class="text-xs font-semibold text-amber-800 hover:underline cursor-pointer">{tr.edit ?? 'Edit'}</button>
                                        <button type="button" onclick={() => destroyParticipant(participant.id)} class="text-xs font-semibold text-rose-700 hover:underline cursor-pointer">{tr.delete ?? 'Hapus'}</button>
                                    </td>
                                </tr>
                            {/each}
                        {:else}
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-600 text-sm">{tr.no_participants ?? 'Belum ada data peserta.'}</td>
                            </tr>
                        {/if}
                    </tbody>
                </table>
            </div>
            <div class="px-5 pb-5">
                <Pagination links={participants.links} />
            </div>
        </div>
    </div>
</AppLayout>
