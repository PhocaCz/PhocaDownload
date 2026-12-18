<?php
/*
 * @package		Joomla.Framework
 * @copyright	Copyright (C) 2005 - 2010 Open Source Matters, Inc. All rights reserved.
 * @license		GNU General Public License version 2 or later; see LICENSE.txt
 *
 * @component Phoca Component
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU General Public License version 2 or later;
 */
namespace Phoca\Component\Phocadownload\Administrator\Field;
defined('JPATH_BASE') or die;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Phoca\Component\Phocadownload\Administrator\Utils\Settings;
/* jimport('joomla.form.formfield'); */

class PhocaSelectFilenameField extends FormField
{
	public $type = 'PhocaSelectFilename';

	protected function getInput()
	{

		// Initialize variables.
		$html 		= [];

		$required = ($v = $this->element['required']) ? ' required="required"' : '';

		// Initialize some field attributes.
		$attr = $this->element['class'] ? ' class="'.(string) $this->element['class'].'"' : 'class="form-control"';
		$attr .= $this->element['size'] ? ' size="'.(int) $this->element['size'].'"' : '';

		// Manager
		$manager		= $this->element['manager'] ? (string) $this->element['manager'] : '';
		$managerOutput	= $manager ? '&amp;manager=' . $manager : '';

		$group      = Settings::getManagerGroup($manager);
		$textButton = 'COM_PHOCADOWNLOAD_FORM_SELECT_' . strtoupper($group['t']);

		// {ph-field-id} is replaced at click time by phDownloadOpenFilePicker() in JS
		// so the same button markup works for dynamically inserted subform rows.
		$link = 'index.php?option=com_phocadownload&amp;view=manager' . $group['c'] . $managerOutput . '&amp;field={ph-field-id}';

		$app = Factory::getApplication();
		$document = $app->getDocument();
		$wa = $document->getWebAssetManager();

		// Joomla core script is required for Joomla.getOptions() used by phocarating;
		// load it here too so phLangPD is available to phocadownloadformadmin.js.
		$wa->useScript('core');
		$wa->useScript('bootstrap.modal');
		$wa->registerAndUseScript(
			'com_phocadownload.phocadownloadformadmin',
			'media/com_phocadownload/js/administrator/phocadownloadformadmin.js',
			['version' => 'auto']
		);

		// Pass the Close label so the modal footer button is translated.
		$document->addScriptOptions('phLangPD', [
			'COM_PHOCADOWNLOAD_CLOSE' => Text::_('COM_PHOCADOWNLOAD_CLOSE'),
		]);

		$html[] = '<div class="input-append input-group">';
		$html[] = '<span class="input-append input-group"><input type="text" ' . $required . ' id="' . $this->id . '" name="' . $this->name . '"'
			. ' value="' . htmlspecialchars((string) $this->value, ENT_QUOTES, 'UTF-8') . '"' . $attr . ' />';
		// data-id is set for reference but the JS resolves the field via previousElementSibling
		// to stay correct on dynamically inserted subform rows.
		$html[] = ' <a href="#" role="button" class="btn btn-primary phDownloadFileModalButton"'
			. ' title="' . Text::_($textButton) . '"'
			. ' data-title="' . Text::_($textButton) . '"'
			. ' data-id="' . $this->id . '"'
			. ' data-src="' . $link . '"'
			. ' data-width="700">'
			. '<span class="icon-list icon-white"></span> '
			. Text::_($textButton) . '</a></span>';
		$html[] = '</div>' . "\n";

		return implode("\n", $html);
	}
}
