<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Enums\StreamPlatform;
use App\Enums\StreamStatus;
use App\Http\Controllers\Controller;
use App\Models\Movement;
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
            ->orderByRaw("CASE status WHEN 'apuestas_abiertas' THEN 0 WHEN 'confirmando_ganador' THEN 1 WHEN 'programada' THEN 2 ELSE 3 END")
            ->orderByDesc('start_at')
            ->get();

        $selectedStream = $streams->firstWhere('id', (int) $request->query('stream')) ?? $streams->first();

        $prizeMovements = $selectedStream
            ? Movement::query()
                ->with('user')
                ->where('stream_id', $selectedStream->id)
                ->where('type', MovementType::Premio)
                ->where('status', MovementStatus::Pendiente)
                ->latest()
                ->get()
            : collect();

        return view('admin.streams.index', [
            'streams' => $streams,
            'selectedStream' => $selectedStream,
            'prizeMovements' => $prizeMovements,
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
            'status' => StreamStatus::Programada,
            'platform' => $parsed['platform'],
            'embed_input' => $parsed['input'],
            'embed_src' => $parsed['embed_src'],
            'source_href' => $parsed['source_href'],
            'commission_rate' => config('derbys.commission_rate', 10),
            'created_by' => $request->user('admin')->id,
        ]);

        return back()
            ->with('status', 'Transmisión creada correctamente.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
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
            'platform' => $parsed['platform'],
            'embed_input' => $parsed['input'],
            'embed_src' => $parsed['embed_src'],
            'source_href' => $parsed['source_href'],
        ]);

        return redirect()->route('admin.streams.index', ['stream' => $stream->id])
            ->with('status', 'Transmisión actualizada.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
    }

    public function publish(Stream $stream): RedirectResponse
    {
        if (! $stream->embedUrl()) {
            throw ValidationException::withMessages(['embed' => 'Configura un embed válido antes de publicar.']);
        }

        if ($stream->isFinished() || $stream->isConfirmingWinner()) {
            throw ValidationException::withMessages(['status' => 'Esta transmisión ya no puede volver a abrir participaciones.']);
        }

        $stream->update([
            'status' => StreamStatus::ApuestasAbiertas,
            'start_at' => $stream->start_at ?? now(),
        ]);

        return back()
            ->with('status', 'Transmisión publicada. Las participaciones están abiertas.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
    }

    public function closeOffers(Stream $stream): RedirectResponse
    {
        if (! $stream->acceptsOffers()) {
            throw ValidationException::withMessages(['status' => 'Las participaciones de esta transmisión ya están cerradas.']);
        }

        $stream->update(['status' => StreamStatus::ConfirmandoGanador]);

        return back()
            ->with('status', 'Participaciones cerradas. Confirma el ganador para publicar el resultado.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'warning');
    }

    public function destroy(Stream $stream): RedirectResponse
    {
        $stream->delete();

        return redirect()->route('admin.streams.index')
            ->with('status', 'Transmisión eliminada.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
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
