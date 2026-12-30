import { Head, usePage } from '@inertiajs/react';
import type { SharedProps, SitePage } from '../types';

/**
 * Keep the tags in step with resources/views/seo.blade.php.
 */
export default function SeoHead() {
    const { seo, brand } = usePage<SharedProps & SitePage>().props;

    return (
        <Head>
            <title>{seo.title}</title>
            <meta head-key="description" name="description" content={seo.description} />
            <link head-key="canonical" rel="canonical" href={seo.canonical} />
            {seo.noindex && <meta head-key="robots" name="robots" content="noindex" />}
            <meta head-key="og:site_name" property="og:site_name" content={brand!.name} />
            <meta head-key="og:title" property="og:title" content={seo.title} />
            <meta head-key="og:description" property="og:description" content={seo.description} />
            <meta head-key="og:url" property="og:url" content={seo.canonical} />
            <meta head-key="og:type" property="og:type" content={seo.type} />
            <meta head-key="twitter:card" name="twitter:card" content={seo.image ? 'summary_large_image' : 'summary'} />
            {seo.image && <meta head-key="og:image" property="og:image" content={seo.image.url} />}
            {seo.image && <meta head-key="og:image:type" property="og:image:type" content="image/jpeg" />}
            {seo.image && <meta head-key="og:image:width" property="og:image:width" content={String(seo.image.width)} />}
            {seo.image && <meta head-key="og:image:height" property="og:image:height" content={String(seo.image.height)} />}
            {seo.image && <meta head-key="og:image:alt" property="og:image:alt" content={seo.image.alt} />}
            {seo.schema && <script head-key="schema" type="application/ld+json" dangerouslySetInnerHTML={{ __html: seo.schema }} />}
        </Head>
    );
}
