/**
 * Phoca Download Admin Form
 * https://www.phoca.cz
 *
 * Copyright (C) Jan Pavelka www.phoca.cz
 *
 * Licensed under the GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Builds the shared Joomla modal shell used by the file picker.
 *
 * Replaces HTMLHelper::_('bootstrap.renderModal') which was previously called
 * per-field in PhocaSelectFilenameField::getInput(). The modal is created once
 * per open action so stale backdrop/container leftovers are removed first.
 *
 * @param {string} id    Modal element ID
 * @param {string} title Modal header title text
 * @returns {Element} The created .modal element, already shown
 */
function phDownloadRenderModalWindow(id, title) {
	document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
		backdrop.remove();
	});
	document.getElementById('phDownloadModalContainer')?.remove();

	const container = document.createElement('div');
	container.id = 'phDownloadModalContainer';
	container.innerHTML = '<div tabindex="-1" role="dialog" class="joomla-modal modal fade">'
		+ '<div class="modal-dialog modal-lg jviewport-width80"><div class="modal-content">'
		+ '<div class="modal-header"><h3 class="modal-title"></h3>'
		+ '<button type="button" class="btn-close novalidate" data-bs-dismiss="modal"></button></div>'
		+ '<div class="modal-body jviewport-height80"><iframe frameborder="0"></iframe></div>'
		+ '<div class="modal-footer"><button type="button" class="btn btn-primary" data-bs-dismiss="modal"></button>'
		+ '</div></div></div></div>';
	document.body.appendChild(container);

	const modal = container.querySelector('.modal');
	modal.id = id;

	const lang = (typeof Joomla !== 'undefined' && typeof Joomla.getOptions === 'function')
		? (Joomla.getOptions('phLangPD') || {})
		: {};
	const closeLabel = lang.COM_PHOCADOWNLOAD_CLOSE || '';

	modal.querySelector('.modal-title').textContent = title;
	modal.querySelector('.btn-close').setAttribute('aria-label', closeLabel);
	modal.querySelector('.modal-footer button').textContent = closeLabel;

	console.log(modal);
	bootstrap.Modal.getOrCreateInstance(modal).show();
	return modal;
}

/**
 * Hides the currently open Phoca Download picker modal.
 *
 * Called from manager/default_file.php via window.parent.phDownloadSelectFile(),
 * which sets the field value and then needs to close the modal.
 */
function phDownloadHideModal() {
	const modal = document.querySelector('#phDownloadModalContainer .modal.show');
	if (!modal) {
		return;
	}
	bootstrap.Modal.getOrCreateInstance(modal).hide();
}

/**
 * Receives the selected filename from the manager iframe and closes the picker.
 *
 * Replaces the per-field phocaSelectFileName_{id}() function that was previously
 * emitted inline by PhocaSelectFilenameField::getInput() via addScriptDeclaration().
 * The manager iframe calls window.parent.phDownloadSelectFile(fieldId, filename).
 *
 * @param {string} id    The ID of the input field to update
 * @param {string} title The selected filename / path
 */
window.phDownloadSelectFile = function (id, title) {
	const field = document.getElementById(id);
	if (field) {
		field.value = title;
	}
	phDownloadHideModal();
};

/**
 * Opens the file picker modal for a phDownloadFileModalButton anchor.
 *
 * The input immediately preceding the anchor is the authoritative field because
 * data-id can be stale on dynamically inserted subform rows.
 *
 * @param {HTMLAnchorElement} link The clicked picker button
 */
function phDownloadOpenFilePicker(link) {
	const input = link.previousElementSibling;
	if (!input || !input.id) {
		return;
	}

	const id    = input.id;
	const title = link.getAttribute('data-title') || '';
	let   src   = link.getAttribute('data-src')   || '';
	const width = parseInt(link.getAttribute('data-width'), 10) || 700;

	// Replace the {ph-field-id} placeholder with the resolved field ID.
	src = src.split('{ph-field-id}').join(id);

	const modalId = 'phDownloadFileModalName' + id;
	const modal   = phDownloadRenderModalWindow(modalId, title);

	const iframe = modal.querySelector('iframe');
	iframe.src    = src;
	iframe.width  = String(width);
	iframe.height = String(Math.max(200, window.innerHeight - 200));
}

/**
 * Delegated click handler for all file picker buttons.
 * Delegation ensures buttons added in dynamically inserted subform rows work too.
 */
document.addEventListener('click', (event) => {
	const link = event.target.closest('a.phDownloadFileModalButton');
	if (!link) {
		return;
	}
	event.preventDefault();
	phDownloadOpenFilePicker(link);
});
