// The server's existing whitelist remains the only HTML renderer.
export function safeLink(url) {
  if (!/^https?:\/\/[^\s)<>]+$/i.test(url)) return false;
  try { return ['http:', 'https:'].includes(new URL(url).protocol); } catch { return false; }
}
export function inlineNodes(text, marks = []) {
  const nodes = [];
  const re = /\[([^\]\n]{1,200})\]\((https?:\/\/[^\s)<>]+)\)|\*\*\*([^*\n]+)\*\*\*|\*\*([^\n]+?)\*\*|(?<!\*)\*([^*\n]+)\*(?!\*)/g;
  let end = 0;
  for (const m of text.matchAll(re)) {
    if (m.index > end) nodes.push({ type: 'text', text: text.slice(end, m.index), marks });
    if (m[1] && safeLink(m[2])) nodes.push({ type: 'text', text: m[1], marks: [...marks, { type: 'link', attrs: { href: m[2] } }] });
    else if (m[3]) nodes.push(...inlineNodes(m[3], [...marks, { type: 'bold' }, { type: 'italic' }]));
    else if (m[4]) nodes.push(...inlineNodes(m[4], [...marks, { type: 'bold' }]));
    else if (m[5]) nodes.push(...inlineNodes(m[5], [...marks, { type: 'italic' }]));
    else nodes.push({ type: 'text', text: m[0], marks });
    end = m.index + m[0].length;
  }
  if (end < text.length) nodes.push({ type: 'text', text: text.slice(end), marks });
  return nodes;
}
export function fromText(text) {
  const content = [];
  for (const line of text.replaceAll('\r', '').split('\n')) {
    const type = line.startsWith('> ') ? 'blockquote' : line.startsWith('- ') ? 'bulletList' : 'paragraph';
    const paragraph = { type: 'paragraph', content: inlineNodes(type === 'paragraph' ? line : line.slice(2)) };
    if (type === 'paragraph') content.push(paragraph);
    else {
      const child = type === 'bulletList' ? { type: 'listItem', content: [paragraph] } : paragraph;
      const previous = content[content.length - 1];
      if (previous?.type === type) previous.content.push(child);
      else content.push({ type, content: [child] });
    }
  }
  return { type: 'doc', content };
}
function inlineText(node) {
  if (node.type === 'hardBreak') return '\n';
  if (node.type !== 'text') return (node.content || []).map(inlineText).join('');
  let text = node.text || '';
  const marks = node.marks || [];
  if (marks.some(m => m.type === 'italic')) text = `*${text}*`;
  if (marks.some(m => m.type === 'bold')) text = `**${text}**`;
  const link = marks.find(m => m.type === 'link');
  // Link labels are plain in the server renderer, so do not wrap labels in Markdown.
  if (link && safeLink(link.attrs?.href || '') && (node.text || '').length <= 200 && !/[\]\n]/.test(node.text)) text = `[${node.text}](${link.attrs.href})`;
  return text;
}
export function toText(doc) {
  function lines(node) {
    if (node.type === 'paragraph') return inlineText(node);
    const children = (node.content || []).map(lines);
    if (node.type === 'blockquote') return children.join('\n').split('\n').map(l => '> ' + l).join('\n');
    if (node.type === 'bulletList') return children.map(l => '- ' + l.replaceAll('\n', '\n- ')).join('\n');
    return children.join('\n');
  }
  return lines(doc);
}
