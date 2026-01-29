<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'notes',
        'status',
        'created_by',
    ];

    // Relationships
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Note: JournalEntryItem stores partner as a string (name), not a foreign key
    // So we can't use a direct relationship, but we can query by name
    public function journalEntryItems()
    {
        return JournalEntryItem::where('partner', $this->name);
    }
}
