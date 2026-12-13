<?php

class SpotPage_retrievestatus extends SpotPage_Abs
{
    private $_since;

    // since: the highest spot id the page knew about; newspots counts the spots added after it
    public function __construct(Dao_Factory $daoFactory, Services_Settings_Container $settings, array $currentSession, $since = 0)
    {
        parent::__construct($daoFactory, $settings, $currentSession);
        $this->_since = (int) $since;
    }

    public function render()
    {
        $this->_spotSec->fatalPermCheck(SpotSecurity::spotsec_retrieve_spots, '');

        $conn = $this->_daoFactory->getConnection();
        $lock = Services_Retriever_CommandLock::forRetrieve($conn);

        $this->sendExpireHeaders(true);
        $this->sendContentTypeHeader('json');

        echo json_encode([
            'running'    => $lock->isHeld(),
            'lastupdate' => (int) $this->_daoFactory->getUsenetStateDao()->getLastUpdate(Dao_UsenetState::State_Spots),
            'newspots'   => (int) $conn->singleQuery('SELECT COUNT(*) FROM spots WHERE id > :since', [':since' => [$this->_since, PDO::PARAM_INT]]),
        ]);
    }

    // render()
} // SpotPage_retrievestatus
