function locale(): string {
    return document.documentElement.lang || 'en-US';
}

/**
 * Format a decimal string from the server ("1234.50") as currency.
 */
export function formatCurrency(amount: string | number, currency: string): string {
    return new Intl.NumberFormat(locale(), {
        style: 'currency',
        currency,
        minimumFractionDigits: 2,
    }).format(Number(amount));
}

export function formatDate(value: string | null): string {
    if (!value) return '';

    return new Intl.DateTimeFormat(locale(), {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

/**
 * Group card digits in fours: "4242424242424242" -> "4242 4242 4242 4242".
 */
export function formatCardNumber(value: string): string {
    return value
        .replace(/\D/g, '')
        .replace(/(.{4})/g, '$1 ')
        .trim();
}
