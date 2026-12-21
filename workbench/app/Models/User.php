<?php

namespace Workbench\App\Models;

use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Models\Author;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Workbench\Database\Factories\UserFactory;

/**
 * A minimal host user for the package's own tests. Its permission names are
 * stored on the row and granted through a Gate::before in the TestCase, so
 * the suite runs without Spatie Permission.
 *
 * @property list<string> $permissions
 */
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements BlogAuthor
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }

    public function bylineName(): string
    {
        return $this->authorProfile?->display_name ?? $this->name;
    }

    /**
     * @return HasOne<Author, $this>
     */
    public function authorProfile(): HasOne
    {
        return $this->hasOne(Author::class);
    }

    public function agentConnectionId(): ?string
    {
        return null;
    }
}
