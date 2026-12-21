document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-format]');
  if (button) {
    const textarea = button.closest('.editor')?.querySelector('textarea');
    if (!textarea) return;
    const start=textarea.selectionStart, end=textarea.selectionEnd, selected=textarea.value.slice(start,end);
    let text=selected;
    switch(button.dataset.format) {
      case 'bold': text=`**${selected || 'tekst'}**`; break;
      case 'italic': text=`*${selected || 'tekst'}*`; break;
      case 'list': text=(selected || 'item').split('\n').map(l=>'- '+l).join('\n'); break;
      case 'quote': text=(selected || 'citaat').split('\n').map(l=>'> '+l).join('\n'); break;
      case 'link': {
        const url=prompt('Link (https://...)','https://'); if(!url) return;
        try { const parsed=new URL(url); if(!['http:','https:'].includes(parsed.protocol)) return; } catch { return; }
        text=`[${selected || 'link'}](${url})`; break;
      }
    }
    textarea.setRangeText(text,start,end,'end'); textarea.focus();
  }
  const quote=event.target.closest('[data-quote]');
  if(quote) {
    const textarea=document.querySelector('.reply-form textarea'); if(!textarea) return;
    const text='> '+quote.dataset.author.replaceAll('\n',' ')+' schreef:\n'+quote.dataset.quote.split('\n').map(l=>'> '+l).join('\n')+'\n\n';
    const rich = textarea.closest('.editor')?.bvwEditor;
    if (rich) { rich.appendQuote(text); return; }
    textarea.value+=(textarea.value?'\n\n':'')+text;
    textarea.scrollIntoView({block:'center',behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'}); textarea.focus();
  }
  const photo=event.target.closest('.photo-link');
  if(photo) { const dialog=document.querySelector('#photo-dialog'); if(!dialog?.showModal) return; event.preventDefault(); dialog.querySelector('img').src=photo.href; dialog.showModal(); }
  if(event.target.closest('.dialog-close')) document.querySelector('#photo-dialog')?.close();
});
document.querySelector('#photo-dialog')?.addEventListener('click',function(event) { if(event.target===this) this.close(); });

// External video players load only after an explicit click.
document.addEventListener('click', event => {
  const button = event.target.closest('button[data-video-url]');
  if (!button) return;
  const url = button.dataset.videoUrl;
  let src;
  const youtube = /^https:\/\/www\.youtube\.com\/watch\?v=([A-Za-z0-9_-]{11})$/.exec(url);
  const vimeo = /^https:\/\/vimeo\.com\/([0-9]{1,12})$/.exec(url);
  if (youtube) src = 'https://www.youtube-nocookie.com/embed/' + youtube[1];
  else if (vimeo) src = 'https://player.vimeo.com/video/' + vimeo[1];
  else return;
  const frame = document.createElement('iframe');
  frame.src = src; frame.title = 'Ingesloten video'; frame.allowFullscreen = true;
  frame.referrerPolicy = 'no-referrer';
  frame.setAttribute('allow', 'fullscreen; picture-in-picture');
  button.replaceWith(frame);
});
