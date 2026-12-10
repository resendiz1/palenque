<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StreamPlatform;
use App\Enums\StreamStatus;
use App\Http\Controllers\Controller;
use App\Models\Stream;
use App\Services\StreamEmbedResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StreamController extends Controller
{
    public function __construct(private readonly StreamEmbedResolver $embeds) {}

    public function index(Request $request): View
    {
        $streams = Stream::query()
            ->orderByRaw("CASE status WHEN 'en_vivo' THEN 0 WHEN 'programada' THEN 1 ELSE 2 END")
            ->orderByDesc('start_at')
            ->get();

        $selectedStream = $streams->firstWhere('id', (int) $request->query('stream')) ?? $streams->first();

        return view('admin.streams.index', [
            'streams' => $streams,
            'selectedStream' => $selectedStream,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $parsed = $this->resolveEmbed($request, $data['embed'] ?? null);

        if (! $parsed['ok']) {
            throw ValidationException::withMessages(['embed' => $parsed['reason']]);
        }

        Stream::query()->create([
            'code' => $data['code'],
            'title' => $data['title'],
            'red_participant' => $data['red_participant'] ?? null,
            'green_participant' => $data['green_participant'] ?? null,
            'start_at' => $data['start_at'] ?? null,
            'status' => $data['status'],
            'platform' => $parsed['platform'],
            'offers_open' => $data['status'] !== 'finalizada',
            'embed_input' => $parsed['input'],
            'embed_src' => $parsed['embed_src'],
            'source_href' => $parsed['source_href'],
            'commission_rate' => config('derbys.commission_rate', 10),
            'created_by' => $request->user('admin')->id,
        ]);

        return back()->with('status', 'Transmisión creada correctamente.');
    }

    public function update(Request $request, Stream $stream): RedirectResponse
    {
        $data = $this->validated($request, $stream);
        $parsed = $this->resolveEmbed($request, $data['embed'] ?? null);

        if (! $parsed['ok']) {
            throw ValidationException::withMessages(['embed' => $parsed['reason']]);
        }

        $stream->update([
            'code' => $data['code'],
            'title' => $data['title'],
            'red_participant' => $data['red_participant'] ?? null,
            'green_participant' => $data['green_participant'] ?? null,
            'start_at' => $data['start_at'] ?? null,
            'status' => $data['status'],
            'platform' => $parsed['platform'],
            'embed_input' => $parsed['input'],
            'embed_src' => $parsed['embed_src'],
            'source_href' => $parsed['source_href'],
        ]);

        return redirect()->route('admin.streams.index', ['stream' => $stream->id])
            ->with('status', 'Transmisión actualizada.');
    }

    public function publish(Stream $stream): RedirectResponse
    {
        if (! $stream->embedUrl()) {
            throw ValidationException::withMessages(['embed' => 'Configura un embed válido antes de publicar.']);
        }

        $stream->update([
            'status' => StreamStatus::EnVivo,
            'offers_open' => true,
            'start_at' => $stream->start_at ?? now(),
        ]);

        return back()->with('status', 'Transmisión publicada en vivo.');
    }

    public function closeOffers(Stream $stream): RedirectResponse
    {
        $stream->update(['offers_open' => false]);

        return back()->with('status', 'Las apuestas quedaron cerradas para esta transmisión.');
    }

    public function destroy(Stream $stream): RedirectResponse
    {
        $stream->delete();

        return redirect()->route('admin.streams.index')->with('status', 'Transmisión eliminada.');
    }

    public function preview(Request $request): JsonResponse
    {
        $parsed = $this->resolveEmbed($request, (string) $request->input('embed', ''));

        if (! $parsed['ok']) {
            return response()->json(['ok' => false, 'reason' => $parsed['reason']], 422);
        }

        return response()->json([
            'ok' => true,
            'platform' => $parsed['platform']?->value,
            'platform_label' => $parsed['platform']?->label(),
            'embed_src' => $parsed['embed_src'],
            'source_href' => $parsed['source_href'],
            'iframe' => $parsed['embed_src'] ? $this->embeds->iframeCode($parsed['embed_src']) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Stream $stream = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:12', Rule::unique('streams', 'code')->ignore($stream?->id)],
            'title' => ['required', 'string', 'max:120'],
            'red_participant' => ['nullable', 'string', 'max:120'],
            'green_participant' => ['nullable', 'string', 'max:120'],
            'start_at' => ['nullable', 'date'],
            'status' => ['required', 'in:programada,en_vivo,finalizada'],
            'embed' => ['nullable', 'string'],
        ]);
    }

    /**
     * @return array{ok: bool, platform: ?StreamPlatform, embed_src: ?string, source_href: ?string, input: ?string, reason: ?string}
     */
    private function resolveEmbed(Request $request, ?string $embed): array
    {
        return $this->embeds->resolve((string) $embed, $request->getHost());
    }
}
