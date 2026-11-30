/**
 * Scripts of the file manager pages: list, upload and edit of files.
 * jQuery is not needed since version 1.2.0.
 */

// The main layout loads jQuery only for old file manager scripts, published before version 1.2.0.
window.uploaderWithoutJquery = true;

/**
 * Returns a DOM element. A jQuery object is accepted too, for compatibility with old custom scripts.
 */
function uploaderElement(element) {
    return element && element.jquery ? element[0] : element;
}

function uploaderRequestBody(sendData) {
    if (sendData instanceof FormData) {
        return sendData;
    }
    let params = new URLSearchParams();
    for (let key in sendData) {
        let value = sendData[key];
        if (Array.isArray(value)) {
            value.forEach(function (item) {
                params.append(key + '[]', item);
            });
        } else {
            params.append(key, value === undefined || value === null ? '' : value);
        }
    }
    return params;
}

/**
 * The modal window of the FileSetter, which opened this file manager.
 */
function uploaderParentModal() {
    try {
        let frame = window.frameElement;
        return frame && frame.closest ? frame.closest('.modal') : null;
    } catch (e) {
        return null;
    }
}

function uploaderAppendModalData(formData) {
    let modal = uploaderParentModal();
    if (!modal) {
        return;
    }
    let dataNeededFileType = modal.getAttribute('data-needed-file-type');
    if (dataNeededFileType) {
        formData.append('data[needed_file_type]', dataNeededFileType);
    }
    let dataSubDir = modal.getAttribute('data-sub-dir');
    if (dataSubDir) {
        formData.append('data[sub_dir]', dataSubDir);
    }
}

function uploaderSubmit(formEl) {
    if (typeof formEl.requestSubmit === 'function') {
        formEl.requestSubmit();
    } else {
        formEl.dispatchEvent(new Event('submit', {bubbles: true, cancelable: true}));
    }
}

function uploaderFadeOut(element, callback) {
    element.style.transition = 'opacity 0.4s';
    element.style.opacity = '0';
    setTimeout(function () {
        element.style.display = 'none';
        if (callback) {
            callback();
        }
    }, 400);
}

function requestAjax(url, sendData, successCallback, errorCallback, options) {
    let params = {
        type: 'POST',
        dataType: null
    };
    if (options !== undefined) {
        for (let key in options) {
            params[key] = options[key];
        }
    }

    let method = String(params.type || 'POST').toUpperCase();
    let headers = {'X-Requested-With': 'XMLHttpRequest'};
    if (params.dataType === 'json') {
        headers['Accept'] = 'application/json, text/javascript, */*; q=0.01';
    } else if (params.dataType === 'html') {
        headers['Accept'] = 'text/html, */*; q=0.01';
    }

    let init = {
        method: method,
        headers: headers,
        credentials: 'same-origin',
        cache: 'no-store'
    };
    if (method !== 'GET' && method !== 'HEAD') {
        init.body = uploaderRequestBody(sendData !== undefined ? sendData : {});
    }

    fetch(url, init).then(function (response) {
        return response.text().then(function (text) {
            let xhr = {status: response.status, responseText: text};
            if (!response.ok) {
                throw {xhr: xhr, status: 'error', err: new Error(response.status + ' ' + response.statusText)};
            }
            let contentType = response.headers.get('Content-Type') || '';
            if (params.dataType === 'json' || (!params.dataType && contentType.indexOf('json') !== -1)) {
                try {
                    return JSON.parse(text);
                } catch (e) {
                    throw {xhr: xhr, status: 'parsererror', err: e};
                }
            }
            return text;
        });
    }).then(function (data) {
        if (successCallback) {
            successCallback(data);
        }
    }, function (failure) {
        let xhr = failure && failure.xhr ? failure.xhr : {status: 0, responseText: ''};
        let status = failure && failure.status ? failure.status : 'error';
        let err = failure && failure.err ? failure.err : failure;
        console.error(url, status, String(err));
        if (errorCallback) {
            errorCallback(xhr, status, err);
        }
    });
}

function catchFeedback(formEl, fields, errors) {
    formEl = uploaderElement(formEl);
    for (let i in fields) {
        let fieldKey = fields[i];
        let fieldEl = formEl.querySelector('[role="' + fieldKey + '"]');
        let feedbackEl = formEl.querySelector('[role="validation_' + fieldKey + '_feedback"]');
        if (errors[fieldKey] !== undefined) {
            if (fieldEl) {
                fieldEl.classList.add('is-invalid');
            }
            if (feedbackEl) {
                feedbackEl.innerHTML = Array.isArray(errors[fieldKey]) ? errors[fieldKey].join('<br>') : errors[fieldKey];
            }
        } else {
            if (fieldEl) {
                fieldEl.classList.remove('is-invalid');
            }
            if (feedbackEl) {
                feedbackEl.innerHTML = '';
            }
        }
    }
}

function getPreview(id, location, successCallback, showPreLoaderCallback, hidePreLoaderCallback) {
    if (showPreLoaderCallback) {
        showPreLoaderCallback();
    }
    requestAjax(window.route_file_preview, {
        id: id,
        location: location,
        _token: window.csrf_token

    }, function (response) {
        successCallback(response);
        if (hidePreLoaderCallback) {
            hidePreLoaderCallback();
        }

    }, function () {
        if (hidePreLoaderCallback) {
            hidePreLoaderCallback();
        }

    }, {
        dataType: 'html'
    });
}

function showPreLoader(preLoaderEl) {
    preLoaderEl = uploaderElement(preLoaderEl);
    if (preLoaderEl) {
        preLoaderEl.classList.add('active');
    }
}

function hidePreLoader(preLoaderEl) {
    preLoaderEl = uploaderElement(preLoaderEl);
    if (preLoaderEl) {
        preLoaderEl.classList.remove('active');
    }
}

function submitEditForm(event) {
    event.preventDefault();

    let formEl = event.target;
    let preLoaderEl = document.getElementById('edit_pre_loader');

    showPreLoader(preLoaderEl);

    let formData = new FormData(formEl);
    uploaderAppendModalData(formData);

    requestAjax(window.route_file_update, formData,
        function (response) {
            hidePreLoader(preLoaderEl);
            let errors = response.errors && Object.keys(response.errors).length
                ? response.errors
                : {};
            catchFeedback(formEl, ['alt', 'title', 'description', 'file'], errors);
            if (response.success) {
                getPreview(formData.get('id'), 'fileinfo',
                    function (response) {
                        document.getElementById('file_preview').innerHTML = response;
                    },
                    function () {
                        showPreLoader(document.getElementById('preview_pre_loader'));
                    },
                    function () {
                        hidePreLoader(document.getElementById('preview_pre_loader'));
                    }
                );
            }

        }, function () {
            hidePreLoader(preLoaderEl);

        }, {
            dataType: 'json'
        });
}

function submitUploadForm(event) {
    event.preventDefault();

    let formEl = event.target;
    let uploadBlockEl = formEl.closest('[role="upload-block"]');
    let preLoaderEl = uploadBlockEl.querySelector('[role="upload_pre_loader"]');
    let previewPreLoaderEl = uploadBlockEl.querySelector('[role="preview_pre_loader"]');

    showPreLoader(preLoaderEl);

    let formData = new FormData(formEl);
    uploaderAppendModalData(formData);

    requestAjax(window.route_file_upload, formData,
        function (response) {
            hidePreLoader(preLoaderEl);
            let errors = response.errors && Object.keys(response.errors).length
                ? response.errors
                : {};
            catchFeedback(formEl, ['alt', 'title', 'description', 'file'], errors);
            if (response.success) {
                formEl.classList.add('completed');
                getPreview(response.id, 'fileinfo',
                    function (response) {
                        uploadBlockEl.querySelector('[role="file_preview"]').innerHTML = response;
                    },
                    function () {
                        showPreLoader(previewPreLoaderEl);
                    },
                    function () {
                        hidePreLoader(previewPreLoaderEl);
                    }
                );
            }

        }, function () {
            hidePreLoader(preLoaderEl);

        }, {
            dataType: 'json'
        });
}

function groupUpload() {
    let uploadForms = document.getElementById('file_upload').querySelectorAll('[role="upload-form"]:not(.completed)');
    uploadForms.forEach(function (formEl) {
        uploaderSubmit(formEl);
    });
}

function newUploadBlock() {
    let templateHtml = document.getElementById('upload_block').innerHTML;
    document.getElementById('file_upload').insertAdjacentHTML('beforeend', templateHtml);
}

/**
 * A canceled block is removed, so the "Upload" button in the header does not upload its file.
 */
function cancelUploadBlock(event) {
    event.preventDefault();
    let uploadBlockEl = event.target.closest('[role="upload-block"]');
    uploaderFadeOut(uploadBlockEl, function () {
        uploadBlockEl.remove();
    });
}

function cancelAllUploadBlocks() {
    let uploadBlocks = document.getElementById('file_upload').querySelectorAll('[role="upload-block"]');
    uploadBlocks.forEach(function (uploadBlockEl) {
        uploaderFadeOut(uploadBlockEl, function () {
            uploadBlockEl.remove();
        });
    });
}

function clearInput(fieldKey) {
    document.querySelectorAll('[role="' + fieldKey + '"]').forEach(function (fieldEl) {
        fieldEl.value = '';
        fieldEl.classList.remove('is-invalid');
    });
    document.querySelectorAll('[role="validation_' + fieldKey + '_feedback"]').forEach(function (feedbackEl) {
        feedbackEl.innerHTML = '';
    });
}

function deleteFile(event) {
    event.preventDefault();

    let editFormEl = document.getElementById('edit_form');
    let preLoaderEl = document.getElementById('edit_pre_loader');

    showPreLoader(preLoaderEl);

    let formData = new FormData(editFormEl);

    requestAjax(window.route_file_delete, {
        id: formData.get('id'),
        _token: formData.get('_token')
    }, function (response) {
        hidePreLoader(preLoaderEl);
        if (response.success) {
            document.getElementById('file_edit').innerHTML = document.getElementById('success_delete_feedback').innerHTML;
        }

    }, function () {
        hidePreLoader(preLoaderEl);

    }, {
        dataType: 'json'
    });

}
