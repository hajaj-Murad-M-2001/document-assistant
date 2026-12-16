<?php

namespace App\Jobs;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\AiClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Document $document)
    {
    }

    public function handle(AiClient $ai): void
    {
        $this->document->status = DocumentStatus::Processing;
        $this->document->save();

        $text = Storage::disk('local')->get($this->document->path);
        $excerpt = mb_substr($text, 0, 12000);

        $summary = $ai->ask("Summarize the following document in a few sentences:\n\n".$excerpt, 300);

        $this->document->extracted_text = $text;
        $this->document->summary = $summary;
        $this->document->status = DocumentStatus::Ready;
        $this->document->error = null;
        $this->document->save();
    }

    public function failed(Throwable $e): void
    {
        $this->document->status = DocumentStatus::Failed;
        $this->document->error = mb_substr($e->getMessage(), 0, 500);
        $this->document->save();
    }
}