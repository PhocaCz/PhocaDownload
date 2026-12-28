<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocadownload\Administrator\Controller;
defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\Input\Input;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Factory;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Response\JsonResponse;
use Phoca\Component\Phocadownload\Administrator\Audio\Waveform;
/* jimport('joomla.application.component.controlleradmin'); */

class FilesController extends AdminController
{
	protected	$option 		= 'com_phocadownload';

 	public function __construct($config = [], ?MVCFactoryInterface $factory = null, ?CMSWebApplicationInterface $app = null, ?Input $input = null)
    {
 		parent::__construct($config, $factory, $app, $input);
 		$this->registerTask('disapprove',	'approve');

 	}

	public function getModel($name = 'File', $prefix = 'Administrator', $config = array())
	{
		$model = parent::getModel($name, $prefix, array('ignore_request' => true));
		return $model;
	}


	function approve()
	{

		// Check for request forgeries
		Session::checkToken() or die(Text::_('JINVALID_TOKEN'));

		// Get items to publish from the request.
		$cid	= Factory::getApplication()->getInput()->get('cid', array(), 'array');
		$data	= array('approve' => 1, 'disapprove' => 0);
		$task 	= $this->getTask();
		$value	= ArrayHelper::getValue($data, $task, 0, 'int');

		if (empty($cid)) {
			throw new \Exception(Text::_($this->text_prefix.'_NO_ITEM_SELECTED'), 500);
			return false;
		} else {
			// Get the model.
			$model = $this->getModel();

			// Make sure the item ids are integers
			ArrayHelper::toInteger($cid);

			// Publish the items.

			/** @var \Phoca\Component\Phocadownload\Administrator\Model\FileModel $model */
			if (!$model->approve($cid, $value)) {
				throw new \Exception($model->getError(), 500);
				return false;
			} else {
				if ($value == 1) {
					$ntext = $this->text_prefix.'_N_ITEMS_APPROVED';
				} else if ($value == 0) {
					$ntext = $this->text_prefix.'_N_ITEMS_DISAPPROVED';
				}
				$this->setMessage(Text::plural($ntext, count($cid)));
			}
		}

		$this->setRedirect(Route::_('index.php?option='.$this->option.'&view='.$this->view_list, false));
	}

	/** AJAX: play files of the selected items */
	public function waveformList() {
		$this->checkWaveformRequest();
		$ids = ArrayHelper::toInteger($this->input->post->get('cid', array(), 'array'));

		$list = array();
		foreach (Waveform::getFiles($ids) as $file) {
			$exists = Waveform::getPlayFilePath((string) $file->filename_play) !== '';
			$list[] = array(
				'id'    => (int) $file->id,
				'title' => $file->title,
				'file'  => $file->filename_play,
				'url'   => $exists ? Waveform::getPlayFileUrl($file->filename_play) : ''
			);
		}
		$this->sendJson(new JsonResponse($list));
	}

	/** AJAX: save the graph of one file */
	public function waveformSave() {
		$this->checkWaveformRequest();
		$id    = $this->input->post->getInt('id');
		$peaks = explode(',', $this->input->post->getString('peaks', ''));

		if (Waveform::store($id, $peaks)) {
			$this->sendJson(new JsonResponse());
		}
		$this->sendJson(new JsonResponse(null, Text::_('COM_PHOCADOWNLOAD_WAVEFORM_ERROR_SAVE'), true));
	}

	private function checkWaveformRequest() {
		if (!Session::checkToken()) {
			$this->sendJson(new JsonResponse(null, Text::_('JINVALID_TOKEN'), true));
		}
		if (!$this->app->getIdentity()->authorise('core.edit', $this->option)) {
			$this->sendJson(new JsonResponse(null, Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'), true));
		}
	}

	private function sendJson(JsonResponse $response) {
		$this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
		$this->app->sendHeaders();
		echo $response;
		$this->app->close();
	}

	public function saveOrderAjax() {
		Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
		$pks = $this->input->post->get('cid', array(), 'array');
		$order = $this->input->post->get('order', array(), 'array');
		ArrayHelper::toInteger($pks);
		ArrayHelper::toInteger($order);
		
		/** @var \Phoca\Component\Phocadownload\Administrator\Model\FileModel $model */
		$model = $this->getModel();
		$return = $model->saveorder($pks, $order);
		if ($return) { echo "1";}
		Factory::getApplication()->close();
	}

}
?>
