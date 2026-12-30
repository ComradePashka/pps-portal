import { mergeAttributes, Node } from '@tiptap/core';
import Image from '@tiptap/extension-image';
import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import type { Editor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { ImageDialog } from './ImagePicker';

/** Keeps the reference to a gallery image, which the server fills in. */
const GalleryImage = Image.extend({
    addAttributes() {
        return {
            ...this.parent?.(),
            media: {
                default: null,
                parseHTML: (element) => element.getAttribute('data-media'),
                renderHTML: ({ media }) => (media ? { 'data-media': media } : {}),
            },
        };
    },
});

/** A video or post, stored as its address. */
const Embed = Node.create({
    name: 'embed',
    group: 'block',
    atom: true,
    addAttributes: () => ({ url: { default: null, parseHTML: (element: HTMLElement) => element.getAttribute('data-embed'), renderHTML: ({ url }) => ({ 'data-embed': url }) } }),
    parseHTML: () => [{ tag: 'div[data-embed]' }],
    renderHTML: ({ HTMLAttributes }) => ['div', mergeAttributes(HTMLAttributes)],
    addNodeView:
        () =>
        ({ node }) => {
            const dom = document.createElement('div');
            dom.className = 'rounded-md border border-stone-400 bg-stone-100 p-4 text-base';
            dom.textContent = `Embedded: ${node.attrs.url}`;

            return { dom };
        },
});

/**
 * Inserts after the selection and moves the cursor to a new line. A new image or
 * embed would otherwise stay selected, and the next one would replace it.
 */
function insertBlock(editor: Editor, type: 'image' | 'embed', attrs: Record<string, string>) {
    editor
        .chain()
        .focus()
        .insertContentAt(editor.state.selection.to, [{ type, attrs }, { type: 'paragraph' }])
        .run();
}

type Props = { label: string; name: string; initial: string | null; error?: string };

/**
 * A visual editor with an HTML view. Tags that the visual editor does not know,
 * such as tables, are kept only when the text is saved from the HTML view.
 */
export default function RichTextField({ label, name, initial, error }: Props) {
    const [html, setHtml] = useState(initial ?? '');
    const [source, setSource] = useState(false);
    const [picking, setPicking] = useState(false);
    const editor = useEditor({
        extensions: [StarterKit.configure({ heading: { levels: [2, 3, 4] }, link: { openOnClick: false } }), GalleryImage, Embed],
        content: initial ?? '',
        immediatelyRender: false,
        editorProps: { attributes: { class: 'rich-text min-h-48 px-4 py-3 outline-none', 'aria-label': label } },
        onUpdate: ({ editor }) => setHtml(editor.isEmpty ? '' : editor.getHTML()),
    });

    return (
        <div>
            <div className="mb-1 flex items-center justify-between text-sm">
                <span className="font-medium">{label}</span>
                <button
                    type="button"
                    className="underline"
                    onClick={() => {
                        if (source) {
                            editor?.commands.setContent(html, { emitUpdate: false });
                        }
                        setSource(!source);
                    }}
                >
                    {source ? 'Visual editor' : 'HTML'}
                </button>
            </div>
            <input type="hidden" name={name} value={html} />
            {source ? (
                <textarea value={html} onChange={(event) => setHtml(event.target.value)} rows={16} aria-label={`${label}, HTML`} spellCheck={false} className="w-full rounded-md border border-stone-400 bg-white p-3 font-mono text-sm" />
            ) : (
                <div className="rounded-md border border-stone-400 bg-white">
                    {editor && <Toolbar editor={editor} onImage={() => setPicking(true)} />}
                    <EditorContent editor={editor} />
                </div>
            )}
            {error && <p className="mt-1 text-sm text-red-700">{error}</p>}
            {picking && (
                <ImageDialog
                    onPick={({ assetId, thumbnail, alt }) => editor && insertBlock(editor, 'image', { src: thumbnail, alt, media: assetId })}
                    onClose={() => setPicking(false)}
                />
            )}
        </div>
    );
}

function Toolbar({ editor, onImage }: { editor: Editor; onImage: () => void }) {
    const active = useEditorState({
        editor,
        selector: ({ editor }) => ({
            h2: editor.isActive('heading', { level: 2 }),
            h3: editor.isActive('heading', { level: 3 }),
            bold: editor.isActive('bold'),
            italic: editor.isActive('italic'),
            link: editor.isActive('link'),
            bullets: editor.isActive('bulletList'),
            numbers: editor.isActive('orderedList'),
            quote: editor.isActive('blockquote'),
        }),
    });
    const run = () => editor.chain().focus();
    const ask = (question: string, apply: (url: string) => void) => {
        const url = window.prompt(question)?.trim();

        if (url) {
            apply(url);
        }
    };
    const tool = (label: ReactNode, onClick: () => void, pressed?: boolean) => (
        <button type="button" onClick={onClick} aria-pressed={pressed} className={`rounded px-2 py-1 ${pressed ? 'bg-stone-900 text-white' : 'hover:bg-stone-200'}`}>
            {label}
        </button>
    );

    return (
        <div role="toolbar" aria-label="Formatting" className="flex flex-wrap gap-1 border-b border-stone-300 p-2 text-sm">
            {tool('Heading', () => run().toggleHeading({ level: 2 }).run(), active.h2)}
            {tool('Subheading', () => run().toggleHeading({ level: 3 }).run(), active.h3)}
            {tool(<b>Bold</b>, () => run().toggleBold().run(), active.bold)}
            {tool(<i>Italic</i>, () => run().toggleItalic().run(), active.italic)}
            {tool('List', () => run().toggleBulletList().run(), active.bullets)}
            {tool('Numbers', () => run().toggleOrderedList().run(), active.numbers)}
            {tool('Quote', () => run().toggleBlockquote().run(), active.quote)}
            {tool('Link', () => (active.link ? run().unsetLink().run() : ask('Link address', (href) => run().extendMarkRange('link').setLink({ href }).run())), active.link)}
            {tool('Image', onImage)}
            {tool('Image by address', () => ask('Image address, starting with https://', (src) => insertBlock(editor, 'image', { src })))}
            {tool('Video or post', () => ask('Address on YouTube, Vimeo, Instagram, TikTok, Spotify, SoundCloud, or a Google Maps embed', (url) => insertBlock(editor, 'embed', { url })))}
            {tool('Undo', () => run().undo().run())}
            {tool('Redo', () => run().redo().run())}
        </div>
    );
}
