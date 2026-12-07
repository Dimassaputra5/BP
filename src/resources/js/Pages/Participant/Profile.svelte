<script>
    import { page, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';

    let { user } = $props();
    const tr = $derived($page.props.translations ?? {});

    const form = useForm({
        name: user?.name ?? '',
        nim_nip: user?.nim_nip ?? '',
        phone: user?.phone ?? '',
        institution: user?.institution ?? '',
    });

    function submit(e) {
        e.preventDefault();
        $form.put('/profile', { preserveScroll: true });
    }

    const pwForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    function submitPassword(e) {
        e.preventDefault();
        $pwForm.put('/profile/password', {
            preserveScroll: true,
            onSuccess: () => $pwForm.reset(),
        });
    }
</script>

<AppLayout title={tr.profile ?? 'Profil'}>
    <div class="max-w-xl mx-auto scms-card p-6 sm:p-8">
        <h1 class="text-2xl font-bold text-slate-900 mb-1">{tr.profile ?? 'Profil'} Peserta</h1>
        <p class="text-sm text-slate-600 mb-6">Data ini digunakan pada kartu e-ticket dan sertifikat digital Anda.</p>

        <form onsubmit={submit} class="space-y-4">
            <div>
                <label class="scms-label" for="name">Nama Lengkap</label>
                <input id="name" type="text" autocomplete="name" bind:value={$form.name} required class="scms-input" />
            </div>
            <div>
                <label class="scms-label" for="email">Email</label>
                <input id="email" type="email" value={user?.email ?? ''} disabled class="scms-input" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="scms-label" for="nim_nip">NIM / NIP</label>
                    <input id="nim_nip" type="text" bind:value={$form.nim_nip} required class="scms-input tabular-nums" />
                </div>
                <div>
                    <label class="scms-label" for="phone">Nomor Telepon</label>
                    <input id="phone" type="tel" autocomplete="tel" bind:value={$form.phone} required class="scms-input tabular-nums" />
                </div>
            </div>
            <div>
                <label class="scms-label" for="institution">Institusi</label>
                <input id="institution" type="text" autocomplete="organization" bind:value={$form.institution} required class="scms-input" />
            </div>
            <div class="pt-2">
                <button type="submit" disabled={$form.processing} class="scms-btn-primary px-5">
                    {$form.processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                </button>
            </div>
        </form>
    </div>

    <div class="max-w-xl mx-auto scms-card p-6 sm:p-8 mt-6">
        <h2 class="text-xl font-bold text-slate-900 mb-1">{tr.change_password ?? 'Ubah Password'}</h2>
        <p class="text-sm text-slate-600 mb-5">{tr.change_password_subtitle ?? 'Gunakan kata sandi minimal 8 karakter untuk keamanan akun Anda.'}</p>

        <form onsubmit={submitPassword} class="space-y-4">
            <div>
                <label class="scms-label" for="current_password">{tr.current_password ?? 'Password Saat Ini'}</label>
                <input id="current_password" type="password" autocomplete="current-password" bind:value={$pwForm.current_password} required class="scms-input" />
            </div>
            <div>
                <label class="scms-label" for="new_password">{tr.new_password ?? 'Password Baru'}</label>
                <input id="new_password" type="password" autocomplete="new-password" bind:value={$pwForm.password} required minlength="8" class="scms-input" />
            </div>
            <div>
                <label class="scms-label" for="new_password_confirmation">{tr.confirm_new_password ?? 'Konfirmasi Password Baru'}</label>
                <input id="new_password_confirmation" type="password" autocomplete="new-password" bind:value={$pwForm.password_confirmation} required minlength="8" class="scms-input" />
            </div>
            <div class="pt-2">
                <button type="submit" disabled={$pwForm.processing} class="scms-btn-primary px-5">
                    {$pwForm.processing ? (tr.saving ?? 'Menyimpan...') : (tr.change_password ?? 'Ubah Password')}
                </button>
            </div>
        </form>
    </div>
</AppLayout>
