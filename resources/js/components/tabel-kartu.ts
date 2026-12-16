/**
 * Tabel yang di ponsel berubah menjadi satu kartu per baris. Setiap <td> perlu `data-label`
 * sebagai judul kolomnya di tampilan kartu. Peran ARIA dipasang di markup karena display diubah.
 */
export const TABEL = 'text-left text-base max-lg:block';
export const KEPALA = 'bg-muted text-sm max-lg:sr-only [&_tr]:border-0';
export const BADAN = 'max-lg:block max-lg:space-y-3 max-lg:[&_tr:last-child]:border';
export const BARIS = 'bg-card border-b-0 max-lg:block max-lg:rounded-xl max-lg:border max-lg:p-3 lg:border-t';
export const JUDUL_BARIS = 'h-auto px-3 py-2 font-bold whitespace-normal max-lg:block max-lg:px-0';
export const SEL =
    'px-3 py-2 whitespace-normal tabular-nums max-lg:flex max-lg:min-h-11 max-lg:items-center max-lg:justify-between max-lg:gap-3 max-lg:px-0 max-lg:py-1 max-lg:before:text-muted-foreground max-lg:before:content-[attr(data-label)]';
export const TAUTAN_SEL = 'text-primary inline-flex min-h-11 min-w-11 items-center font-semibold underline max-lg:justify-end';
