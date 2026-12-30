<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandMedia;
use Dom\Element;
use Dom\HTMLDocument;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * HTML written in the admin panel. It is cleaned when saved. Gallery images and
 * embeds are stored as references and filled in when a page is shown, so an
 * image that was removed from the Brand also disappears from its pages.
 */
class RichText
{
    private const BLOCKS = ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'br', 'hr', 'span', 'section', 'figure', 'figcaption', 'table', 'thead', 'tbody', 'tr'];

    public function clean(?string $html): ?string
    {
        $config = (new HtmlSanitizerConfig)
            ->withMaxInputLength(500_000)
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['https'])
            ->allowRelativeMedias()
            ->allowElement('a', ['href', 'title', 'class'])
            ->allowElement('img', ['src', 'alt', 'title', 'class', 'data-media'])
            ->allowElement('div', ['class', 'data-embed'])
            ->allowElement('th', ['class', 'colspan', 'rowspan'])
            ->allowElement('td', ['class', 'colspan', 'rowspan'])
            ->blockElement('h1')
            ->forceAttribute('a', 'rel', 'noopener');

        foreach (self::BLOCKS as $element) {
            $config = $config->allowElement($element, ['class']);
        }

        $clean = trim((new HtmlSanitizer($config))->sanitize((string) $html));
        $hasContent = trim(html_entity_decode(strip_tags($clean)), " \n\r\t\v\0\u{A0}") !== '' || preg_match('/<(img|hr)|data-embed/', $clean) === 1;

        return $hasContent ? $clean : null;
    }

    public function render(?string $html, Brand $brand): string
    {
        if ($html === null || ! preg_match('/<img|data-embed/', $html)) {
            return (string) $html;
        }

        $document = HTMLDocument::createFromString("<!DOCTYPE html><body>{$html}</body>", LIBXML_NOERROR, 'UTF-8');
        $images = iterator_to_array($document->querySelectorAll('img'));
        $ids = array_filter(array_map(fn (Element $image): ?string => $image->getAttribute('data-media'), $images), fn (?string $id): bool => preg_match('/^[0-9a-f-]{36}$/', (string) $id) === 1);
        $uses = $brand->media()->published()->with('asset')->whereIn('media_asset_id', $ids)->get()->keyBy('media_asset_id');

        foreach ($images as $image) {
            $this->fillImage($image, $uses->get($image->getAttribute('data-media')));
        }

        foreach (iterator_to_array($document->querySelectorAll('[data-embed]')) as $holder) {
            $this->fillEmbed($document, $holder);
        }

        return $document->body->innerHTML;
    }

    private function fillImage(Element $image, ?BrandMedia $use): void
    {
        $image->setAttribute('loading', 'lazy');

        if (! $image->hasAttribute('data-media')) {
            return;
        }

        if ($use === null) {
            $image->remove();

            return;
        }

        $asset = $use->asset;
        ['thumbnail' => $thumbnail, 'full' => $full] = config('portal.media.widths');
        $image->setAttribute('src', $asset->webUrl($full));
        $image->setAttribute('srcset', "{$asset->webUrl($thumbnail)} {$thumbnail}w, {$asset->webUrl($full)} {$full}w");
        $image->setAttribute('sizes', '(min-width: 48rem) 48rem, 100vw');
        $image->setAttribute('width', (string) $asset->width);
        $image->setAttribute('height', (string) $asset->height);

        if (trim((string) $image->getAttribute('alt')) === '') {
            $image->setAttribute('alt', $use->alt());
        }
    }

    private function fillEmbed(HTMLDocument $document, Element $holder): void
    {
        $embed = Embeds::resolve((string) $holder->getAttribute('data-embed'));

        if ($embed === null) {
            $holder->remove();

            return;
        }

        $frame = $document->createElement('iframe');

        foreach ([
            'src' => $embed['src'],
            'title' => $embed['title'],
            'loading' => 'lazy',
            'allow' => 'encrypted-media; picture-in-picture; fullscreen',
            'allowfullscreen' => '',
            'referrerpolicy' => 'strict-origin-when-cross-origin',
        ] as $name => $value) {
            $frame->setAttribute($name, $value);
        }

        $holder->replaceChildren($frame);
        $holder->removeAttribute('data-embed');
        $holder->setAttribute('class', "embed embed-{$embed['shape']}");
    }
}
