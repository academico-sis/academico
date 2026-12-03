<?php

/*
 * Strings that Filament does not translate yet. Laravel merges this file over Filament's own translations.
 */
return [
    'column_manager' => [
        'position' => 'Posición :position de :count.',
        'position_in_group' => 'Posición :position de :count en :group.',
        'reordered' => ':column movida a la posición :position de :count.',
        'reordered_deferred' => ':column movida a la posición :position de :count. Aplique las columnas para guardar los cambios.',
        'reordered_in_group' => ':column movida a la posición :position de :count en :group.',
        'reordered_in_group_deferred' => ':column movida a la posición :position de :count en :group. Aplique las columnas para guardar los cambios.',
        'actions' => [
            'move_up' => [
                'label' => 'Subir :column',
            ],
            'move_down' => [
                'label' => 'Bajar :column',
            ],
        ],
    ],
    'columns' => [
        'editable' => [
            'saving' => 'Guardando el cambio...',
            'saved' => 'Cambio guardado.',
            'failure' => 'No se pudo confirmar el guardado. Actualice la página antes de volver a intentarlo.',
            'unavailable' => 'Este elemento ya no se puede editar.',
        ],
    ],
    'actions' => [
        'move_record_up' => [
            'label' => 'Subir :label',
        ],
        'move_record_down' => [
            'label' => 'Bajar :label',
        ],
    ],
    'reordering' => [
        'position' => ':label, posición :position de :count.',
        'moved' => ':label movido a la posición :position de :count.',
    ],
];
