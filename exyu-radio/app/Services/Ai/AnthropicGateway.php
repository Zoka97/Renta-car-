<?php

namespace App\Services\Ai;

use Anthropic\Beta\Messages\BetaWebSearchTool20260209;
use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\BadRequestException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;

/**
 * Claude via the official Anthropic PHP SDK. The API key is stored encrypted in the database
 * (Admin → AI agenti → Podešavanja) and is never sent to the browser.
 */
class AnthropicGateway implements AiGateway
{
    private ?Client $client = null;

    public function __construct(private ?string $apiKey = null, private ?string $baseUrl = null) {}

    public function configured(): bool
    {
        return (bool) $this->key();
    }

    private function key(): ?string
    {
        return $this->apiKey ?? secret_setting('ai.api_key');
    }

    private function client(): Client
    {
        return $this->client ??= new Client(
            apiKey: $this->key(),
            baseUrl: $this->baseUrl ?: (setting('ai.base_url') ?: null),
            requestOptions: ['timeout' => (float) config('exyu_ai.timeout', 120), 'maxRetries' => 2],
        );
    }

    public function send(AiRequest $r): AiResponse
    {
        if (! $this->configured()) {
            throw new AiException('AI API ključ nije podešen.', 'not_configured');
        }
        $modelCfg = config('exyu_ai.models.'.$r->model, []);
        $tools = null;
        if ($r->webSearches) {
            if (empty($modelCfg['web_search'])) {
                throw new AiException('Izabrani model ne podržava pretragu weba (potrebna za proveru izvora).', 'config');
            }
            $tools = [BetaWebSearchTool20260209::with(maxUses: $r->webSearches)];
        }
        $outputConfig = ['effort' => $r->effort];
        if ($r->jsonSchema) {
            $outputConfig['format'] = ['type' => 'json_schema', 'schema' => $r->jsonSchema];
        }

        $content = $r->prompt;
        if ($r->images) {
            $content = [];
            foreach ($r->images as $img) {
                $content[] = ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $img['media_type'], 'data' => $img['data']]];
            }
            $content[] = ['type' => 'text', 'text' => $r->prompt];
        }
        $messages = [['role' => 'user', 'content' => $content]];
        $in = $out = $searches = 0;
        $text = '';
        $sources = [];
        $stop = null;
        $model = null;

        try {
            // pause_turn: a long server-tool turn is resumed by sending the assistant content back.
            for ($i = 0; $i < 4; $i++) {
                $msg = $this->client()->beta->messages->create(
                    maxTokens: $r->maxTokens,
                    messages: $messages,
                    model: $r->model,
                    system: $r->system,
                    tools: $tools,
                    outputConfig: $outputConfig,
                    fallbacks: ! empty($modelCfg['fallbacks']) ? 'default' : null,
                    betas: ! empty($modelCfg['fallbacks']) ? ['server-side-fallback-2026-07-01'] : null,
                );
                $in += (int) $msg->usage->inputTokens;
                $out += (int) $msg->usage->outputTokens;
                $searches += (int) ($msg->usage->serverToolUse?->webSearchRequests ?? 0);
                $stop = $msg->stopReason;
                $model = $msg->model;

                foreach ($msg->content as $block) {
                    if ($block->type === 'text') {
                        $text .= $block->text;
                        foreach ($block->citations ?? [] as $c) {
                            if (($c->type ?? '') === 'web_search_result_location' && ! empty($c->url)) {
                                $sources[$c->url] ??= ['url' => $c->url, 'title' => (string) ($c->title ?? ''), 'cited' => null];
                                $sources[$c->url]['cited'] ??= mb_substr((string) $c->citedText, 0, 300);
                            }
                        }
                    } elseif ($block->type === 'web_search_tool_result' && is_array($block->content)) {
                        foreach ($block->content as $res) {
                            if (($res->type ?? '') === 'web_search_result' && ! empty($res->url)) {
                                $sources[$res->url] ??= ['url' => $res->url, 'title' => (string) $res->title, 'cited' => null];
                            }
                        }
                    }
                }
                if ($stop !== 'pause_turn') {
                    break;
                }
                $messages[] = ['role' => 'assistant', 'content' => $msg->content];
            }
        } catch (AuthenticationException|PermissionDeniedException $e) {
            throw new AiException('API ključ nije prihvaćen ('.$e->getMessage().').', 'auth', $e);
        } catch (RateLimitException $e) {
            throw new AiException('Dostignut limit zahteva kod AI servisa – pokušajte kasnije.', 'rate_limit', $e);
        } catch (BadRequestException $e) {
            throw new AiException('AI servis je odbio zahtev: '.$e->getMessage(), 'bad_request', $e);
        } catch (APIStatusException $e) {
            throw new AiException('Greška AI servisa: '.$e->getMessage(), 'api', $e);
        } catch (APIConnectionException $e) {
            throw new AiException('Nema veze sa AI servisom: '.$e->getMessage(), 'connection', $e);
        }

        if ($stop === 'refusal') {
            throw new AiException('Model je odbio da obradi zahtev.', 'refusal');
        }
        if ($stop === 'max_tokens') {
            throw new AiException('Odgovor je presečen (premalo tokena) – rezultat nije sačuvan.', 'truncated');
        }

        $json = null;
        if ($r->jsonSchema) {
            $json = json_decode(trim($text), true);
            if (! is_array($json)) {
                throw new AiException('Model nije vratio ispravan JSON.', 'format');
            }
        }

        return new AiResponse($text, $json, array_values($sources), $in, $out, $searches, $stop, $model);
    }
}
