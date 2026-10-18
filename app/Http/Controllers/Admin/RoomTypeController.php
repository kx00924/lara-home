<?php

namespace App\Http\Controllers\Admin;

use App\Models\RoomType;

class RoomTypeController extends TaxonomyController
{
    protected string $model = RoomType::class;

    protected string $kind = 'room-types';

    protected string $messageKey = 'room';

    protected string $noun = 'rooms';

    protected array $label = ['one' => 'room type', 'many' => 'Room types', 'hint' => 'Rooms such as Living Room or Kitchen. Every design belongs to one room type.'];

    protected array $fields = ['icon' => true, 'image' => 'Image', 'imageHint' => 'Shown on the landing page and in menus. Landscape works best.', 'imageRequired' => false];
}
