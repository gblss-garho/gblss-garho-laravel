<?php

namespace Tests\Feature;

use App\Models\DictionaryWord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DictionaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_starter_words_and_public_search(): void
    {
        $this->assertGreaterThan(6000, DictionaryWord::count());         // kids-corner words + the extra school words
        $this->get('/dictionary')->assertOk()->assertSee('Dictionary');
        $this->get('/dictionary?q=mother')->assertOk()->assertSee('Mother')->assertSee('ماں');
        $this->get('/dictionary?q='.urlencode('کتاب'))->assertOk()->assertSee('Book');          // search by Urdu
        $this->get('/dictionary?q='.urlencode('ٺٽو'))->assertOk()->assertSee('Thatta');          // search by Sindhi
        $this->get('/dictionary?cat=Animals')->assertOk()->assertSee('Lion');
        $this->get('/dictionary?q=Abandon')->assertOk()->assertSee('Abandon')->assertSee('ترک کرنا');     // vocabulary list, Urdu only
        $this->get('/dictionary?letter=Z')->assertOk()->assertSee('Zero')->assertDontSee('Mother');           // A-Z browsing
        $this->get('/dictionary?q=zzzzzz')->assertOk()->assertSee('translate.google.com');
        $this->get('/dictionary?q=zzzzzz')->assertOk()->assertSee('Koi lafz nahi mila');
    }

    public function test_admin_can_add_edit_import_and_delete(): void
    {
        $admin = User::forceCreate(['name' => 'A', 'email' => 'a@example.test', 'password' => bcrypt('x'), 'role' => 'admin', 'is_active' => 1]);
        $this->actingAs($admin)->get('/admin/dictionary')->assertOk();
        $this->actingAs($admin)->post('/admin/dictionary', ['en' => 'Zebra', 'ur' => 'زیبرا', 'sd' => 'زيبرا', 'cat' => 'Animals'])->assertSessionHas('success');
        $w = DictionaryWord::where('en', 'Zebra')->first();
        $this->assertSame('Animals', $w->cat);
        $this->actingAs($admin)->put('/admin/dictionary/'.$w->id, ['en' => 'Zebra', 'ur' => 'گورخر', 'sd' => 'زيبرا', 'cat' => 'Animals'])->assertSessionHas('success');
        $this->assertSame('گورخر', $w->fresh()->ur);
        $this->actingAs($admin)->post('/admin/dictionary/import', ['lines' => "Pencil Box | پنسل باکس | پينسل باڪس | School\nbad line"])->assertSessionHas('success');
        $this->assertDatabaseHas('dictionary_words', ['en' => 'Pencil Box', 'cat' => 'School']);
        $this->actingAs($admin)->delete('/admin/dictionary/'.$w->id)->assertSessionHas('success');
        $this->assertDatabaseMissing('dictionary_words', ['en' => 'Zebra']);

        $teacher = User::forceCreate(['name' => 'T', 'email' => 't@example.test', 'password' => bcrypt('x'), 'role' => 'teacher', 'is_active' => 1]);
        $this->actingAs($teacher)->get('/admin/dictionary')->assertForbidden();
    }
}
