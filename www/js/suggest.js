jQuery(function ($) {
    const results = $('#suggest');
    let timer, request, revision = 0;
    $('#suggestinput').bind('input', function () {
        const query = this.value.trim();
        const current = ++revision;
        clearTimeout(timer);
        if (request) request.abort();
        results.empty();
        if (query.length < 3 && new TextEncoder().encode(query).length < 3) return;
        timer = setTimeout(() => {
            request = $.get('suggest.php', {q: encodeUtf8Base64(query)}, html => {
                if (revision === current) results.html(html);
            });
        }, 140);
    });
});
