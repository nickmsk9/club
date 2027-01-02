jQuery(function ($) {
    $(document).delegate('div.news-head', 'click', function () {
        $(this).toggleClass('unfolded').next('div.news-body').stop(true, true).slideToggle('fast');
    });
});

function karma(id, type, act) {
    jQuery.post('karma.php', {id, act, type}, response => jQuery('#karma' + id).html(response));
}

function ajaxpreview(objname) {
     var ajax = new tbdev_ajax();
     ajax.onShow ('');
     var varsString = "";
     ajax.requestFile = "preview.php?ajax";
     var txt = encodeUtf8Base64(document.getElementById(objname).value);
     ajax.setVar("msg", txt);
     ajax.method = 'POST';
     ajax.element = 'preview';
     ajax.sendAJAX(varsString);

}

function enBASE64(input) {
    return encodeUtf8Base64(input);
}

function encodeUtf8Base64(input) {
    const bytes = new TextEncoder().encode(input.replace(/\r\n/g, '\n'));
    let binary = '';
    for (let i = 0; i < bytes.length; i += 8192) {
        binary += String.fromCharCode(...bytes.subarray(i, i + 8192));
    }
    return btoa(binary);
}

function tooltip() {
    const tip = document.createElement('div');
    tip.id = 'tooltip';
    tip.style.pointerEvents = 'none';
    let owner, title, frame, x, y;

    function move(event) {
        x = event.pageX + 16;
        y = event.pageY - 6;
        if (!frame) frame = requestAnimationFrame(() => {
            frame = 0;
            tip.style.left = x + 'px';
            tip.style.top = y + 'px';
        });
    }

    function hide() {
        if (!owner) return;
        if (title) owner.title = title;
        owner = null;
        tip.remove();
        document.removeEventListener('mousemove', move);
    }

    document.addEventListener('mouseover', event => {
        const target = event.target.closest('[title],[alt]');
        if (!target || target === owner) return;
        hide();
        title = target.title;
        tip.textContent = title || target.alt || '';
        if (!tip.textContent) return;
        owner = target;
        if (title) target.title = '';
        move(event);
        document.body.appendChild(tip);
        tip.style.display = 'block';
        document.addEventListener('mousemove', move);
    });
    document.addEventListener('mouseout', event => {
        if (owner && !owner.contains(event.relatedTarget)) hide();
    });
}

jQuery(function () {
    tooltip();
    const bar = jQuery('#uberbar');
    if (bar.length) {
        let faded = false;
        const fade = opacity => bar.stop(true).fadeTo(200, opacity);
        bar.hover(() => fade(1), () => fade(faded ? 0.3 : 1));
        window.addEventListener('scroll', () => {
            if (faded === (window.scrollY > 30)) return;
            faded = !faded;
            fade(faded ? 0.3 : 1);
        }, {passive: true});
    }
    const box = jQuery('#message_box');
    if (box.length && getCookie('show_message') !== 'no') {
        box.css({position: 'fixed', top: 'calc(100% - 53px)'}).show();
        jQuery('#close_message').click(() => {
            box.fadeOut('fast');
            setCookie('show_message', 'no', 1);
        });
    }
});

function setCookie(name, value, hours) {
    document.cookie = name + '=' + escape(value) + (hours == null ? '' : ';max-age=' + hours * 3600);
}

function getCookie(name) {
    const pair = document.cookie.split('; ').find(item => item.startsWith(name + '='));
    return pair ? unescape(pair.slice(name.length + 1)) : '';
}
