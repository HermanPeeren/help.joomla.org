const field = id => document.getElementById(id);
const links = [...document.querySelectorAll('nav a')];
const update = () => links.forEach(link => {
    link.href = 'proxy?keyref=Help' + field('version').value + ':' + encodeURIComponent(link.dataset.key) + '&lang=' + encodeURIComponent(field('lang').value);
    link.hidden = ('joomla3' in link.dataset) !== (field('version').value === '310') || !link.textContent.toLowerCase().includes(field('search').value.toLowerCase());
    link.style.display = link.hidden ? 'none' : '';
});

field('browser').textContent = navigator.languages.join(', ');
document.querySelector('form').addEventListener('input', update);
document.querySelector('form').addEventListener('submit', event => event.preventDefault());
update();
