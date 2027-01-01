/**
 * user.js — profile tab loading and zebra striping
 */
(function($) {
    $(function() {
        var $body    = $('#user_tab_body'),
            $loading = $('#loading'),
            user     = $body.data('user') || $body.attr('data-user') || '';

        var $info = $body.contents(),
            pendingRequest;

        // Loading indicator HTML
        var loadingHtml = '<img src="pic/upload.gif" alt="Загрузка...">';

        // Apply zebra striping to table rows inside #user_tab_body
        function applyZebra() {
            $body.find('tr').css('backgroundColor', '');
            $body.find('tr:even').css('backgroundColor', '#EEEEEE');
        }

        // Load a given tab by its act code
        function loadTab(act) {
            // Highlight active tab
            $('.tab').removeClass('active');
            $('.tab#' + act).addClass('active');

            if (!user) {
                $body.html('<p>Ошибка: не передан ID пользователя.</p>');
                return;
            }

            if (pendingRequest) {
                pendingRequest.abort();
            }
            $info.detach();
            if (act === 'info') {
                $body.empty().append($info);
                applyZebra();
                return;
            }

            // Show loading spinner
            $loading.html(loadingHtml);

            // AJAX fetch
            pendingRequest = $.ajax({
                url: 'user.php',
                type: 'POST',
                dataType: 'html',
                data: { user: user, act: act },
                cache: false,
                success: function(response) {
                    $body.html(response);
                    applyZebra();
                },
                error: function(xhr, status, error) {
                    var msg = 'Ошибка при загрузке данных.';

                    if (xhr && xhr.responseText) {
                        $body.html(xhr.responseText);
                    } else {
                        if (error) {
                            msg += ' ' + error;
                        }
                        $body.html('<p>' + msg + '</p>');
                    }
                },
                complete: function() {
                    pendingRequest = null;
                    $loading.empty();
                }
            });
        }

        $('#profile-statistics').click(function(e) {
            e.preventDefault();
            var $output = $('#actions');
            $output.html(loadingHtml);
            $.ajax({
                url: 'user.php',
                type: 'POST',
                data: { user: user, act: 'statistics' },
                success: function(response) {
                    $output.html(response);
                },
                error: function() {
                    $output.text('Не удалось загрузить статистику.');
                }
            });
        });

        // Bind click on tabs (jQuery 1.4.2 compatible)
        $('.tab').live('click', function(e) {
            e.preventDefault();
            var act = this.id;
            if (!$(this).hasClass('active')) {
                loadTab(act);
            }
        });

        applyZebra();
    });
})(jQuery);
