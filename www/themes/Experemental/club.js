(() => {
    const accountMenu = document.querySelector('.mast .account');
    document.addEventListener('click', event => {
        if (!accountMenu.contains(event.target)) accountMenu.open = false;
        const tools = document.querySelector('.format-tools[open]');
        if (tools && !tools.contains(event.target)) tools.open = false;
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const tools = document.querySelector('.format-tools[open]');
        if (tools) {
            tools.open = false;
            tools.querySelector('summary').focus();
        }
        if (accountMenu.open) {
            accountMenu.open = false;
            accountMenu.querySelector('summary').focus();
        }
    });

    // Preserve the block switch and existing chat handlers when improving their controls.
    for (const toggle of document.querySelectorAll('.block-heading [onclick]')) {
        toggle.tabIndex = 0;
        toggle.setAttribute('role', 'button');
        toggle.setAttribute('aria-label', 'Свернуть или развернуть раздел');
        toggle.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                toggle.click();
            }
        });
    }

    const admin = document.querySelector('.club-block a[href="admincp.php"]')?.closest('.club-block');
    if (admin) {
        const panel = document.createElement('details');
        panel.className = 'admin-tools';
        panel.innerHTML = '<summary>Администрация</summary>';
        admin.replaceWith(panel);
        panel.append(admin);
    }

    const composer = document.querySelector('#shbox #text');
    if (composer && document.querySelector('#shbox .toolbar')) {
        composer.placeholder = 'Написать в чат…';
        composer.setAttribute('aria-label', 'Сообщение в чат');
        const actions = document.querySelector('#shbox .toolbar');
        for (const image of actions.querySelectorAll('img.button')) {
            const button = document.createElement('button');
            button.type = 'button';
            button.title = image.alt;
            button.setAttribute('aria-label', image.alt);
            button.textContent = {btnBold:'B', btnItalic:'I', btnUnderline:'U', btnLink:'Ссылка', btnPicture:'Фото'}[image.name] || image.alt;
            button.addEventListener('click', () => {
                image.click();
                composer.focus();
            });
            image.replaceWith(button);
        }
        const inputRow = composer.parentElement;
        const toolbar = document.createElement('details');
        toolbar.className = 'format-tools';
        toolbar.innerHTML = '<summary aria-label="Форматирование и смайлы">Aa</summary>';
        toolbar.append(actions);
        for (const smile of inputRow.querySelectorAll('input[onclick*="Smiles"], input[onclick*="winop"]')) {
            if (smile.value === 'Смайлы2') smile.value = 'Ещё смайлы';
            actions.append(smile);
        }
        inputRow.insertBefore(toolbar, composer);
        const archive = inputRow.querySelector('input[onclick*="shoutbox_history"]');
        if (archive) {
            const link = document.createElement('a');
            link.href = '/shoutbox_history.php';
            link.textContent = 'Архив';
            link.className = 'archive';
            composer.closest('.club-block')?.querySelector('.block-heading').append(link);
            archive.remove();
        }
    }

    for (const tab of document.querySelectorAll('#tabs .tab')) {
        tab.setAttribute('role', 'button');
        tab.tabIndex = 0;
        tab.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                tab.click();
            }
        });
    }

    const searchField = document.querySelector('#suggestinput');
    if (searchField?.form) {
        searchField.placeholder = 'Название релиза';
        searchField.setAttribute('aria-label', searchField.placeholder);
        const searchForm = searchField.form;
        const year = searchForm.querySelector('[name="year"] option');
        if (year) year.textContent = 'Любой год';
        for (const input of searchForm.querySelectorAll('.bottom input')) {
            input.setAttribute('aria-label', input.nextElementSibling.textContent);
        }
    }

    const forumIndex = document.querySelector('.sheet:has(a[href^="/forum/view/forid/"]) > h1');
    if (forumIndex && forumIndex.textContent.trim().endsWith(' - Форум')) forumIndex.textContent = 'Форум';
})();
