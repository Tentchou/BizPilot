<?php

namespace App\Models;
use App\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;
    
    protected $fillable = ['company_id', 'type', 'amount', 'category', 'description', 'transaction_date'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
