<?php

namespace App\Http\Controllers;

use App\DataTransferObjects\AiSettingsData;
use App\Enums\AiCenter\ResponseFormat;
use App\Enums\AiProvider;
use App\Http\Requests\AiModelRequest;
use App\Http\Requests\TestAiConnectionRequest;
use App\Models\AiModel;
use App\Services\AI\AiClientInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiSettingsController extends Controller
{
    public function index(Request $request): View
    {
        $editing = AiModel::query()->findOrNew($request->query('edit'));

        return view('settings.ai-config', [
            'editing' => $editing,
            'models' => AiModel::query()->orderByDesc('is_default')->orderBy('name')->get(),
            'providers' => AiProvider::cases(),
            'responseFormats' => ResponseFormat::cases(),
            'keyStatus' => collect(AiProvider::cases())->mapWithKeys(fn (AiProvider $provider): array => [
                $provider->value => $provider->apiKey() !== null,
            ])->all(),
        ]);
    }

    public function store(AiModelRequest $request): RedirectResponse
    {
        $aiModel = AiModel::create($request->modelAttributes());

        if ($request->boolean('is_default') || ! AiModel::query()->where('is_default', true)->exists()) {
            $aiModel->markAsDefault();
        }

        return redirect()->route('settings.ai-config.index')->with('success', 'Konfigurasi AI berhasil ditambahkan.');
    }

    public function update(AiModelRequest $request, AiModel $aiModel): RedirectResponse
    {
        $aiModel->update($request->modelAttributes());

        if ($request->boolean('is_default')) {
            $aiModel->markAsDefault();
        }

        return redirect()->route('settings.ai-config.index')->with('success', 'Konfigurasi AI berhasil diperbarui.');
    }

    public function activate(AiModel $aiModel): RedirectResponse
    {
        $aiModel->update(['enabled' => true]);
        $aiModel->markAsDefault();

        return redirect()->route('settings.ai-config.index')
            ->with('success', "\"{$aiModel->name}\" kini menjadi provider AI yang aktif.");
    }

    public function destroy(AiModel $aiModel): RedirectResponse
    {
        if ($aiModel->is_default && AiModel::query()->count() > 1) {
            return redirect()->route('settings.ai-config.index')
                ->with('error', 'Aktifkan konfigurasi lain terlebih dahulu sebelum menghapus yang sedang aktif.');
        }

        $aiModel->delete();

        return redirect()->route('settings.ai-config.index')->with('success', 'Konfigurasi AI dihapus.');
    }

    public function testConnection(TestAiConnectionRequest $request, AiClientInterface $client): JsonResponse
    {
        $input = $request->validated();
        $stored = isset($input['ai_model_id']) ? AiModel::query()->find($input['ai_model_id']) : null;
        $provider = AiProvider::from($input['provider']);

        $apiKey = $provider->apiKey();

        if ($apiKey === null) {
            return response()->json([
                'success' => false,
                'message' => "API Key belum diisi di file .env ({$provider->apiKeyEnvVariable()}).",
            ], 422);
        }

        $result = $client->testConnection(new AiSettingsData(
            provider: $provider,
            apiKey: $apiKey,
            baseUrl: $input['base_url'] ?? $stored?->base_url ?: $provider->defaultBaseUrl(),
            model: $input['model'] ?? $stored?->model ?: $provider->defaultModel(),
            temperature: (float) ($input['temperature'] ?? 0.3),
            maxTokens: (int) ($input['max_tokens'] ?? 2048),
            timeout: (int) ($input['timeout'] ?? 60),
            enabled: true,
        ));

        return response()->json($result->toArray(), $result->isSuccessful() ? 200 : 422);
    }
}
