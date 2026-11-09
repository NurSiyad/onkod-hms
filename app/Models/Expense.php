<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\Archivable;

class Expense extends Model
{
    use HasFactory, Archivable;

    protected $fillable = [
        'title',
        'amount',
        'expense_date',
        'description',
        'added_by',
        'account_id',
        'expense_account_id',
    ];

    /**
     * Get the user who recorded the expense.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * Get the financial account for this expense.
     */
    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Get the Chart of Accounts expense account for this expense.
     */
    public function expenseAccount()
    {
        return $this->belongsTo(Account::class, 'expense_account_id');
    }
}
