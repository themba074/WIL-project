(() => {
  const message = document.getElementById('public-agents-message');
  const list = document.getElementById('public-agents-list');
  if (!message || !list) return;

  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), 8000);
  fetch('forms/public-agents.php', { signal: controller.signal })
    .then(response => {
      if (!response.ok) throw new Error('Directory unavailable');
      return response.json();
    })
    .then(agents => {
      if (!Array.isArray(agents)) throw new Error('Invalid directory response');
      list.replaceChildren();
      message.textContent = agents.length ? '' : 'No agent profiles have been published yet.';
      agents.forEach(agent => {
        const column = document.createElement('div');
        column.className = 'col-lg-4 col-md-6';
        const card = document.createElement('article');
        card.className = 'agent-profile h-100';
        const name = document.createElement('h3');
        name.textContent = agent.display_name;
        const biography = document.createElement('p');
        biography.textContent = agent.biography;
        card.append(name, biography);
        column.appendChild(card);
        list.appendChild(column);
      });
    })
    .catch(() => {
      message.textContent = 'Agent profiles are temporarily unavailable. Please try again later.';
    })
    .finally(() => clearTimeout(timeout));
})();
