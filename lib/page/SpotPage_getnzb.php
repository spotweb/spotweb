<?php

require_once __DIR__.'/../services/Nntp/Services_Nntp_ClientPool.php';
require_once __DIR__.'/../services/Nntp/Services_Nntp_SpotReader.php';

class SpotPage_getnzb extends SpotPage_Abs
{
    private $_messageid;
    private $_messageids;
    private $_action;
    private $_password;
    private $_category;

    public function __construct(Dao_Factory $daoFactory, Services_Settings_Container $settings, array $currentSession, array $params)
    {
        parent::__construct($daoFactory, $settings, $currentSession);
        $this->_messageid = $params['messageid'];
        $this->_messageids = isset($params['messageids']) ? $params['messageids'] : null;
        $this->_action = $params['action'];
        $this->_password = isset($params['password']) && is_string($params['password']) ? $params['password'] : null;
        $this->_category = isset($params['category']) && is_string($params['category']) ? $params['category'] : '';
    }

    // ctor

    public function render()
    {
        // Check the users' basic rights
        $this->_spotSec->fatalPermCheck(SpotSecurity::spotsec_retrieve_nzb, '');

        /*
         * If the user has configured download integration, make sure the user has
         * permission for this specific download integration
         */
        if ($this->_action != 'display') {
            $this->_spotSec->fatalPermCheck(SpotSecurity::spotsec_download_integration, $this->_action);
        } // if

        /*
         * Create the different NNTP components
         */
        $svcBinSpotReading = new Services_Nntp_SpotReader(Services_Nntp_ClientPool::pool($this->_settings, 'bin'));
        $svcTextSpotReading = new Services_Nntp_SpotReader(Services_Nntp_ClientPool::pool($this->_settings, 'hdr'));
        $svcProvNzb = new Services_Providers_Nzb($this->_daoFactory->getCacheDao(), $svcBinSpotReading);
        $svcProvSpot = new Services_Providers_FullSpot($this->_daoFactory->getSpotDao(), $svcTextSpotReading);

        // We do not want NZB files to be cached on the client
        $this->sendExpireHeaders(true);

        try {
            if ($this->_action == 'display') {
                $this->sendContentTypeHeader('nzb');
            } // if

            $svcActnNzb = new Services_Actions_DownloadNzb($this->_settings, $this->_daoFactory);
            $svcActnNzb->handleNzbAction(
                Services_Actions_DownloadNzb::resolveMessageIds($this->_messageid, $this->_messageids),
                $this->_currentSession,
                $this->_action,
                $svcProvSpot,
                $svcProvNzb,
                $this->_password,
                $this->_category
            );

            if ($this->_action != 'display') {
                $this->sendContentTypeHeader('json');

                $result = new Dto_FormResult('success');
                $this->template('jsonresult', ['result' => $result]);
            } // if
        } catch (Exception $x) {
            $this->sendContentTypeHeader('json');

            $result = new Dto_FormResult('notsubmitted');
            $result->addError($x->getMessage());
            $this->template('jsonresult', ['result' => $result]);
        } // catch
    }

    // render
} // SpotPage_getnzb
