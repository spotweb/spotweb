<?php

class SpotPage_editfilter extends SpotPage_Abs
{
    private $_editFilterForm;
    private $_filterId;
    private $_orderList;
    private $_search;
    private $_sorton;
    private $_sortorder;
    private $_data;

    public function __construct(Dao_Factory $daoFactory, Services_Settings_Container $settings, array $currentSession, array $params)
    {
        parent::__construct($daoFactory, $settings, $currentSession);
        $this->_editFilterForm = $params['editfilterform'];
        $this->_filterId = $params['filterid'];
        $this->_orderList = $params['orderfilterslist'];
        $this->_search = $params['search'];
        $this->_sorton = $params['sorton'];
        $this->_sortorder = $params['sortorder'];
        $this->_data = $params['data'];
    }

    // ctor

    public function render()
    {
        $result = new Dto_FormResult('notsubmitted');

        // Make sure the user has the appropriate rights
        $this->_spotSec->fatalPermCheck(SpotSecurity::spotsec_keep_own_filters, '');

        // Instantiate the SpotUser system
        $svcUserFilter = new Services_User_Filters($this->_daoFactory, $this->_settings);
        $spotFilter = $svcUserFilter->getFilter($this->_currentSession['user']['userid'], $this->_filterId);

        // set the page title
        $this->_pageTitle = 'spot: filters';

        /*
         * bring the forms' action into the local scope for
         * easier access
         */
        $formAction = $this->_editFilterForm['action'];

        // Are we submitting this form, or just rendering it?
        if (!empty($formAction)) {
            switch ($formAction) {
                case 'removefilter':
                    $result = $svcUserFilter->removeFilter($this->_currentSession['user']['userid'], $this->_filterId);

                    break;
                    // case 'removefilter'

                case 'discardfilters':
                    $result = $svcUserFilter->resetFilterList($this->_currentSession['user']['userid']);

                    break;
                    // case 'discardfilters'

                case 'setfiltersasdefault':
                    $this->_spotSec->fatalPermCheck(SpotSecurity::spotsec_set_filters_as_default, '');

                    $result = $svcUserFilter->setFiltersAsDefault($this->_currentSession['user']['userid']);

                    break;
                    // case 'setfiltersasdefault'

                case 'exportfilters':
                    $result = $svcUserFilter->filtersToXml($svcUserFilter->getPlainFilterList($this->_currentSession['user']['userid'], 'filter'));

                    break;
                    // case 'exportfilters'

                case 'importfilters':
                    $uploadHandler = new Services_Providers_FileUpload('editfilterform', 'filterimport');

                    // Sent from a script (nova): answer with a result instead of pop-ups and a redirect
                    if (!empty($this->_editFilterForm['json'])) {
                        if (!$uploadHandler->isUploaded()) {
                            $result->addError(_("Filter hasn't been uploaded"));
                        } elseif (!$uploadHandler->success()) {
                            $result->addError(_('Error uploading filters').': '.$uploadHandler->errorText());
                        } else {
                            $result = $svcUserFilter->importFilters(
                                $this->_currentSession['user']['userid'],
                                file_get_contents($uploadHandler->getTempName()),
                                (isset($this->_editFilterForm['importmode']) && ($this->_editFilterForm['importmode'] == 'append'))
                            );
                        } // else

                        break;
                    } // if

                    if ($uploadHandler->isUploaded()) {
                        if ($uploadHandler->success()) {
                            try {
                                $xml = file_get_contents($uploadHandler->getTempName());
                                $importResult = $svcUserFilter->importFilters($this->_currentSession['user']['userid'], $xml, false);
                                if (!$importResult->isSuccess()) {
                                    throw new Exception(implode(' ', $importResult->getErrors()));
                                } // if
                                echo '<script language = "javascript">';
                                echo 'alert("Successfully imported filters!")';
                                echo '</script>';
                                echo '<script language = "javascript">';
                                echo 'window.location.href = "?page=edituserprefs&userid='.$this->_currentSession['user']['userid'].'"';
                                echo '</script>';
                            } catch (Exception $x) {
                                echo '<script language = "javascript">';
                                echo 'alert("Spotwebfilters file invalid.")';
                                echo '</script>';
                                echo '<script language = "javascript">';
                                echo 'window.location.href = "?page=edituserprefs&userid='.$this->_currentSession['user']['userid'].'"';
                                echo '</script>';
                            } // catch
                        } else {
                            echo '<script language = "javascript">';
                            echo 'alert("Error uploading filters: '.$uploadHandler->errorText().'")';
                            echo '</script>';
                            echo '<script language = "javascript">';
                            echo 'window.location.href = "?page=edituserprefs&userid='.$this->_currentSession['user']['userid'].'"';
                            echo '</script>';
                        } // else
                    } else {
                        $result->addError(_("Filter hasn't been uploaded"));
                    } // else

                    break;
                    // case 'importfilters'

                case 'addfilter':
                    // A new filter goes at the end of the list, or of the filter it is added under
                    $filter = $this->_editFilterForm;
                    $filter['valuelist'] = explode('&', (string) $filter['valuelist']);
                    $filter['torder'] = 999;
                    $filter['tparent'] = isset($filter['tparent']) ? (int) $filter['tparent'] : 0;
                    $filter['children'] = [];
                    $filter['filtertype'] = 'filter';
                    $filter['enablenotify'] = isset($filter['enablenotify']) ? true : false;

                    // and actually add the filter
                    $result = $svcUserFilter->addFilter($this->_currentSession['user']['userid'], $filter);

                    break;
                    // case 'addfilter'

                case 'reorder':
                    /*
                     * The nestedSortable jquery widget will not pass an explicit sorting, we
                     * add it ourselves using the order of the elements we are given
                     */
                    $result = $svcUserFilter->reorderFilters($this->_currentSession['user']['userid'], $this->_orderList);
                    break;
                    // case 'reorder'

                case 'changefilter':
                    // Retrieve the filter we want to edit
                    $this->_editFilterForm['id'] = $this->_filterId;

                    // An unticked checkbox isn't sent: without this, notifications could not be turned off
                    $this->_editFilterForm['enablenotify'] = isset($this->_editFilterForm['enablenotify']);
                    if (!empty($this->_editFilterForm['editcontents'])) {
                        $this->_editFilterForm['valuelist'] = explode('&', (string) $this->_editFilterForm['valuelist']);
                    } // if

                    $result = $svcUserFilter->changeFilter(
                        $this->_currentSession['user']['userid'],
                        $this->_editFilterForm
                    );

                    break;
                    // case 'changefilter'

                case 'duplicatefilter':
                    $result = $svcUserFilter->duplicateFilter($this->_currentSession['user']['userid'], $this->_filterId);

                    break;
                    // case 'duplicatefilter'

                case 'countfilter':
                    $result = $svcUserFilter->countFilterSpots(
                        $this->_currentSession,
                        isset($this->_editFilterForm['tree']) ? $this->_editFilterForm['tree'] : '',
                        explode('&', isset($this->_editFilterForm['valuelist']) ? (string) $this->_editFilterForm['valuelist'] : '')
                    );

                    break;
                    // case 'countfilter'
            } // switch
        } // if

        //- display stuff -#
        $this->template('editfilter', ['filter' => $spotFilter,
            'sorton'                            => $this->_sorton,
            'sortorder'                         => $this->_sortorder,
            'sortby'                            => $this->_sorton,
            'sortdir'                           => $this->_sortorder,
            'lastformaction'                    => $formAction,
            'result'                            => $result,
            'data'                              => $this->_data,
            'jsonresult'                        => !empty($this->_editFilterForm['json']),
            'http_referer'                      => $this->_editFilterForm['http_referer'], ]);
    }

    // render
} // class SpotPage_editfilter
