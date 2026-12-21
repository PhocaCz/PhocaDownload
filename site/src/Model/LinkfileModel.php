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
namespace Phoca\Component\Phocadownload\Site\Model;

defined('_JEXEC') or die();
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;
use Phoca\Component\Phocadownload\Administrator\MVC\Model\AdminModelTrait;
/* jimport('joomla.application.component.model'); */
use Joomla\String\StringHelper;

class LinkfileModel extends BaseDatabaseModel
{
	use AdminModelTrait;
	public $_data 			= null;
	public $_total 		= null;
	public $_pagination 	= null;
	public $_context		= 'com_phocadownload.linkfile';

	public function __construct() {
		parent::__construct();
		/** @public CMSWebApplicationInterface $app */
$app = Factory::getApplication();
		// Get the pagination request publiciables
		$limit	= $app->getUserStateFromRequest( $this->_context.'.list.limit', 'limit', $app->get('list_limit'), 'int' );
		$limitstart	= $app->getUserStateFromRequest( $this->_context.'.limitstart', 'limitstart',	0, 'int' );
		// In case limit has been changed, adjust limitstart accordingly
		$limitstart = ($limit != 0 ? (floor($limitstart / $limit) * $limit) : 0);

		$this->setState('limit', $limit);
		$this->setState('limitstart', $limitstart);
	}

	public function getData() {
		if (empty($this->_data)) {
			$query = $this->_buildQuery();
			$this->_data = $this->_getList($query, $this->getState('limitstart'), $this->getState('limit'));
		}
		return $this->_data;
	}

	public function getTotal() {
		if (empty($this->_total)) {
			$query = $this->_buildQuery();
			$this->_total = $this->_getListCount($query);
		}
		return $this->_total;
	}

	public function getPagination() {
		if (empty($this->_pagination)) {
			/* jimport('joomla.html.pagination'); */
			$this->_pagination = new Pagination( $this->getTotal(), $this->getState('limitstart'), $this->getState('limit') );
		}
		return $this->_pagination;
	}

	public function _buildQuery() {
		$where		= $this->_buildContentWhere();
		$orderby	= $this->_buildContentOrderBy();

		$query = ' SELECT a.*, cc.title AS categorytitle, ag.title AS access_level '
			. ' FROM #__phocadownload AS a '
			. ' LEFT JOIN #__phocadownload_categories AS cc ON cc.id = a.catid '
			//. ' LEFT JOIN #__phocadownload_sections AS s ON s.id = a.sectionid '
			. ' LEFT JOIN #__viewlevels AS ag ON ag.id = a.access '
			. ' LEFT JOIN #__users AS u ON u.id = a.checked_out '
			. $where
			. $orderby
		;

		return $query;
	}

	public function _buildContentOrderBy() {
		/** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
		$filter_order		= $app->getUserStateFromRequest( $this->_context.'.filter_order',	'filter_order',	'a.ordering','cmd' );
		$filter_order_Dir	= $app->getUserStateFromRequest( $this->_context.'.filter_order_Dir',	'filter_order_Dir',	'',				'word' );

		if ($filter_order == 'a.ordering'){
			$orderby 	= ' ORDER BY categorytitle, a.ordering '.$filter_order_Dir;
		} else {
			$orderby 	= ' ORDER BY '.$filter_order.' '.$filter_order_Dir.', categorytitle, a.ordering ';
		}
		return $orderby;
	}

	public function _buildContentWhere() {
		/** @var CMSWebApplicationInterface $app */
$app = Factory::getApplication();
		$filter_published		= $app->getUserStateFromRequest( $this->_context.'.filter_published',	'filter_published',	'',	'word' );
		$filter_catid		= $app->getUserStateFromRequest( $this->_context.'.catid','catid',0,	'int' );
		//$filter_sectionid	= $app->getUserStateFromRequest( $this->_context.'.filter_sectionid',	'filter_sectionid',	0,	'int' );
		$filter_order		= $app->getUserStateFromRequest( $this->_context.'.filter_order',	'filter_order',	'a.ordering',	'cmd' );
		$filter_order_Dir	= $app->getUserStateFromRequest( $this->_context.'.filter_order_Dir',	'filter_order_Dir',	'',	'word' );
		$search				= $app->getUserStateFromRequest( $this->_context.'.search','search','','string' );
		//$search				= J String::strtolower( $search );
		$search				= StringHelper::strtolower( $search );

		$where = [];

		if ($filter_catid > 0) {
			$where[] = 'a.catid = '.(int) $filter_catid;
		}
		if ($search) {
			$where[] = 'LOWER(a.title) LIKE '.$this->getDatabase()->Quote('%'.$search.'%');
		}
		if ( $filter_published ) {
			if ( $filter_published == 'P' ) {
				$where[] = 'a.published = 1';
			} else if ($filter_published == 'U' ) {
				$where[] = 'a.published = 0';
			}
		}


		$where[] = 'a.published = 1';
		$where[] = 'a.approved 	= 1';
		$where[] = 'a.textonly <> 1';

		// Apply the same visibility rules as in the public category / file views
		$user = Factory::getApplication()->getIdentity();
		if (!$user->authorise('core.manage', 'com_phocadownload')) {
			$db       = $this->getDatabase();
			$nullDate = $db->getNullDate();
			$now      = $db->Quote(Factory::getDate()->toSql());
			$levels   = implode(',', array_map('intval', $user->getAuthorisedViewLevels()));
			$where[]  = 'cc.published = 1';
			$where[]  = 'cc.access IN ('.$levels.')';
			$where[]  = 'a.access IN ('.$levels.')';
			$uid     = (int)$user->id;
			$uList   = 'REPLACE(cc.accessuserid, \' \', \'\')';
			$uCond   = 'FIND_IN_SET('.$uid.', '.$uList.') > 0';
			if ($uid > 0) {
				// -1 in the list = all registered users
				$uCond .= ' OR FIND_IN_SET(\'-1\', '.$uList.') > 0';
			}
			// accessuserid narrows the access level: if a list is set, the user must be in it
			$where[]  = '(cc.accessuserid IS NULL OR cc.accessuserid = \'\' OR '.$uCond.')';
			$where[]  = '(a.publish_up = '.$db->Quote($nullDate).' OR a.publish_up IS NULL OR a.publish_up <= '.$now.')';
			$where[]  = '(a.publish_down = '.$db->Quote($nullDate).' OR a.publish_down IS NULL OR a.publish_down >= '.$now.')';
		}

		$where 		= ( count( $where ) ? ' WHERE '. implode( ' AND ', $where ) : '' );
		return $where;
	}
}
?>
