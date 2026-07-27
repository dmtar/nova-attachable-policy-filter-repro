<?php

namespace App\Nova;

use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class Podcast extends Resource
{
    public static $model = \App\Models\Podcast::class;

    public static $title = 'title';

    public static $search = ['id', 'title'];

    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),
            Text::make('Title'),
            Text::make('Category'),
            BelongsToMany::make('Tags', 'tags', Tag::class),
        ];
    }
}
