<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A note or revision request from an admin (or a customer's request passed on by an admin). */
class AssignmentNote extends Model
{
    /** @var list<string> */
    protected $fillable = ['body', 'is_revision', 'from_customer'];

    protected function casts(): array
    {
        return ['is_revision' => 'boolean', 'from_customer' => 'boolean'];
    }

    /** @return BelongsTo<Assignment, $this> */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /** @return BelongsTo<Admin, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function authorLabel(): string
    {
        return $this->from_customer ? 'Customer' : ($this->admin?->name ?? 'Burok team');
    }
}
