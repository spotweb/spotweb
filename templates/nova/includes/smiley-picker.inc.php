<?php

// Emoji buttons that add a Spotnet smiley code to the textarea with id $smileyTarget
echo '<div class="smileyList">';
foreach ($tplHelper->getSmileyEmoji() as $name => $emoji) {
    echo '<a href="#" class="smiley" onclick="addText(\' [img='.$name.']\', \''.$smileyTarget.'\'); return false;" title="'.$name.'" aria-label="'.$name.'">'.$emoji.'</a>';
}
echo '</div>';
