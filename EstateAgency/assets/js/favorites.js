function toggleFavorite(event, control) {
  event.preventDefault();
  const link = location.pathname.split('/').pop();
  const rows = JSON.parse(localStorage.getItem('favorites') || '[]');
  const rest = rows.filter(row => String(row.link).split('/').pop() !== link);
  const adding = rest.length === rows.length;
  if (adding) {
    const detail = label => Array.from(document.querySelectorAll('li strong'))
      .find(node => node.textContent.trim() === label)?.parentElement.textContent.replace(label,'').trim() || '';
    rest.push({link, title:document.querySelector('main h2')?.textContent || link,
      location:detail('Location:'), price:detail('Price:')});
  }
  localStorage.setItem('favorites', JSON.stringify(rest));
  control.querySelector('i').className = adding ? 'bi bi-heart-fill text-danger' : 'bi bi-heart text-secondary';
  control.setAttribute('aria-label', adding ? 'Remove favorite' : 'Save favorite');
}
