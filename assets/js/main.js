// Browser-side helpers. Every rule here is repeated in PHP, which has the final say.
(function () {
    'use strict';

    const MAX_UPLOAD = 2 * 1024 * 1024;
    const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    // ---------------------------------------------------- Confirmation prompts
    // Put data-confirm="Question?" on a form, or on one button in a form.
    document.addEventListener('submit', function (event) {
        const button = event.submitter;
        const question = (button && button.dataset.confirm) || event.target.dataset.confirm;
        if (question && !window.confirm(question)) {
            event.preventDefault();
        }
    });

    // ------------------------------------------------- Messages beside fields
    function showError(input, message) {
        let box = input.parentElement.querySelector('.invalid-feedback');
        if (!box) {
            box = document.createElement('div');
            box.className = 'invalid-feedback';
            box.id = (input.id || input.name) + '-error';
            input.parentElement.append(box);
        }
        box.textContent = message;
        input.classList.toggle('is-invalid', message !== '');
        if (message) {
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }
        const ids = new Set((input.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
        ids[message ? 'add' : 'delete'](box.id);
        input.setAttribute('aria-describedby', [...ids].join(' '));
    }

    function checkField(input) {
        input.setCustomValidity('');
        if (input.dataset.match) {
            const other = document.getElementById(input.dataset.match);
            if (input.value && input.value !== other.value) {
                input.setCustomValidity('The two passwords do not match.');
            }
        }
        if (input.type === 'file' && input.files.length) {
            const file = input.files[0];
            if (!IMAGE_TYPES.includes(file.type)) {
                input.setCustomValidity('Please choose a JPEG, PNG or WebP image.');
            } else if (file.size > MAX_UPLOAD) {
                input.setCustomValidity('The photo must be 2 MB or smaller.');
            }
        }
        if (input.type !== 'radio') {
            showError(input, input.validationMessage);
        }
        return input.validity.valid;
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.noValidate = true; // Show our messages instead of the browser's pop-ups.

        form.addEventListener('submit', function (event) {
            const bad = [...form.elements].filter(el => el.willValidate && !checkField(el));
            if (bad.length) {
                event.preventDefault();
                bad[0].focus();
                if (bad[0].type === 'radio') {
                    form.noValidate = false;
                    bad[0].reportValidity(); // Hidden radio buttons have no message box of their own.
                    form.noValidate = true;
                }
            }
        });

        // Once a field is marked wrong, update its message as it is corrected.
        form.addEventListener('input', function (event) {
            if (event.target.classList.contains('is-invalid')) {
                checkField(event.target);
            }
            if (event.target.id === 'password') {
                const confirm = form.querySelector('[data-match="password"]');
                if (confirm && confirm.classList.contains('is-invalid')) {
                    checkField(confirm);
                }
            }
        });
        form.addEventListener('change', function (event) {
            if (event.target.type === 'file') {
                checkField(event.target);
            }
        });
    });

    // ----------------------------------------------- Photo preview on reports
    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
        const image = document.getElementById(input.dataset.preview);
        const original = image.getAttribute('src');
        let objectUrl = null;

        input.addEventListener('change', function () {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }
            const file = input.files[0];
            if (file && IMAGE_TYPES.includes(file.type)) {
                objectUrl = URL.createObjectURL(file);
            }
            const source = objectUrl || original;
            image.hidden = !source;
            if (source) {
                image.src = source;
            }
        });
    });

    // ------------------------------------------- Bio-data pages, shown to scale
    const PAGE_WIDTH = 794; // A4 at 96 dots per inch, the size PHP lays it out in.

    function fitSheet(frame) {
        const doc = frame.contentDocument;
        if (!doc || !doc.body) {
            return;
        }
        const scale = frame.parentElement.clientWidth / PAGE_WIDTH;
        const height = Math.max(1123, doc.body.scrollHeight);
        frame.style.width = PAGE_WIDTH + 'px';
        frame.style.height = height + 'px';
        frame.style.transform = 'scale(' + scale + ')';
        // Long bio-data scrolls inside the sheet on the edit page.
        const full = frame.parentElement.classList.contains('sheet-full');
        frame.parentElement.style.height = full ? Math.ceil(height * scale) + 'px' : '';
        frame.parentElement.style.setProperty('--sheet-height', Math.ceil(height * scale) + 'px');
    }

    const frames = document.querySelectorAll('.sheet iframe');
    frames.forEach(function (frame) {
        frame.addEventListener('load', () => fitSheet(frame));
        fitSheet(frame);
    });
    if (frames.length) {
        window.addEventListener('resize', () => frames.forEach(fitSheet));
    }

    // ---------------------------------------------------------- Bio-data form
    const form = document.getElementById('biodata-form');
    if (!form) {
        return;
    }

    const rows = document.getElementById('edu-rows');
    const addButton = document.getElementById('edu-add');
    const rowTemplate = document.getElementById('edu-template');
    const frame = document.getElementById('preview-frame');
    const status = document.getElementById('preview-status');
    const photoInput = document.getElementById('photo');
    let photoUrl = null;
    let timer = null;
    let request = null;

    function updateAddButton() {
        addButton.hidden = rows.children.length >= Number(rows.dataset.max);
    }
    addButton.addEventListener('click', function () {
        rows.append(rowTemplate.content.cloneNode(true));
        rows.lastElementChild.querySelector('input').focus();
        updateAddButton();
    });
    rows.addEventListener('click', function (event) {
        const button = event.target.closest('[data-remove-row]');
        if (button) {
            button.closest('.edu-row').remove();
            updateAddButton();
            addButton.focus();
            schedulePreview();
        }
    });
    updateAddButton();

    photoInput.addEventListener('change', function () {
        if (photoUrl) {
            URL.revokeObjectURL(photoUrl);
        }
        const file = photoInput.files[0];
        photoUrl = file && IMAGE_TYPES.includes(file.type) ? URL.createObjectURL(file) : null;
    });

    async function updatePreview() {
        if (request) {
            request.abort(); // Only the newest answer matters.
        }
        const current = request = new AbortController();
        const data = new FormData(form);
        data.delete('photo'); // No need to send the picture for each keystroke.
        if (photoUrl) {
            data.set('new_photo', '1');
        }
        status.textContent = 'Updating';
        try {
            const response = await fetch(form.dataset.previewUrl, { method: 'POST', body: data, signal: current.signal });
            if (!response.ok || response.redirected) {
                throw new Error('Preview failed');
            }
            const html = await response.text();
            const scroll = frame.parentElement.scrollTop;
            frame.addEventListener('load', function () {
                const image = frame.contentDocument.getElementById('bio-photo');
                if (image && photoUrl) {
                    image.addEventListener('load', () => fitSheet(frame), { once: true });
                    image.src = photoUrl;
                }
                fitSheet(frame);
                frame.parentElement.scrollTop = scroll;
            }, { once: true });
            frame.srcdoc = html;
            status.textContent = '';
        } catch (error) {
            if (error.name !== 'AbortError') {
                status.textContent = 'Preview unavailable. Reload the page to try again.';
            }
        }
    }

    function schedulePreview() {
        clearTimeout(timer);
        timer = setTimeout(updatePreview, 350);
    }
    form.addEventListener('input', schedulePreview);
    form.addEventListener('change', schedulePreview);
    updatePreview();
})();
