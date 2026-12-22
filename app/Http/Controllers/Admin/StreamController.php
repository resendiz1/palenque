<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BetSide;
use App\Enums\StreamPlatform;
use App\Enums\StreamRoundStatus;
use App\Enums\StreamStatus;
use App\Http\Controllers\Controller;
use App\Models\PlatformMovement;
use App\Models\PlatformWallet;
use App\Models\Stream;
use App\Models\StreamRound;
use App\Services\StreamEmbedResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StreamController extends Controller
{
    public function __construct(private readonly StreamEmbedResolver $embeds) {}

    public function index(Request $request): View
    {
        $streams = $this->streams();

        $selectedStream = $streams->firstWhere('id', (int) $request->query('stream')) ?? $streams->first();

        $data = $this->panelData($selectedStream);

        return view('admin.streams.index', $data);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->validated($request);
        $parsed = $this->resolveEmbed($request, $data['embed'] ?? null);

        if (! $parsed['ok']) {
            throw ValidationException::withMessages(['embed' => $parsed['reason']]);
        }

        $stream = Stream::query()->create([
            'code' => $data['code'],
            'title' => $data['title'],
            'left_color' => BetSide::from($data['left_color']),
            'right_color' => BetSide::from($data['right_color']),
            'start_at' => $data['start_at'] ?? null,
            'status' => StreamStatus::Programada,
            'platform' => $parsed['platform'],
            'embed_input' => $parsed['input'],
            'embed_src' => $parsed['embed_src'],
            'source_href' => $parsed['source_href'],
            'commission_rate' => config('derbys.commission_rate', 10),
            'created_by' => $request->user('admin')->id,
        ]);

        $message = 'Transmisión creada correctamente.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'stream_id' => $stream->id,
                'panel' => view('admin.streams.partials.panel', $this->panelData($stream))->render(),
                'message' => $message,
                'icon' => 'stream',
                'tone' => 'success',
            ]);
        }

        return back()
            ->with('status', $message)
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
    }

    public function update(Request $request, Stream $stream): JsonResponse|RedirectResponse
    {
        $data = $this->validated($request, $stream);
        $parsed = $this->resolveEmbed($request, $data['embed'] ?? null);

        if (! $parsed['ok']) {
            throw ValidationException::withMessages(['embed' => $parsed['reason']]);
        }

        $stream->update([
            'code' => $data['code'],
            'title' => $data['title'],
            'left_color' => BetSide::from($data['left_color']),
            'right_color' => BetSide::from($data['right_color']),
            'start_at' => $data['start_at'] ?? null,
            'platform' => $parsed['platform'],
            'embed_input' => $parsed['input'],
            'embed_src' => $parsed['embed_src'],
            'source_href' => $parsed['source_href'],
        ]);

        $message = 'Transmisión actualizada.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'stream_id' => $stream->id,
                'panel' => view('admin.streams.partials.panel', $this->panelData($stream))->render(),
                'message' => $message,
                'icon' => 'stream',
                'tone' => 'success',
            ]);
        }

        return redirect()->route('admin.streams.index', ['stream' => $stream->id])
            ->with('status', $message)
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
    }

    public function publish(Stream $stream): RedirectResponse
    {
        if (! $stream->embedUrl()) {
            throw ValidationException::withMessages(['embed' => 'Configura un embed válido antes de publicar.']);
        }

        if ($stream->isFinished()) {
            throw ValidationException::withMessages(['status' => 'Esta transmisión ya fue finalizada.']);
        }

        DB::transaction(function () use ($stream) {
            $locked = Stream::query()->whereKey($stream->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === StreamStatus::Programada) {
                $locked->update([
                    'status' => StreamStatus::EnVivo,
                    'start_at' => $locked->start_at ?? now(),
                ]);
            }

            $hasActiveRound = $locked->rounds()->active()->exists();

            if (! $hasActiveRound && ! $locked->rounds()->exists()) {
                $locked->rounds()->create([
                    'number' => 1,
                    'status' => StreamRoundStatus::ApuestasAbiertas,
                    'opened_at' => now(),
                ]);
            }
        });

        return back()
            ->with('status', 'Transmisión publicada. La jugada 1 está abierta.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
    }

    public function openRound(Stream $stream): RedirectResponse
    {
        DB::transaction(function () use ($stream) {
            $locked = Stream::query()->whereKey($stream->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isLive()) {
                throw ValidationException::withMessages(['status' => 'Solo puedes abrir jugadas en una transmisión en vivo.']);
            }

            if ($locked->rounds()->active()->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['status' => 'Ya hay una jugada activa en esta transmisión.']);
            }

            $number = (int) $locked->rounds()->max('number') + 1;

            $locked->rounds()->create([
                'number' => $number,
                'status' => StreamRoundStatus::ApuestasAbiertas,
                'opened_at' => now(),
            ]);
        });

        return back()
            ->with('status', 'Nueva jugada abierta. Las participaciones están disponibles.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
    }

    public function closeOffers(StreamRound $round): RedirectResponse
    {
        $round->loadMissing('stream');

        if (! $round->acceptsOffers() || $round->stream->status !== StreamStatus::EnVivo) {
            throw ValidationException::withMessages(['status' => 'Las participaciones de esta jugada ya están cerradas.']);
        }

        $round->update([
            'status' => StreamRoundStatus::ConfirmandoGanador,
            'closed_at' => now(),
        ]);

        return back()
            ->with('status', 'Participaciones cerradas. Confirma el ganador para publicar el resultado.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'warning');
    }

    public function finishStream(Stream $stream): RedirectResponse
    {
        DB::transaction(function () use ($stream) {
            $locked = Stream::query()->whereKey($stream->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isLive()) {
                throw ValidationException::withMessages(['status' => 'Esta transmisión no está en vivo.']);
            }

            if ($locked->rounds()->active()->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['status' => 'Finaliza la jugada activa antes de cerrar la transmisión.']);
            }

            $locked->update([
                'status' => StreamStatus::Finalizada,
                'finished_at' => now(),
            ]);
        });

        return back()
            ->with('status', 'Transmisión finalizada.')
            ->with('status_icon', 'stream')
            ->with('status_tone', 'success');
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
        $data = $request->validate([
            'code' => ['required', 'string', 'max:12', Rule::unique('streams', 'code')->ignore($stream?->id)],
            'title' => ['required', 'string', 'max:120'],
            'left_color' => ['required', 'string', Rule::enum(BetSide::class)],
            'right_color' => ['required', 'string', Rule::enum(BetSide::class)],
            'start_at' => ['nullable', 'date'],
            'embed' => ['nullable', 'string'],
        ]);

        if ($data['left_color'] === $data['right_color']) {
            throw ValidationException::withMessages([
                'right_color' => 'Los lados deben tener colores distintos.',
            ]);
        }

        return $data;
    }

    /**
     * @return Collection<int, Stream>
     */
    private function streams(): Collection
    {
        return Stream::query()
            ->with(['activeRound', 'currentRound'])
            ->orderByRaw("CASE status WHEN 'en_vivo' THEN 0 WHEN 'programada' THEN 1 ELSE 2 END")
            ->orderByDesc('start_at')
            ->get();
    }

    /**
     * @return array{streams: Collection<int, Stream>, selectedStream: ?Stream, activeRound: ?StreamRound, rounds: Collection<int, StreamRound>, platformBalance: float, platformMovements: Collection<int, PlatformMovement>}
     */
    private function panelData(?Stream $selectedStream = null): array
    {
        $streams = $this->streams();

        $selectedStream = $selectedStream
            ? $streams->firstWhere('id', $selectedStream->id) ?? $selectedStream->loadMissing(['activeRound', 'currentRound'])
            : $streams->first();

        $wallet = PlatformWallet::query()->first();
        $rounds = $selectedStream
            ? $selectedStream->rounds()->withCount(['bets as matched_bets_count' => fn ($query) => $query->where('status', 'emparejada')])->orderByDesc('number')->get()
            : collect();
        $activeRound = $selectedStream?->activeRoundModel();

        return [
            'streams' => $streams,
            'selectedStream' => $selectedStream,
            'activeRound' => $activeRound,
            'rounds' => $rounds,
            'platformBalance' => (float) ($wallet?->available_balance ?? 0),
            'platformMovements' => PlatformMovement::query()->with(['stream', 'round'])->latest()->limit(8)->get(),
        ];
    }

    /**
     * @return array{ok: bool, platform: ?StreamPlatform, embed_src: ?string, source_href: ?string, input: ?string, reason: ?string}
     */
    private function resolveEmbed(Request $request, ?string $embed): array
    {
        return $this->embeds->resolve((string) $embed, $request->getHost());
    }
}
