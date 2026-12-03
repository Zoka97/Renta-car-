<?php

namespace App\Services\Workflow;

use App\Models\Article;
use App\Models\User;
use App\Models\WorkflowTransition;
use App\Notifications\SystemAlert;
use App\Services\NotificationCenter;
use App\Support\Audit;

/**
 * Editorial workflow for articles: author → review → approval → publishing.
 * Each step is tied to a permission (so it can be granted to any role, including custom roles).
 * When the workflow is enabled an article can be published only after it has been approved.
 */
class ArticleWorkflow
{
    public const STEPS = [
        'create' => ['label' => 'Kreira', 'perm' => 'articles.manage_own', 'help' => 'Piše članak i šalje ga na proveru.'],
        'review' => ['label' => 'Proverava', 'perm' => 'articles.review', 'help' => 'Čita, ispravlja i označava članak kao proveren ili ga vraća na doradu.'],
        'approve' => ['label' => 'Odobrava', 'perm' => 'articles.approve', 'help' => 'Daje konačno odobrenje za objavu.'],
        'publish' => ['label' => 'Objavljuje', 'perm' => 'articles.publish', 'help' => 'Objavljuje ili zakazuje odobren članak.'],
    ];

    public const STATES = [
        null => 'Nacrt',
        'submitted' => 'Poslato na proveru',
        'reviewed' => 'Provereno – čeka odobrenje',
        'changes_requested' => 'Vraćeno na doradu',
        'approved' => 'Odobreno za objavu',
    ];

    /** action => [allowed from states, to state, permission] */
    public const ACTIONS = [
        'submit' => [[null, 'changes_requested'], 'submitted', null, 'Pošalji na proveru'],
        'review' => [['submitted'], 'reviewed', 'articles.review', 'Označi kao provereno'],
        'request_changes' => [['submitted', 'reviewed', 'approved'], 'changes_requested', ['articles.review', 'articles.approve'], 'Vrati na doradu'],
        'approve' => [['submitted', 'reviewed'], 'approved', 'articles.approve', 'Odobri za objavu'],
    ];

    public static function enabled(): bool
    {
        return (bool) setting('workflow.articles', false);
    }

    public static function stateLabel(?string $state): string
    {
        return self::STATES[$state ?? ''] ?? self::STATES[null];
    }

    /** Actions the user may perform on the article now. */
    public function available(Article $article, User $user): array
    {
        if (! self::enabled() || $article->status === 'published') {
            return [];
        }
        $out = [];
        foreach (self::ACTIONS as $action => [$from, $to, $perm, $label]) {
            if ($this->can($article, $user, $action)) {
                $out[$action] = $label;
            }
        }

        return $out;
    }

    public function can(Article $article, User $user, string $action): bool
    {
        [$from, , $perm] = self::ACTIONS[$action] ?? [[], null, '__none'];
        if (! in_array($article->review_status, $from, true)) {
            return false;
        }
        if ($action === 'submit') {
            return $article->author_id === $user->id || $user->hasPermission('articles.manage');
        }

        return collect((array) $perm)->contains(fn ($p) => $user->hasPermission($p));
    }

    public function transition(Article $article, User $user, string $action, ?string $note = null): void
    {
        abort_unless(isset(self::ACTIONS[$action]) && $this->can($article, $user, $action), 403, 'Ova radnja nije dozvoljena u trenutnom koraku radnog toka.');
        $from = $article->review_status;
        $to = self::ACTIONS[$action][1];
        $article->forceFill(['review_status' => $to])->saveQuietly();
        WorkflowTransition::create(['subject_type' => $article->getMorphClass(), 'subject_id' => $article->id, 'from_step' => $from, 'to_step' => $to, 'user_id' => $user->id, 'note' => $note ? mb_substr($note, 0, 500) : null, 'created_at' => now()]);
        Audit::log('workflow_'.$action, $article, sr_text('Radni tok: „:article“ – :from → :to', ['article' => $article->t('title'), 'from' => self::stateLabel($from), 'to' => self::stateLabel($to)]), ['review_status' => $from], ['review_status' => $to]);

        $title = $article->t('title');
        $url = route('admin.articles.edit', $article);
        match ($to) {
            'submitted' => NotificationCenter::send('article_review', sr_text('Članak čeka proveru'), sr_text('„:title“ – poslao/la :name', ['title' => $title, 'name' => $user->name]), $url, null, 0, 'articles.review'),
            'reviewed' => NotificationCenter::send('article_review', sr_text('Članak čeka odobrenje'), sr_text('„:title“ je proveren (:name)', ['title' => $title, 'name' => $user->name]), $url, null, 0, 'articles.approve'),
            'approved' => $this->notifyAuthorAndPublishers($article, sr_text('Članak je odobren za objavu'), sr_text('„:title“ – odobrio/la :name', ['title' => $title, 'name' => $user->name]), $url),
            'changes_requested' => $this->notifyAuthor($article, sr_text('Članak je vraćen na doradu'), '„'.$title.'“'.($note ? ': '.$note : ''), $url),
            default => null,
        };
    }

    /** Content changes by someone who cannot approve send an approved article back to review. */
    public function afterEdit(Article $article, User $user, bool $contentChanged): void
    {
        if (self::enabled() && $contentChanged && $article->review_status === 'approved' && ! $user->hasPermission('articles.approve')) {
            $article->forceFill(['review_status' => 'submitted'])->saveQuietly();
            WorkflowTransition::create(['subject_type' => $article->getMorphClass(), 'subject_id' => $article->id, 'from_step' => 'approved', 'to_step' => 'submitted', 'user_id' => $user->id, 'note' => 'Izmenjen posle odobrenja', 'created_at' => now()]);
        }
    }

    /** May the user publish this article now (permission + workflow state)? */
    public function canPublish(Article $article, User $user): bool
    {
        if (! $user->hasPermission('articles.publish')) {
            return false;
        }

        return ! self::enabled() || $article->review_status === 'approved' || $article->getOriginal('status') === 'published';
    }

    private function notifyAuthor(Article $article, string $title, string $text, string $url): void
    {
        if ($article->author && $article->author->is_active && NotificationCenter::enabled('article_review')) {
            $article->author->notify(new SystemAlert('article_review', $title, $text, $url, NotificationCenter::rule('article_review')['priority']));
        }
    }

    private function notifyAuthorAndPublishers(Article $article, string $title, string $text, string $url): void
    {
        NotificationCenter::send('article_review', $title, $text, $url, null, 0, 'articles.publish');
        if ($article->author && ! $article->author->hasPermission('articles.publish')) {
            $this->notifyAuthor($article, $title, $text, $url);
        }
    }
}
