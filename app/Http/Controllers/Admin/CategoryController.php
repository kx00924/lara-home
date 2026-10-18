<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;

class CategoryController extends TaxonomyController
{
    protected string $model = Category::class;

    protected string $kind = 'categories';

    protected string $messageKey = 'style';

    protected string $noun = 'styles';

    protected array $label = ['one' => 'design style', 'many' => 'Design styles', 'hint' => 'Styles such as Japandi, Zen Minimalist or Modern Hanok. Every design belongs to one style.'];
}
