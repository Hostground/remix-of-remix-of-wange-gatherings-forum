// The server's whitelist remains the only HTML renderer.
export function safeLink(url) {
  if (!/^https?:\/\/[^\s)<>]+$/i.test(url)) return false;
  try { return ['http:', 'https:'].includes(new URL(url).protocol); } catch { return false; }
}
export function videoUrl(value) {
  try {
    const u = new URL(value);
    if (u.protocol !== 'https:' || u.username || u.password || u.port) return null;
    let id;
    if (['youtube.com', 'www.youtube.com', 'm.youtube.com'].includes(u.hostname)) {
      id = u.pathname === '/watch' ? u.searchParams.get('v') : u.pathname.match(/^\/(?:embed|shorts)\/([\w-]+)$/)?.[1];
    } else if (u.hostname === 'youtu.be') id = u.pathname.slice(1);
    if (id && /^[\w-]{11}$/.test(id)) return `https://www.youtube.com/watch?v=${id}`;
    if (['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'].includes(u.hostname)) {
      id = u.pathname.match(/^\/(?:video\/)?([0-9]{1,12})$/)?.[1];
      if (id) return `https://vimeo.com/${id}`;
    }
  } catch {}
  return null;
}
export function inlineNodes(text, marks = []) {
  const nodes = [];
  const re = /`([^`\n]+)`|\[([^\]\n]{1,200})\]\((https?:\/\/[^\s)<>]+)\)|\*\*\*([^*\n]+)\*\*\*|\*\*([^\n]+?)\*\*|(?<!\*)\*([^*\n]+)\*(?!\*)|~~([^\n]+?)~~/g;
  let end = 0;
  for (const m of text.matchAll(re)) {
    if (m.index > end) nodes.push({ type: 'text', text: text.slice(end, m.index), marks });
    if (m[1]) nodes.push({ type: 'text', text: m[1], marks: [{ type: 'code' }] });
    else if (m[2] && safeLink(m[3])) nodes.push({ type: 'text', text: m[2], marks: [...marks, { type: 'link', attrs: { href: m[3] } }] });
    else if (m[4]) nodes.push(...inlineNodes(m[4], [...marks, { type: 'bold' }, { type: 'italic' }]));
    else if (m[5]) nodes.push(...inlineNodes(m[5], [...marks, { type: 'bold' }]));
    else if (m[6]) nodes.push(...inlineNodes(m[6], [...marks, { type: 'italic' }]));
    else if (m[7]) nodes.push(...inlineNodes(m[7], [...marks, { type: 'strike' }]));
    else nodes.push({ type: 'text', text: m[0], marks });
    end = m.index + m[0].length;
  }
  if (end < text.length) nodes.push({ type: 'text', text: text.slice(end), marks });
  return nodes;
}
export function fromText(text) {
  const content = [], lines = text.replaceAll('\r', '').split('\n');
  for (let i = 0; i < lines.length; i++) {
    const line = lines[i];
    if (/^`{3,}$/.test(line)) {
      const end = lines.indexOf(line, i + 1);
      if (end !== -1) {
        const code = lines.slice(i + 1, end).join('\n');
        content.push({ type: 'codeBlock', content: code ? [{ type: 'text', text: code }] : [] }); i = end; continue;
      }
    }
    const video = line.match(/^\[video\]\(([^\s]+)\)$/), url = video && videoUrl(video[1]);
    if (url) { content.push({ type: 'forumVideo', attrs: { url } }); continue; }
    const heading = line.match(/^(#{2,3}) (.*)$/);
    if (heading) { content.push({ type: 'heading', attrs: { level: heading[1].length }, content: inlineNodes(heading[2]) }); continue; }
    const ordered = line.match(/^([0-9]{1,6})\. (.*)$/);
    const type = line.startsWith('> ') ? 'blockquote' : line.startsWith('- ') ? 'bulletList' : ordered ? 'orderedList' : 'paragraph';
    const paragraph = { type: 'paragraph', content: inlineNodes(type === 'paragraph' ? line : ordered ? ordered[2] : line.slice(2)) };
    if (type === 'paragraph') content.push(paragraph);
    else {
      const child = type === 'blockquote' ? paragraph : { type: 'listItem', content: [paragraph] };
      const previous = content[content.length - 1];
      if (previous?.type === type) previous.content.push(child);
      else content.push({ type, ...(ordered ? { attrs: { start: Number(ordered[1]) } } : {}), content: [child] });
    }
  }
  return { type: 'doc', content };
}
function inlineText(node) {
  if (node.type === 'hardBreak') return '\n';
  if (node.type !== 'text') return (node.content || []).map(inlineText).join('');
  let text = node.text || '';
  const marks = node.marks || [];
  if (marks.some(m => m.type === 'code')) return `\`${text}\``;
  if (marks.some(m => m.type === 'italic')) text = `*${text}*`;
  if (marks.some(m => m.type === 'bold')) text = `**${text}**`;
  if (marks.some(m => m.type === 'strike')) text = `~~${text}~~`;
  const link = marks.find(m => m.type === 'link');
  if (link && safeLink(link.attrs?.href || '') && (node.text || '').length <= 200 && !/[\]\n]/.test(node.text)) text = `[${node.text}](${link.attrs.href})`;
  return text;
}
export function toText(doc) {
  function lines(node) {
    if (node.type === 'paragraph') return inlineText(node);
    if (node.type === 'heading') return '#'.repeat(node.attrs?.level === 3 ? 3 : 2) + ' ' + inlineText(node);
    if (node.type === 'forumVideo') { const url = videoUrl(node.attrs?.url); return url ? `[video](${url})` : ''; }
    if (node.type === 'codeBlock') {
      const text = (node.content || []).map(n => n.text || '').join('');
      const fence = '`'.repeat(Math.max(3, ...text.split('\n').map(l => /^`+$/.test(l) ? l.length + 1 : 0)));
      return fence + '\n' + text + '\n' + fence;
    }
    const children = (node.content || []).map(lines);
    if (node.type === 'blockquote') return children.join('\n').split('\n').map(l => '> ' + l).join('\n');
    if (node.type === 'bulletList') return children.map(l => '- ' + l.replaceAll('\n', '\n- ')).join('\n');
    if (node.type === 'orderedList') return children.map((l, i) => `${(node.attrs?.start || 1) + i}. ` + l.replaceAll('\n', ' ')).join('\n');
    return children.join('\n');
  }
  return lines(doc);
}
