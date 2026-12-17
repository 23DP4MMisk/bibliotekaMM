<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiKopsavilkums extends Model
{
    protected $table = 'AiKopsavilkumi';

    protected $primaryKey = 'AiKopsavilkums_ID';

    protected $fillable = ['Gramatas_ID', 'teksts', 'atsauksmju_skaits'];

    public function gramata()
    {
        return $this->belongsTo(Gramata::class, 'Gramatas_ID', 'ISBN');
    }
}
