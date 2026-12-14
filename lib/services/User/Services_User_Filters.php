<?php

class Services_User_Filters
{
    private $_userDao;
    private $_daoFactory;
    private $_settings;

    public function __construct(Dao_Factory $daoFactory, Services_Settings_Container $settings)
    {
        $this->_daoFactory = $daoFactory;
        $this->_settings = $settings;

        $this->_userDao = $daoFactory->getUserDao();
    }

    // ctor

    /*
     * Retrieves an unformatted filterlist
     */
    public function getPlainFilterList($userId, $filterType)
    {
        return $this->_daoFactory->getUserFilterDao()->getPlainFilterList($userId, $filterType);
    }

    // get PlainFilterList

    /*
     * Retrieves a list of filters (in an hierarchical list)
     */
    public function getFilterList($userId, $filterType)
    {
        return $this->_daoFactory->getUserFilterDao()->getFilterList($userId, $filterType);
    }

    // getFilterList

    /*
     * Retrieves one specific filter
     */
    public function getFilter($userId, $filterId)
    {
        return $this->_daoFactory->getUserFilterDao()->getFilter($userId, $filterId);
    }

    // getFilter

    /*
     * Changes a filter. Its categories, conditions and sort only change
     * when the form sends them (editcontents)
     */
    public function changeFilter($userId, $filterForm)
    {
        $current = $this->getFilter($userId, $filterForm['id']);
        if ($current === false) {
            $result = new Dto_FormResult();
            $result->addError(_('This filter does not exist'));

            return $result;
        } // if

        $editContents = !empty($filterForm['editcontents']);
        if (!$editContents) {
            unset($filterForm['tree'], $filterForm['valuelist'], $filterForm['sorton'], $filterForm['sortorder']);
        } // if

        $filter = array_merge($current, $filterForm);
        list($filter, $result) = $this->validateFilter($filter, $editContents);

        // No errors found? add it to the datbase
        if ($result->isSuccess()) {
            $this->_daoFactory->getUserFilterDao()->updateFilter($userId, $filter);
        } // if

        return $result;
    }

    // changeFilter

    /*
     * Validates a filter; $checkContents also checks its categories, conditions and sort
     */
    public function validateFilter($filter, $checkContents = true)
    {
        $result = new Dto_FormResult();

        // Forms are UTF-8; only convert what isn't (converting UTF-8 again garbled accents)
        $title = (string) $filter['title'];
        if (!mb_check_encoding($title, 'UTF-8')) {
            $title = mb_convert_encoding($title, 'UTF-8', 'ISO-8859-1');
        } // if
        $filter['title'] = trim($title, " \t\n\r\0\x0B");

        // Make sure a filter name is valid
        if (mb_strlen($filter['title'], 'UTF-8') < 2) {
            $result->addError(_('Invalid filter name'));
        } elseif (mb_strlen($filter['title'], 'UTF-8') > 128) {
            $result->addError(_('The filter name is too long'));
        } // if

        if (!preg_match('/^[a-z0-9_]{1,64}(\.png)?$/i', (string) $filter['icon'])) {
            $filter['icon'] = 'custom';
        } // if

        // Stored values come as one string, form and import values as a list
        $valueList = isset($filter['valuelist']) ? $filter['valuelist'] : [];
        if (!is_array($valueList)) {
            $valueList = ($valueList === '') ? [] : explode('&', $valueList);
        } // if
        $filter['valuelist'] = array_values(array_filter($valueList, function ($value) {
            return ($value !== '') && ($value !== 'NULL');
        }));

        if ($checkContents) {
            $filter['tree'] = (string) $filter['tree'];
            if (!preg_match('/^[a-z0-9_,~!]*$/', $filter['tree'])) {
                $result->addError(_('Invalid categories'));
            } // if

            $validSortFields = ['', 'title', 'poster', 'stamp', 'commentcount', 'spotrating', 'filesize', 'category', 'subcata'];
            $filter['sorton'] = strtolower((string) $filter['sorton']);
            if (!in_array($filter['sorton'], $validSortFields, true)) {
                $filter['sorton'] = '';
            } // if
            $filter['sortorder'] = ($filter['sorton'] === '') ? '' : ((strtoupper((string) $filter['sortorder']) === 'ASC') ? 'ASC' : 'DESC');
        } // if

        return [$filter, $result];
    }

    // validateFilter

    /*
     * Adds a filter to a user, at the end of the list or of its parent
     */
    public function addFilter($userId, $filter)
    {
        list($filter, $result) = $this->validateFilter($filter);

        $filter['children'] = isset($filter['children']) ? $filter['children'] : [];
        $filter['tparent'] = isset($filter['tparent']) ? (int) $filter['tparent'] : 0;
        if (($filter['tparent'] != 0) && ($this->getFilter($userId, $filter['tparent']) === false)) {
            $result->addError(_('This filter does not exist'));
        } // if

        // No errors found? add it to the datbase
        if ($result->isSuccess()) {
            $result->addData('filterid', $this->_daoFactory->getUserFilterDao()->addFilter($userId, $filter));
        } // if

        return $result;
    }

    // addFilter

    /*
     * Copies a filter, with its sub-filters, to right after itself
     */
    public function duplicateFilter($userId, $filterId)
    {
        $result = new Dto_FormResult();

        $source = $this->findInTree($this->getFilterList($userId, 'filter'), $filterId);
        if ($source === null) {
            $result->addError(_('This filter does not exist'));

            return $result;
        } // if

        $copy = $source;
        $copy['title'] = mb_substr(sprintf(_('%s (copy)'), $source['title']), 0, 128, 'UTF-8');
        $newId = $this->_daoFactory->getUserFilterDao()->addFilter($userId, $copy);

        // Renumber the siblings so the copy sits right after the original
        $siblings = [];
        foreach ($this->getPlainFilterList($userId, 'filter') as $filter) {
            if (($filter['tparent'] == $source['tparent']) && ($filter['id'] != $newId)) {
                $siblings[] = $filter;
                if ($filter['id'] == $source['id']) {
                    $siblings[] = $this->getFilter($userId, $newId);
                } // if
            } // if
        } // foreach

        foreach ($siblings as $order => $filter) {
            if ($filter['torder'] != $order) {
                $filter['torder'] = $order;
                $this->_daoFactory->getUserFilterDao()->updateFilter($userId, $filter);
            } // if
        } // foreach

        $result->addData('filterid', $newId);

        return $result;
    }

    // duplicateFilter

    private function findInTree($filterList, $filterId)
    {
        foreach ($filterList as $filter) {
            if ($filter['id'] == $filterId) {
                return $filter;
            } // if

            $found = $this->findInTree($filter['children'], $filterId);
            if ($found !== null) {
                return $found;
            } // if
        } // foreach

        return null;
    }

    // findInTree

    /*
     * Counts the spots a filter (its categories and URL-encoded conditions) selects
     */
    public function countFilterSpots(array $currentSession, $tree, array $valueList)
    {
        $result = new Dto_FormResult();

        if (!preg_match('/^[a-z0-9_,~!]*$/', (string) $tree)) {
            $result->addError(_('Invalid categories'));

            return $result;
        } // if

        $svcSearchQp = new Services_Search_QueryParser($this->_daoFactory->getConnection());
        $parsedSearch = $svcSearchQp->filterToQuery(
            ['tree' => (string) $tree, 'value' => array_map('urldecode', $valueList)],
            [],
            $currentSession,
            $this->getIndexFilter($currentSession['user']['userid'])
        );

        $additionalTableList = '';
        foreach ($parsedSearch['additionalTables'] as $additionalTable) {
            $additionalTableList = ', '.$additionalTable.$additionalTableList;
        } // foreach

        $result->addData('count', (int) $this->_daoFactory->getSpotDao()->getSpotCount($parsedSearch['filter'], $additionalTableList));

        return $result;
    }

    // countFilterSpots

    /*
     * Imports filters from an exported XML file: replaces the user's filters, or adds them after them
     */
    public function importFilters($userId, $xmlStr, $append)
    {
        $result = new Dto_FormResult();

        try {
            // getData('filters') gives all data when the list is empty
            $data = $this->xmlToFilters($xmlStr)->getData();
            $filterList = isset($data['filters']) ? $data['filters'] : [];
        } catch (Exception $x) {
            $filterList = [];
        } // catch

        // Never wipe the current filters for a file that has none
        if (empty($filterList)) {
            $result->addError(_('This file contains no Spotweb filters'));

            return $result;
        } // if

        // Imported filters get the same checks as filters made here
        $filterList = $this->validateFilterTree($filterList, $result);
        if (!$result->isSuccess()) {
            return $result;
        } // if

        if (!$append) {
            $this->setFilterList($userId, $filterList);
        } else {
            // After the last filter (new filters get order 999)
            $order = 0;
            foreach ($this->getFilterList($userId, 'filter') as $existing) {
                $order = max($order, (int) $existing['torder'] + 1);
            } // foreach
            foreach ($filterList as $filter) {
                $filter['tparent'] = 0;
                $filter['torder'] = $order++;
                $this->_daoFactory->getUserFilterDao()->addFilter($userId, $filter);
            } // foreach
        } // else

        $result->addInfo(_('The filters have been imported'));

        return $result;
    }

    // importFilters

    private function validateFilterTree(array $filterList, Dto_FormResult $result)
    {
        foreach ($filterList as $key => $filter) {
            list($filter, $filterResult) = $this->validateFilter($filter);
            foreach ($filterResult->getErrors() as $error) {
                $result->addError(sprintf('%s: %s', $filter['title'], $error));
            } // foreach

            $filter['filtertype'] = 'filter';
            $filter['children'] = $this->validateFilterTree(isset($filter['children']) ? $filter['children'] : [], $result);
            $filterList[$key] = $filter;
        } // foreach

        return $filterList;
    }

    // validateFilterTree

    /*
     * Reorder filters
     */
    public function reorderFilters($userId, $filterOrder)
    {
        $orderCounter = 0;
        foreach ($filterOrder as $id => $parent) {
            $spotFilter = $this->getFilter($userId, $id);

            /*
             * If either the order or the filterhierarchy is changed, we
             * need to update the filter
             */
            if (($spotFilter['torder'] != $orderCounter) || ($spotFilter['tparent'] != $parent)) {
                $spotFilter['torder'] = (int) $orderCounter;
                $spotFilter['tparent'] = (int) $parent;
                $this->changeFilter($userId, $spotFilter);
            } // if

            $orderCounter++;
        } // foreach

        return new Dto_FormResult('success');
    }

    // reorderFilters

    /*
     * Retrieves the users' index filter
     */
    public function getIndexFilter($userId)
    {
        /*
         * The users' index filter is usually retrieved two or
         * thee times for the index page, make sure we don't approach
         * the database that many times
         */
        $userIndexFilter = $this->_daoFactory->getUserFilterDao()->getUserIndexFilter($userId);

        if ($userIndexFilter === false) {
            return ['tree' => ''];
        } else {
            return $userIndexFilter;
        } // else
    }

    // getIndexFilter

    /*
     * Flter out all erotic spots on the indx page
     */
    public function setEroticIndexFilter($userId)
    {
        $this->setIndexFilter(
            $userId,
            ['valuelist'       => [],
                'title'        => 'Index filter',
                'torder'       => 999,
                'tparent'      => 0,
                'children'     => [],
                'filtertype'   => 'index_filter',
                'sorton'       => '',
                'sortorder'    => '',
                'enablenotify' => false,
                'icon'         => 'spotweb.png',
                'tree'         => '~cat0_z3', ]
        );
    }

    // setEroticIndexFilter

    /*
     * Add user's index filter
     */
    private function setIndexFilter($userId, $filter)
    {
        // There can only be one
        $this->removeIndexFilter($userId);

        // and actually add the index filter
        $filter['filtertype'] = 'index_filter';
        $this->_daoFactory->getUserFilterDao()->addFilter($userId, $filter);
    }

    // addIndexFilter

    /*
     * Remove an index filter
     */
    public function removeIndexFilter($userId)
    {
        $tmpFilter = $this->_daoFactory->getUserFilterDao()->getUserIndexFilter($userId);

        if (!empty($tmpFilter)) {
            $this->_daoFactory->getUserFilterDao()->deleteFilter($userId, $tmpFilter['id'], 'index_filter');
        } // if
    }

    // removeIndexFilter

    /*
     * Removes a userfilter
     */
    public function removeFilter($userId, $filterId)
    {
        $this->_daoFactory->getUserFilterDao()->deleteFilter($userId, $filterId, 'filter');

        return new Dto_FormResult('success');
    }

    // removeFilter

    /*
     * Removes all existing filters for a user, and reset its
     * filerlist to the one for the system defined anonymous account
     */
    public function resetFilterList($userId)
    {
        // Remove all filters
        $this->_daoFactory->getUserFilterDao()->removeAllFilters($userId);

        // and copy them back from the userlist
        $this->_daoFactory->getUserFilterDao()->copyFilterList($this->_settings->get('nonauthenticated_userid'), $userId);

        return new Dto_FormResult('success');
    }

    // resetFilterList

    /*
     * Set the filterlist as specified
     */
    public function setFilterList($userId, $filterList)
    {
        // remove all existing filters
        $this->_daoFactory->getUserFilterDao()->removeAllFilters($userId);

        // and add the filters from the list
        foreach ($filterList as $filter) {
            $this->_daoFactory->getUserFilterDao()->addFilter($userId, $filter);
        } // foreach
    }

    // setFilterList

    /*
     * Copy the filters from a specific user to be the
     * default filters
     */
    public function setFiltersAsDefault($userId)
    {
        // Remove all filters for the Anonymous user
        $this->_daoFactory->getUserFilterDao()->removeAllFilters($this->_settings->get('nonauthenticated_userid'));

        // and copy them from the specified user to anonymous
        $this->_daoFactory->getUserFilterDao()->copyFilterList($userId, $this->_settings->get('nonauthenticated_userid'));

        return new Dto_FormResult('success');
    }

    // setFiltersAsDefault

    /*
     * Converts a list of filters to an XML record which should
     * be interchangeable
     */
    public function filtersToXml($filterList)
    {
        $svcSearchQP = new Services_Search_QueryParser($this->_daoFactory->getConnection());

        // create the XML document
        $doc = new DOMDocument('1.0', 'utf-8');
        $doc->formatOutput = true;

        $mainElm = $doc->createElement('spotwebfilter');
        $mainElm->appendChild($doc->createElement('version', '1.0'));
        $mainElm->appendChild($doc->createElement('generator', 'SpotWeb v'.SPOTWEB_VERSION));
        $doc->appendChild($mainElm);

        $filterListElm = $doc->createElement('filters');

        foreach ($filterList as $filter) {
            $filterElm = $doc->createElement('filter');

            $filterElm->appendChild($doc->createElement('id', $filter['id']));
            $filterElm->appendChild($doc->createElement('title', $filter['title']));
            $filterElm->appendChild($doc->createElement('icon', $filter['icon']));
            $filterElm->appendChild($doc->createElement('parent', $filter['tparent']));
            $filterElm->appendChild($doc->createElement('order', $filter['torder']));
            $filterElm->appendChild($doc->createElement('enablenotify', $filter['enablenotify']));

            /*
             * Now add the tree. We get the list of filters as a tree, but we
             * want to keep the XML as clean as possible so we try to compress it.
             *
             * First we have to extract the tree to a list of selections, strongnots
             * and excludes
             */
            $dynaList = explode(',', $filter['tree']);
            list($categoryList, $strongNotList) = $svcSearchQP->prepareCategorySelection($dynaList);
            $treeList = explode(',', $svcSearchQP->compressCategorySelection($categoryList, $strongNotList));
            $tree = $doc->createElement('tree');
            foreach ($treeList as $treeItem) {
                if (!empty($treeItem)) {
                    // determine what type of element this is
                    $treeType = 'include';
                    if ($treeItem[0] == '~') {
                        $treeType = 'strongnot';
                        $treeItem = substr($treeItem, 1);
                    } elseif ($treeItem[1] == '!') {
                        $treeType = 'exclude';
                        $treeItem = substr($treeItem, 1);
                    } // else

                    // and create the XML item
                    $treeElm = $doc->createElement('item', $treeItem);
                    $treeElm->setAttribute('type', $treeType);

                    if (!empty($treeItem)) {
                        $tree->appendChild($treeElm);
                    } // if
                } // if
            } // treeItems
            $filterElm->appendChild($tree);

            /*
             * Prepare the filtervalue list to make it usable for the XML
             */
            $tmpFilterValues = explode('&', $filter['valuelist']);
            $filterValueList = [];
            foreach ($tmpFilterValues as $filterValue) {
                $tmpFilter = explode(':', urldecode($filterValue));

                // and create the actual filter
                if (count($tmpFilter) >= 3) {
                    $filterValueList[] = ['fieldname' => $tmpFilter[0],
                        'operator'                    => $tmpFilter[1],
                        'booloper'                    => $tmpFilter[2],
                        'value'                       => implode(':', array_slice($tmpFilter, 3)), ];
                } // if
            } // foreach

            /*
             * Now add the filter items (text searches etc)
             */
            if (!empty($filterValueList)) {
                $valuesElm = $doc->createElement('values');
                foreach ($filterValueList as $filterValue) {
                    // Create the value XML item
                    $itemElm = $doc->createElement('item');
                    $itemElm->appendChild($doc->createElement('fieldname', $filterValue['fieldname']));
                    $itemElm->appendChild($doc->createElement('operator', $filterValue['operator']));
                    $itemElm->appendChild($doc->createElement('booloper', $filterValue['booloper']));
                    $itemElm->appendChild($doc->createElement('value', $filterValue['value']));

                    $valuesElm->appendChild($itemElm);
                } // foreach
                $filterElm->appendChild($valuesElm);
            } // if

            /*
             * Add the sorting items
             */
            if (!empty($filter['sorton'])) {
                $sortElm = $doc->createElement('sort');

                $itemElm = $doc->createElement('item');
                $itemElm->appendChild($doc->createElement('fieldname', $filter['sorton']));
                $itemElm->appendChild($doc->createElement('direction', $filter['sortorder']));

                $sortElm->appendChild($itemElm);
                $filterElm->appendChild($sortElm);
            } // if

            $filterListElm->appendChild($filterElm);
        } // foreach

        $mainElm->appendChild($filterListElm);

        /*
         * Create a new result object
         */
        $result = new Dto_FormResult('success');
        $result->addData('filters', $doc->saveXML());

        return $result;
    }

    // filtersToXml

    /*
     * Translates an XML string back to a list of filters
     */
    public function xmlToFilters($xmlStr)
    {
        $filterList = [];

        /*
         * Parse the XML file
         */
        $xml = @(new SimpleXMLElement($xmlStr));

        // We can only parse version 1.0 of the filters
        if ((string) $xml->version != '1.0') {
            $result = new Dto_FormResult('success');
            $result->addData('filters', []);

            return $result;
        } // if

        // and try to process all of the filters
        foreach ($xml->xpath('/spotwebfilter/filters/filter') as $filterItem) {
            $filter['id'] = (string) $filterItem->id;
            $filter['title'] = (string) $filterItem->title;
            $filter['icon'] = (string) $filterItem->icon;
            $filter['tparent'] = (string) $filterItem->parent;
            $filter['torder'] = (string) $filterItem->order;
            $filter['filtertype'] = 'filter';
            $filter['sorton'] = '';
            $filter['sortorder'] = '';
            $filter['tree'] = '';
            $filter['enablenotify'] = (string) $filterItem->enablenotify;
            $filter['children'] = [];

            /*
             * start with the tree items
             */
            $treeStr = '';
            foreach ($filterItem->xpath('tree/item') as $treeItem) {
                $treeType = (string) $treeItem->attributes()->type;
                if ($treeType == 'exclude') {
                    $treeStr .= ',!'.$treeItem[0];
                } elseif ($treeType == 'strongnot') {
                    $treeStr .= ',~'.$treeItem[0];
                } elseif ($treeType == 'include') {
                    $treeStr .= ','.$treeItem[0];
                } // if
            } // foreach

            if (strlen($treeStr) > 1) {
                $treeStr = substr($treeStr, 1);
            } // if

            $filter['tree'] = $treeStr;

            /*
             * now parse the values (textsearches etc)
             */
            $filterValues = [];
            foreach ($filterItem->xpath('values/item') as $valueItem) {
                if ((string) $valueItem->value != '') {
                    $filterValues[] = urlencode(
                        (string) $valueItem->fieldname.
                        ':'.
                        (string) $valueItem->operator.
                        ':'.
                        (string) $valueItem->booloper.
                        ':'.
                        (string) $valueItem->value
                    );
                } else {
                    $filterValues[] = urlencode(
                        (string) $valueItem->fieldname.
                        ':'.
                        (string) $valueItem->operator.
                        ':'.
                        (string) $valueItem->booloper
                    );
                }
            } // foreach
            $filter['valuelist'] = $filterValues;

            /*
             * Sorting elements are optional
             */
            if ($filterItem->sort) {
                $filter['sorton'] = (string) $filterItem->sort->item->fieldname;
                $filter['sortorder'] = (string) $filterItem->sort->item->direction;
            } // if

            $filterList[$filter['id']] = $filter;
        } // foreach

        // Build the tree from the top: sub-sub-filters also stayed at the top level before.
        // A filter whose parent isn't in the file goes to the top; parent loops are left out
        $childIds = [];
        foreach ($filterList as $id => $filter) {
            $parent = (($filter['tparent'] != $id) && isset($filterList[$filter['tparent']])) ? $filter['tparent'] : 0;
            $childIds[$parent][] = $id;
        } // foreach

        $build = function ($parentId, $depth) use (&$build, $childIds, $filterList) {
            $children = [];
            if (($depth > 16) || !isset($childIds[$parentId])) {
                return $children;
            } // if

            foreach ($childIds[$parentId] as $id) {
                $filter = $filterList[$id];
                $filter['children'] = $build($id, $depth + 1);
                $children[$id] = $filter;
            } // foreach
            uasort($children, function ($a, $b) {
                return (int) $a['torder'] - (int) $b['torder'];
            });

            return $children;
        };

        /*
         * Create a new result object
         */
        $result = new Dto_FormResult('success');
        $result->addData('filters', $build(0, 0));

        return $result;
    }

    // xmlToFilters
} // class Services_User_Filters
