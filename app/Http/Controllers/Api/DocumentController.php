<?php

namespace App\Http\Controllers\Api;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AskQuestionRequest;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Services\AiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return DocumentResource::collection(
            $request->user()->documents()->latest()->paginate(15)
        );
    }

    public function store(StoreDocumentRequest $request): JsonResponse
    {
        $file = $request->file('file');

        $document = $request->user()->documents()->create([
            'title' => $request->validated('title'),
            'path' => $file->store('documents'),
            'mime_type' => $file->getMimeType() ?? 'text/plain',
            'size' => $file->getSize(),
        ])->refresh();

        ProcessDocument::dispatch($document);

        return (new DocumentResource($document))->response()->setStatusCode(202);
    }

    public function show(Document $document): DocumentResource
    {
        $this->authorize('view', $document);

        return new DocumentResource($document->load('questions'));
    }

    public function ask(AskQuestionRequest $request, Document $document, AiClient $ai): JsonResponse
    {
        $this->authorize('view', $document);

        if ($document->status !== DocumentStatus::Ready) {
            return response()->json(['message' => 'Document is not ready yet.'], 409);
        }

        $context = mb_substr((string) $document->extracted_text, 0, 12000);
        $question = $request->validated('question');

        $answer = $ai->ask(
            "Answer the question using only the document below. If the answer is not in the document, say so.\n\n"
            ."Document:\n{$context}\n\nQuestion: {$question}"
        );

        $record = $document->questions()->create(['question' => $question, 'answer' => $answer]);

        return response()->json([
            'data' => ['id' => $record->id, 'question' => $record->question, 'answer' => $record->answer],
        ], 201);
    }

    public function destroy(Document $document): Response
    {
        $this->authorize('delete', $document);

        Storage::disk('local')->delete($document->path);
        $document->delete();

        return response()->noContent();
    }
}