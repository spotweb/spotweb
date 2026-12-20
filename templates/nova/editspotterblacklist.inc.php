<?php
    // At the top, for clean error handling
    $blacklist = $tplHelper->getSpotterList();
?>
	<!-- We need our own editdialogdiv because this form can be embedded into another dialog as a whole -->
	<div id='editblacklistdialogdiv'></div>
	<table  class="ui-widget ui-widget-content" summary="BlaclistedSpotters">
		<thead>
			<tr class="ui-widget-header">
				<th><?php echo _('Spotter ID'); ?></th> 
				<th><?php echo _('Type'); ?></th>
				<th><?php echo _('Origin'); ?></th>
				<th><?php echo _('Remove spotterid'); ?></th>
			</tr>
		</thead>
		<tbody id="blacklist">
				
<?php
    if (empty($blacklist)) {
        ?>
			<tr class="emptyRow"><td colspan="4"><?php echo _('There are no spotters on your black- or whitelist yet.'); ?></td></tr>
<?php
    } // if

    foreach ($blacklist as $bannedspotter) {
        ?>
			<tr>
				<td class="spotterId"> <?php echo htmlspecialchars($bannedspotter['spotterid']); ?> </td>
				<td> <?php if ($bannedspotter['idtype'] == 1) {
            echo '<span class="listTag black">'._('Blacklisted').'</span>';
        } else {
            echo '<span class="listTag white">'._('Whitelisted').'</span>';
        } ?> </td>
				<td class="spotterOrigin"> <?php echo htmlspecialchars($bannedspotter['origin']); ?> </td>
				<td><a href="" onclick="return openDialog('editblacklistdialogdiv', '<?php if ($bannedspotter['idtype'] == 1) {
            echo _('Remove spotter from blacklist');
        } else {
            echo _('Remove spotter from whitelist');
        } ?>', '?page=render&tplname=editspotterblacklistdelete&data[spotterid]=<?php echo htmlspecialchars(urlencode($bannedspotter['spotterid']), ENT_QUOTES, 'UTF-8'); ?>', null, 'autoclose', function() { refreshTab('edituserpreferencetabs')}, null); " class="greyButton danger listRemove"><?php echo _('Remove'); ?></a></td>
			</tr>
<?php
    }
?>
		</tbody>
	</table>

	