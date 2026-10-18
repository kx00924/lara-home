<?php

namespace App\Http\Controllers\Admin;

use App\Models\Label;

class LabelController extends TaxonomyController
{
    protected string $model = Label::class;

    protected string $kind = 'labels';

    protected string $messageKey = 'label';

    protected string $noun = 'labels';

    protected array $label = ['one' => 'image label', 'many' => 'Image labels', 'hint' => 'Badges such as New, Discount or Trending. Upload the badge artwork here, then pick a label on each design; it is shown on the design cards.'];

    protected array $fields = ['icon' => false, 'image' => 'Badge image', 'imageHint' => 'PNG or SVG with a transparent background, about 120 × 40 px. Shown in the top-right corner of design cards.', 'imageRequired' => true];
}
