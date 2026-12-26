<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AiActionStatus;
use App\Http\Controllers\Controller;
use App\Models\AiActionLog;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiPendingAction;
use App\Services\Ai\AiAgentService;
use App\Services\Ai\AiDataAccess;
use App\Services\Ai\ToolRegistry;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AiAgentController extends Controller
{
    public function __construct(
        private AiAgentService $agent,
        private ToolRegistry $registry,
    ) {}

    public function index(Request $request): Response
    {
        $admin = $request->user();
        $this->agent->expireStale();

        $conversations = AiConversation::query()
            ->where('user_id', $admin->id)
            ->withCount('messages')
            ->orderByDesc('updated_at')
            ->limit(30)
            ->get()
            ->map(fn (AiConversation $conversation): array => [
                'id' => $conversation->id,
                'title' => $conversation->title,
                'messages_count' => $conversation->messages_count,
                'updated_at' => $conversation->updated_at?->toIso8601String(),
            ]);

        $activeId = $request->integer('conversation') ?: $conversations->first()['id'] ?? null;
        $active = $activeId
            ? AiConversation::query()->where('user_id', $admin->id)->find($activeId)
            : null;

        $actions = $active
            ? AiPendingAction::query()->where('ai_conversation_id', $active->id)->orderBy('id')->get()->keyBy('id')
            : collect();

        $messages = $active
            ? $active->messages()->get()->map(function (AiMessage $message) use ($actions): array {
                $meta = $message->meta ?? [];
                $ids = array_filter(array_merge(
                    (array) ($meta['pending_action_ids'] ?? []),
                    isset($meta['confirmed_action_id']) ? [$meta['confirmed_action_id']] : [],
                    isset($meta['cancelled_action_id']) ? [$meta['cancelled_action_id']] : [],
                ));

                return [
                    'id' => $message->id,
                    'role' => $message->role,
                    'content' => $message->content,
                    'created_at' => $message->created_at?->toIso8601String(),
                    'actions' => collect($ids)
                        ->map(fn ($id) => $actions->get($id))
                        ->filter()
                        ->map(fn (AiPendingAction $action): array => $this->agent->serializeAction($action))
                        ->values()
                        ->all(),
                ];
            })->all()
            : [];

        $pendingActions = $actions
            ->filter(fn (AiPendingAction $action): bool => $action->status === AiActionStatus::Pending && ! $action->expires_at->isPast())
            ->map(fn (AiPendingAction $action): array => $this->agent->serializeAction($action))
            ->values()
            ->all();

        $actionLogs = AiActionLog::query()
            ->where('user_id', $admin->id)
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(fn (AiActionLog $log): array => [
                'id' => $log->id,
                'tool_name' => $log->tool_name,
                'label' => $this->registry->label($log->tool_name),
                'arguments' => $log->arguments,
                'before' => $log->before,
                'after' => $log->after,
                'source_prompt' => $log->source_prompt,
                'status' => $log->status,
                'message' => $log->message,
                'created_at' => $log->created_at?->toIso8601String(),
            ])->all();

        return Inertia::render('admin/AiAgent', [
            'conversations' => $conversations->all(),
            'activeConversationId' => $active?->id,
            'messages' => $messages,
            'pendingActions' => $pendingActions,
            'actionLogs' => $actionLogs,
            'aiEnabled' => (bool) config('services.ai.enabled') && filled(config('services.ai.api_key')),
            'model' => (string) config('services.ai.model'),
        ]);
    }

    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        if (! config('services.ai.enabled') || ! filled(config('services.ai.api_key'))) {
            return response()->json(['message' => 'Asisten AI belum dikonfigurasi. Isi AI_ENABLED=true dan AI_API_KEY di .env.'], 422);
        }

        try {
            $result = $this->agent->chat(
                $request->user(),
                isset($data['conversation_id']) ? (int) $data['conversation_id'] : null,
                trim($data['message']),
            );
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Gagal menghubungi layanan AI: '.$e->getMessage()], 422);
        }

        return response()->json($result);
    }

    public function confirm(Request $request, AiPendingAction $action): JsonResponse
    {
        if (in_array($action->tool_name, [
            'data.student.write',
            'data.student.delete',
            'data.user.write',
            'data.user.delete',
        ], true)) {
            $password = (string) $request->input('password', '');
            if (! $request->user()->isAdmin() || ! Hash::check($password, $request->user()->password)) {
                return response()->json(['message' => 'Password Admin tidak valid.'], 422);
            }

            app(AiDataAccess::class)->authorize($request->user(), $password);
        }

        try {
            return response()->json($this->agent->confirm($action, $request->user()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Gagal memproses konfirmasi aksi: '.$e->getMessage()], 500);
        }
    }

    public function authorizeData(Request $request): JsonResponse
    {
        $password = (string) $request->validate(['password' => ['required', 'string']])['password'];

        try {
            $user = $request->user();
            if (! $user || ! $user->isAdmin() || ! app(AiDataAccess::class)->authorize($user, $password)) {
                return response()->json(['message' => 'Password Admin tidak valid.'], 422);
            }

            return response()->json(['authorized' => true, 'expires_at' => now()->addMinutes(15)->toIso8601String()]);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Gagal mengaktifkan akses data: '.$e->getMessage()], 500);
        }
    }

    public function cancel(Request $request, AiPendingAction $action): JsonResponse
    {
        try {
            return response()->json($this->agent->cancel($action, $request->user()));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function destroy(Request $request, AiConversation $conversation): RedirectResponse
    {
        abort_unless($conversation->user_id === $request->user()->id, 404);

        $conversation->delete();

        return redirect()->route('admin.ai-agent.index')
            ->with('success', 'Sesi percakapan berhasil dihapus.');
    }
}
