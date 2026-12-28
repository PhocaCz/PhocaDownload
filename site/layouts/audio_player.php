<?php
/* @package Joomla
 * @copyright Copyright (C) Open Source Matters. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * @extension Phoca Extension
 * @copyright Copyright (C) Jan Pavelka www.phoca.cz
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Phoca\Component\Phocadownload\Administrator\Audio\Waveform;
use Phoca\Component\Phocadownload\Administrator\File\File as PhocaFile;

$d = $displayData;
$src = (string) ($d['src'] ?? '');
if ($src === '') {
	return;
}

$title = (string) ($d['title'] ?? '');
$index = (int) ($d['index'] ?? 0);
$ext = strtoupper((string) PhocaFile::getExtension($src));
$mimeType = PhocaFile::getAudioMimeType($src);
$seed = number_format($index * 1.7 + 0.6, 2, '.', '');
$peaks = Waveform::getPeaks($d['params'] ?? '', (string) ($d['filename'] ?? ''));
$trackId = 'pdAudioTrack' . (int) ($d['id'] ?? $index);

$escapedSrc = htmlspecialchars($src, ENT_QUOTES, 'UTF-8');
$escapedTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
$escapedExt = htmlspecialchars($ext, ENT_QUOTES, 'UTF-8');
$escapedMime = htmlspecialchars($mimeType, ENT_QUOTES, 'UTF-8');

$iconPlay = '<svg class="pd-audio-icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l11-6.5a1 1 0 0 0 0-1.72l-11-6.5A1 1 0 0 0 8 5.5z"/></svg>';
$iconPause = '<svg class="pd-audio-icon-pause" viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="4.5" height="14" rx="1.3"/><rect x="13.5" y="5" width="4.5" height="14" rx="1.3"/></svg>';
?>
<div class="pd-audio-track" id="<?php echo $trackId; ?>" data-track="<?php echo $escapedSrc; ?>" data-title="<?php echo $escapedTitle; ?>" data-format="<?php echo $escapedExt; ?>">
	<div class="pd-audio-track-top">
		<button class="pd-audio-play" type="button" aria-label="<?php echo htmlspecialchars(Text::_('COM_PHOCADOWNLOAD_AUDIO_PLAY') . ($title !== '' ? ' ' . $title : ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $iconPlay . $iconPause; ?></button>
		<div class="pd-audio-info">
			<?php if ($title !== '') : ?>
				<div class="pd-audio-title"><?php echo $escapedTitle; ?></div>
			<?php endif; ?>
		</div>
		<?php if ($ext !== '') : ?>
			<span class="pd-audio-format"><?php echo $escapedExt; ?></span>
		<?php endif; ?>
	</div>

	<div class="pd-audio-wave-row">
		<canvas class="pd-audio-wave" data-seed="<?php echo $seed; ?>"<?php if ($peaks) : ?> data-peaks="<?php echo implode(',', $peaks); ?>"<?php endif; ?> role="slider" tabindex="0" aria-label="<?php echo htmlspecialchars(Text::_('COM_PHOCADOWNLOAD_AUDIO_SEEK') . ($title !== '' ? ': ' . $title : ''), ENT_QUOTES, 'UTF-8'); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></canvas>
		<div class="pd-audio-times">
			<span class="pd-audio-cur">0:00</span>
			<span class="pd-audio-dur">0:00</span>
		</div>
	</div>

	<p class="pd-audio-msg" role="status" aria-live="polite"></p>
	<audio preload="metadata">
		<source src="<?php echo $escapedSrc; ?>" type="<?php echo $escapedMime; ?>">
		<?php echo Text::_('COM_PHOCADOWNLOAD_BROWSER_DOES_NOT_SUPPORT_AUDIO_VIDEO_TAG'); ?>
	</audio>
</div>
