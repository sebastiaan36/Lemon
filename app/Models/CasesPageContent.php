<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'editorial_text',
    'primary_button_text',
    'primary_button_url',
    'contact_button_text',
    'contact_button_url',
    'contact_avatar',
])]
class CasesPageContent extends Model
{
    use LogsActivity;

    public static function getSingleton(): self
    {
        return self::firstOrCreate([], [
            'editorial_text' => "We love a great story. It's been the recipe for human engagement since the beginning of time. Stories engage, simplify and spread. We use that power for your brand.",
            'primary_button_text' => 'Credible Creativity',
            'primary_button_url' => '/',
            'contact_button_text' => 'Get in touch',
            'contact_button_url' => '/contact',
        ]);
    }
}
