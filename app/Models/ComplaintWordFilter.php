<?php

namespace App\Models;

class ComplaintWordFilter extends BaseModel
{
    protected $fillable = [
        'word', 
        'normalized_word',
        'is_active',
        'created_by'];

        
        
    protected function casts(): array {
         return [
            'is_active' => 'boolean'
        ]; 
    }
}
