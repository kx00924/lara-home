<?php

namespace App\Http\Controllers\Admin;

use App\Models\FloorPlan;

class FloorPlanController extends TaxonomyController
{
    protected string $model = FloorPlan::class;

    protected string $kind = 'floor-plans';

    protected string $messageKey = 'floor_plan';

    protected string $noun = 'floor_plans';

    protected array $label = ['one' => 'floor plan', 'many' => 'Floor plans', 'hint' => 'Layouts such as Studio, 2 bedroom or Duplex. A design can belong to one floor plan; visitors filter by plan and by size (m²).'];

    protected array $fields = ['icon' => false, 'image' => 'Plan drawing', 'imageHint' => 'Optional floor plan drawing or illustration shown with the filter and on design pages.', 'imageRequired' => false];
}
