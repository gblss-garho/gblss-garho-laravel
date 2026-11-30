<?php

namespace Tests\Feature;

use App\Models\GeneratedPaper;
use App\Models\PaperFormat;
use App\Models\PaperQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PastPaperUploadTest extends TestCase
{
    use RefreshDatabase;

    private const PAPER = "GOVT SCHOOL\nTime: 2 Hours   Marks: 50\nQ.1 Choose the correct option.\n1. Capital of Pakistan?\na) Karachi\nb) Islamabad\nc) Lahore\nd) Quetta\n2. Sun rises in the\n(a) East (b) West (c) North (d) South\nQ.2 Fill in the blanks.\n1. Water boils at ____ degrees.\nQ.3 True or False\n1. Earth is flat.\nQ.4 Answer the following short questions.\n1. What is a noun?\n2. Define verb.\nQ.5 Write a detailed answer.\n1. Explain photosynthesis.\n";

    private function teacher(): User
    {
        return User::factory()->create(['role' => 'teacher']);
    }

    public function test_pasted_old_paper_fills_bank_and_makes_a_format(): void
    {
        $this->actingAs($this->teacher())->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English', 'text' => self::PAPER, 'format_name' => 'Annual Purana'])
            ->assertRedirect()->assertSessionHas('success');

        $this->assertSame(7, PaperQuestion::where('source', 'past_paper')->count());
        $this->assertSame(2, PaperQuestion::where('type', 'mcq')->count());
        $f = PaperFormat::first();
        $this->assertSame('Annual Purana', $f->name);
        $this->assertSame('2 Hours', $f->duration);
        $this->assertSame(['mcq' => 2, 'fill_blank' => 1, 'true_false' => 1, 'short' => 2, 'long' => 1], $f->counts);
    }

    public function test_txt_and_docx_files_are_read(): void
    {
        $t = $this->teacher();
        $this->actingAs($t)->post('/papers/past-paper', ['class_name' => 'VI', 'subject' => 'Science', 'paper_file' => UploadedFile::fake()->createWithContent('old.txt', self::PAPER)])->assertRedirect();
        $this->assertSame(7, PaperQuestion::count());
        $this->assertSame('Purana paper - Science VI', PaperFormat::first()->name);

        $docx = tempnam(sys_get_temp_dir(), 'pp').'.docx';
        $z = new \ZipArchive;
        $z->open($docx, \ZipArchive::CREATE);
        $body = '';
        foreach (explode("\n", self::PAPER) as $l) {
            $body .= '<w:p><w:r><w:t>'.htmlspecialchars($l, ENT_XML1).'</w:t></w:r></w:p>';
        }
        $z->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="x"><w:body>'.$body.'</w:body></w:document>');
        $z->close();
        $this->actingAs($t)->post('/papers/past-paper', ['class_name' => 'VIII', 'subject' => 'Science', 'paper_file' => new UploadedFile($docx, 'old.docx', null, null, true)])->assertRedirect();
        $this->assertSame(7, PaperQuestion::where('class_name', 'VIII')->count());
    }

    public function test_bad_input_and_login(): void
    {
        $this->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English', 'text' => self::PAPER])->assertRedirect();
        $this->assertSame(0, PaperQuestion::count());
        $this->actingAs($this->teacher())->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English'])->assertSessionHasErrors('past');
        $this->actingAs($this->teacher())->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English', 'text' => 'kuch bhi'])->assertSessionHasErrors('past');
    }

    public function test_new_paper_can_be_made_from_the_uploaded_format_and_page_shows_upload_card(): void
    {
        $t = $this->teacher();
        $this->actingAs($t)->post('/papers/past-paper', ['class_name' => 'VII', 'subject' => 'English', 'text' => self::PAPER]);
        $f = PaperFormat::first();
        $this->actingAs($t)->post('/papers/quick', ['class_name' => 'VII', 'subject' => 'English', 'format' => 'f:'.$f->id])->assertRedirect();
        $this->assertSame(1, GeneratedPaper::count());
        $this->actingAs($t)->get('/papers')->assertOk()->assertSee('Purana paper upload karen')->assertSee('paper_file', false);
    }
}
