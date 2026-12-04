<?php

namespace Tests\Unit;

use App\Services\StreamService;
use PHPUnit\Framework\TestCase;

/** Regression for BUG-03 (audit 2.5.0): titles from Icecast with diacritics. */
class StreamMetadataCleanTest extends TestCase
{
    public function test_html_entities_are_decoded(): void
    {
        $this->assertSame('Bajaga - Đurđevdan', StreamService::cleanText('Bajaga - &#272;ur&#273;evdan'));
        $this->assertSame('Riblja Čorba - Lutka sa naslovne strane', StreamService::cleanText('Riblja &#268;orba - Lutka sa naslovne strane'));
        $this->assertSame('Azra & Džoni', StreamService::cleanText('Azra &amp; D&#382;oni'));
        $this->assertSame('Žena', StreamService::cleanText('&amp;#381;ena'));
    }

    public function test_double_encoded_utf8_is_repaired(): void
    {
        foreach (['Bajaga - Đurđevdan', 'Čaša - Šljivovica', 'Žena ćuti', 'Ђурђевдан', 'Azra - Balkan'] as $good) {
            $mojibake = mb_convert_encoding($good, 'UTF-8', 'ISO-8859-1');
            $this->assertSame($good, StreamService::cleanText($mojibake), $good);
        }
    }

    public function test_correct_text_is_not_changed(): void
    {
        foreach (['Bajaga - Đurđevdan', 'Café Ö - Über', 'Električni orgazam - Igra rock\'n\'roll cela Jugoslavija', 'Ђорђе Балашевић', 'Rock & Roll'] as $good) {
            $this->assertSame($good, StreamService::cleanText($good), $good);
        }
    }

    public function test_control_characters_and_spaces_are_normalised(): void
    {
        $this->assertSame('Azra - Balkan', StreamService::cleanText("  Azra\t-\x00 Balkan \n"));
    }

    public function test_icecast_payload_is_cleaned(): void
    {
        $svc = new StreamService;
        $meta = $svc->cleanMetadata($svc->parseIcecast(['icestats' => ['source' => ['title' => 'Bajaga - &#272;ur&#273;evdan', 'listeners' => 3]]], null));
        $this->assertSame('Bajaga - Đurđevdan', $meta['raw']);
        $this->assertSame(['Bajaga', 'Đurđevdan'], StreamService::splitTitle($meta['raw']));
    }
}
