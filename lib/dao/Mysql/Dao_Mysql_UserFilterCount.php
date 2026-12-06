<?php

class Dao_Mysql_UserFilterCount extends Dao_Base_UserFilterCount
{
    /*
     * Resets the unread count for a specific user
     */
    public function resetFilterCountForUser($userId)
    {
        $this->_conn->modify(
            'UPDATE filtercounts f, filtercounts t
									SET f.lastvisitspotcount = f.currentspotcount,
										f.currentspotcount = t.currentspotcount
									WHERE (f.filterhash = t.filterhash) 
									  AND (t.userid = -1) 
									  AND (f.userid = :userid)',
            [
                ':userid' => [$userId, PDO::PARAM_INT],
            ]
        );
    }

    // resetFilterCountForUser

    public function captureCurrentFilterCounts($userId)
    {
        $this->_conn->modify(
            'UPDATE filtercounts f, filtercounts t
             SET f.currentspotcount = t.currentspotcount
             WHERE f.filterhash = t.filterhash AND t.userid = -1 AND f.userid = :userid',
            [':userid' => [$userId, PDO::PARAM_INT]]
        );
    }

    /*
     * Clamp cached counts after spot removal.
     */
    public function clampFilterCountsAfterRemoval()
    {
        /*
         * Sometimes retrieve removes some spots, make sure
         * we do not get confusing results
         */
        $this->_conn->modify('UPDATE filtercounts f, filtercounts t
								SET f.lastvisitspotcount = t.currentspotcount
								WHERE (f.filterhash = t.filterhash) 
								  AND (f.lastvisitspotcount > t.currentspotcount)
								  AND (t.userid = -1)');
    }

    // clampFilterCountsAfterRemoval

    /*
     * Mark all filters as read
     */
    public function markFilterCountAsSeen($userId)
    {
        $this->_conn->modify(
            'UPDATE filtercounts f, filtercounts t
								SET f.lastvisitspotcount = t.currentspotcount,
									f.currentspotcount = t.currentspotcount,
									f.lastupdate = t.lastupdate
								WHERE (f.filterhash = t.filterhash) 
								  AND (t.userid = -1) 
								  AND (f.userid = :userid)',
            [
                ':userid' => [$userId, PDO::PARAM_INT],
            ]
        );
    }

    // markFilterCountAsSeen
} // Dao_Mysql_UserFilterCount
