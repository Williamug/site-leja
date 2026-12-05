/**
 * How wide a page's bands and content run. Every page is centred: `page` for
 * tables and dashboards (1440px), `form` for forms and settings (768px), so
 * the header, filter bar and panels share one centred column.
 */
export type PageWidth = 'page' | 'form';

export const pageWidthClass: Record<PageWidth, string> = {
    page: 'max-w-page',
    form: 'max-w-form',
};
