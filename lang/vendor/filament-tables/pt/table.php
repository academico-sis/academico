<?php

/*
 * Strings that Filament does not translate yet. Laravel merges this file over Filament's own translations.
 */
return [
    'column_manager' => [
        'position' => 'Posição :position de :count.',
        'position_in_group' => 'Posição :position de :count em :group.',
        'reordered' => ':column movida para a posição :position de :count.',
        'reordered_deferred' => ':column movida para a posição :position de :count. Aplique as colunas para salvar as alterações.',
        'reordered_in_group' => ':column movida para a posição :position de :count em :group.',
        'reordered_in_group_deferred' => ':column movida para a posição :position de :count em :group. Aplique as colunas para salvar as alterações.',
        'actions' => [
            'move_up' => [
                'label' => 'Mover :column para cima',
            ],
            'move_down' => [
                'label' => 'Mover :column para baixo',
            ],
            'reorder' => [
                'label' => 'Reordenar coluna',
            ],
        ],
    ],
    'columns' => [
        'editable' => [
            'saving' => 'Salvando alteração...',
            'saved' => 'Alteração salva.',
            'failure' => 'Não foi possível confirmar o salvamento. Atualize a página antes de tentar novamente.',
            'unavailable' => 'Este item não pode mais ser editado.',
        ],
        'icon' => [
            'boolean' => [
                'true' => 'Sim',
                'false' => 'Não',
            ],
        ],
        'select' => [
            'no_options_message' => 'Nenhuma opção disponível.',
        ],
    ],
    'actions' => [
        'reorder_record' => [
            'label' => 'Reordenar item :key',
        ],
        'move_record_up' => [
            'label' => 'Mover :label para cima',
        ],
        'move_record_down' => [
            'label' => 'Mover :label para baixo',
        ],
        'toggle_record_content' => [
            'label' => 'Expandir/recolher item :key',
        ],
    ],
    'loading' => 'Carregando...',
    'reordering' => [
        'position' => ':label, posição :position de :count.',
        'moved' => ':label movido para a posição :position de :count.',
    ],
    'result_count' => '{0} Nenhum resultado|{1} :count resultado|[2,*] :count resultados',
];
