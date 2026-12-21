<?php
/*
 * @package Joomla
 * @copyright Copyright (C) 2005 Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 *
 * @component Phoca Component
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */
namespace Phoca\Component\Phocadownload\Site\View\Linkfile;

defined('_JEXEC') or die();
use Joomla\CMS\MVC\View\HtmlView AS BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
/* jimport( 'joomla.application.component.view' ); */
use Joomla\String\StringHelper;
use Phoca\Component\Phocadownload\Administrator\Category\Category;
use Phoca\Component\Phocadownload\Administrator\Render\Adminviews;
use Phoca\Component\Phocadownload\Administrator\Utils\Utils;

class HtmlView extends BaseHtmlView
{
	public $_context 	= 'com_phocadownload.linkfile';

	protected $t;
	protected $r;

	function display($tpl = null) {
		// Only logged-in users who can create/edit content may use the editor-button views
		\Phoca\Component\Phocadownload\Administrator\Access\Access::checkLinkViewsAccess();

		$app = Factory::getApplication();
		$this->r = new AdminViews();
		$this->t = Utils::setVars('linkfile');

		$uri		= Uri::getInstance();
		$document	= $app->getDocument();
		$db		    = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);

		//Frontend Changes
		$tUri = '';
		if (!$app->isClient('administrator')) {
			$tUri = Uri::base();

		}

		$editor    = $app->getInput()->getCmd('editor', '');
		if (!empty($editor)) {
			$this->getDocument()->addScriptOptions('xtd-phocadownload', array('editor' => $editor));
		}

		//HTMLHelper::stylesheet( 'media/com_phocadownload/css/administrator/phocadownload.css' );
		//HTMLHelper::stylesheet( 'media/plg_editors-xtd_phocadownload/css/phocadownload.css' );
		$wa 				= $app->getDocument()->getWebAssetManager();
		$wa->registerAndUseStyle('com_phocadownload.phocadownload.admin', 'media/com_phocadownload/css/administrator/phocadownload.css', array('version' => 'auto'));
		$wa->registerAndUseStyle('plg_editors-xtd_phocadownload', 'media/plg_editors-xtd_phocadownload/css/phocadownload.css', array('version' => 'auto'));

		//JHtml::stylesheet( 'media/com_phocadownload/css/administrator/phocadownload.css' );

		$eName				= $app->getInput()->get('editor');
		$this->t['ename']		= preg_replace( '#[^A-Z0-9\-\_\[\]]#i', '', $eName );
		$this->t['type']		= $app->getInput()->get( 'type', 1, 'int' );
		$this->t['backlink']	= $tUri.'index.php?option=com_phocadownload&amp;view=links&amp;tmpl=component&amp;editor='.$this->t['ename'];


		$params = ComponentHelper::getParams('com_phocadownload') ;

		//Filter
		$context			= 'com_phocadownload.phocadownload.list.';
		//$sectionid			= JFactory::getApplication()->getInput()->get( 'sectionid', -1, '', 'int' );
		//$redirect			= $sectionid;
		$option				= Factory::getApplication()->getInput()->getCmd( 'option' );

		$filter_published		= $app->getUserStateFromRequest( $this->_context.'.filter_published',	'filter_published', '',	'word' );
		$filter_catid		= $app->getUserStateFromRequest( $this->_context.'.filter_catid',	'filter_catid', 0,	'int' );
		$catid				= $app->getUserStateFromRequest( $this->_context.'.catid',	'catid', 0,	'int');
	//	$filter_sectionid	= $app->getUserStateFromRequest( $this->_context.'.filter_sectionid','filter_sectionid',	-1,	'int');
		$filter_order		= $app->getUserStateFromRequest( $this->_context.'.filter_order',	'filter_order',		'a.ordering', 'cmd' );
		$filter_order_Dir	= $app->getUserStateFromRequest( $this->_context.'.filter_order_Dir',	'filter_order_Dir',	'', 'word' );
		$search				= $app->getUserStateFromRequest( $this->_context.'.search','search', '', 'string' );
		$search				= StringHelper::strtolower( $search );

		// Get data from the model
		$items		= $this->get( 'Data');
		$total		=  $this->get( 'Total');
		$pagination =  $this->get( 'Pagination' );

		// build list of categories

		if ($this->t['type'] != 4) {
			$javascript = 'class="form-control" size="1" onchange="submitform( );"';
		} else {
			$javascript	= '';
		}
		// get list of categories for dropdown filter
		// Show only categories the user may see
		$filter = \Phoca\Component\Phocadownload\Administrator\Access\Access::getVisibleCategoryWhere('cc', ' WHERE ');

		//if ($filter_sectionid > 0) {
		//	$filter = ' WHERE cc.section = '.$db->Quote($filter_sectionid);
		//}

		// get list of categories for dropdown filter
		$query = 'SELECT cc.id AS value, cc.title AS text' .
				' FROM #__phocadownload_categories AS cc' .
				$filter .
				' ORDER BY cc.ordering';

		if ($this->t['type'] != 4) {
             $lists['catid'] = Category::filterCategory($query, $catid, null, true, true);
        } else {
             $lists['catid'] = Category::filterCategory($query, $catid, null, false, true);
        }
		/*
		if ($this->t['type'] != 4) {
			$lists['catid'] = Category::filterCategory($query, $catid, null, true);
		} else {
			$lists['catid'] = Category::filterCategory($query, $catid, null, false);
		}*/

		// sectionid
		/*$query = 'SELECT s.title AS text, s.id AS value'
		. ' FROM #__phocadownload_sections AS s'
		. ' WHERE s.published = 1'
		. ' ORDER BY s.ordering';

		$lists['sectionid'] = Category::filterSection($query, $filter_sectionid);*/

		// state filter
		$lists['state']	= HTMLHelper::_('grid.state',  $filter_published );

		// table ordering
		$lists['order_Dir'] = $filter_order_Dir;
		$lists['order'] 	= $filter_order;

		// search filter
		$lists['search']= $search;

		$app = Factory::getApplication();
		$user = $app->getIdentity();
		$uriS = $uri->toString();
		//$this->assignRef('user',		$user);
		//$this->assignRef('lists',		$lists);
        $this->t['lists'] = $lists;


		//$this->assignRef('items',		$items);
        $this->t['items'] = $items;
		//$this->assignRef('pagination',	$pagination);
        $this->t['pagination'] = $pagination;
		//$this->assignRef('request_url',	$uriS);
        $this->t['request_url'] = $uriS;

		parent::display($tpl);
	}
}
?>
