/**
 * FileSetter: opens the file manager in a modal window and inserts a chosen file in to a form.
 * jQuery is not needed since version 1.2.0. Works with Bootstrap 4 and Bootstrap 5.
 */
(function () {

    if (window.uploaderFileSetterInitialized) {
        return;
    }
    window.uploaderFileSetterInitialized = true;

    function getById(id) {
        return id ? document.getElementById(id) : null;
    }

    /**
     * Simple modal window, if Bootstrap JavaScript is not loaded.
     */
    function toggleSimpleModal(modal, show) {
        if (!modal.uploaderSimpleModal) {
            modal.uploaderSimpleModal = true;
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    toggleSimpleModal(modal, false);
                }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modal.classList.contains('show')) {
                    toggleSimpleModal(modal, false);
                }
            });
        }

        if (show) {
            modal.style.display = 'block';
            modal.classList.add('show');
            modal.setAttribute('aria-modal', 'true');
            modal.removeAttribute('aria-hidden');
            document.body.classList.add('modal-open');
            if (!modal.uploaderBackdrop) {
                modal.uploaderBackdrop = document.createElement('div');
                modal.uploaderBackdrop.className = 'modal-backdrop show';
                document.body.appendChild(modal.uploaderBackdrop);
            }
        } else {
            modal.style.display = 'none';
            modal.classList.remove('show');
            modal.removeAttribute('aria-modal');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
            if (modal.uploaderBackdrop) {
                modal.uploaderBackdrop.remove();
                modal.uploaderBackdrop = null;
            }
        }
    }

    /**
     * @param {HTMLElement} modal
     * @param {string} action "show" or "hide"
     */
    function toggleModal(modal, action) {
        let jQuery = window.jQuery;
        // Bootstrap 4 (and Bootstrap 5, if jQuery is on a page)
        if (jQuery && jQuery.fn && typeof jQuery.fn.modal === 'function') {
            jQuery(modal).modal(action);
            return;
        }
        // Bootstrap 5 without jQuery
        let bootstrap = window.bootstrap;
        if (bootstrap && bootstrap.Modal && typeof bootstrap.Modal.getInstance === 'function') {
            (bootstrap.Modal.getInstance(modal) || new bootstrap.Modal(modal))[action]();
            return;
        }
        toggleSimpleModal(modal, action === 'show');
    }

    /**
     * Event "beforeInsert" of the main input. See "callbackBeforeInsert" option of FileSetter.
     */
    function triggerBeforeInsert(mainInput, fileId) {
        if (window.jQuery) {
            window.jQuery(mainInput).trigger('beforeInsert', fileId);
            return;
        }
        mainInput.dispatchEvent(new CustomEvent('beforeInsert', {detail: fileId}));
    }

    function loadPreview(container, fileId) {
        let url = window.route_file_preview;
        let body = new URLSearchParams();
        body.append('id', fileId);
        body.append('location', 'existing');
        body.append('_token', window.csrf_token);

        fetch(url, {
            method: 'POST',
            body: body,
            headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html, */*; q=0.01'},
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function (response) {
            if (!response.ok) {
                throw new Error(response.status + ' ' + response.statusText);
            }
            return response.text();
        }).then(function (html) {
            container.innerHTML = html;
        }).catch(function (err) {
            console.error(url, 'error', String(err));
        });
    }

    function insertBase(modal, fileId, title, description) {
        let mainInput = getById(modal.getAttribute('data-input-id'));
        if (mainInput) {
            triggerBeforeInsert(mainInput, fileId);
        }

        let mediaFileContainer = getById(modal.getAttribute('data-mediafile-container-id'));
        if (mediaFileContainer) {
            loadPreview(mediaFileContainer, fileId);
        }

        let titleContainer = getById(modal.getAttribute('data-title-container-id'));
        if (titleContainer) {
            titleContainer.textContent = title || '';
        }

        let descriptionContainer = getById(modal.getAttribute('data-description-container-id'));
        if (descriptionContainer) {
            descriptionContainer.textContent = description || '';
        }

        if (mainInput) {
            mainInput.value = fileId;
        }

        toggleModal(modal, 'hide');
    }

    function frameInsertHandlers(iframe, modal) {
        let frameDocument;
        try {
            frameDocument = iframe.contentDocument;
        } catch (e) {
            return;
        }
        if (!frameDocument) {
            return;
        }

        // Insert from the file edit manager
        let editForm = frameDocument.getElementById('edit_form');
        if (editForm) {
            editForm.addEventListener('click', function (e) {
                if (!e.target.closest || !e.target.closest('[role="insert-file"]')) {
                    return;
                }
                e.preventDefault();

                let formData = new FormData(editForm);

                insertBase(
                    modal,
                    formData.get('id'),
                    formData.get('data[title]'),
                    formData.get('data[description]')
                );
            });
        }

        // Insert from the file list manager
        let fileListContainer = frameDocument.getElementById('file_list');
        if (fileListContainer) {
            fileListContainer.addEventListener('click', function (e) {
                if (!e.target.closest || !e.target.closest('[role="insert-file"]')) {
                    return;
                }
                e.preventDefault();

                let listItemDataEl = e.target.closest('[role="list-item-data"]');

                insertBase(
                    modal,
                    listItemDataEl.getAttribute('data-file-id'),
                    listItemDataEl.getAttribute('data-file-title'),
                    listItemDataEl.getAttribute('data-file-description')
                );
            });
        }
    }

    function openFileManager(button) {
        let modal = null;
        document.querySelectorAll('.modal[data-open-btn-id]').forEach(function (element) {
            if (element.getAttribute('data-open-btn-id') === button.id) {
                modal = element;
            }
        });
        if (!modal) {
            return;
        }

        let fileManagerRoute = window.route_file_list_manager,
            ownerName = modal.getAttribute('data-owner-name'),
            ownerId = modal.getAttribute('data-owner-id'),
            ownerAttribute = modal.getAttribute('data-owner-attribute');

        let params = new URLSearchParams();
        params.append('from_file_setter', '1');

        if (ownerName) {
            params.append('owner_name', ownerName);
        }

        if (ownerId) {
            params.append('owner_id', ownerId);
        }

        if (ownerAttribute) {
            params.append('owner_attribute', ownerAttribute);
        }

        fileManagerRoute += '?' + params.toString();

        let iframe = document.createElement('iframe');
        iframe.setAttribute('frameborder', '0');
        iframe.className = 'file-manager-frame';
        iframe.addEventListener('load', function () {
            frameInsertHandlers(iframe, modal);
        });
        iframe.src = fileManagerRoute;

        let modalBody = modal.querySelector('.modal-body');
        modalBody.innerHTML = '';
        modalBody.appendChild(iframe);

        toggleModal(modal, 'show');
    }

    function clearFile(button) {
        let clearInput = getById(button.getAttribute('data-input-id'));
        if (clearInput) {
            clearInput.value = '';
        }

        ['data-mediafile-container-id', 'data-title-container-id', 'data-description-container-id'].forEach(function (attribute) {
            let container = getById(button.getAttribute(attribute));
            if (container) {
                container.innerHTML = '';
            }
        });
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest) {
            return;
        }

        let openButton = e.target.closest('[role="load-file-manager"]');
        if (openButton) {
            e.preventDefault();
            openFileManager(openButton);
            return;
        }

        let clearButton = e.target.closest('[role="clear-file"]');
        if (clearButton) {
            e.preventDefault();
            clearFile(clearButton);
        }
    });
})();
