import { describe, it, expect } from 'vitest';
import { fromText, toText, safeLink } from '../dev/editor-format.js';
describe('WYSIWYG naar bestaande veilige forumtekst', () => {
  for (const [name, text] of Object.entries({ tekst: 'Een bestaand bericht.\nTweede regel.\n\nLaatste regel.', vet: '**Vet** en *cursief*', combinatie: '***Beide***', lijst: '- Eerste\n- Tweede', citaat: '> Jan schreef:\n> Een antwoord\n\nReactie', link: '[Onze thuisbasis](https://beta.twangske.be/)', html: '<img src=x onerror=alert(1)>', emoji: 'Hallo 👋 café' })) {
    it(`behoudt ${name} zonder bestaande berichten om te zetten`, () => expect(toText(fromText(text))).toBe(text));
  }
  it('weigert script-, mail- en ongeldige links', () => {
    for (const url of ['javascript:alert(1)', 'data:text/html,test', 'mailto:x@y.be', 'https://', 'https://site.be/a b', 'https://site.be/a)']) expect(safeLink(url)).toBe(false);
    expect(safeLink('https://beta.twangske.be/')).toBe(true);
  });
  it('maakt van nieuwe visuele opmaak de bestaande whitelist', () => {
    const doc = { type: 'doc', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Hallo', marks: [{ type: 'bold' }] }] }, { type: 'blockquote', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Citaat' }] }] }] };
    expect(toText(doc)).toBe('**Hallo**\n> Citaat');
  });
  it('stuurt een onveilige link nooit als klikbare opmaak door', () => {
    expect(toText({ type: 'doc', content: [{ type: 'paragraph', content: [{ type: 'text', text: 'klik', marks: [{ type: 'link', attrs: { href: 'javascript:alert(1)' } }] }] }] })).toBe('klik');
  });
});
