/**
 * An amount as the backend sends it (App\Support\Money::toDisplay()).
 * Vue displays `formatted` and never calculates with `amount`.
 */
export type MoneyValue = {
    amount: string;
    formatted: string;
    negative: boolean;
};

/** Colour carries status only, and is always paired with a text label. */
export type StatusTone = 'blue' | 'green' | 'amber' | 'red' | 'gray' | 'ink';

export type TabItem = {
    title: string;
    href: string;
    current?: boolean;
};
