import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import { fromText, toText, safeLink } from './editor-format.js';

for (const wrapper of document.querySelectorAll('.editor')) {
  const textarea = wrapper.querySelector('textarea[name="body"]');
  if (!textarea) continue;
  const host = document.createElement('div');
  host.className = 'rich-host';
  textarea.closest('label').after(host);
  const error = document.createElement('p');
  error.className = 'editor-error'; error.setAttribute('role', 'alert'); error.hidden = true;
  host.after(error);
  const label = textarea.closest('label').firstChild.textContent.trim();
  let editor;
  try {
    editor = new Editor({
      element: host,
      extensions: [StarterKit.configure({ heading: false, orderedList: false, code: false, codeBlock: false, strike: false, horizontalRule: false }), Link.extend({ excludes: 'bold italic' }).configure({ openOnClick: false, autolink: false, linkOnPaste: false, protocols: ['http', 'https'], validate: safeLink })],
      content: fromText(textarea.value),
      editorProps: { attributes: { role: 'textbox', 'aria-label': label, 'aria-multiline': 'true', 'aria-required': 'true', spellcheck: 'true' } },
      onUpdate: ({ editor }) => { textarea.value = toText(editor.getJSON()); error.hidden = true; },
      onTransaction: ({ editor }) => updateToolbar(editor),
    });
  } catch (e) {
    host.remove(); error.remove(); console.warn('Visuele editor niet beschikbaar; tekstveld blijft actief.'); continue;
  }
  textarea.hidden = true; textarea.required = false;
  wrapper.classList.add('rich-editor');
  wrapper.querySelectorAll('[data-rich-only]').forEach(button => { button.hidden = false; });
  function updateToolbar(instance) {
    for (const button of wrapper.querySelectorAll('[data-format]')) {
      const name = { list: 'bulletList', quote: 'blockquote' }[button.dataset.format] || button.dataset.format;
      if (['bold', 'italic', 'bulletList', 'blockquote', 'link'].includes(name)) button.setAttribute('aria-pressed', String(instance.isActive(name)));
      if (name === 'undo' || name === 'redo') button.disabled = !instance.can()[name]();
    }
  }
  wrapper.addEventListener('click', event => {
    const button = event.target.closest('[data-format]');
    if (!button) return;
    event.preventDefault(); event.stopPropagation();
    const chain = editor.chain().focus();
    switch (button.dataset.format) {
      case 'bold': chain.toggleBold().run(); break;
      case 'italic': chain.toggleItalic().run(); break;
      case 'list': chain.toggleBulletList().run(); break;
      case 'quote': chain.toggleBlockquote().run(); break;
      case 'undo': chain.undo().run(); break;
      case 'redo': chain.redo().run(); break;
      case 'unlink': chain.extendMarkRange('link').unsetLink().run(); break;
      case 'link': {
        const url = prompt('Link (https://...)', editor.getAttributes('link').href || 'https://');
        if (url === null) break;
        if (!safeLink(url)) { error.textContent = 'Gebruik een geldige http- of https-link.'; error.hidden = false; break; }
        if (editor.state.selection.empty && !editor.isActive('link')) chain.insertContent({ type: 'text', text: url, marks: [{ type: 'link', attrs: { href: url } }] }).run();
        else chain.extendMarkRange('link').setLink({ href: url }).run();
        break;
      }
    }
    textarea.value = toText(editor.getJSON()); updateToolbar(editor);
  });
  wrapper.bvwEditor = {
    appendQuote(text) {
      const current = toText(editor.getJSON());
      editor.commands.setContent(fromText(current + (current ? '\n\n' : '') + text));
      textarea.value = toText(editor.getJSON());
      editor.commands.focus('end');
      host.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
    },
  };
  textarea.form.addEventListener('submit', event => {
    textarea.value = toText(editor.getJSON());
    const length = [...textarea.value.trim()].length;
    if (length < 2 || length > 20000) {
      event.preventDefault();
      error.textContent = length < 2 ? 'Schrijf een bericht van minstens twee tekens.' : 'Je bericht is te lang (maximaal 20.000 tekens).';
      error.hidden = false; editor.commands.focus();
    }
  });
  textarea.form.addEventListener('reset', () => queueMicrotask(() => { editor.commands.setContent(fromText(textarea.value)); }));
  updateToolbar(editor);
}
