<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAgent;
use App\Models\AiDraft;
use App\Models\AiTopic;
use App\Services\Ai\HistorianAgent;
use App\Support\Audit;
use App\Services\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → AI agenti → Istoričar: topic registry, drafts review/approval and manual runs. */
class AiContentController extends Controller
{
    public function drafts(Request $request)
    {
        $status = $request->input('status', 'open');
        $drafts = AiDraft::agent(AiAgent::HISTORIAN)->with('topic', 'reviewer')
            ->when($status === 'open', fn ($q) => $q->whereIn('status', ['pending_approval', 'needs_sources']))
            ->when($status !== 'open' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.ai.drafts', compact('drafts', 'status'));
    }

    public function showDraft(AiDraft $draft)
    {
        if ($draft->agent === AiAgent::JOURNALIST) {
            return redirect()->route('admin.ai.journalist.show', $draft);
        }
        return view('admin.ai.draft', ['draft' => $draft->load('topic', 'run', 'reviewer')]);
    }

    /** Editor changes the AI text before approval. Only the content changes – sources stay as verified. */
    public function updateDraft(Request $request, AiDraft $draft, HtmlSanitizer $sanitizer)
    {
        abort_if(in_array($draft->status, ['published', 'rejected'], true), 422, __('Nacrt je već obrađen.'));
        $request->validate(['content' => 'required|array', 'content.*.title' => 'nullable|string|max:255', 'content.*.subtitle' => 'nullable|string|max:255',
            'content.*.excerpt' => 'nullable|string|max:1000', 'content.*.body_html' => 'nullable|string|max:200000', 'content.*.body' => 'nullable|string|max:5000',
            'content.*.seo_title' => 'nullable|string|max:120', 'content.*.seo_description' => 'nullable|string|max:300', 'content.*.social_post' => 'nullable|string|max:3000']);
        $content = (array) $draft->content;
        foreach (locales() as $loc) {
            foreach (['title', 'subtitle', 'excerpt', 'body', 'seo_title', 'seo_description', 'social_post'] as $f) {
                if ($request->has("content.$loc.$f")) {
                    $content[$loc][$f] = trim(strip_tags((string) $request->input("content.$loc.$f")));
                }
            }
            if ($request->has("content.$loc.body_html")) {
                $content[$loc]['body_html'] = $sanitizer->clean((string) $request->input("content.$loc.body_html"));
            }
        }
        $draft->forceFill(['content' => $content])->save();
        Audit::log('ai_draft_edited', $draft, sr_text('AI nacrt #:id izmenjen', ['id' => $draft->id]));

        return back()->with('success', __('Izmene nacrta su sačuvane.'));
    }

    public function approve(Request $request, AiDraft $draft, HistorianAgent $historian)
    {
        $publish = $request->boolean('publish');
        abort_if($publish && ! $request->user()->hasPermission('articles.publish') && $draft->type === 'article', 403);
        if ($draft->status === 'needs_sources' && ! $request->boolean('confirm_sources')) {
            return back()->with('error', __('Nacrt nema dovoljno proverenih izvora. Proverite tvrdnje i potvrdite da ste ih ručno verifikovali.'));
        }
        try {
            $draft = $historian->approve($draft, $request->user(), $publish);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        if ($draft->published_type && $draft->type === 'article') {
            return redirect()->route('admin.articles.edit', $draft->published_id)->with('success', $publish ? __('Članak je objavljen.') : __('Članak je napravljen kao nacrt – proverite ga i objavite.'));
        }

        return redirect()->route('admin.ai.drafts.index')->with('success', __('Sadržaj je odobren i objavljen.'));
    }

    public function reject(Request $request, AiDraft $draft, HistorianAgent $historian)
    {
        $request->validate(['note' => 'nullable|string|max:490']);
        $historian->reject($draft, $request->user(), $request->input('note'));

        return redirect()->route('admin.ai.drafts.index')->with('success', __('Nacrt je odbijen.'));
    }

    public function topics(Request $request)
    {
        $topics = AiTopic::withCount('drafts')->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where('title', 'like', "%$s%"))->latest('id')->paginate(40)->withQueryString();

        return view('admin.ai.topics', ['topics' => $topics, 'categories' => config('exyu_ai.topic_categories') + config('exyu_ai.journalist_categories')]);
    }

    public function storeTopic(Request $request)
    {
        $data = $request->validate(['title' => 'required|string|max:255', 'category' => ['nullable', Rule::in(array_keys(config('exyu_ai.topic_categories') + config('exyu_ai.journalist_categories')))], 'angle' => 'nullable|string|max:1000']);
        if (AiTopic::isDuplicate($data['title'])) {
            return back()->withInput()->with('error', __('Ova tema (ili vrlo slična) već postoji u registru tema.'));
        }
        $topic = AiTopic::create($data + ['topic_key' => AiTopic::keyFor($data['title']), 'origin' => 'manual', 'status' => 'suggested']);
        Audit::log('ai_topic_created', $topic, sr_text('Ručno dodata tema: :title', ['title' => $topic->title]));

        return back()->with('success', __('Tema je dodata u registar.'));
    }

    public function rejectTopic(AiTopic $topic)
    {
        $topic->update(['status' => 'rejected']);
        Audit::log('ai_topic_rejected', $topic, sr_text('Tema odbačena: :title', ['title' => $topic->title]));

        return back()->with('success', __('Tema je odbačena (ostaje u registru da se ne bi ponavljala).'));
    }

    /** Manual historian runs. Long AI work runs after the response is sent; results appear under Aktivnosti and Nacrti. */
    public function runTask(Request $request, HistorianAgent $historian)
    {
        $data = $request->validate(['task' => 'required|in:topics,facts,article', 'topic_id' => 'required_if:task,article|nullable|integer|exists:ai_topics,id']);
        $agent = AiAgent::for(AiAgent::HISTORIAN);
        if ($reason = app(\App\Services\Ai\AgentRunner::class)->blockReason($agent)) {
            return back()->with('error', __('Agent ne može da radi: :reason', ['reason' => $reason]));
        }
        $user = $request->user();
        if ($data['task'] === 'article') {
            $topic = AiTopic::findOrFail($data['topic_id']);
            abort_if(in_array($topic->status, ['in_progress', 'rejected', 'used'], true), 422, __('Tema nije dostupna za pisanje.'));
            $topic->update(['status' => 'in_progress']);
        }
        Audit::log('ai_task_started', $agent, sr_text('Ručno pokrenut zadatak istoričara: :task', ['task' => $data['task']]));
        dispatch(function () use ($data, $user) {
            @set_time_limit(600);
            $h = app(HistorianAgent::class);
            match ($data['task']) {
                'topics' => $h->suggestTopics($user),
                'facts' => $h->writeFacts($user),
                'article' => $h->writeArticle(AiTopic::findOrFail($data['topic_id']), $user),
            };
        })->afterResponse();

        return back()->with('success', __('Zadatak je pokrenut. Rezultat će se pojaviti u „Aktivnosti“ i „Nacrti“ (članak može trajati 1–3 minuta).'));
    }
}
