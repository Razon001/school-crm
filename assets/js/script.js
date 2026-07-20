/* EduCore SMS — shared front-end behaviour */

document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('appSidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });
    }

    // Auto-dismiss flash alerts after 6 seconds
    document.querySelectorAll('.alert').forEach(function (alertEl) {
        setTimeout(function () {
            if (window.bootstrap && bootstrap.Alert) {
                bootstrap.Alert.getOrCreateInstance(alertEl).close();
            }
        }, 6000);
    });
});

/**
 * Confirmation dialog used by delete forms across every module.
 * Usage: <form onsubmit="return confirmDelete(event, 'this student', 'It will also remove 3 linked record(s).')">
 */
function confirmDelete(evt, label, extra) {
    var message = 'Delete ' + label + '? This action cannot be undone.';
    if (extra) {
        message += '\n\n' + extra;
    }
    if (!window.confirm(message)) {
        evt.preventDefault();
        return false;
    }
    return true;
}
