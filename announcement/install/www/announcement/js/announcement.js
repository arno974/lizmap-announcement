(function () {
    // Anonymous closes are kept in the browser: one key per target and scope,
    // holding the id of the last closed message
    const STORAGE_PREFIX = 'lizmap-announcement:closed:';

    // Values given by the listener, in the #lizmap-vars JSON script,
    // or as a global variable when the response has no addJsVariables()
    function getConfig() {
        const vars = document.getElementById('lizmap-vars');
        return (vars && JSON.parse(vars.textContent).announcementConfig) || window.announcementConfig;
    }

    function closeKey(message) {
        if (message.target !== 'repository') {
            return STORAGE_PREFIX + message.target;
        }
        let key = STORAGE_PREFIX + 'repository:' + message.repository;
        if (message.project) {
            key += ':' + message.project;
        }
        return key;
    }

    // The storage may be unavailable (blocked or strict private browsing):
    // the message is then displayed, and its close is not remembered
    function readClosedId(key) {
        try {
            return Number(localStorage.getItem(key)) || 0;
        } catch (e) {
            return 0;
        }
    }

    function writeClosedId(key, id) {
        try {
            localStorage.setItem(key, String(id));
        } catch (e) {
            // Not remembered
        }
    }

    // Ids are never reused: a newer message has a greater id. A permanent message
    // is displayed at each page load, even when closed
    function isClosedLocally(message) {
        return !Number(message.permanent) && Number(message.id) <= readClosedId(closeKey(message));
    }

    // For a connected user, the server already left out the closed messages
    function notClosed(config, messages) {
        return config.isConnected ? messages : messages.filter(m => !isClosedLocally(m));
    }

    // In the database for a connected user, in the browser otherwise
    function recordClose(config, messages) {
        messages.forEach(m => {
            if (!config.isConnected) {
                writeClosedId(closeKey(m), m.id);
                return;
            }
            const params = {target: m.target};
            if (m.target === 'repository') {
                // The repository message is recorded with an empty project
                params.repository = m.repository;
                params.project = m.project || '';
            }
            // Posted: the server refuses a close sent by GET, against CSRF
            $.post(config.urlSetCloseInfo, params);
        });
    }

    /**
     * Display the messages, already ordered: the alerts in one block,
     * the modals in one modal. placeAlert(alertElement) inserts the alert in the page.
     */
    function showMessages(config, messages, placeAlert) {
        const alerts = messages.filter(m => m.display_type !== 'modal');
        const modals = messages.filter(m => m.display_type === 'modal');
        const contentOf = list => list.map(m => m.content).join('<hr>');

        if (alerts.length) {
            const alert = $(`<div id="lizmap-announcement-alert" class="alert" role="alert">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                <div class="lizmap-announcement-content"></div>
                            </div>`);
            alert.find('.lizmap-announcement-content').html(contentOf(alerts));
            alert.on('closed', () => recordClose(config, alerts));
            placeAlert(alert);
        }

        if (modals.length) {
            const modal = $(`<div id="lizmap-announcement-modal" class="modal hide fade">
                                <div class="modal-header">
                                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                                    <h3></h3>
                                </div>
                                <div class="modal-body"></div>
                            </div>`);
            modal.find('h3').text(config.modalHeader);
            modal.find('.modal-body').html(contentOf(modals));
            // Bootstrap 2 event, 'hide.bs.modal' only exists since Bootstrap 3
            modal.on('hidden', () => recordClose(config, modals));
            $('body').append(modal);
            modal.modal('show');
        }
    }

    // Map: all the maps, then the repository, then the project
    function showMapMessages(config) {
        lizMap.events.on({
            'uicreated': function () {
                const params = {
                    repository: lizUrls.params.repository,
                    project: lizUrls.params.project,
                };
                $.get(config.urlGetLastInfo, params, function (data) {
                    const messages = ['all', 'repo', 'project']
                        .filter(scope => scope in data)
                        .map(scope => data[scope]);
                    showMessages(config, notClosed(config, messages), alert => $('#map-content').append(alert));
                }, 'json');
            }
        });
    }

    // Landing page: in the page flow, above the landing page content of the Lizmap configuration
    function showLandingMessages(config) {
        $(function () {
            $.get(config.urlGetLandingInfo, function (data) {
                const messages = 'landing' in data ? [data.landing] : [];
                showMessages(config, notClosed(config, messages), alert => {
                    alert.addClass('lizmap-announcement-landing');
                    // A theme may have no search field: then at the top of the content
                    const search = $('#search');
                    if (search.length) {
                        search.after(alert);
                    } else {
                        $('#content').prepend(alert);
                    }
                });
            }, 'json');
        });
    }

    const config = getConfig();
    if (config && config.page === 'map') {
        showMapMessages(config);
    } else if (config && config.page === 'landing') {
        showLandingMessages(config);
    }
})();
