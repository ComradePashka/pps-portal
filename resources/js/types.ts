export type SharedProps = {
    user: { name: string } | null;
    brand: { name: string; slug: string; tagline: string | null } | null;
    csrf: string;
    status: string | null;
    error: string | null;
    errors: Record<string, string>;
    [key: string]: unknown;
};

export type Provider = { name: string; label: string };

export type Tag = { name: string; slug: string };

export type Media = {
    id: string;
    useId: number;
    alt: string;
    title: string | null;
    description: string | null;
    path: string;
    tags: Tag[];
    small: string;
    thumbnail: string;
    full: string;
    width: number;
    height: number;
    credits: { name: string; role: string; slug: string | null }[];
};

export type BrandLink = { label: string; url: string };

export type Seo = {
    title: string;
    description: string;
    canonical: string;
    type: string;
    noindex: boolean;
    image: { url: string; width: number; height: number; alt: string } | null;
    schema: string | null;
};

export type SitePage = {
    links: BrandLink[];
    logo: string | null;
    menu: { label: string; path: string }[];
    cartCount: number;
    seo: Seo;
};

export type Pages = { current: number; last: number; total: number; previous: string | null; next: string | null };

export type FormField = {
    key: string;
    type: 'text' | 'textarea' | 'number' | 'date' | 'time' | 'url' | 'select' | 'checkboxes' | 'checkbox' | 'files';
    label: string;
    help: string | null;
    required: boolean;
    options: string[];
};

export type RequestFormData = { id: number; intro: string | null; submit_label: string; fields: FormField[] };

export type ShopItem = { id: number; name: string; price_cents: number; stock: number; path: string; category: string | null; image: Media | null };

/** Props that every admin page gets. */
export type AdminProps = { workspace: { name: string; slug: string; url: string | null; manages: boolean } };

export type PickedImage = { id: number; assetId: string; alt: string; thumbnail: string };

export type Option = { value: string; label: string };

export type PaymentInfo = { label: string; instructions: string | null; network: string | null; account: string | null; qr: string | null; online: boolean };

export type Goal = { title: string; summary: string | null; target_cents: number; collected_cents: number; path: string; cover: string | null };

export type Supporter = { name: string; message: string | null; goal: string; date: string };
