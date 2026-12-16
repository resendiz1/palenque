<?php

namespace App\Http\Controllers;

use App\Models\Stream;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Stream $stream): JsonResponse
    {
        return response()->json($this->payload($stream));
    }

    public function store(Request $request, Stream $stream): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:280'],
        ]);

        $stream->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        if ($request->expectsJson()) {
            return response()->json($this->payload($stream), 201);
        }

        return redirect()->route('streams.show', $stream)
            ->with('status', 'Comentario publicado.')
            ->with('status_icon', 'comment')
            ->with('status_tone', 'success');
    }

    /**
     * @return array{html: string, count: int}
     */
    private function payload(Stream $stream): array
    {
        $comments = $stream->comments()->with('user')->latest()->take(8)->get();

        return [
            'html' => view('partials.room-comments', ['comments' => $comments])->render(),
            'count' => $stream->comments()->count(),
        ];
    }
}
