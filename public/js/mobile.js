const menu = document.querySelector('#navigation');
const toggle = document.querySelector('#theme-toggle');
const desktopTheme = document.querySelector('#desktop-theme');
const mobile = matchMedia('(max-width: 760px)');

function setTheme(dark) {
    document.body.classList.toggle('night', dark);
    desktopTheme.setAttribute('aria-checked', String(dark));
    desktopTheme.setAttribute('aria-label', dark ? toggle.dataset.light : toggle.dataset.dark);
    toggle.textContent = dark ? toggle.dataset.light : toggle.dataset.dark;
}

document.querySelector('#open-navigation').onclick = () => menu.showModal();
menu.querySelector('button').onclick = () => menu.close();
menu.addEventListener('click', event => {
    if (event.clientX < menu.getBoundingClientRect().left) menu.close();
});
mobile.addEventListener('change', () => menu.close());
desktopTheme.onclick = toggle.onclick = () => {
    const dark = !document.body.classList.contains('night');
    setTheme(dark);
    try { localStorage.setItem('rem-theme', dark ? 'dark' : 'light'); } catch {}
};
try { setTheme(localStorage.getItem('rem-theme') === 'dark'); } catch {}
