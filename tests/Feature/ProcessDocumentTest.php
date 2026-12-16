<?php

use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Services\AiClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

it('summarizes a document and marks it ready', function () {
    Storage::fake('local');
    Storage::disk('local')->put('documents/a.txt', 'Laravel is a PHP framework.');
    config(['services.ai.key' => 'test-key']);
    Http::fake(['*' => Http::response(['content' => [['text' => 'A short summary.']]])]);

    $doc = Document::factory()->create(['path' => 'documents/a.txt'])->refresh();

    (new ProcessDocument($doc))->handle(app(AiClient::class));

    $doc->refresh();
    expect($doc->status)->toBe(DocumentStatus::Ready);
    expect($doc->summary)->toBe('A short summary.');
    expect($doc->extracted_text)->toBe('Laravel is a PHP framework.');
});

it('marks the document as failed when the job fails', function () {
    $doc = Document::factory()->create()->refresh();

    (new ProcessDocument($doc))->failed(new RuntimeException('AI request failed: 500'));

    $doc->refresh();
    expect($doc->status)->toBe(DocumentStatus::Failed);
    expect($doc->error)->toContain('AI request failed');
});

it('throws when the API key is missing', function () {
    Storage::fake('local');
    Storage::disk('local')->put('documents/b.txt', 'text');
    config(['services.ai.key' => null]);

    $doc = Document::factory()->create(['path' => 'documents/b.txt'])->refresh();

    (new ProcessDocument($doc))->handle(app(AiClient::class));
})->throws(RuntimeException::class, 'AI_API_KEY is not configured.');