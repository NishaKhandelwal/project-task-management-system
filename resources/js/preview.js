// Opens a PDF or JPG attachment in a popup.
let dialog;

function createDialog() {
    dialog = document.createElement('dialog');
    dialog.style.cssText = 'width: min(900px, 95%); border: none; border-radius: 10px; padding: 16px;';
    dialog.innerHTML = `
        <div class="section-header">
            <h3 data-preview-title></h3>
            <div class="actions">
                <a data-preview-open target="_blank" rel="noopener">Open in new tab</a>
                <button type="button" data-preview-close>Close</button>
            </div>
        </div>
        <div data-preview-body></div>`;
    document.body.appendChild(dialog);

    dialog.querySelector('[data-preview-close]').addEventListener('click', () => dialog.close());
    // Unload the file when the popup closes.
    dialog.addEventListener('close', () => dialog.querySelector('[data-preview-body]').replaceChildren());
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-attachment-preview]');
    if (!button) return;

    if (!dialog) createDialog();

    const { attachmentPreview: url, kind, name } = button.dataset;
    const body = dialog.querySelector('[data-preview-body]');
    const view = document.createElement(kind === 'pdf' ? 'iframe' : 'img');

    view.src = url;

    if (kind === 'pdf') {
        view.title = name;
        view.style.cssText = 'width: 100%; height: 70vh; border: 0;';
    } else {
        view.alt = name;
        view.style.cssText = 'display: block; max-width: 100%; max-height: 70vh; margin: auto;';
    }

    view.addEventListener('error', () => { body.textContent = 'Could not load the preview.'; });

    dialog.querySelector('[data-preview-title]').textContent = name;
    dialog.querySelector('[data-preview-open]').href = url;
    body.replaceChildren(view);
    dialog.showModal();
});