<?php

class Dao_Base_Cache implements Dao_Cache
{
    private $_cachePath = '';
    protected $_conn;

    /*
     * constructs a new Dao_Base_Cache object,
     * connection object is given
     */
    public function __construct(dbeng_abs $conn, $cachePath)
    {
        $this->_conn = $conn;
        $this->_cachePath = $cachePath;

        if (empty($this->_cachePath)) {
            throw new NotImplementedException('Cache path is null?');
        } // if
    }

    // ctor

    /*
     * Removes items from the cache older than a specific amount of days
     */
    public function expireCache($expireDays)
    {
        /*
         * Calculate the filepath so we can remove the file from disk, we
         * ignore any error which might be thrown because we cannot do
         * anything about it anyway.
         */
        $expiredList = $this->_conn->arrayQuery(
            'SELECT id, resourceid, cachetype, metadata FROM cache WHERE stamp < :stamp1 OR ((ttl > 0) AND ((ttl + stamp) < :stamp2))',
            [':stamp1'    => [time() - ($expireDays * 24 * 60 * 60), PDO::PARAM_INT],
                ':stamp2' => [time(), PDO::PARAM_INT],
            ]
        );

        // Images and NZB's of spots which are no longer in the database (retention, moderation)
        $orphanedList = $this->_conn->arrayQuery(
            'SELECT c.id, c.resourceid, c.cachetype, c.metadata FROM cache c
                    LEFT JOIN spots s ON s.messageid = c.resourceid
                    WHERE c.cachetype IN (:cachetype1, :cachetype2) AND s.messageid IS NULL',
            [':cachetype1'    => [Dao_Cache::SpotImage, PDO::PARAM_INT],
                ':cachetype2' => [Dao_Cache::SpotNzb, PDO::PARAM_INT],
            ]
        );

        $expiredList = array_column(array_merge($expiredList, $orphanedList), null, 'id');
        foreach ($expiredList as $cacheItem) {
            if (!empty($cacheItem)) {
                $cacheItem['metadata'] = ((string) $cacheItem['metadata'] === '') ? false : unserialize($cacheItem['metadata']);
            } // if

            /*
             * Always remove the item from the database and filesystem, this way if the on-disk
             * deletion fails, we won't keep trying it.
             */
            $this->removeCacheItem($cacheItem['id'], $cacheItem['cachetype'], $cacheItem['metadata']);
        } // cacheItem
    }

    // expireCache

    /*
     * Retrieves wether a specific resourceid is cached and not expired,
     * a ttl of 0 never expires
     */
    protected function isCached($resourceid, $cachetype)
    {
        $tmpResult = $this->_conn->arrayQuery(
            'SELECT 1 FROM cache WHERE resourceid = :resourceid AND cachetype = :cachetype AND ((ttl = 0) OR ((ttl + stamp) >= :expirestamp))',
            [':resourceid'     => [$resourceid, PDO::PARAM_STR],
                ':cachetype'   => [$cachetype, PDO::PARAM_INT],
                ':expirestamp' => [time(), PDO::PARAM_INT],
            ]
        );

        return !empty($tmpResult);
    }

    // isCached

    /*
     * Removes an item from the cache
     */
    public function removeCacheItem($cacheId, $cachetype, $metaData)
    {
        $this->_conn->exec(
            'DELETE FROM cache WHERE id = :cacheid',
            [
                ':cacheid' => [$cacheId, PDO::PARAM_INT],
            ]
        );

        /*
         * Remove the item from disk and ignore any errors
         */
        $filePath = $this->calculateFilePath($cacheId, $cachetype, $metaData);
        @unlink($filePath);
    }

    // removeCacheItem

    /*
     * Previous 'calculate file path' feature
     */
    protected function oldCalculateFilePath($cacheId, $cacheType, $metadata)
    {
        /*
         * Get the cache id
         */
        $cacheRow = $this->_conn->singleQuery(
            'SELECT resourceid FROM cache WHERE id = :cacheid',
            [
                ':cacheid' => [$cacheId, PDO::PARAM_INT],
            ]
        );
        $resourceId = $cacheRow;

        $filePath = $this->_cachePath.DIRECTORY_SEPARATOR;

        switch ($cacheType) {
            case Dao_Cache::SpotImage: $filePath .= 'image'.DIRECTORY_SEPARATOR;
                break;
            case Dao_Cache::SpotNzb: $filePath .= 'nzb'.DIRECTORY_SEPARATOR;
                break;
            case Dao_Cache::Statistics: $filePath .= 'stats'.DIRECTORY_SEPARATOR;
                break;
            case Dao_Cache::Web: $filePath .= 'web'.DIRECTORY_SEPARATOR;
                break;
            case Dao_Cache::TranslaterToken: $filePath .= 'translatertoken'.DIRECTORY_SEPARATOR;
                break;
            case Dao_Cache::TranslatedComments: $filePath .= 'translatedcomments'.DIRECTORY_SEPARATOR;
                break;

            default: throw new NotImplementedException('Undefined Cachetype: '.$cacheType);
        } // switch

        /*
         * We calculate SHA1 of it, to make sure we only use
         * filesystem save and unique characters in the filename,
         * a bit useless because the resourceId is already unique for
         * the given storage type
         */
        $storageId = sha1($resourceId);
        for ($i = 0; $i < (strlen($storageId) - 4); $i += 3) {
            $filePath .= substr($storageId, $i, 3).DIRECTORY_SEPARATOR;
        } // for
        $filePath .= substr($storageId, strlen($storageId) - 4);

        /*
         * And create an extension, because thats nicer.
         */
        if ($cacheType == Dao_Cache::SpotImage) {
            switch ($metadata['imagetype']) {
                case IMAGETYPE_GIF: $filePath .= '.gif';
                    break;
                case IMAGETYPE_JPEG: $filePath .= '.jpg';
                    break;
                case IMAGETYPE_PNG: $filePath .= '.png';
                    break;

                default: $filePath .= '.image.'.$metadata['imagetype'];
                    break;
            } // switch
        } else {
            switch ($cacheType) {
                case Dao_Cache::SpotNzb: $filePath .= '.nzb';
                    break;
                case Dao_Cache::Statistics: $filePath .= '.stats';
                    break;
                case Dao_Cache::Web: $filePath .= '.http';
                    break;
                case Dao_Cache::TranslaterToken: $filePath .= '.token';
                    break;
                case Dao_Cache::TranslatedComments: $filePath .= '.translatedcomments';
                    break;

                default: throw new NotImplementedException('Undefined Cachetype: '.$cacheType);
            } // switch
        } // else

        return $filePath;
    }

    // oldCalculateFilePath

    /*
     * Calculates the exact filepath given a storageid
     */
    protected function calculateFilePath($cacheId, $cacheType, $metadata)
    {
        $filePath = $this->_cachePath.DIRECTORY_SEPARATOR;

        switch ($cacheType) {
            case Dao_Cache::SpotImage: $filePath .= 'image'.DIRECTORY_SEPARATOR;
                break;
            case Dao_Cache::SpotNzb: $filePath .= 'nzb'.DIRECTORY_SEPARATOR;
                break;
            case Dao_Cache::Statistics: $filePath .= 'stats'.DIRECTORY_SEPARATOR;
                break;
            case Dao_Cache::Web: $filePath .= 'web'.DIRECTORY_SEPARATOR;
                break;
            case Dao_Cache::TranslaterToken: $filePath .= 'translatertoken'.DIRECTORY_SEPARATOR;
                break;
            case Dao_Cache::TranslatedComments: $filePath .= 'translatedcomments'.DIRECTORY_SEPARATOR;
                break;

            default: throw new NotImplementedException('Undefined Cachetype: '.$cacheType);
        } // switch

        /*
         * We want to store at most 1000 file in one directory,
         * so we use this.
         */
        if (floor($cacheId / 1000) > 1000) {
            $filePath .= implode(DIRECTORY_SEPARATOR, str_split($cacheId, 3)).DIRECTORY_SEPARATOR.$cacheId;
        } else {
            $filePath .= floor($cacheId / 1000).DIRECTORY_SEPARATOR.$cacheId;
        } // else

        /*
         * And create an extension, because thats nicer.
         */
        if ($cacheType == Dao_Cache::SpotImage) {
            switch ($metadata['imagetype']) {
                case IMAGETYPE_GIF: $filePath .= '.gif';
                    break;
                case IMAGETYPE_JPEG: $filePath .= '.jpg';
                    break;
                case IMAGETYPE_PNG: $filePath .= '.png';
                    break;

                default: $filePath .= '.image.'.$metadata['imagetype'];
                    break;
            } // switch
        } else {
            switch ($cacheType) {
                case Dao_Cache::SpotNzb: $filePath .= '.nzb';
                    break;
                case Dao_Cache::Statistics: $filePath .= '.stats';
                    break;
                case Dao_Cache::Web: $filePath .= '.http';
                    break;
                case Dao_Cache::TranslaterToken: $filePath .= '.token';
                    break;
                case Dao_Cache::TranslatedComments: $filePath .= '.translatedcomments';
                    break;

                default: throw new NotImplementedException('Undefined Cachetype: '.$cacheType);
            } // switch
        } // else

        return $filePath;
    }

    // calculateFilePath

    /*
     * Migrate the cache from one storage format to another
     */
    public function migrateCacheToNewStorage($cacheId, $cacheType, $metaData)
    {
        /*
         * Get the unique filepath
         */
        $filePath = $this->calculateFilePath($cacheId, $cacheType, $metaData);
        if (file_exists($filePath)) {
            return;
        } // if

        $oldFilePath = $this->oldCalculateFilePath($cacheId, $cacheType, $metaData);

        if (!file_exists($oldFilePath)) {
            $this->_conn->exec(
                'DELETE FROM cache WHERE id = :cacheid',
                [
                    ':cacheid' => [$cacheId, PDO::PARAM_INT],
                ]
            );
            @unlink($oldFilePath);

            echo PHP_EOL.'Cache is corrupt, could not find on-disk resource for: '.$cacheId.' '.$oldFilePath.' -> '.$filePath.PHP_EOL;

            return;
        } // if

        /*
         * Move the file
         */
        @mkdir(dirname($filePath), 0777, true);
        @chmod(dirname($filePath), 0777); // mkdir's chmod is masked with umask()
        rename($oldFilePath, $filePath);
        @chmod($filePath, 0777);

        /*
         * and erase the old one, and try to
         * remove the directory
         */
        @unlink($oldFilePath);
    }

    // migrateCacheToNewStorage

    /*
     * Returns the actual contents for a given resourceid
     */
    public function getCacheContent($cacheId, $cacheType, $metaData)
    {
        /*
         * Get the unique filepath
         */
        $filePath = $this->calculateFilePath($cacheId, $cacheType, $metaData);
        $cacheContent = @file_get_contents($filePath);

        if ($cacheContent === false) {
            /*
             * It might be the file is stored using the old way,
             * if it is, move the file.
             */
            $oldFilePath = $this->oldCalculateFilePath($cacheId, $cacheType, $metaData);
            if (@file_exists($oldFilePath)) {
                $this->migrateCacheToNewStorage($cacheId, $cacheType, $metaData);
            } else {
                $this->removeCacheItem($cacheId, $cacheType, $metaData);

                throw new CacheIsCorruptException('Cache is corrupt, could not find on-disk resource for: '.$cacheId.' '.$oldFilePath.' -> '.$filePath);
            } // if
        } // if

        return $cacheContent;
    }

    // getCacheContent

    /*
     * Stores the actual content for a given resourceid
     */
    public function putCacheContent($cacheId, $cacheType, $content, $metaData)
    {
        /*
           * Get the unique filepath
           */
        $filePath = $this->calculateFilePath($cacheId, $cacheType, $metaData);

        /*
         * Create the directory
         */
        $success = true;
        if (!is_writable(dirname($filePath))) {
            $success = @mkdir(dirname($filePath), 0777, true);
            @chmod(dirname($filePath), 0777); // mkdir's chmod is masked with umask()
        } // if

        if ($success) {
            $success = (file_put_contents($filePath, $content) === strlen($content));

            if ($success) {
                @chmod($filePath, 0777);
            } // if
        } // if

        if (!$success) {
            /*
             * Gather some diagnostics information to allow the operator to
             * troubleshoot this easier.
             */
            $filePerms = fileperms(dirname($filePath));
            $fileOwner = fileowner(dirname($filePath));
            $fileGroup = filegroup(dirname($filePath));
            $phpUser = get_current_user(); // appears to work for windows

            if (function_exists('posix_getpwuid')) {
                $fileGroup = posix_getgrgid($fileGroup);
                $fileGroup = $fileGroup['name'];

                $fileOwner = posix_getpwuid($fileOwner);
                $fileOwner = $fileOwner['name'];

                $phpUser = posix_getpwuid(posix_geteuid());
                $phpUser = $phpUser['name'];
            } // if

            error_log('Unable to write to cache directory ('.$filePath.'), '.
                            ' owner='.$fileOwner.', '.
                            ' group='.$fileGroup.', '.
                            ' thisUser='.$phpUser.', '.
                            ' perms= '.substr(decoct($filePerms), 2));
        } // if

        return $success;
    }

    // putCacheContent

    /*
     * Returns the resource from the cache table, if we have any
     */
    protected function getCache($resourceid, $cachetype)
    {
        $tmp = $this->_conn->arrayQuery(
            'SELECT id, stamp, ttl, metadata FROM cache WHERE resourceid = :resourceid AND cachetype = :cachetype',
            [
                ':resourceid' => [$resourceid, PDO::PARAM_STR],
                ':cachetype'  => [$cachetype, PDO::PARAM_INT],
            ]
        );

        if (!empty($tmp)) {
            // Statistics are cached without metadata; unserialize('') warns, and that
            // warning would end up in the image output
            $metadata = ((string) $tmp[0]['metadata'] === '') ? false : unserialize($tmp[0]['metadata']);

            /*
             * Make sure the entry is not expired
             */
            if ($tmp[0]['ttl'] > 0) {
                if (($tmp[0]['stamp'] + $tmp[0]['ttl']) < time()) {
                    $this->removeCacheItem($tmp[0]['id'], $cachetype, $metadata);

                    return false;
                } // if
            } // if

            $tmp[0]['metadata'] = $metadata;
            $tmp[0]['content'] = $this->getCacheContent($tmp[0]['id'], $cachetype, $tmp[0]['metadata']);

            return $tmp[0];
        } // if

        // echo 'Cache miss for resourceid: ' . $resourceid . PHP_EOL;

        return false;
    }

    // getCache

    /*
     * Add a resource to the cache
     */
    protected function saveCache($resourceid, $cachetype, $metadata, $ttl, $content)
    {
        if ($metadata) {
            $serializedMetadata = serialize($metadata);
        } else {
            $serializedMetadata = false;
        } // else

        $this->_conn->exec(
            'UPDATE cache SET stamp = :stamp, metadata = :metadata, ttl = :ttl WHERE resourceid = :resourceid AND cachetype = :cachetype',
            [
                ':stamp'      => [time(), PDO::PARAM_INT],
                ':metadata'   => [$serializedMetadata, PDO::PARAM_STR],
                ':ttl'        => [$ttl, PDO::PARAM_INT],
                ':resourceid' => [$resourceid, PDO::PARAM_STR],
                ':cachetype'  => [$cachetype, PDO::PARAM_INT],
            ]
        );

        if ($this->_conn->rows() == 0) {
            $this->_conn->modify(
                'INSERT INTO cache(resourceid,cachetype,stamp,ttl,metadata) VALUES (:resourceid, :cachetype, :stamp, :ttl, :metadata)',
                [
                    ':resourceid' => [$resourceid, PDO::PARAM_STR],
                    ':cachetype'  => [$cachetype, PDO::PARAM_INT],
                    ':stamp'      => [time(), PDO::PARAM_INT],
                    ':ttl'        => [$ttl, PDO::PARAM_INT],
                    ':metadata'   => [$serializedMetadata, PDO::PARAM_STR],
                ]
            );
        } // if

        /*
         * Get the cache id
         */
        $cacheRow = $this->_conn->singleQuery(
            'SELECT id FROM cache WHERE resourceid = :resourceid AND cachetype = :cachetype',
            [
                ':resourceid' => [$resourceid, PDO::PARAM_STR],
                ':cachetype'  => [$cachetype, PDO::PARAM_INT],
            ]
        );

        /*
         * Actually store the contents on disk
         */
        if (!$this->putCacheContent($cacheRow, $cachetype, $content, $metadata)) {
            /*
             * If we couldn't store the cache result, we have to actually remove the
             * cache record again
             */
            $this->_conn->exec(
                'DELETE FROM cache WHERE resourceid = :resourceid AND cachetype = :cachetype',
                [
                    ':resourceid' => [$resourceid, PDO::PARAM_STR],
                    ':cachetype'  => [$cachetype, PDO::PARAM_INT],
                ]
            );

            return false;
        } else {
            return true;
        }
    }

    // saveCache

    /*
     * Refreshen the cache timestamp to prevent it from being stale
     */
    protected function updateCacheStamp($resourceid, $cachetype)
    {
        /*
         * We do not want to update the cache timestamp of items where
         * expiration is set as this could extend the lifetime of those items
         */
        $this->_conn->exec(
            'UPDATE cache SET stamp = :stamp WHERE resourceid = :resourceid AND cachetype = :cachetype AND ttl = 0',
            [
                ':stamp'      => [time(), PDO::PARAM_INT],
                ':resourceid' => [$resourceid, PDO::PARAM_STR],
                ':cachetype'  => [$cachetype, PDO::PARAM_INT],
            ]
        );
    }

    // updateCacheStamp

    /*
     * Retrieve a NZB from the cache
     */
    public function getCachedNzb($resourceId)
    {
        return $this->getCache($resourceId, $this::SpotNzb);
    }

    // getCachedNzb

    /*
     * Check if we have a NZB from the cache
     */
    public function hasCachedNzb($resourceId)
    {
        return $this->isCached($resourceId, $this::SpotNzb);
    }

    // hasCachedNzb

    /*
     * Update an NZB file from the cache
     */
    public function updateNzbCacheStamp($resourceId)
    {
        return $this->updateCacheStamp($resourceId, $this::SpotNzb);
    }

    // updateNzbCacheStamp

    /*
     * Save an NZB file into the cache
     */
    public function saveNzbCache($resourceId, $content, $performExpire)
    {
        if ($performExpire) {
            $ttl = 7 * 24 * 60 * 60;
        } else {
            $ttl = 0;
        } // else

        return $this->saveCache($resourceId, $this::SpotNzb, false, $ttl, $content);
    }

    // saveNzbCache

    /*
     * Retrieve a HTTP resource from the cache
     */
    public function getCachedHttp($resourceId)
    {
        return $this->getCache($resourceId, $this::Web);
    }

    // getCachedHttp

    /*
     * Check if we have a HTTP resource from the cache
     */
    public function hasCachedHttp($resourceId)
    {
        return $this->isCached($resourceId, $this::Web);
    }

    // hasCachedHttp

    /*
     * Update an HTTP resource from the cache
     */
    public function updateHttpCacheStamp($resourceId)
    {
        return $this->updateCacheStamp($resourceId, $this::Web);
    }

    // updateHttpCacheStamp

    /*
     * Save an HTTP resource into the cache
     */
    public function saveHttpcache($resourceId, $content)
    {
        return $this->saveCache($resourceId, $this::Web, false, 0, $content);
    }

    // saveHttpcache

    /*
     * Retrieve a image resource from the cache
     */
    public function getCachedSpotImage($resourceId)
    {
        return $this->getCache($resourceId, $this::SpotImage);
    }

    // getCachedSpotImage

    /*
     * Check if we have an image resource from the cache
     */
    public function hasCachedSpotImage($resourceId)
    {
        return $this->isCached($resourceId, $this::SpotImage);
    }

    // getCachedSpotImage

    /*
     * Update an image resource from the cache
     */
    public function updateSpotImageCacheStamp($resourceId, $metadata)
    {
        return $this->updateCacheStamp($resourceId, $this::SpotImage);
    }

    // updateSpotImageCacheStamp

    /*
     * Save an image resource into the cache
     */
    public function saveSpotImageCache($resourceId, $metadata, $content, $performExpire)
    {
        if ($performExpire) {
            $ttl = 7 * 24 * 60 * 60;
        } else {
            $ttl = 0;
        } // else

        return $this->saveCache($resourceId, $this::SpotImage, $metadata, $ttl, $content);
    }

    // saveSpotImagecache

    /*
     * Retrieve a statistics count from the cache
     */
    public function getCachedStats($resourceId)
    {
        $tmpStats = $this->getCache($resourceId, $this::Statistics);
        if ($tmpStats !== false) {
            $tmpStats['content'] = $tmpStats['content'];

            return $tmpStats;
        } else {
            return false;
        } // if
    }

    // getCachedStats

    /*
     * Checks if we have statistics count from the cache
     */
    public function hasCachedStats($resourceId)
    {
        return $this->isCached($resourceId, $this::Statistics);
    }

    // hasCachedStats

    /*
     * Update an statistics resource from the cache
     */
    public function updateStatsCacheStamp($resourceId)
    {
        return $this->updateCacheStamp($resourceId, $this::Statistics);
    }

    // updateStatsCacheStamp

    /*
     * Save an statistics resource into the cache
     */
    public function saveStatsCache($resourceId, $content)
    {
        return $this->saveCache($resourceId, $this::Statistics, false, 0, serialize($content));
    }

    // saveStatsCache

    /*
     * Returns an translater token from the cache
     */
    public function getCachedTranslaterToken($resourceId)
    {
        $tmpCache = $this->getCache($resourceId, $this::TranslaterToken);

        if ($tmpCache === false) {
            return false;
        } // iuf

        /*
         * Make sure we don't return an translator token if its expired
         */
        if ($tmpCache['metadata'] < time()) {
            return false;
        } // if

        return $tmpCache;
    }

    // getCachedTranslaterToken

    /*
     * Saves an translater token into the cache
     */
    public function saveTranslaterTokenCache($resourceId, $expireTime, $content)
    {
        return $this->saveCache($resourceId, $this::TranslaterToken, $expireTime, 0, $content);
    }

    // saveTranslaterTokenCache

    /*
    * Retrieve a translated comment resource from the cache
     */
    public function getCachedTranslatedComments($resourceId, $language)
    {
        $tmpTranslations = $this->getCache($resourceId.'_'.$language, $this::TranslatedComments);
        if ($tmpTranslations !== false) {
            return unserialize($tmpTranslations['content']);
        } else {
            return false;
        } // if
    }

    // getCachedTranslatedComments

    /*
     * Save an translated comment resource into the cache
     */
    public function saveTranslatedCommentCache($resourceId, $language, $translations)
    {
        return $this->saveCache(
            $resourceId.'_'.$language,
            $this::TranslatedComments,
            false,
            0,
            serialize($translations)
        );
    }

    // saveTranslatedCommentCache

    /**
     * Returns an array with per resourceid whether is
     * has a valid cache record. This can significantly
     * reduce the amount of queries we fire during retrieve.
     *
     * @param $resourceIdList
     *
     * @return array
     */
    public function getMassCacheRecords($resourceIdList)
    {
        if (count($resourceIdList) < 1) {
            return [];
        } // if

        // Prepare a list of values
        $idList = [];
        $msgIdList = $this->_conn->arrayValToIn($resourceIdList, 'Message-ID');

        if (!isset($msgIdList) || $msgIdList == '') {
            return [];
        } // if

        $rs = $this->_conn->arrayQuery(
            'SELECT resourceid, cachetype
                                            FROM cache
                                            WHERE resourceid IN ('.$msgIdList.')
                                            AND ((ttl = 0) OR ((ttl + stamp) >= :stamp))',
            [
                ':stamp' => [time(), PDO::PARAM_INT],
            ]
        );

        foreach ($rs as $msgids) {
            $idList[$msgids['cachetype']][$msgids['resourceid']] = 1;
        } // foreach

        return $idList;
    }

    // getMassCacheRecords
} // Dao_Base_Cache
