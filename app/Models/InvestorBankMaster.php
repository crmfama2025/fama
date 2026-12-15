<?php

namespace App\Models;

use App\Models\Traits\HasActivityLog;
use App\Models\Traits\HasDeletedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvestorBankMaster extends Model
{
    use HasFactory, SoftDeletes, HasActivityLog, HasDeletedBy;

    protected $fillable = [
        'banking_region',
        'investor_bank_name',
        'investor_bank_name_arabic',
        'status',
        'added_by',
        'updated_by',
        'deleted_by',
    ];
    public function investorBanks()
    {
        return $this->hasMany(InvestorBank::class, 'investor_bank_name');
    }
}
