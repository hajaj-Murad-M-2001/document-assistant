<?php

use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
});

it('uploads a document and queues processing', function () {
    Storage::fake('local');
    Queue::fake();

    $this->postJson('/api/documents', [
        'title' => 'Notes',
        'file' => UploadedFile::fake()->createWithContent('notes.txt', 'Hello world'),
    ])->assertStatus(202)->assertJsonPath('data.status', 'pending');

    Queue::assertPushed(ProcessDocument::class);
    expect(Document::count())->toBe(1);
});

it('rejects unsupported file types', function () {
    Storage::fake('local');

    $this->postJson('/api/documents', [
        'title' => 'Bad',
        'file' => UploadedFile::fake()->create('virus.exe', 10),
    ])->assertUnprocessable()->assertJsonValidationErrors(['file']);
});

it('requires a title and a file', function () {
    $this->postJson('/api/documents', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'file']);
});

it('lists only my documents', function () {
    Document::factory()->count(2)->create(['user_id' => $this->user->id]);
    Document::factory()->count(3)->create();

    $this->getJson('/api/documents')->assertOk()->assertJsonCount(2, 'data');
});

it('forbids viewing another user document', function () {
    $other = Document::factory()->create();

    $this->getJson("/api/documents/{$other->id}")->assertForbidden();
});

it('refuses questions until the document is ready', function () {
    $doc = Document::factory()->create(['user_id' => $this->user->id]);

    $this->postJson("/api/documents/{$doc->id}/questions", ['question' => 'What is this?'])
        ->assertStatus(409);
});

it('answers a question about a ready document', function () {
    config(['services.ai.key' => 'test-key']);
    Http::fake(['*' => Http::response(['content' => [['text' => 'It is a test.']]])]);

    $doc = Document::factory()->create(['user_id' => $this->user->id]);
    $doc->status = DocumentStatus::Ready;
    $doc->extracted_text = 'Some text';
    $doc->save();

    $this->postJson("/api/documents/{$doc->id}/questions", ['question' => 'What is this?'])
        ->assertCreated()
        ->assertJsonPath('data.answer', 'It is a test.');

    $this->assertDatabaseHas('document_questions', ['document_id' => $doc->id]);
});

it('deletes my document', function () {
    Storage::fake('local');
    $doc = Document::factory()->create(['user_id' => $this->user->id]);

    $this->deleteJson("/api/documents/{$doc->id}")->assertNoContent();
    $this->assertDatabaseMissing('documents', ['id' => $doc->id]);
});