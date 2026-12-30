/**
 * HTML from the editor. The server has already cleaned it (App\Services\RichText).
 */
export default function RichHtml({ html, className = '' }: { html: string; className?: string }) {
    return html === '' ? null : <div className={`rich-text ${className}`} dangerouslySetInnerHTML={{ __html: html }} />;
}
