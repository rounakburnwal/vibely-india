(function () {
    function closestElement(node, selector) {
        var element = node && node.nodeType === Node.ELEMENT_NODE ? node : node && node.parentElement;
        return element ? element.closest(selector) : null;
    }

    function markAvatarFailed(image) {
        var wrapper = image.closest('.admin-avatar-wrap');
        if (wrapper) {
            wrapper.classList.add('avatar-failed');
        }
    }

    document.querySelectorAll('[data-admin-avatar-image]').forEach(function (image) {
        image.addEventListener('error', function () {
            markAvatarFailed(image);
        });

        if (image.complete && image.naturalWidth === 0) {
            markAvatarFailed(image);
        }
    });

    function openUserModal(id) {
        var modal = document.getElementById(id);
        if (!modal) {
            return;
        }

        if (typeof modal.showModal === 'function') {
            modal.showModal();
            return;
        }

        modal.setAttribute('open', 'open');
    }

    function closeUserModal(modal) {
        if (!modal) {
            return;
        }

        if (typeof modal.close === 'function') {
            modal.close();
            return;
        }

        modal.removeAttribute('open');
    }

    document.addEventListener('click', function (event) {
        var openButton = event.target.closest('[data-open-user-modal]');
        if (openButton) {
            openUserModal(openButton.getAttribute('data-open-user-modal'));
            return;
        }

        var closeButton = event.target.closest('[data-close-user-modal]');
        if (closeButton) {
            closeUserModal(closeButton.closest('dialog'));
            return;
        }

        if (event.target && event.target.tagName === 'DIALOG' && event.target.classList.contains('admin-user-modal')) {
            closeUserModal(event.target);
        }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.confirmHandled === '1') {
            return;
        }

        var message = form.getAttribute('data-confirm');
        if (!message) {
            return;
        }

        event.preventDefault();
        if (!window.confirm(message)) {
            return;
        }

        if (form.getAttribute('data-confirm-reason') === '1') {
            var placeholder = form.getAttribute('data-confirm-placeholder') || 'Reason';
            var reason = window.prompt(placeholder);
            if (reason === null || reason.trim() === '') {
                return;
            }

            var reasonInput = document.createElement('input');
            reasonInput.type = 'hidden';
            reasonInput.name = 'note';
            reasonInput.value = reason.trim();
            form.appendChild(reasonInput);
        }

        form.dataset.confirmHandled = '1';
        form.submit();
    });

    document.addEventListener('copy', function (event) {
        var selection = window.getSelection();
        if (!selection || selection.toString().trim() === '') {
            return;
        }

        var copyElement = closestElement(selection.anchorNode, '.admin-copy-full');
        if (!copyElement || !copyElement.dataset.copyValue) {
            return;
        }

        event.clipboardData.setData('text/plain', copyElement.dataset.copyValue);
        event.preventDefault();
    });
}());
