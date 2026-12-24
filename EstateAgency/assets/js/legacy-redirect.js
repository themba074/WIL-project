// Keep existing links working once their legacy listing has been imported.
const legacyMatch = /property(10|[1-9])\.html$/.exec(location.pathname);
if (legacyMatch) {
  fetch('forms/legacy-listings.php')
    .then(response => response.ok ? response.json() : {})
    .then(mapping => {
      const id = Number(mapping[legacyMatch[1]]);
      if (Number.isSafeInteger(id) && id > 0) {
        location.replace('property.php?id=' + id);
      } else {
        document.getElementById('legacy-status').textContent = 'This listing is currently unavailable.';
      }
    })
    .catch(() => { document.getElementById('legacy-status').textContent = 'This listing is temporarily unavailable.'; });
}
