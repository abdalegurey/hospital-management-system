<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int|null $account_id
 * @property-read AccountingTransaction|null $transaction
 */
class AccountingTransactionLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'account_id',
        'debit',
        'credit',
        'description',
        'line_number',
    ];

    protected $casts = [
        'debit' => 'decimal:3',
        'credit' => 'decimal:3',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($line) {
            // Ensure either debit or credit is set, but not both
            if ($line->debit > 0 && $line->credit > 0) {
                throw new \Exception('Transaction line cannot have both debit and credit amounts.');
            }
            if ($line->debit == 0 && $line->credit == 0) {
                throw new \Exception('Transaction line must have either debit or credit amount.');
            }
        });
    }

    // Relationships
    public function transaction()
    {
        return $this->belongsTo(AccountingTransaction::class, 'transaction_id');
    }

    public function account()
    {
        return $this->belongsTo(FinancialAccount::class, 'account_id');
    }
}






