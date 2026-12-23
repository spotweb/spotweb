<?php

/**
 * NZB handler for configured commands.
 */

/**
 * Saves an NZB file locally and runs a configured command.
 */
class Services_NzbHandler_Runcommand extends Services_NzbHandler_abs
{
    /** @var string */
    private $localDir;

    /** @var string */
    private $command;

    /**
     * @param array{command: string, local_dir: string, prepare_action: string} $nzbHandling
     */
    public function __construct(
        Services_Settings_Container $settings,
        array $nzbHandling
    ) {
        parent::__construct($settings, 'Runcommand', 'Run', $nzbHandling);

        $this->command = $nzbHandling['command'];
        if (empty($this->command)) {
            throw new InvalidArgumentException(
                "command in handler is empty but 'runcommand' option chosen!"
            );
        } // if

        $this->localDir = $nzbHandling['local_dir'];
        if (empty($this->localDir)) {
            throw new InvalidLocalDirException(
                'Unable to save NZB file, local dir in config is empty'
            );
        } // if
    }

    /**
     * @param array{title: string, category: int|string, subcata: string, subcatb: string,
     *     subcatc: string, subcatd: string, subcatz: string} $fullspot
     * @param array<int, array<string, mixed>> $nzblist NZBs to save
     *
     * @return void
     */
    public function processNzb($fullspot, $nzblist)
    {
        $nzb = $this->prepareNzb($fullspot, $nzblist);

        $path = $this->makeNzbLocalPath($fullspot, $this->localDir);
        $filename = $path.$nzb['filename'];

        if (file_put_contents($filename, $nzb['nzb']) === false) {
            throw new InvalidLocalDirException(
                'Unable to write NZB file to: '.$filename
            );
        } // if

        // The title comes from Usenet: strip shell characters before it reaches exec()
        $cmdToRun = str_replace('$SPOTTITLE', $this->cleanForFileSystem($fullspot['title']), $this->command);
        $cmdToRun = str_replace('$NZBPATH', $filename, $cmdToRun);

        exec($cmdToRun, $saveOutput, $status);

        if ($status !== 0) {
            throw new RuntimeException('Unable to execute program: '.$cmdToRun);
        } // if
    }
}
