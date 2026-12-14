<?php

use PHPUnit\Framework\TestCase;

class ServicesUserFiltersTest extends TestCase
{
    private $db;
    private $svc;

    protected function setUp(): void
    {
        $this->db = new dbeng_pdo_sqlite();
        $this->db->connect('', '', '', ':memory:', '', '');
        $this->db->rawExec("CREATE TABLE filters (id INTEGER PRIMARY KEY, userid INTEGER, filtertype TEXT DEFAULT '', title TEXT DEFAULT '',
            icon TEXT DEFAULT '', torder INTEGER DEFAULT 0, tparent INTEGER DEFAULT 0, tree TEXT, valuelist TEXT, sorton TEXT,
            sortorder TEXT, enablenotify INTEGER DEFAULT 0)");

        $factory = new Dao_Sqlite_Factory();
        $factory->setConnection($this->db);
        $this->svc = new Services_User_Filters($factory, $this->createMock(Services_Settings_Container::class));
    }

    private function add($title, $parent = 0, $extra = [])
    {
        $result = $this->svc->addFilter(5, array_merge([
            'title'        => $title,
            'icon'         => 'film',
            'torder'       => 999,
            'tparent'      => $parent,
            'tree'         => 'cat0_z0',
            'valuelist'    => ['Title%3A%3D%3ADEF%3Afoo'],
            'sorton'       => '',
            'sortorder'    => '',
            'enablenotify' => false,
            'filtertype'   => 'filter',
            'children'     => [],
        ], $extra));
        $this->assertTrue($result->isSuccess(), implode(', ', $result->getErrors()));

        return $result->getData('filterid');
    }

    private function titles(array $filterList)
    {
        $out = [];
        foreach ($filterList as $filter) {
            $out[] = $filter['title'].(empty($filter['children']) ? '' : ' ['.implode(', ', $this->titles($filter['children'])).']');
        }

        return $out;
    }

    public function testAccentedNamesAreNotGarbled()
    {
        $id = $this->add('Série');
        $this->assertSame('Série', $this->svc->getFilter(5, $id)['title']);

        $this->svc->changeFilter(5, ['id' => $id, 'title' => 'Séries & films']);
        $this->assertSame('Séries & films', $this->svc->getFilter(5, $id)['title']);
    }

    public function testChangeKeepsContentsUnlessAsked()
    {
        $id = $this->add('Movies');

        // The old dialogs only send the name, icon and notification
        $this->svc->changeFilter(5, ['id' => $id, 'title' => 'Films', 'tree' => 'cat1', 'valuelist' => []]);
        $filter = $this->svc->getFilter(5, $id);
        $this->assertSame('cat0_z0', $filter['tree']);
        $this->assertSame('Title%3A%3D%3ADEF%3Afoo', $filter['valuelist']);

        $result = $this->svc->changeFilter(5, [
            'id'           => $id,
            'title'        => 'Films',
            'editcontents' => 1,
            'tree'         => 'cat1,~cat1_a3',
            'valuelist'    => ['Tag%3A%3D%3ADEF%3Anl', ''],
            'sorton'       => 'stamp',
            'sortorder'    => 'asc',
        ]);
        $this->assertTrue($result->isSuccess());
        $filter = $this->svc->getFilter(5, $id);
        $this->assertSame('cat1,~cat1_a3', $filter['tree']);
        $this->assertSame('Tag%3A%3D%3ADEF%3Anl', $filter['valuelist']);
        $this->assertSame(['stamp', 'ASC'], [$filter['sorton'], $filter['sortorder']]);
    }

    public function testInvalidContentsAreRefused()
    {
        $id = $this->add('Movies');

        $result = $this->svc->changeFilter(5, ['id' => $id, 'title' => 'Films', 'editcontents' => 1, 'tree' => 'cat0"><script>', 'valuelist' => []]);
        $this->assertFalse($result->isSuccess());
        $this->assertSame('cat0_z0', $this->svc->getFilter(5, $id)['tree']);

        $this->assertFalse($this->svc->changeFilter(5, ['id' => $id, 'title' => str_repeat('x', 129)])->isSuccess());
        $this->assertFalse($this->svc->changeFilter(5, ['id' => 999, 'title' => 'Nope'])->isSuccess());

        // An unknown sort field is dropped, an odd icon becomes the plain one
        $this->svc->changeFilter(5, ['id' => $id, 'title' => 'Films', 'icon' => '../x', 'editcontents' => 1, 'tree' => '', 'valuelist' => [], 'sorton' => 'drop table', 'sortorder' => 'ASC']);
        $filter = $this->svc->getFilter(5, $id);
        $this->assertSame(['custom', '', ''], [$filter['icon'], $filter['sorton'], $filter['sortorder']]);
    }

    public function testAddUnderParent()
    {
        $parent = $this->add('Movies');
        $this->add('HD', $parent);

        $this->assertSame(['Movies [HD]'], $this->titles($this->svc->getFilterList(5, 'filter')));
        $orphan = $this->svc->addFilter(5, [
            'title'        => 'Orphan',
            'icon'         => 'film',
            'tparent'      => 12345,
            'tree'         => '',
            'valuelist'    => [],
            'sorton'       => '',
            'sortorder'    => '',
            'enablenotify' => false,
            'filtertype'   => 'filter',
        ]);
        $this->assertFalse($orphan->isSuccess());
    }

    public function testDuplicateGoesRightAfterTheOriginalWithItsChildren()
    {
        $first = $this->add('First');
        $this->add('Child', $first);
        $this->add('Second');

        $result = $this->svc->duplicateFilter(5, $first);
        $this->assertTrue($result->isSuccess());
        $this->assertSame(['First [Child]', 'First (copy) [Child]', 'Second'], $this->titles($this->svc->getFilterList(5, 'filter')));

        $copy = $this->svc->getFilter(5, $result->getData('filterid'));
        $this->assertSame(['cat0_z0', 'Title%3A%3D%3ADEF%3Afoo'], [$copy['tree'], $copy['valuelist']]);
    }

    public function testDeleteTakesSubFiltersAtAnyDepth()
    {
        $top = $this->add('Top');
        $mid = $this->add('Mid', $top);
        $this->add('Deep', $mid);
        $this->add('Other');

        $this->svc->removeFilter(5, $mid);
        $this->assertSame(['Top', 'Other'], $this->titles($this->svc->getFilterList(5, 'filter')));
        $this->assertSame(2, (int) $this->db->singleQuery('SELECT COUNT(*) FROM filters'));
    }

    private function xml($filters)
    {
        return '<?xml version="1.0" encoding="utf-8"?><spotwebfilter><version>1.0</version><filters>'.$filters.'</filters></spotwebfilter>';
    }

    private function xmlFilter($id, $title, $parent, $order, $tree = 'cat0')
    {
        return "<filter><id>$id</id><title>$title</title><icon>film</icon><parent>$parent</parent><order>$order</order>"
            ."<enablenotify>0</enablenotify><tree><item type=\"include\">$tree</item></tree></filter>";
    }

    public function testImportKeepsDeeperLevelsInPlace()
    {
        // Sub-sub-filters used to come back a second time at the top
        $xml = $this->xml($this->xmlFilter(1, 'Image', 0, 0).$this->xmlFilter(2, 'Books', 1, 0)
            .$this->xmlFilter(3, 'Dutch', 2, 0).$this->xmlFilter(4, 'English', 2, 1).$this->xmlFilter(5, 'Games', 0, 1));

        $this->assertSame(['Image [Books [Dutch, English]]', 'Games'], $this->titles($this->svc->xmlToFilters($xml)->getData('filters')));
    }

    public function testImportAppendsOrReplaces()
    {
        $this->add('Mine');
        $xml = $this->xml($this->xmlFilter(1, 'Imported', 0, 0).$this->xmlFilter(2, 'Sub', 1, 0));

        $this->assertTrue($this->svc->importFilters(5, $xml, true)->isSuccess());
        $this->assertSame(['Mine', 'Imported [Sub]'], $this->titles($this->svc->getFilterList(5, 'filter')));

        $this->assertTrue($this->svc->importFilters(5, $xml, false)->isSuccess());
        $this->assertSame(['Imported [Sub]'], $this->titles($this->svc->getFilterList(5, 'filter')));
    }

    public function testBadImportLeavesTheFiltersAlone()
    {
        $this->add('Mine');

        foreach (['<nope/>', 'not xml', $this->xml(''), $this->xml($this->xmlFilter(1, 'Evil', 0, 0, 'cat0&quot;&gt;x'))] as $bad) {
            $this->assertFalse($this->svc->importFilters(5, $bad, false)->isSuccess());
        }
        $this->assertSame(['Mine'], $this->titles($this->svc->getFilterList(5, 'filter')));
    }

    public function testReorderStillWorks()
    {
        $a = $this->add('AA');
        $b = $this->add('BB');

        $this->svc->reorderFilters(5, [$b => 0, $a => $b]);
        $this->assertSame(['BB [AA]'], $this->titles($this->svc->getFilterList(5, 'filter')));
        $this->assertSame('cat0_z0', $this->svc->getFilter(5, $a)['tree']);
    }
}
