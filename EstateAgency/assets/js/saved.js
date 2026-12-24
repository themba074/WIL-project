const guestKey = 'realhome.guestListings';
function readList(key) {
  const rows = JSON.parse(localStorage.getItem(key) || '[]');
  return Array.isArray(rows) ? rows : [];
}
async function accountList() {
  const response = await fetch('forms/favorites.php');
  if (response.status === 401) return null;
  if (!response.ok) throw Error('Unable to load favorites.');
  return response.json();
}
async function updateFavorite(action, id) {
  const csrf = await fetch('forms/csrf-token.php');
  if (!csrf.ok) throw Error('Unable to prepare request.');
  const {token} = await csrf.json();
  const response = await fetch('forms/favorites.php', {method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-Token':token},
    body:JSON.stringify({action,id})});
  if (response.status === 404 && action === 'add') return false;
  if (!response.ok) throw Error('Unable to update favorites.');
  return true;
}
async function saveListing(button, item) {
  button.disabled = true;
  try {
    if (await accountList() === null) {
      const rows = readList(guestKey).filter(row => Number(row.id) !== Number(item.id));
      localStorage.setItem(guestKey, JSON.stringify([...rows,item]));
    } else {
      if (!await updateFavorite('add',item.id)) throw Error('Listing unavailable.');
    }
    button.textContent = 'Saved';
  } catch {
    button.textContent = 'Save failed. Retry';
    button.disabled = false;
  }
}
function legacyPage(item) {
  try {
    const url = new URL(item.link, location.href);
    const name = url.pathname.split('/').pop();
    return url.origin === location.origin && /^property(?:10|[1-9])\.html$/.test(name) ? name : null;
  } catch { return null; }
}
async function renderFavorites() {
  const message = document.querySelector('#favorites-message');
  const list = document.querySelector('#favorites-list');
  try {
    let account = await accountList();
    const guests = readList(guestKey);
    if (account) {
      const response = await fetch('forms/legacy-listings.php');
      if (!response.ok) throw Error('Unable to load legacy listing mappings.');
      const mapping = await response.json();
      const legacy = readList('favorites');
      const converted = new Set();
      for (const item of legacy) {
        const page = legacyPage(item);
        const number = page && /^property(\d+)\.html$/.exec(page)?.[1];
        const id = number && mapping[number];
        if (id && await updateFavorite('add', id)) converted.add(page);
      }
      if (converted.size) {
        localStorage.setItem('favorites', JSON.stringify(legacy.filter(item => !converted.has(legacyPage(item)))));
        account = await accountList();
      }
    }
    for (const item of readList('favorites')) {
      try {
        const url = new URL(item.link, location.href);
        const id = Number(url.searchParams.get('id'));
        if (url.origin === location.origin && url.pathname.endsWith('/property.php') && Number.isSafeInteger(id) && id > 0 && !guests.some(row => Number(row.id) === id)) guests.push({...item, id});
      } catch {}
    }
    if (account && guests.length) {
      const unavailable = [];
      for (const row of guests) {
        if (!await updateFavorite('add',row.id)) unavailable.push(Number(row.id));
      }
      account = await accountList();
      if (!account) throw Error();
      localStorage.setItem(guestKey,JSON.stringify(guests.filter(row => unavailable.includes(Number(row.id)))));
      localStorage.setItem('favorites', JSON.stringify(readList('favorites').filter(item => legacyPage(item))));
      if (unavailable.length) message.textContent = 'Some saved listings are no longer available.';
    }
    const items = [...(account || guests), ...readList('favorites').filter(legacyPage)];
    list.replaceChildren();
    if (!message.textContent.includes('no longer available')) message.textContent = items.length ? '' : 'You have no saved listings yet.';
    for (const item of items) {
      const legacy = legacyPage(item);
      const card = document.createElement('article');
      card.className = 'col-md-6 mb-4';
      const link = document.createElement('a');
      link.href = legacy || 'property.php?id=' + Number(item.id);
      link.textContent = item.title;
      const info = document.createElement('p');
      info.textContent = [item.location, legacy ? item.price : '$' + Number(item.price).toLocaleString()].filter(Boolean).join(' · ');
      const imageId = Number(item.image_id);
      if (imageId > 0) {
        const img = document.createElement('img');
        img.src = 'property-image.php?id=' + imageId;
        img.alt = ''; img.className = 'img-fluid'; card.append(img);
      }
      const remove = document.createElement('button');
      remove.className = 'btn btn-outline-danger';
      remove.textContent = 'Remove';
      remove.onclick = async () => {
        remove.disabled = true;
        try {
          if (legacy) localStorage.setItem('favorites',JSON.stringify(readList('favorites').filter(row => legacyPage(row) !== legacy)));
          else if (account) await updateFavorite('remove',item.id);
          else {
            localStorage.setItem(guestKey,JSON.stringify(readList(guestKey).filter(row => Number(row.id) !== Number(item.id))));
            localStorage.setItem('favorites',JSON.stringify(readList('favorites').filter(row => {
              try {
                const url = new URL(row.link, location.href);
                return !(url.origin === location.origin && url.pathname.endsWith('/property.php') && Number(url.searchParams.get('id')) === Number(item.id));
              } catch { return true; }
            })));
          }
          await renderFavorites();
        } catch { message.textContent = 'Removal failed. Please retry.'; remove.disabled = false; }
      };
      card.append(link,info,remove); list.append(card);
    }
  } catch { message.textContent = 'Favorites could not be loaded. Reload to retry.'; }
}
if (document.querySelector('#favorites-list')) renderFavorites();
