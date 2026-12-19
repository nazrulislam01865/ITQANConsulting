<?php

/*
| Fixed page wording to translate: "group" => ["name" => [text, where it is shown]].
| Printed with @ui('group.name'), or @uit('group', 'Text') where the name is the
| text in snake_case (Support\Ui::key). Point config('translation.page_text.config')
| at this file's name ('ui_text').
*/

return [
    'common' => [
        'save' => ['Save', 'buttons on forms'],
        'cancel' => ['Cancel', 'buttons on forms'],
    ],
];
