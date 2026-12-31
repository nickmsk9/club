// Adapt the markup emitted by the tracker. Move existing controls so that
// inline handlers, jQuery state, field names and destination URLs survive.
(() => {
    const main = document.querySelector('#main');
    if (!main) return;

    function element(tag, className, text) {
        const node = document.createElement(tag);
        node.className = className;
        if (text) node.textContent = text;
        return node;
    }

    function catalogue() {
        const field = main.querySelector('#suggestinput');
        const form = field?.form;
        const table = form?.closest('table');
        if (!table) return;
        table.classList.add('catalogue');
        field.placeholder = 'Название релиза';
        field.setAttribute('aria-label', field.placeholder);
        const filters = {incldead: 'Активность', cat: 'Категория', year: 'Год выпуска'};
        for (const [name, title] of Object.entries(filters)) {
            form.elements.namedItem(name)?.setAttribute('aria-label', title);
        }
        const year = form.querySelector('[name="year"] option[value=""]');
        if (year) year.textContent = 'Любой год';
        for (const input of form.querySelectorAll('.bottom input')) {
            const label = input.parentElement.querySelector('.catlink')?.textContent;
            if (label) input.setAttribute('aria-label', label);
        }
        const savedMode = document.cookie.match(/(?:^|;\s*)browsemode=(full|thumbs|simple)/)?.[1];
        const mode = table.querySelector('.readtorrent') ? 'thumbs' :
            table.querySelector('#rows') ? 'full' : savedMode || 'simple';
        const modes = table.querySelector('.colhead h2');
        if (modes?.querySelector('a[href*="mode="]')) {
            const links = Array.from(modes.querySelectorAll('a'));
            const nav = element('nav', 'view-modes');
            nav.setAttribute('aria-label', 'Вид каталога');
            for (const link of links) {
                const value = new URL(link.href).searchParams.get('mode');
                if (value === mode) link.setAttribute('aria-current', 'true');
                nav.append(link);
            }
            modes.replaceChildren(element('span', '', 'Каталог'), nav);
            modes.className = 'catalogue-heading';
        }

        for (const row of table.rows) {
            if (row.querySelector('a.readtorrent')) {
                row.classList.add('cover-row');
                for (const link of row.querySelectorAll('a.readtorrent')) {
                    const image = link.querySelector('img');
                    const name = image?.getAttribute('onmouseover')?.match(/<pre>([^<]+)<\/pre>/i)?.[1];
                    link.append(element('span', 'cover-name', name || 'Открыть релиз'));
                }
            } else if (row.querySelector('img[src*="/pic/browse/"]')) {
                row.classList.add('sort-row');
                for (const icon of row.querySelectorAll('img[alt]')) {
                    const names = { 'Сид': 'Сиды', 'Лич': 'Личи', 'Раздает': 'Автор' };
                    icon.replaceWith(element('span', '', names[icon.alt] || icon.alt));
                }
            } else if (row.querySelector('td[rowspan="2"]') && row.querySelector('a[href*="details/"]')) {
                row.classList.add('release-title');
                row.nextElementSibling?.classList.add('release-meta');
            } else if (row.querySelector('td[colspan="15"]')) {
                row.classList.add('release-date');
            }
        }
        for (const cover of table.querySelectorAll('.release-title img, .cover-row img[onmouseover]')) {
            const fallback = () => {
                const link = cover.closest('a');
                if (!link) return;
                if (link.classList.contains('readtorrent')) {
                    link.classList.add('missing-cover');
                } else {
                    link.append(element('span', 'genre', cover.alt || 'Жанр'));
                }
                cover.hidden = true;
            };
            if (cover.complete && !cover.naturalWidth) fallback();
            else cover.addEventListener('error', fallback, {once: true});
        }
    }

    function release() {
        const download = main.querySelector('.donwloadtor a[href*="download.php"]');
        const sheet = download?.closest('.sheet');
        const heading = sheet?.querySelector(':scope > h2');
        if (!heading) return;
        const actions = element('div', 'release-actions');
        const title = element('h1', 'release-name', download.textContent.trim());
        const line = download.closest('p');
        download.classList.add('download-link');
        download.textContent = 'Скачать торрент';
        actions.append(download, ...heading.querySelectorAll('a'));
        if (line && !line.querySelector('a,button,input')) line.remove();
        heading.replaceWith(title, actions);
        sheet.classList.add('download-sheet');
        const description = main.querySelector('table.brd:has(#socializ)')?.closest('.sheet');
        const repeatedTitle = description?.querySelector(':scope > h2');
        if (repeatedTitle?.textContent.trim() === title.textContent) repeatedTitle.textContent = 'Описание';
        const share = description?.querySelector('#socializ');
        if (share?.querySelector('a')) {
            const menu = element('details', 'share-menu');
            share.replaceWith(menu);
            menu.append(element('summary', '', 'Поделиться релизом'), share);
        }
    }

    // Older profile links call helpers that are absent from some versions of user.js.
    // Bind only the controls from the profile header, never links in user content.
    function profileControls(profile) {
        const id = main.querySelector('#user_tab_body')?.dataset.user;
        const output = profile.querySelector('#actions');
        if (!id || !output) return;
        output.setAttribute('role', 'status');

        async function request(url, data) {
            if (output.hasAttribute('aria-busy')) return;
            output.setAttribute('aria-busy', 'true');
            output.textContent = 'Загрузка…';
            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: new URLSearchParams(data)
                });
                if (!response.ok) throw new Error();
                const html = await response.text();
                const result = new DOMParser().parseFromString(html, 'text/html');
                const stats = result.querySelector('table');
                if (data.act === 'statistics' && stats) {
                    const grid = element('dl', 'profile-stats');
                    for (const cell of stats.querySelectorAll('td')) {
                        const label = cell.querySelector('b')?.textContent || '';
                        grid.append(element('dt', '', label), element('dd', '', cell.textContent.slice(label.length)));
                    }
                    output.replaceChildren(grid);
                } else {
                    output.textContent = result.body.textContent.trim() || 'Нет данных';
                }
            } catch {
                output.textContent = 'Не удалось получить ответ сервера.';
            } finally {
                output.removeAttribute('aria-busy');
            }
        }

        for (const link of profile.querySelectorAll('#profile_right > .centered > p > a[onclick]')) {
            const handler = link.getAttribute('onclick');
            if (handler.includes('stat(') && typeof window.stat !== 'function') {
                link.onclick = () => {
                    request('/user.php', {act: 'statistics', user: id});
                    return false;
                };
            } else if (handler.includes('addtofriends(') && typeof window.addtofriends !== 'function') {
                const type = handler.includes("'delete'") ? 'delete' : 'add';
                link.onclick = () => {
                    const question = type === 'delete' ? 'Удалить пользователя из друзей?' : 'Отправить предложение дружбы?';
                    if (confirm(question)) request('/user.php', {act: 'addtofriends', type, user: id});
                    return false;
                };
            }
        }
        if (typeof window.present === 'function') return;
        for (const img of profile.querySelectorAll('#profile_left .inlay img[onclick*="present("]')) {
            if (!['10','25','50','100'].includes(img.alt)) continue;
            const button = element('button', 'give-bonus', img.alt);
            button.type = 'button';
            button.title = img.title;
            button.setAttribute('aria-label', img.title);
            button.onclick = () => {
                if (confirm('Подарить ' + img.alt + ' бонусов?')) {
                    request('/present.php', {to: id, amount: img.alt});
                }
            };
            img.replaceWith(button);
        }
    }

    function profile() {
        const profile = main.querySelector('#profile_container');
        if (!profile) return;
        profileControls(profile);
        const extra = profile.nextElementSibling;
        if (extra?.tagName === 'H2' && extra.nextElementSibling?.querySelector('#user_tab_body')) {
            extra.textContent = 'Активность в клубе';
        }
        for (const action of profile.querySelectorAll('#profile_right .centered a')) {
            const image = action.querySelector('img');
            if (image && !action.textContent.trim() && (image.title || image.alt)) {
                action.append(document.createTextNode(image.title || image.alt));
            }
        }
    }

    const page = document.body.dataset.page;
    if (page === 'browse') catalogue();
    if (page === 'details') release();
    if (page === 'userdetails') profile();

    // The tracker replaces the contents of these panels on every tab change.
    const tabs = main.querySelector('#tabs');
    const panel = tabs?.querySelector('#body, #user_tab_body');
    if (!panel) return;
    panel.setAttribute('aria-live', 'polite');
    function updatePanel() {
        const active = tabs.querySelector('.tab.active');
        panel.dataset.tab = active?.id || '';
        for (const tab of tabs.querySelectorAll('.tab')) {
            tab.setAttribute('aria-pressed', String(tab === active));
            tab.setAttribute('aria-controls', panel.id);
        }
        if (panel.dataset.tab === 'screens' && !panel.querySelector('a.screen, .tab_error') && !panel.innerText.trim()) {
            panel.append(element('p', 'tab_error', 'Скриншоты пока не добавлены.'));
        }
        for (const table of panel.querySelectorAll(':scope > table.tt, :scope > .frame > table, :scope > table')) {
            if (table.classList.contains('tab-data') || table.querySelector('table')) continue;
            const header = table.rows[0];
            if (!header || header.cells.length < 2 || header.querySelector('.rowhead')) continue;
            if (table.rows.length === 1 && (table.matches('.tt') || ['forum', 'topten'].includes(panel.dataset.tab))) {
                if (!table.nextElementSibling?.classList.contains('tab_error')) {
                    table.after(element('p', 'tab_error', 'Нет данных для отображения.'));
                }
                continue;
            }
            const labels = Array.from(header.cells, cell => {
                const icon = cell.querySelector('img');
                return cell.textContent.trim() || icon?.title || icon?.alt;
            });
            if (!labels.every(Boolean)) continue;
            const rows = Array.from(table.rows).slice(1);
            if (!rows.length || rows.some(row => row.cells.length !== labels.length)) continue;
            for (const row of rows) {
                Array.from(row.cells).forEach((cell, i) => cell.dataset.label = labels[i]);
            }
            header.classList.add('tab-header');
            table.classList.add('tab-data');
        }
    }
    updatePanel();
    const observer = new MutationObserver(updatePanel);
    observer.observe(panel, {childList: true});
    for (const tab of tabs.querySelectorAll('.tab')) {
        observer.observe(tab, {attributes: true, attributeFilter: ['class']});
    }
})();
