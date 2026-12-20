<?php

use PHPUnit\Framework\TestCase;

class ServicesSearchQueryParserCategoryTest extends TestCase
{
    private $parser;

    protected function setUp(): void
    {
        $this->parser = (new ReflectionClass(Services_Search_QueryParser::class))->newInstanceWithoutConstructor();
    }

    /**
     * @dataProvider categorySelections
     */
    public function testExpandedSelectionsRetainTheirCompressedRepresentation($selection, $expected)
    {
        list($categories, $strongNot) = $this->parser->prepareCategorySelection($selection);

        $this->assertSame($expected, $this->parser->compressCategorySelection($categories, $strongNot));
    }

    public function categorySelections()
    {
        return [
            'empty'                              => [[], ''],
            'whole head category'                => [['cat0'], 'cat0_z0,cat0_z1,cat0_z2,cat0_z3,cat0_z4,'],
            'whole subtype'                      => [['cat0_z0'], 'cat0_z0,'],
            'single value'                       => [['cat0_z0_a0'], 'cat0_z0_a0,'],
            'whole subcategory'                  => [['cat0_z0_a'], 'cat0_z0_a,'],
            'partial subcategory with exclusion' => [
                ['cat0_z0_a', '!cat0_z0_a0'],
                'cat0_z0_a1,cat0_z0_a2,cat0_z0_a3,cat0_z0_a4,cat0_z0_a6,cat0_z0_a7,cat0_z0_a8,cat0_z0_a9,cat0_z0_a10,cat0_z0_a14,cat0_z0_a15,',
            ],
            'multiple subcategories'  => [['cat0_z0_a0', 'cat0_z0_b0'], 'cat0_z0_a0,cat0_z0_b0,'],
            'value and subtype order' => [['cat0_z0_a1', 'cat0_z0_a0', 'cat0_z1_a0'], 'cat0_z0_a0,cat0_z0_a1,cat0_z1_a0,'],
            'head category order'     => [['cat1_z0_a0', 'cat0_z0_a1'], 'cat0_z0_a1,cat1_z0_a0,'],
            'different subtype'       => [['cat0_z2_a5'], 'cat0_z2_a5,'],
            'strong exclusions'       => [['cat0_z0_a0', '~cat0_z0_a1', '~cat1'], 'cat0_z0_a0,~cat0_z0_a1,~cat1_,'],
        ];
    }

    /**
     * @dataProvider expandedCategoryLists
     */
    public function testExpandedCategoryListsRetainTheirCompressedRepresentation($categories, $expected)
    {
        $this->assertSame($expected, $this->parser->compressCategorySelection($categories, []));
    }

    public function expandedCategoryLists()
    {
        return [
            'empty head category' => [['cat' => [0 => []]], 'cat0,'],
            'empty subtype'       => [['cat' => [0 => ['z0' => []]]], 'cat0_z0,'],
            'empty subcategory'   => [['cat' => [0 => ['z0' => ['a' => []]]]], ''],
            'string value'        => [['cat' => [0 => ['z0' => ['a' => ['0']]]]], 'cat0_z0_a0,'],
        ];
    }

    /**
     * @dataProvider roundTripSelections
     */
    public function testCategorySelectionAndStrongExclusionsSurviveRoundTrip($selection)
    {
        list($categories, $strongNot) = $this->parser->prepareCategorySelection($selection);
        $compressed = $this->parser->compressCategorySelection($categories, $strongNot);
        list($restoredCategories, $restoredStrongNot) = $this->parser->prepareCategorySelection(explode(',', $compressed));

        $this->assertSame($categories, $restoredCategories);
        $this->assertSame($strongNot, $restoredStrongNot);
    }

    public function roundTripSelections()
    {
        return [
            'empty'                                        => [[]],
            'whole head category'                          => [['cat0']],
            'whole subtype'                                => [['cat0_z0']],
            'whole subcategory'                            => [['cat0_z0_a']],
            'whole and partial subcategories'              => [['cat0_z0_a', 'cat0_z0_b0']],
            'whole subcategories in multiple subtypes'     => [['cat0_z0_a', 'cat0_z1_a']],
            'individual values'                            => [['cat0_z0_a0', 'cat0_z0_a1']],
            'partial selection with exclusion'             => [['cat0_z0_a', '!cat0_z0_a0']],
            'multiple subcategories and strong exclusions' => [['cat0_z0_a0', 'cat0_z0_b0', '~cat0_z0_a1', '~cat1']],
            'multiple head categories'                     => [['cat0_z0_a0', 'cat1_z0_a0']],
        ];
    }

    /**
     * @dataProvider exactExclusions
     */
    public function testExclusionsRemoveOnlyMatchingTokens($selection, $expected)
    {
        list($categories, $strongNot) = $this->parser->prepareCategorySelection($selection);
        list($expectedCategories, $expectedStrongNot) = $this->parser->prepareCategorySelection($expected);

        $this->assertSame($expectedCategories, $categories);
        $this->assertSame($expectedStrongNot, $strongNot);
    }

    public function exactExclusions()
    {
        return [
            'one digit does not remove two digit values' => [
                ['cat0_z0_a', '!cat0_z0_a1'],
                ['cat0_z0_a0', 'cat0_z0_a2', 'cat0_z0_a3', 'cat0_z0_a4', 'cat0_z0_a6', 'cat0_z0_a7', 'cat0_z0_a8', 'cat0_z0_a9', 'cat0_z0_a10', 'cat0_z0_a14', 'cat0_z0_a15'],
            ],
            'last token and duplicate matches' => [
                ['cat0_z0_a1', 'cat0_z0_a10', 'cat0_z0_a1', '!cat0_z0_a1'],
                ['cat0_z0_a10'],
            ],
            'exclusions only affect previous tokens' => [
                ['cat0_z0_a1', '!cat0_z0_a1', 'cat0_z0_a1', 'cat0_z0_a10'],
                ['cat0_z0_a1', 'cat0_z0_a10'],
            ],
        ];
    }

    public function testLegacyExclusionShorthand()
    {
        $description = SpotCategories::$_subcat_descriptions[0]['a'];

        try {
            SpotCategories::$_subcat_descriptions[0]['a'] = 0;
            list($categories, $strongNot) = $this->parser->prepareCategorySelection(['cat0_z0_a', '!cat0_z0_a0']);

            $this->assertSame('cat0_z0_a,!cat0_z0_a0,', $this->parser->compressCategorySelection($categories, $strongNot));
        } finally {
            SpotCategories::$_subcat_descriptions[0]['a'] = $description;
        }
    }
}
