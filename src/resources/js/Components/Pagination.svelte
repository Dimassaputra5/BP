<script>
    import { Link } from '@inertiajs/svelte';

    let { links = [] } = $props();
</script>

{#if links && links.length > 3}
    <nav class="flex flex-wrap items-center justify-center sm:justify-start gap-1.5 mt-6" aria-label="Navigasi Halaman">
        {#each links as link}
            {#if link.url}
                <Link
                    href={link.url}
                    preserveScroll
                    aria-current={link.active ? 'page' : undefined}
                    class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors tabular-nums {link.active
                        ? 'scms-accent-bg border-transparent shadow-[0_1px_2px_rgba(30,27,75,0.18)]'
                        : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 hover:border-slate-300 dark:hover:border-slate-600'}"
                >
                    {@html link.label}
                </Link>
            {:else}
                <span
                    aria-disabled="true"
                    class="inline-flex items-center justify-center min-h-[36px] min-w-[36px] px-3 py-1.5 rounded-lg text-xs font-medium text-slate-400 dark:text-slate-500 border border-slate-200/70 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 select-none tabular-nums"
                >
                    {@html link.label}
                </span>
            {/if}
        {/each}
    </nav>
{/if}
