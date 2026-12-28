<?php
/* @package Joomla
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

namespace Phoca\Component\Phocadownload\Administrator\Audio;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Phoca\Component\Phocadownload\Administrator\Path\Path;

/**
 * Waveform data of play files, stored in the "waveform" key of the file params column.
 */
class Waveform
{
	public const POINTS = 200;

	/** Absolute path of a play file, empty string if it does not exist */
	public static function getPlayFilePath(string $filename): string
	{
		if ($filename === '' || strpos($filename, '..') !== false) {
			return '';
		}
		$path = Path::getPathSet('fileplay')['orig_abs_ds'] . $filename;

		return is_file($path) ? $path : '';
	}

	public static function getPlayFileUrl(string $filename): string
	{
		$folder = str_replace('../', Uri::root(true) . '/', Path::getPathSet('fileplay')['orig_rel_ds']);

		return $folder . implode('/', array_map('rawurlencode', explode('/', ltrim($filename, '/'))));
	}

	/** Stored values, empty array if missing or if the play file has changed since */
	public static function getPeaks(?string $params, string $filename): array
	{
		$data = json_decode((string) $params, true);
		$wave = $data['waveform'] ?? null;
		if (!\is_array($wave) || ($wave['file'] ?? '') !== $filename || !\is_array($wave['peaks'] ?? null)) {
			return [];
		}
		$path = self::getPlayFilePath($filename);
		if ($path === '' || (int) filesize($path) !== (int) ($wave['size'] ?? -1)) {
			return [];
		}

		return array_map('intval', $wave['peaks']);
	}

	/** id, title, filename_play and params of the given files */
	public static function getFiles(array $ids): array
	{
		if (!$ids) {
			return [];
		}
		$db    = Factory::getContainer()->get(DatabaseInterface::class);
		$query = $db->getQuery(true)
			->select($db->quoteName(['id', 'title', 'filename_play', 'params']))
			->from($db->quoteName('#__phocadownload'))
			->whereIn($db->quoteName('id'), $ids);

		return $db->setQuery($query)->loadObjectList();
	}

	/** Writes the waveform key only, other params are kept */
	public static function store(int $id, array $peaks): bool
	{
		$file = self::getFiles([$id])[0] ?? null;
		if (!$file || \count($peaks) !== self::POINTS) {
			return false;
		}
		$path = self::getPlayFilePath((string) $file->filename_play);
		if ($path === '') {
			return false;
		}

		$params = trim((string) $file->params) === '' ? [] : json_decode($file->params, true);
		if (!\is_array($params)) {
			// Unknown format, do not overwrite it
			return false;
		}
		$params['waveform'] = [
			'v'     => 1,
			'file'  => $file->filename_play,
			'size'  => (int) filesize($path),
			'peaks' => array_map(static fn($v) => max(0, min(99, (int) $v)), array_values($peaks)),
		];

		$db    = Factory::getContainer()->get(DatabaseInterface::class);
		$json  = json_encode($params);
		$query = $db->getQuery(true)
			->update($db->quoteName('#__phocadownload'))
			->set($db->quoteName('params') . ' = :params')
			->where($db->quoteName('id') . ' = :id')
			->bind(':params', $json)
			->bind(':id', $id, ParameterType::INTEGER);
		$db->setQuery($query)->execute();

		return true;
	}
}
