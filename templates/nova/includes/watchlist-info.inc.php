<?php

// Explains the watchlist at the top of its own list (cards, table and empty state)
if ($tplHelper->isWatchlistView()) {
    echo '<div class="cardsNotice watchlistInfo">'
        ._('Your watchlist holds spots you saved for later. Click the star on a spot (or press w) to add or remove it.').' '
        ._('The watchlist does not tell you when new spots appear; for that, turn on notifications for a filter.')
        .'</div>';
}
