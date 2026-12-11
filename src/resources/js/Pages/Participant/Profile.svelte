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
        <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100 mb-1">{tr.profile ?? 'Profil'} Peserta</h1>
        <p class="text-sm text-slate-600 dark:text-slate-400 mb-6">{tr.profile_subtitle ?? 'Data ini digunakan pada kartu e-ticket dan sertifikat digital Anda.'}</p>

        <form onsubmit={submit} class="space-y-4">
            <div>
                <label class="scms-label" for="name">{tr.full_name ?? 'Nama Lengkap'}</label>
                <input id="name" type="text" autocomplete="name" bind:value={$form.name} required aria-invalid={Boolean($form.errors.name)} aria-describedby={$form.errors.name ? 'name-error' : undefined} class="scms-input" />
                {#if $form.errors.name}<p id="name-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.name}</p>{/if}
            </div>
            <div>
                <label class="scms-label" for="email">{tr.email ?? 'Email'}</label>
                <input id="email" type="email" value={user?.email ?? ''} disabled class="scms-input" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="scms-label" for="nim_nip">{tr.nim_nip ?? 'NIM / NIP'}</label>
                    <input id="nim_nip" type="text" bind:value={$form.nim_nip} required aria-invalid={Boolean($form.errors.nim_nip)} aria-describedby={$form.errors.nim_nip ? 'nim_nip-error' : undefined} class="scms-input tabular-nums" />
                    {#if $form.errors.nim_nip}<p id="nim_nip-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.nim_nip}</p>{/if}
                </div>
                <div>
                    <label class="scms-label" for="phone">{tr.phone ?? 'Nomor Telepon'}</label>
                    <input id="phone" type="tel" autocomplete="tel" bind:value={$form.phone} required aria-invalid={Boolean($form.errors.phone)} aria-describedby={$form.errors.phone ? 'phone-error' : undefined} class="scms-input tabular-nums" />
                    {#if $form.errors.phone}<p id="phone-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.phone}</p>{/if}
                </div>
            </div>
            <div>
                <label class="scms-label" for="institution">{tr.institution ?? 'Institusi'}</label>
                <input id="institution" type="text" autocomplete="organization" bind:value={$form.institution} required aria-invalid={Boolean($form.errors.institution)} aria-describedby={$form.errors.institution ? 'institution-error' : undefined} class="scms-input" />
                {#if $form.errors.institution}<p id="institution-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.institution}</p>{/if}
            </div>
            <div class="pt-2">
                <button type="submit" disabled={$form.processing} class="scms-btn-primary px-5">
                    {$form.processing ? (tr.saving ?? 'Menyimpan...') : (tr.save_changes ?? 'Simpan Perubahan')}
                </button>
            </div>
        </form>
    </div>

    <div class="max-w-xl mx-auto scms-card p-6 sm:p-8 mt-6">
        <h2 class="text-xl font-bold text-slate-900 dark:text-slate-100 mb-1">{tr.change_password ?? 'Ubah Password'}</h2>
        <p class="text-sm text-slate-600 dark:text-slate-400 mb-5">{tr.change_password_subtitle ?? 'Gunakan kata sandi minimal 8 karakter untuk keamanan akun Anda.'}</p>

        <form onsubmit={submitPassword} class="space-y-4">
            <div>
                <label class="scms-label" for="current_password">{tr.current_password ?? 'Password Saat Ini'}</label>
                <input id="current_password" type="password" autocomplete="current-password" bind:value={$pwForm.current_password} required aria-invalid={Boolean($pwForm.errors.current_password)} aria-describedby={$pwForm.errors.current_password ? 'current_password-error' : undefined} class="scms-input" />
                {#if $pwForm.errors.current_password}<p id="current_password-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$pwForm.errors.current_password}</p>{/if}
            </div>
            <div>
                <label class="scms-label" for="new_password">{tr.new_password ?? 'Password Baru'}</label>
                <input id="new_password" type="password" autocomplete="new-password" bind:value={$pwForm.password} required minlength="8" aria-invalid={Boolean($pwForm.errors.password)} aria-describedby={$pwForm.errors.password ? 'password-error' : undefined} class="scms-input" />
                {#if $pwForm.errors.password}<p id="password-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$pwForm.errors.password}</p>{/if}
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
