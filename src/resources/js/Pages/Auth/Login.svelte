<script>
    import { Link, page, useForm } from '@inertiajs/svelte';
    import AppLayout from '../../Layouts/AppLayout.svelte';

    const tr = $derived($page.props.translations ?? {});
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(e) {
        e.preventDefault();
        $form.post('/login');
    }
</script>

<AppLayout title={tr.login ?? 'Login'}>
    <div class="max-w-md mx-auto scms-card p-6 sm:p-8 mt-4 sm:mt-8">
        <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100 mb-1.5">{tr.login ?? 'Masuk'}</h1>
        <p class="text-sm text-slate-600 dark:text-slate-400 mb-6">Masuk ke akun Peserta atau Admin/Panitia FST.</p>

        <form onsubmit={submit} class="space-y-4">
            <div>
                <label class="scms-label" for="email">Email</label>
                <input
                    id="email"
                    type="email"
                    autocomplete="email"
                    bind:value={$form.email}
                    required
                    aria-invalid={$form.errors.email ? 'true' : undefined}
                    aria-describedby={$form.errors.email ? 'email-error' : undefined}
                    class="scms-input"
                />
                {#if $form.errors.email}
                    <p id="email-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.email}</p>
                {/if}
            </div>
            <div>
                <label class="scms-label" for="password">Password</label>
                <input
                    id="password"
                    type="password"
                    autocomplete="current-password"
                    bind:value={$form.password}
                    required
                    aria-invalid={$form.errors.password ? 'true' : undefined}
                    aria-describedby={$form.errors.password ? 'password-error' : undefined}
                    class="scms-input"
                />
                {#if $form.errors.password}
                    <p id="password-error" role="alert" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{$form.errors.password}</p>
                {/if}
            </div>
            <label class="inline-flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-300 cursor-pointer select-none">
                <input type="checkbox" bind:checked={$form.remember} class="h-4 w-4 rounded border-slate-300 dark:border-slate-600" />
                <span>Ingat saya</span>
            </label>
            <button type="submit" disabled={$form.processing} class="scms-btn-primary w-full py-2.5">
                {$form.processing ? 'Memproses...' : (tr.login ?? 'Masuk')}
            </button>
        </form>

        <div class="mt-6 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300 space-y-1">
            <p class="font-semibold text-slate-800 dark:text-slate-200">Akun Demo (Seeder):</p>
            <p>Admin: <code class="font-mono text-slate-900 dark:text-slate-100">admin@fst.ac.id</code> / <code class="font-mono text-slate-900 dark:text-slate-100">password123</code></p>
            <p>Peserta: <code class="font-mono text-slate-900 dark:text-slate-100">peserta@fst.ac.id</code> / <code class="font-mono text-slate-900 dark:text-slate-100">password123</code></p>
        </div>

        <p class="mt-5 text-center text-sm text-slate-600 dark:text-slate-400">
            Belum punya akun? <Link href="/register" class="scms-accent-link font-semibold hover:underline">{tr.register ?? 'Daftar'}</Link>
        </p>
    </div>
</AppLayout>
