<?php

namespace FineDiff\Tests\Usage;

use FineDiff\Diff;
use FineDiff\Granularity\Character;
use FineDiff\Granularity\GranularityInterface;
use FineDiff\Granularity\Paragraph;
use FineDiff\Granularity\Sentence;
use FineDiff\Granularity\Word;
use FineDiff\Render\Text;
use PHPUnit\Framework\TestCase;

class MultibyteTest extends TestCase
{
    /**
     * @dataProvider exampleProvider
     */
    public function testRendersMultibyteText(
        GranularityInterface $granularity,
        string $from,
        string $to,
        string $html
    ) {
        $diff = new Diff($granularity);

        $this->assertSame($html, html_entity_decode($diff->render($from, $to)));
        $this->assertSame($to, (new Text())->process($from, $diff->getOperationCodes($from, $to)));
    }

    public function exampleProvider(): array
    {
        return [
            'text kept after an accented insertion' => [
                new Word(),
                'é',
                'Zoë work. é',
                '<ins>Zoë work. </ins>é',
            ],
            'change of accent only' => [
                new Character(),
                'Zoë',
                'Zoé',
                'Zo<del>ë</del><ins>é</ins>',
            ],
            'curly quotes' => [
                new Character(),
                'is “so”',
                'Zoë is',
                '<ins>Zoë </ins>is<del> “so”</del>',
            ],
            'whole words after an accent' => [
                new Word(),
                'Zoë has worked well this term.',
                'Zoë has worked hard this term.',
                'Zoë has worked <del>well </del><ins>hard </ins>this term.',
            ],
        ];
    }

    /**
     * Without the deletions the output is the new text, and without the insertions it is the old text.
     *
     * @dataProvider granularityProvider
     */
    public function testRoundTrip(GranularityInterface $granularity, int $maxWords)
    {
        $words = ['Zoë', 'has', 'worked', 'well', 'môre', 'geëet', '“so”', 'it’s', 'good.', 'é', '7', "\n", '😀'];
        $diff = new Diff($granularity);

        // A fixed seed gives the same texts on every run
        mt_srand(1050);

        for ($i = 0; $i < 1000; $i++) {
            $old = $this->randomWords($words, mt_rand(0, $maxWords));
            $new = $old;
            array_splice(
                $new,
                mt_rand(0, count($new)),
                mt_rand(0, 2),
                $this->randomWords($words, mt_rand(0, 2))
            );

            $from = implode(' ', $old);
            $to = implode(' ', $new);
            $html = $diff->render($from, $to);

            $withoutDeletions = preg_replace('~<del>.*?</del>|</?ins>~s', '', $html);
            $withoutInsertions = preg_replace('~<ins>.*?</ins>|</?del>~s', '', $html);

            $this->assertSame($to, html_entity_decode($withoutDeletions), "New text, from '$from'");
            $this->assertSame($from, html_entity_decode($withoutInsertions), "Old text, to '$to'");
        }
    }

    public function granularityProvider(): array
    {
        return [
            'Character' => [new Character(), 5],
            'Word' => [new Word(), 18],
            'Sentence' => [new Sentence(), 18],
            'Paragraph' => [new Paragraph(), 18],
        ];
    }

    /**
     * @param string[] $words
     *
     * @return string[]
     */
    private function randomWords(array $words, int $count): array
    {
        $chosen = [];

        while ($count-- > 0) {
            $chosen[] = $words[mt_rand(0, count($words) - 1)];
        }

        return $chosen;
    }
}
