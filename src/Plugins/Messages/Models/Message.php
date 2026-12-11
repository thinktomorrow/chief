<?php

declare(strict_types=1);

namespace Thinktomorrow\Chief\Plugins\Messages\Models;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Thinktomorrow\Chief\Admin\Users\User;
use Thinktomorrow\Chief\Shared\ModelReferences\ReferableModel;
use Thinktomorrow\Chief\Shared\ModelReferences\ReferableModelDefault;
use Thinktomorrow\DynamicAttributes\HasDynamicAttributes;
use Thinktomorrow\Url\Exceptions\InvalidUrl;
use Thinktomorrow\Url\Url;

class Message extends Model implements ReferableModel
{
    use HasDynamicAttributes;
    use ReferableModelDefault;

    protected $table = 'chief_messages';

    protected $guarded = [];

    protected $casts = [
        'permissions' => 'array',
        'presentations' => 'array',
        'dismissible' => 'boolean',
        'revision' => 'integer',
        'starts_at' => 'immutable_datetime',
        'expires_at' => 'immutable_datetime',
    ];

    protected array $dynamicKeys = ['*'];

    protected array $dynamicKeysBlacklist = [
        'id',
        'source',
        'external_id',
        'type',
        'status',
        'permissions',
        'severity',
        'title',
        'dismissible',
        'revision',
        'presentations',
        'starts_at',
        'expires_at',
        'created_at',
        'updated_at',
    ];

    /**
     * The start is inclusive; expiration is exclusive, so a message
     * is no longer visible at its exact expiration time.
     */
    public function isVisibleAt(DateTimeInterface $date): bool
    {
        return $this->isActive()
            && ! $this->isScheduled($date)
            && ! $this->isExpired($date);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isScheduled(?DateTimeInterface $date = null): bool
    {
        $date = $date === null ? CarbonImmutable::now() : CarbonImmutable::instance($date);

        return $this->starts_at !== null && $date->lessThan($this->starts_at);
    }

    public function isExpired(?DateTimeInterface $date = null): bool
    {
        $date = $date === null ? CarbonImmutable::now() : CarbonImmutable::instance($date);

        return $this->expires_at !== null && $date->greaterThanOrEqualTo($this->expires_at);
    }

    public function isExternal(): bool
    {
        return $this->source !== 'local' || $this->external_id !== null;
    }

    public function getPlacements(): array
    {
        return collect($this->presentations ?? [])
            ->pluck('placement')
            ->all();
    }

    /** @return array<string, mixed>|null */
    public function presentationFor(string $placement): ?array
    {
        foreach ($this->presentations ?? [] as $presentation) {
            if (($presentation['placement'] ?? null) === $placement) {
                return $presentation;
            }
        }

        return null;
    }

    public function linkUrl(): ?string
    {
        $url = $this->dynamic('url');

        return is_string($url) ? self::safeLinkUrl($url) : null;
    }

    /** @return list<array{label: string, url: string}> */
    public function links(): array
    {
        $links = $this->dynamic('links');

        // A saved empty list overrides the single-link format used by older messages.
        if ($links !== null) {
            if (! is_array($links)) {
                return [];
            }

            $validLinks = [];

            foreach ($links as $link) {
                if (! is_array($link) || ! is_string($link['label'] ?? null) || trim($link['label']) === '') {
                    continue;
                }

                $url = is_string($link['url'] ?? null) ? self::safeLinkUrl($link['url']) : null;

                if ($url !== null) {
                    $validLinks[] = ['label' => $link['label'], 'url' => $url];
                }
            }

            return $validLinks;
        }

        $url = $this->linkUrl();

        $label = $this->dynamic('link_label');

        return $url === null ? [] : [[
            'label' => is_string($label) && trim($label) !== '' ? $label : 'Meer informatie',
            'url' => $url,
        ]];
    }

    public static function safeLinkUrl(string $url): ?string
    {
        if (trim($url) === '') {
            return null;
        }

        try {
            $parsed = Url::fromString($url);
        } catch (InvalidUrl) {
            return null;
        }

        return match (strtolower($parsed->getScheme() ?? '')) {
            'http', 'https' => $parsed->hasHost() ? $url : null,
            'mailto', 'tel' => $url,
            '' => str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : null,
            default => null,
        };
    }

    protected function dynamicDocumentKey(): string
    {
        return 'data';
    }

    public function scopeVisibleAt(Builder $query, DateTimeInterface $at): Builder
    {
        return $query
            ->where('status', 'active')
            ->where(fn (Builder $query) => $query
                ->whereNull('starts_at')
                ->orWhere('starts_at', '<=', $at))
            ->where(fn (Builder $query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', $at));
    }

    public function scopeNotDismissedBy(Builder $query, User $user): void
    {
        $query->whereNotExists(function (QueryBuilder $interaction) use ($user): void {
            $interaction->selectRaw('1')
                ->from('chief_message_interactions')
                ->whereColumn('chief_message_interactions.message_id', 'chief_messages.id')
                ->whereColumn('chief_message_interactions.revision', 'chief_messages.revision')
                ->where('chief_message_interactions.user_id', $user->getKey())
                ->whereNotNull('chief_message_interactions.dismissed_at');
        });
    }

    public function renew(): void
    {
        $this->revision++;
    }

    public function activate(): void
    {
        $this->status = MessageStatus::Active->value;
    }

    public function deactivate(): void
    {
        $this->status = MessageStatus::Inactive->value;
    }

    public function archive(): void
    {
        $this->status = MessageStatus::Archived->value;
    }

    /**
     * Used by the application methods like create,update,upsertExternal
     *
     * @param  array<string, mixed>  $changes
     */
    public function persistMessage(array $changes): bool
    {
        foreach ($changes as $field => $value) {
            $this->{$field} = $value;
        }

        $this->assertValidActivePeriod();

        if ($this->exists && ! $this->isDirty()) {
            return false;
        }

        $this->save();

        return true;
    }

    public function assertCanBeDeleted(): void
    {
        // An active message cannot be deleted
        if (! in_array($this->status, [
            MessageStatus::Inactive->value,
            MessageStatus::Archived->value,
        ], true)) {
            throw new DomainException('An active message cannot be deleted.');
        }
    }

    public function assertValidActivePeriod(): void
    {
        // A message needs a positive display window when both bounds are set.
        if ($this->starts_at !== null
            && $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo($this->starts_at)) {
            throw new DomainException('A message must expire after it starts.');
        }
    }
}
