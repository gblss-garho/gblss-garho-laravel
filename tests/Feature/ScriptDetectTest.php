<?php

namespace Tests\Feature;

use App\Support\Script;
use Tests\TestCase;

class ScriptDetectTest extends TestCase
{
    public function test_sindhi_and_urdu_text_are_told_apart(): void
    {
        $this->assertTrue(Script::isUrdu('یہ ایک کہانی ہے'));
        $this->assertTrue(Script::isUrdu('چڑیا اور بچہ'));          // Urdu word with چ must still be Urdu
        $this->assertFalse(Script::isUrdu('هي هڪ ڪهاڻي آهي'));      // Sindhi
        $this->assertFalse(Script::isUrdu('ٻار ۽ پکي ڪتاب ڇپيو')); // Sindhi
        $this->assertFalse(Script::isUrdu('English only'));
    }
}
