<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use BelongsToTenant;

    protected $fillable = ['school_id', 'title', 'body', 'channel', 'audience', 'sent_by', 'recipients_count'];

    public function sender(): BelongsTo { return $this->belongsTo(User::class, 'sent_by'); }
}
