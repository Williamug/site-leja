import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import type { Option } from '@/types';

export type InvoiceFormOptions = {
    projects: Option[];
    sites: (Option & { project_id: number })[];
    categories: Option[];
    openInvoices: (Option & { owed: string })[];
    paymentTerms: string | null;
    today: string;
};

/**
 * The supplier invoice and credit note dialogs' choices. The page sends
 * them as the optional prop `invoiceForm`, so they are fetched only when a
 * dialog opens.
 */
export function useInvoiceFormOptions() {
    const page = usePage<{ invoiceForm?: InvoiceFormOptions }>();
    const loading = ref(false);
    const options = computed(() => page.props.invoiceForm ?? null);

    function load(): void {
        loading.value = true;
        router.reload({
            only: ['invoiceForm'],
            onFinish: () => (loading.value = false),
        });
    }

    return { options, loading, load };
}
