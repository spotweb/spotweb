<?php

use PHPUnit\Framework\TestCase;

class ServicesUserRecordTmdbCardPrefTest extends TestCase
{
    private function cleanse(array $prefs, array $anonSkel)
    {
        $svc = (new ReflectionClass(Services_User_Record::class))->newInstanceWithoutConstructor();

        return $svc->cleanseUserPreferences($prefs, $anonSkel, []);
    }

    public function testSubmittedValueIsKept()
    {
        $this->assertSame('0', $this->cleanse(['show_tmdb_card' => '0'], ['show_tmdb_card' => true])['show_tmdb_card']);
        $this->assertSame('1', $this->cleanse(['show_tmdb_card' => '1'], ['show_tmdb_card' => false])['show_tmdb_card']);
    }

    // Installs that have not run the upgrade yet have no default for it
    public function testSettingSurvivesWithoutDefault()
    {
        $this->assertSame('0', $this->cleanse(['show_tmdb_card' => '0'], [])['show_tmdb_card']);
        $this->assertTrue($this->cleanse([], [])['show_tmdb_card']);
    }
}
