<?php

class Dao_Base_UserFilterCount implements Dao_UserFilterCount
{
    private const USER_BATCH_SIZE = 1000;

    protected $_conn;

    /*
     * constructs a new Dao_Base_UserFilterCount object,
     * connection object is given
     */
    public function __construct(dbeng_abs $conn)
    {
        $this->_conn = $conn;
    }

    // ctor

    /*
     * Add a filter count for a specific SHA1 hash
     * of a filter for this specific user
     */
    public function setCachedFilterCount($userId, $filterHashes)
    {
        $this->writeCachedFilterCounts($userId, $filterHashes, $this->getMaxSpotStamp());
    }

    // setCachedFilterCount

    private function getMaxSpotStamp(): int
    {
        $maxSpotStamp = $this->_conn->singleQuery('SELECT MAX(stamp) AS stamp FROM spots');

        return $maxSpotStamp == null ? time() : (int) $maxSpotStamp;
    }

    private function writeCachedFilterCounts(int $userId, array $filterHashes, int $maxSpotStamp): void
    {
        foreach ($filterHashes as $filterHash => $filterCount) {
            /* Remove any existing cached filtercount for this user */
            $this->_conn->modify(
                'DELETE FROM filtercounts WHERE (userid = :userid) AND (filterhash = :filterhash)',
                [
                    ':userid'     => [$userId, PDO::PARAM_INT],
                    ':filterhash' => [$filterHash, PDO::PARAM_STR],
                ]
            );

            /* and insert our new filtercount hash */
            $this->_conn->modify(
                'INSERT INTO filtercounts(userid, filterhash, currentspotcount, lastvisitspotcount, lastupdate) 
											VALUES(:userid, :filterhash, :currentspotcount, :lastvisitspotcount, :lastupdate)',
                [
                    ':userid'             => [$userId, PDO::PARAM_INT],
                    ':filterhash'         => [$filterHash, PDO::PARAM_STR],
                    ':currentspotcount'   => [$filterCount['currentspotcount'], PDO::PARAM_INT],
                    ':lastvisitspotcount' => [$filterCount['lastvisitspotcount'], PDO::PARAM_INT],
                    ':lastupdate'         => [$maxSpotStamp, PDO::PARAM_INT],
                ]
            );
        } // foreach
    }

    // writeCachedFilterCounts

    /*
     * Add a filter count for a specific SHA1 hash
     * of a filter for this specific user
     */
    public function getNewCountForFilters($userId)
    {
        $filterHashes = [];
        $tmp = $this->_conn->arrayQuery(
            'SELECT f.filterhash AS filterhash, 
												f.currentspotcount AS currentspotcount, 
												f.lastvisitspotcount AS lastvisitspotcount, 
												f.lastupdate AS lastupdate,
												t.currentspotcount - f.lastvisitspotcount AS newspotcount
										 FROM filtercounts f
										 INNER JOIN filtercounts t ON (t.filterhash = f.filterhash)
										 WHERE t.userid = -1 
										   AND f.userid = :userid',
            [
                ':userid' => [$userId, PDO::PARAM_INT],
            ]
        );

        foreach ($tmp as $cachedItem) {
            $filterHashes[$cachedItem['filterhash']] = ['currentspotcount' => $cachedItem['currentspotcount'],
                'lastvisitspotcount'                                       => $cachedItem['lastvisitspotcount'],
                'newspotcount'                                             => $cachedItem['newspotcount'],
                'lastupdate'                                               => $cachedItem['lastupdate'], ];
        } // foreach

        return $filterHashes;
    }

    // getNewCountForFilters

    /*
     * Makes sure all registered users have at least counts
     * for all existing filters.
     */
    public function createFilterCountsForEveryone()
    {
        // Keep only the endpoints of each batch. User IDs can have gaps and
        // MySQL needs the unbuffered ID stream closed before the next query.
        $ranges = [];
        $userCount = 0;
        foreach ($this->_conn->streamQuery('SELECT id FROM users WHERE id <> -1 ORDER BY id') as $user) {
            $batch = intdiv($userCount++, self::USER_BATCH_SIZE);
            $ranges[$batch][0] ??= $user['id'];
            $ranges[$batch][1] = $user['id'];
        }

        $maxSpotStamp = null;
        foreach ($ranges as [$firstId, $lastId]) {
            foreach ($this->getMissingFilterCountsForBatch($firstId, $lastId) as $userId => $counts) {
                $maxSpotStamp ??= $this->getMaxSpotStamp();
                $this->writeCachedFilterCounts($userId, $counts, $maxSpotStamp);
            }
        }
    }

    // createFilterCountsForEveryone

    private function getMissingFilterCountsForBatch(int $firstId, int $lastId): Generator
    {
        // Joining filters to counts on userid would multiply the rows per user.
        $sql = "SELECT c.userid, c.filterhash, NULL AS tree, NULL AS valuelist
                  FROM filtercounts c JOIN users u ON u.id = c.userid
                 WHERE c.userid BETWEEN $firstId AND $lastId AND u.id <> -1
                UNION ALL
                SELECT f.userid, NULL, f.tree, f.valuelist
                  FROM filters f JOIN users u ON u.id = f.userid
                 WHERE f.userid BETWEEN $firstId AND $lastId AND u.id <> -1
                UNION ALL
                SELECT id, NULL, '', 'New:0' FROM users
                 WHERE id BETWEEN $firstId AND $lastId AND id <> -1";

        // An existing count always wins, regardless of UNION ALL row order.
        $missing = [];
        foreach ($this->_conn->streamQuery($sql) as $row) {
            $userId = $row['userid'];
            if ($row['filterhash'] !== null) {
                $missing[$userId][$row['filterhash']] = false;
            } else {
                $hash = sha1($row['tree'].'|'.urldecode($row['valuelist'] ?? 'NULL'));
                $missing[$userId][$hash] ??= true;
            }
        }

        // MySQL cannot run writes while the unbuffered result is open.
        $emptyCount = ['currentspotcount' => 0, 'lastvisitspotcount' => 0];
        foreach ($missing as $userId => $hashes) {
            $counts = [];
            foreach ($hashes as $hash => $needsCount) {
                if ($needsCount) {
                    $counts[$hash] = $emptyCount;
                }
            }
            if ($counts) {
                yield $userId => $counts;
            }
        }
    }

    // getMissingFilterCountsForBatch

    /*
     * Retrieves the filtercount for a specific userid
     */
    public function getCachedFilterCount($userId)
    {
        $filterHashes = [];
        $tmp = $this->_conn->arrayQuery(
            'SELECT filterhash,
		                                        currentspotcount,
		                                        lastvisitspotcount,
		                                        lastupdate
		                                   FROM filtercounts
		                                  WHERE userid = :userid',
            [
                ':userid' => [$userId, PDO::PARAM_INT],
            ]
        );

        foreach ($tmp as $cachedItem) {
            $filterHashes[$cachedItem['filterhash']] = ['currentspotcount' => $cachedItem['currentspotcount'],
                'lastvisitspotcount'                                       => $cachedItem['lastvisitspotcount'],
                'lastupdate'                                               => $cachedItem['lastupdate'], ];
        } // foreach

        return $filterHashes;
    }

    // getCachedFilterCount

    /*
     * Resets the unread count for a specific user
     */
    public function resetFilterCountForUser($userId)
    {
        $filterList = $this->_conn->arrayQuery('SELECT currentspotcount, filterhash FROM filtercounts WHERE userid = -1', []);
        foreach ($filterList as $filter) {
            $this->_conn->modify(
                'UPDATE filtercounts
										SET lastvisitspotcount = currentspotcount,
											currentspotcount = :currentspotcount
										WHERE (filterhash = :filterhash)
										  AND (userid = :userid)',
                [
                    ':currentspotcount' => [$filter['currentspotcount'], PDO::PARAM_INT],
                    ':filterhash'       => [$filter['filterhash'], PDO::PARAM_STR],
                    ':userid'           => [$userId, PDO::PARAM_INT],
                ]
            );
        } // foreach
    }

    // resetFilterCountForUser

    public function captureCurrentFilterCounts($userId)
    {
        $this->_conn->modify(
            'UPDATE filtercounts SET currentspotcount = (
                SELECT t.currentspotcount FROM filtercounts t
                WHERE t.userid = -1 AND t.filterhash = filtercounts.filterhash
             )
             WHERE userid = :userid AND EXISTS (
                SELECT 1 FROM filtercounts t WHERE t.userid = -1 AND t.filterhash = filtercounts.filterhash
             )',
            [':userid' => [$userId, PDO::PARAM_INT]]
        );
    }

    /*
     * Clamp cached counts after spot removal where required by the database engine.
     */
    public function clampFilterCountsAfterRemoval()
    {
        // Only MySQL needs to clamp counts after removed spots.
    }

    // clampFilterCountsAfterRemoval

    /*
     * Mark all filters as read
     */
    public function markFilterCountAsSeen($userId)
    {
        throw new NotImplementedException();
    }

    // markFilterCountAsSeen
} // Dao_Base_UserFilterCount
