<?php

namespace App\Http\Controllers;

use App\Models\Stream;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Stream $stream): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:280'],
        ]);

        $stream->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return redirect()->route('streams.show', $stream)->with('status', 'Comentario publicado.');
    }
}
