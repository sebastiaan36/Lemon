<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'slug',
    'title',
    'content',
    'seo_title',
    'meta_description',
])]
class LegalPage extends Model
{
    use LogsActivity;

    public const PRIVACY_STATEMENT = 'privacy-statement';

    public const TERMS_AND_CONDITIONS = 'terms-and-conditions';
}
