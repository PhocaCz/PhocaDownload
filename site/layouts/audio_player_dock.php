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

$iconPlay = '<svg class="pd-audio-icon-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l11-6.5a1 1 0 0 0 0-1.72l-11-6.5A1 1 0 0 0 8 5.5z"/></svg>';
$iconPause = '<svg class="pd-audio-icon-pause" viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="4.5" height="14" rx="1.3"/><rect x="13.5" y="5" width="4.5" height="14" rx="1.3"/></svg>';
?>
<div class="pd-audio-dock" id="pdAudioDock" aria-label="<?php echo htmlspecialchars(Text::_('COM_PHOCADOWNLOAD_AUDIO_PLAYER'), ENT_QUOTES, 'UTF-8'); ?>">
	<div class="pd-audio-dock-inner">
		<div class="pd-audio-dock-info">
			<span class="pd-audio-dock-label"><?php echo Text::_('COM_PHOCADOWNLOAD_AUDIO_NOW_PLAYING'); ?></span>
			<strong class="pd-audio-dock-title" id="pdAudioDockTitle"><?php echo Text::_('COM_PHOCADOWNLOAD_AUDIO_SELECT_TRACK'); ?></strong>
			<span class="pd-audio-dock-sub" id="pdAudioDockSub"><?php echo Text::_('COM_PHOCADOWNLOAD_AUDIO_COLLECTION'); ?></span>
		</div>
		<button class="pd-audio-dock-play" id="pdAudioDockPlay" type="button" aria-label="<?php echo htmlspecialchars(Text::_('COM_PHOCADOWNLOAD_AUDIO_PLAY'), ENT_QUOTES, 'UTF-8'); ?>"><?php echo $iconPlay . $iconPause; ?></button>
		<div class="pd-audio-dock-wave">
			<canvas class="pd-audio-dock-wave-canvas" id="pdAudioDockWave" role="slider" tabindex="0" aria-label="<?php echo htmlspecialchars(Text::_('COM_PHOCADOWNLOAD_AUDIO_SEEK_CURRENT'), ENT_QUOTES, 'UTF-8'); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></canvas>
			<div class="pd-audio-times">
				<span id="pdAudioDockCur">0:00</span>
				<span id="pdAudioDockDur">0:00</span>
			</div>
		</div>
	</div>
</div>
